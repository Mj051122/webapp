# HIGH STREAK Database Flow and Schema Guide

This document explains how the HIGH STREAK Laravel database works, how data moves through the customer and staff flows, and what each important table is responsible for.

Use this as a presentation guide when explaining the backend, database design, table relationships, primary keys, foreign keys, unique constraints, and the Laravel code that retrieves or updates data.

## 1. System Overview

HIGH STREAK is a Laravel restaurant POS and food ordering system. The database supports two main sides:

- Customer side: Loads menu categories and products, accepts orders, deducts stock, gives a queue number, and allows public order tracking.
- Staff/admin side: Handles portal login, role-based access control, dashboards, active queue management, kitchen/cashier views, inventory, users, roles, permissions, reports, and activity logs.

The main database tables are:

- `users`
- `categories`
- `products`
- `orders`
- `order_items`
- `daily_sequences`
- `stock_movements`
- `activity_logs`
- `daily_snapshots`
- `order_sessions`
- Spatie permission tables: `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`
- Laravel system tables: `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`

Most business data uses the standard Laravel `id` primary key unless noted otherwise.

## 2. High-Level Database Relationship Map

```mermaid
erDiagram
    users ||--o{ activity_logs : creates
    users ||--o{ stock_movements : performs
    users ||--o{ order_sessions : has
    users ||--o{ orders : verifies_or_handles

    categories ||--o{ products : contains
    products ||--o{ order_items : ordered_as
    products ||--o{ stock_movements : tracked_by

    orders ||--o{ order_items : contains

    roles ||--o{ model_has_roles : assigned_through
    permissions ||--o{ model_has_permissions : assigned_directly
    roles ||--o{ role_has_permissions : grants
    permissions ||--o{ role_has_permissions : belongs_to
```

Important design detail:

- `orders` is the parent transaction record.
- `order_items` stores each purchased product line.
- `products` and `categories` can be changed later, so `order_items` also stores snapshot fields like `product_name`, `product_price`, `product_image`, and `category_name`.
- This protects order history from becoming inaccurate when products are edited or archived.

## 3. Customer Menu Data Flow

Route:

```php
Route::get('/', [PageController::class, 'index'])->name('home');
```

Controller:

```php
PageController@index
```

Database flow:

1. The customer opens `/`.
2. `PageController@index` retrieves available products:

```php
Product::with('category')
    ->where('is_available', true)
    ->get();
```

3. The same controller retrieves categories:

```php
Category::orderBy('sort_order')->get();
```

4. The Blade view receives `$products` and `$categories`.
5. The customer UI uses this data for category filters, search, product cards, prices, stock state, and add-to-cart behavior.

Important model functions:

```php
Product::isOrderable()
Product::isLowStock()
Product::isOutOfStock()
```

These functions make the UI honest:

- Product must be available.
- Product must have stock.
- Out-of-stock products can be shown but should not be orderable.

## 4. Customer Order Creation Flow

Route:

```php
Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
```

Controller:

```php
OrderController@store
```

The order flow is protected with validation and a database transaction.

### Step-by-step flow

1. Validate request data:

```php
'order_type' => 'required|in:Dine In,Take Out'
'payment_method' => 'required|in:Cash,Cashless'
'items' => 'required|array|min:1'
'items.*.id' => 'required|exists:products,id'
'items.*.qty' => 'required|integer|min:1'
```

2. Start a database transaction:

```php
DB::transaction(function () use ($request) {
    // order creation logic
});
```

3. Group duplicate cart items by product ID so repeated cart entries become one quantity.

4. Lock product rows:

```php
Product::whereIn('id', $requestedItems->keys())
    ->with('category')
    ->lockForUpdate()
    ->get();
```

This prevents two customers from spending the same stock at the same time.

5. Check product availability and stock.

6. Lock or create the daily queue sequence:

```php
$sequence = DailySequence::firstOrCreate(
    ['sequence_date' => $orderDate],
    ['last_number' => 0]
);

$sequence = DailySequence::whereKey($sequence->id)
    ->lockForUpdate()
    ->firstOrFail();

$sequence->increment('last_number');
$queue_number = $sequence->last_number;
```

7. Create the `orders` row.

8. Create each `order_items` row with product snapshots:

```php
OrderItem::create([
    'order_id' => $order->id,
    'product_id' => $product->id,
    'product_name' => $product->name,
    'product_price' => $product->price,
    'product_image' => $product->image_url,
    'category_name' => $product->category?->name,
    'qty' => $item['qty'],
    'price' => $product->price,
    'subtotal' => $subtotal,
]);
```

9. Deduct stock from `products.stock_quantity`.

10. Create a `stock_movements` record with type `subtraction`.

11. Update the order total.

12. Return JSON with:

- `queue_number`
- `order_id`
- `tracking_code`
- `tracking_url`
- `total`

## 5. Queue Number Flow

Table:

```text
daily_sequences
```

Purpose:

- Stores the last queue number used for each date.
- Allows queue numbers to reset daily.
- Prevents duplicate queue numbers during simultaneous ordering.

Important fields:

| Field | Meaning |
|---|---|
| `id` | Primary key |
| `sequence_date` | Date of the queue sequence |
| `last_number` | Last queue number used for that date |

Important constraint:

```text
UNIQUE sequence_date
```

The `orders` table also has:

```text
UNIQUE(order_date, queue_number)
```

That means queue `1` can exist on different dates, but two orders on the same date cannot share the same queue number.

## 6. Order Status and Staff Workflow

Main statuses:

```text
Pending -> Preparing -> Ready -> Served
Pending/Preparing/Ready -> Cancelled
```

Important code:

```php
AdminController@updateOrderStatus
Order::markHandled()
Order::restoreStockItems()
```

When an order is marked `Served`:

- `orders.status` becomes `Served`.
- `orders.served_at` is set.
- `orders.served_by` stores the staff user ID.
- `orders.handled_at` is set.
- `orders.handle_time_seconds` is calculated.
- Cash orders may be marked paid.

When an order is cancelled:

- The order is locked in a transaction.
- Stock is restored through `Order::restoreStockItems()`.
- `stock_movements` gets type `restoration`.
- `orders.stock_restored_at` is set.
- The same cancelled order cannot restore stock twice.
- `orders.cancelled_at` and `orders.cancelled_by` are stored.

## 7. Public Tracking Flow

Route:

```php
Route::get('/track-order/{code}', [TrackingController::class, 'show'])
    ->name('orders.track');
```

Database flow:

1. Customer receives a `tracking_code` after ordering.
2. The tracking page searches:

```php
Order::with('items')
    ->where('tracking_code', $code)
    ->firstOrFail();
```

3. The view shows queue number, status, order type, payment method, and item list.

Security note:

- Tracking uses a random code, not an admin route.
- It does not expose staff-only data.

## 8. Staff Portal and Login Database Flow

Routes:

```php
Route::get('/admin', [AdminController::class, 'login'])->name('admin.login');
Route::post('/admin/login', [AdminController::class, 'authenticate'])->name('admin.authenticate');
```

Important tables:

- `users`
- `roles`
- `permissions`
- `model_has_roles`
- `model_has_permissions`
- `role_has_permissions`
- `sessions`
- `activity_logs`

Staff portal cards are UX only. The selected portal does not create a separate authentication system.

Login flow:

1. User opens `/admin?portal=manager`, `/admin?portal=cashier`, etc.
2. Login form submits username and password.
3. Laravel checks `users.username` and `users.password` through `Auth::attempt()`.
4. The system checks if the user is active:

```php
Auth::user()->isActive()
```

5. The system checks the user has an allowed staff role.
6. The system checks the selected portal matches the user's actual role.
7. If valid, the user is redirected based on the selected valid portal:

```php
admin -> /admin/dashboard
manager -> /manager/dashboard
cashier -> /cashier/dashboard
kitchen -> /kitchen/dashboard
inventory -> /inventory/dashboard
```

8. Login is recorded in `activity_logs`.

Security note:

- Portal selection does not grant access.
- Real access comes from roles and permissions stored by Spatie.
- Wrong username/password and wrong portal-role combinations use the same generic error message.

## 9. Role-Based Access Control Flow

The `User` model uses:

```php
use Spatie\Permission\Traits\HasRoles;
```

This gives the user model methods like:

```php
$user->hasRole('Super Admin')
$user->hasAnyRole([...])
$user->can('manage users')
$user->assignRole('Cashier')
$user->syncPermissions([...])
```

Routes are protected with permission middleware:

```php
Route::get('/admin/users', ...)
    ->middleware('permission:manage users');

Route::get('/admin/products', ...)
    ->middleware('permission:view products');

Route::patch('/admin/orders/{order}/status', ...)
    ->middleware('permission:update order status|serve orders|cancel orders');
```

The main idea:

- Roles are permission groups.
- Permissions decide actual access.
- Blade can hide links, but route middleware still protects the backend.

## 10. Dashboard Data Retrieval Flow

Route:

```php
Route::get('/admin/dashboard', [AdminController::class, 'dashboard'])
    ->middleware('permission:view dashboard');

Route::get('/admin/dashboard/range', [AdminController::class, 'dashboardRange'])
    ->middleware('permission:view dashboard');
```

Important functions:

```php
AdminController@dashboardPayload
AdminController@dashboardStats
AdminController@dashboardAnalytics
AdminController@dashboardTopProducts
AdminController@dashboardLiveQueue
```

Data retrieved:

- Revenue: sum of `orders.total` where status is `Served`.
- Total orders: count from `orders`.
- Served orders: count where status is `Served`.
- Cancelled orders: count where status is `Cancelled`.
- Average order value: served revenue divided by served orders.
- Average handle time: average `orders.handle_time_seconds`.
- Low stock products: products where stock is above zero but less than or equal to threshold.

Top selling products come from:

```php
OrderItem::query()
    ->join('orders', 'order_items.order_id', '=', 'orders.id')
    ->leftJoin('products', 'order_items.product_id', '=', 'products.id')
    ->where('orders.status', 'Served')
    ->select(
        DB::raw('COALESCE(order_items.product_name, "Unknown item") as name'),
        DB::raw('SUM(order_items.qty) as units_sold'),
        DB::raw('SUM(order_items.subtotal) as revenue')
    )
    ->groupBy('order_items.product_name')
    ->orderByDesc('revenue')
    ->limit(7);
```

This uses `order_items` because item snapshots are more reliable for historical reporting than current product names.

## 11. Inventory and Stock Flow

Product creation:

```php
ProductController@store
```

When a product is created:

- A `products` row is inserted.
- If initial stock is above zero, a `stock_movements` row is created with type `addition`.
- An activity log is created.

Product update:

```php
ProductController@update
```

When stock changes:

- Product row is locked using `lockForUpdate()`.
- Previous stock is saved.
- Product stock is updated.
- A `stock_movements` row is created with type `adjustment`.
- A reason is required.

Restock:

```php
ProductController@restock
```

When restocking:

- Quantity must be at least 1.
- Reason is required.
- Product row is locked.
- Stock is incremented.
- A `stock_movements` row is created with type `addition`.

Deletion/archive:

```php
ProductController@destroy
```

The product is marked unavailable and soft deleted:

```php
$product->update(['is_available' => false]);
$product->delete();
```

This helps protect order history.

## 12. Main Business Tables

### users

Purpose:

- Stores admin and staff accounts.
- Used for login, user management, role assignment, activity logs, order handling, and payment verification.

Important columns:

| Column | Purpose |
|---|---|
| `id` | Primary key |
| `name` | Staff display name |
| `email` | Unique email |
| `username` | Unique username used for login |
| `password` | Hashed password |
| `status` | `active` or `inactive` |
| `remember_token` | Laravel remember-me token |
| `created_at`, `updated_at` | Timestamps |

Keys and constraints:

| Type | Column |
|---|---|
| Primary key | `id` |
| Unique | `email` |
| Unique | `username` |

Related code:

```php
User::isActive()
User uses HasRoles
UserManagementController
AdminController@authenticate
```

### categories

Purpose:

- Groups products into menu sections like Burgers, Chicken Meals, Rice Meals, Drinks, Desserts, Combo Meals, and Add-ons.

Important columns:

| Column | Purpose |
|---|---|
| `id` | Primary key |
| `name` | Category display name |
| `icon` | Icon URL or uploaded image path |
| `key` | Unique category key used by the frontend filter |
| `sort_order` | Controls category order |
| `deleted_at` | Soft delete marker |
| `created_at`, `updated_at` | Timestamps |

Keys and constraints:

| Type | Column |
|---|---|
| Primary key | `id` |
| Unique | `key` |

Relationships:

```php
Category hasMany Product
Product belongsTo Category
```

### products

Purpose:

- Stores the actual menu items sold to customers.
- Tracks availability, badges, images, price, and stock.

Important columns:

| Column | Purpose |
|---|---|
| `id` | Primary key |
| `category_id` | Foreign key to `categories.id` |
| `name` | Product name |
| `description` | Product description |
| `price` | Product price |
| `image_url` | Image URL or uploaded image path |
| `is_bestseller` | Product highlight flag |
| `is_sulit` | Value-deal flag |
| `is_available` | Whether customer can order it |
| `stock_quantity` | Current stock |
| `low_stock_threshold` | Low-stock warning level |
| `deleted_at` | Soft delete marker |
| `created_at`, `updated_at` | Timestamps |

Keys and constraints:

| Type | Column / Reference |
|---|---|
| Primary key | `id` |
| Foreign key | `category_id` references `categories.id` |
| Delete behavior | Database FK is cascade, but app normally archives with soft delete |

Relationships:

```php
Product belongsTo Category withTrashed
Product hasMany OrderItem
Product hasMany StockMovement
```

Important functions:

```php
isInStock()
isLowStock()
isOutOfStock()
isOrderable()
```

### orders

Purpose:

- Main order header table.
- Stores queue number, order type, payment state, order status, customer name, tracking code, totals, and staff handling timestamps.

Important columns:

| Column | Purpose |
|---|---|
| `id` | Primary key |
| `queue_number` | Daily queue number |
| `order_date` | Date used for queue uniqueness |
| `order_type` | `Dine In` or `Take Out` |
| `payment_method` | `Cash` or `Cashless` |
| `payment_status` | `unpaid`, `pending`, `paid`, etc. |
| `payment_reference` | Optional payment reference |
| `payment_proof_image` | Optional proof image path |
| `paid_at` | Payment verification time |
| `verified_by` | Staff user who verified payment |
| `customer_name` | Customer name, default `Guest` |
| `tracking_code` | Public tracking code |
| `status` | `Pending`, `Preparing`, `Ready`, `Served`, `Cancelled` |
| `handled_at` | Final handled time |
| `handle_time_seconds` | Time from order creation to served/cancelled |
| `total` | Order total |
| `prepared_at`, `ready_at`, `served_at`, `cancelled_at` | Workflow timestamps |
| `prepared_by`, `ready_by`, `served_by`, `cancelled_by` | Staff user IDs |
| `assigned_to`, `assigned_by`, `assigned_at` | Optional staff assignment |
| `stock_restored_at` | Prevents double stock restoration on cancellation |
| `created_at`, `updated_at` | Timestamps |

Keys and constraints:

| Type | Column / Reference |
|---|---|
| Primary key | `id` |
| Unique | `tracking_code` |
| Unique | `order_date` + `queue_number` |
| Foreign key | `verified_by` references `users.id`, null on delete |
| Foreign key | `prepared_by`, `ready_by`, `served_by`, `cancelled_by` reference `users.id`, null on delete |
| Foreign key | `assigned_to`, `assigned_by` reference `users.id`, null on delete |

Relationships:

```php
Order hasMany OrderItem
Order belongsTo User as servedBy
Order belongsTo User as cancelledBy
```

Important functions:

```php
Order::markHandled()
Order::restoreStockItems()
```

### order_items

Purpose:

- Stores individual product lines inside an order.
- Keeps product snapshot data for reliable history and receipts.

Important columns:

| Column | Purpose |
|---|---|
| `id` | Primary key |
| `order_id` | Foreign key to `orders.id` |
| `product_id` | Foreign key to `products.id` |
| `product_name` | Snapshot product name |
| `product_price` | Snapshot product price |
| `product_image` | Snapshot product image |
| `category_name` | Snapshot category name |
| `qty` | Quantity ordered |
| `price` | Unit price at purchase time |
| `subtotal` | Quantity multiplied by price |
| `created_at`, `updated_at` | Timestamps |

Keys and constraints:

| Type | Column / Reference |
|---|---|
| Primary key | `id` |
| Foreign key | `order_id` references `orders.id`, cascade on delete |
| Foreign key | `product_id` references `products.id`, cascade on delete |

Relationships:

```php
OrderItem belongsTo Order
OrderItem belongsTo Product withTrashed
```

Important functions:

```php
displayName()
displayPrice()
```

### daily_sequences

Purpose:

- Provides concurrency-safe queue numbers per day.

Important columns:

| Column | Purpose |
|---|---|
| `id` | Primary key |
| `sequence_date` | Date of the queue sequence |
| `last_number` | Last queue number issued |
| `created_at`, `updated_at` | Timestamps |

Keys and constraints:

| Type | Column |
|---|---|
| Primary key | `id` |
| Unique | `sequence_date` |

### stock_movements

Purpose:

- Audit trail for inventory movement.
- Every deduction, restock, restoration, or manual adjustment should have a record.

Important columns:

| Column | Purpose |
|---|---|
| `id` | Primary key |
| `product_id` | Product affected |
| `type` | `addition`, `subtraction`, `restoration`, or `adjustment` |
| `quantity` | Quantity moved |
| `previous_stock` | Stock before movement |
| `new_stock` | Stock after movement |
| `reason` | Human-readable explanation |
| `reference_type` | Related model class, such as `App\Models\Order` |
| `reference_id` | Related model ID |
| `created_by` | Staff user who performed the action |
| `created_at`, `updated_at` | Timestamps |

Keys and constraints:

| Type | Column / Reference |
|---|---|
| Primary key | `id` |
| Foreign key | `product_id` references `products.id` |
| Foreign key | `created_by` references `users.id`, null on delete |
| Index | `product_id`, `created_at` |
| Index | `reference_type`, `reference_id` |

Relationships:

```php
StockMovement belongsTo Product withTrashed
StockMovement belongsTo User as creator
```

### activity_logs

Purpose:

- Records staff/admin actions for accountability.

Important columns:

| Column | Purpose |
|---|---|
| `id` | Primary key |
| `user_id` | User who performed the action |
| `action` | Short action label |
| `description` | Human-readable description |
| `subject_type` | Related model class |
| `subject_id` | Related model ID |
| `ip_address` | Request IP |
| `user_agent` | Browser/device user agent |
| `created_at`, `updated_at` | Timestamps |

Keys and constraints:

| Type | Column / Reference |
|---|---|
| Primary key | `id` |
| Foreign key | `user_id` references `users.id`, null on delete |
| Index | `action`, `created_at` |
| Index | `subject_type`, `subject_id` |

Important code:

```php
ActivityLogger::log($action, $description, $subject, $request)
```

### daily_snapshots

Purpose:

- Stores daily report summaries.
- Useful for analytics and faster report retrieval.

Important columns:

| Column | Purpose |
|---|---|
| `id` | Primary key |
| `snapshot_date` | Date being summarized |
| `total_orders` | Total orders for the date |
| `total_revenue` | Served-order revenue |
| `served_orders` | Served count |
| `cancelled_orders` | Cancelled count |
| `avg_order_value` | Average order value |
| `avg_handle_time_seconds` | Average handling time |
| `dine_in_count` | Dine-in order count |
| `take_out_count` | Take-out order count |
| `cash_count` | Cash order count |
| `cashless_count` | Cashless order count |

Keys and constraints:

| Type | Column |
|---|---|
| Primary key | `id` |
| Unique | `snapshot_date` |

Important code:

```php
DailySnapshot::buildForDate(Carbon $date)
```

### order_sessions

Purpose:

- Tracks staff/agent working sessions for performance reporting.

Important columns:

| Column | Purpose |
|---|---|
| `id` | Primary key |
| `agent_id` | Staff user |
| `started_at` | Session start |
| `ended_at` | Session end |
| `orders_handled` | Number of handled orders |

Keys and constraints:

| Type | Column / Reference |
|---|---|
| Primary key | `id` |
| Foreign key | `agent_id` references `users.id`, cascade on delete |
| Index | `agent_id`, `started_at` |

## 13. Spatie Permission Tables

Spatie Laravel Permission powers roles and permissions.

### roles

Purpose:

- Stores role names like `Super Admin`, `Manager`, `Cashier`, `Kitchen Staff`, and `Inventory Staff`.

Keys and constraints:

| Type | Column |
|---|---|
| Primary key | `id` |
| Unique | `name`, `guard_name` |

### permissions

Purpose:

- Stores permission names like `manage users`, `view orders`, `manage products`, and `print receipts`.

Keys and constraints:

| Type | Column |
|---|---|
| Primary key | `id` |
| Unique | `name`, `guard_name` |

### model_has_roles

Purpose:

- Assigns roles to models, mainly `App\Models\User`.

Important columns:

| Column | Purpose |
|---|---|
| `role_id` | Foreign key to `roles.id` |
| `model_type` | Usually `App\Models\User` |
| `model_id` | User ID |

Keys and constraints:

| Type | Column |
|---|---|
| Composite primary key | `role_id`, `model_id`, `model_type` |
| Foreign key | `role_id` references `roles.id`, cascade on delete |

### model_has_permissions

Purpose:

- Gives direct permissions to a user or other model.

Important columns:

| Column | Purpose |
|---|---|
| `permission_id` | Foreign key to `permissions.id` |
| `model_type` | Usually `App\Models\User` |
| `model_id` | User ID |

Keys and constraints:

| Type | Column |
|---|---|
| Composite primary key | `permission_id`, `model_id`, `model_type` |
| Foreign key | `permission_id` references `permissions.id`, cascade on delete |

### role_has_permissions

Purpose:

- Connects roles to permissions.

Important columns:

| Column | Purpose |
|---|---|
| `permission_id` | Permission ID |
| `role_id` | Role ID |

Keys and constraints:

| Type | Column |
|---|---|
| Composite primary key | `permission_id`, `role_id` |
| Foreign key | `permission_id` references `permissions.id`, cascade on delete |
| Foreign key | `role_id` references `roles.id`, cascade on delete |

## 14. Laravel System Tables

These tables support the framework and are not restaurant business data.

### sessions

Purpose:

- Stores browser session data when database sessions are enabled.

Keys and constraints:

| Type | Column |
|---|---|
| Primary key | `id` |
| Index | `user_id` |
| Index | `last_activity` |

### password_reset_tokens

Purpose:

- Stores password reset tokens.

Keys and constraints:

| Type | Column |
|---|---|
| Primary key | `email` |

### cache and cache_locks

Purpose:

- Store cache values and cache locks.

Keys and constraints:

| Table | Primary key |
|---|---|
| `cache` | `key` |
| `cache_locks` | `key` |

### jobs, job_batches, failed_jobs

Purpose:

- Supports Laravel queued jobs.
- `failed_jobs` stores failed queue attempts.

Keys and constraints:

| Table | Key |
|---|---|
| `jobs` | Primary key `id`, index `queue` |
| `job_batches` | Primary key `id` |
| `failed_jobs` | Primary key `id`, unique `uuid` |

## 15. Database Flow by Feature

### Feature: Customer opens menu

Tables read:

- `categories`
- `products`

Code:

```php
PageController@index
```

Result:

- Products and categories are sent to `resources/views/customer/index.blade.php`.

### Feature: Customer submits order

Tables read:

- `products`
- `categories`
- `daily_sequences`

Tables written:

- `orders`
- `order_items`
- `products`
- `stock_movements`
- `daily_sequences`

Code:

```php
OrderController@store
```

Result:

- Order is created.
- Stock is deducted.
- Queue number is assigned.
- Tracking code is generated.

### Feature: Kitchen marks order as preparing or ready

Tables read:

- `orders`
- `order_items`

Tables written:

- `orders`
- `activity_logs`

Code:

```php
KitchenController@index
AdminController@updateOrderStatus
```

Result:

- Order status changes from `Pending` to `Preparing`, then `Ready`.

### Feature: Cashier verifies payment and serves order

Tables read:

- `orders`
- `order_items`

Tables written:

- `orders`
- `activity_logs`

Code:

```php
CashierController@verifyPayment
AdminController@updateOrderStatus
ReceiptController@show
```

Result:

- Payment is marked paid.
- Order can be marked served.
- Receipt can display snapshot item data.

### Feature: Cancel order

Tables read:

- `orders`
- `order_items`
- `products`

Tables written:

- `orders`
- `products`
- `stock_movements`
- `activity_logs`

Code:

```php
Order::restoreStockItems()
AdminController@updateOrderStatus
```

Result:

- Stock is restored once.
- Cancellation is recorded.

### Feature: Admin dashboard

Tables read:

- `orders`
- `order_items`
- `products`

Code:

```php
AdminController@dashboardStats
AdminController@dashboardAnalytics
AdminController@dashboardTopProducts
AdminController@dashboardLiveQueue
```

Result:

- Revenue, order counts, status charts, top products, handle time, and active queue are shown.

### Feature: User management

Tables read:

- `users`
- `roles`
- `permissions`
- `model_has_roles`
- `model_has_permissions`

Tables written:

- `users`
- `model_has_roles`
- `model_has_permissions`
- `activity_logs`

Code:

```php
UserManagementController
```

Result:

- Admin can create, update, deactivate, and assign roles/permissions.

### Feature: Role and permission management

Tables read:

- `roles`
- `permissions`
- `role_has_permissions`
- `model_has_roles`

Tables written:

- `roles`
- `permissions`
- `role_has_permissions`
- `activity_logs`

Code:

```php
RoleManagementController
PermissionManagementController
```

Result:

- Admin controls what each staff role can access.

### Feature: Product and category management

Tables read:

- `products`
- `categories`

Tables written:

- `products`
- `categories`
- `stock_movements`
- `activity_logs`

Code:

```php
ProductController@store
ProductController@update
ProductController@restock
ProductController@destroy
ProductController@storeCategory
ProductController@updateCategory
ProductController@destroyCategory
```

Result:

- Menu items and categories are maintained.
- Inventory changes are tracked.

## 16. Why Snapshot Fields Matter

Without snapshot fields, old orders would depend completely on the current `products` table.

Example problem:

1. Customer buys `Classic Streak Burger` for 79.
2. Admin later renames product to `Premium Streak Burger` and changes price to 129.
3. If order history only reads from `products`, the old order may appear to have the new name and new price.

HIGH STREAK avoids this by saving:

```text
order_items.product_name
order_items.product_price
order_items.product_image
order_items.category_name
```

Receipts, order history, tracking, and dashboard top products can use historical data safely.

## 17. Why Stock Movements Matter

The `products.stock_quantity` column shows the current stock, but it does not explain how the number changed.

The `stock_movements` table answers:

- What product changed?
- Was stock added, subtracted, restored, or adjusted?
- How many items changed?
- What was the previous stock?
- What is the new stock?
- Who performed the action?
- Was it caused by an order or manual inventory action?

This makes inventory defensible during a project presentation because every movement has an audit trail.

## 18. Why Daily Sequences Matter

A weak queue system might use:

```php
Order::whereDate('created_at', today())->count() + 1;
```

That can duplicate queue numbers if two customers order at the same time.

HIGH STREAK uses:

- `daily_sequences.sequence_date`
- `daily_sequences.last_number`
- database transaction
- row locking
- unique constraint on `orders.order_date` + `orders.queue_number`

This makes queue generation safer.

## 19. Important Presentation Points

Use these points when explaining the database:

- `orders` stores the main transaction.
- `order_items` stores item lines and product snapshots.
- `products` stores the current menu and inventory state.
- `categories` organizes the menu.
- `daily_sequences` safely generates daily queue numbers.
- `stock_movements` provides inventory audit history.
- `activity_logs` records admin/staff actions.
- `users`, `roles`, and `permissions` control staff access.
- `sessions` supports login sessions.
- Reports read mostly from `orders` and `order_items`.
- Revenue only comes from served orders.
- Cancelled orders restore stock only once.
- Soft deletes protect product/category history.

## 20. Short Demo Explanation Script

Use this if you need to explain quickly:

> HIGH STREAK uses Laravel models and migrations to structure the restaurant ordering database. Customers see products and categories from the `products` and `categories` tables. When they place an order, the system starts a database transaction, locks the product rows, checks stock, gets the next queue number from `daily_sequences`, creates an `orders` record, creates `order_items` records with product snapshots, deducts stock, and writes a `stock_movements` audit record. Staff users log in through one portal, but access is controlled by Spatie roles and permissions stored in the permission tables. Admin dashboard reports are calculated from `orders` and `order_items`, while activity logs record important staff actions for accountability.

## 21. Code Reference Map

| Feature | Main file |
|---|---|
| Customer menu data | `app/Http/Controllers/PageController.php` |
| Customer order creation | `app/Http/Controllers/OrderController.php` |
| Staff portal login | `app/Http/Controllers/AdminController.php` |
| Dashboard reports | `app/Http/Controllers/AdminController.php` |
| Order status workflow | `app/Http/Controllers/AdminController.php`, `app/Models/Order.php` |
| Product/category management | `app/Http/Controllers/ProductController.php` |
| Stock movement history | `app/Http/Controllers/StockMovementController.php`, `app/Models/StockMovement.php` |
| User management | `app/Http/Controllers/UserManagementController.php` |
| Role management | `app/Http/Controllers/RoleManagementController.php` |
| Permission management | `app/Http/Controllers/PermissionManagementController.php` |
| Activity logs | `app/Services/ActivityLogger.php`, `app/Http/Controllers/ActivityLogController.php` |
| Public tracking | `app/Http/Controllers/TrackingController.php` |
| Receipt | `app/Http/Controllers/ReceiptController.php` |
| Database schema | `database/migrations` |

