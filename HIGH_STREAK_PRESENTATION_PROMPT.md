# HIGH STREAK Presentation Prompt and System Walkthrough

Use this document as the guide for presenting HIGH STREAK as a Laravel-based restaurant POS, customer ordering, staff portal, queue, and inventory management system.

## 1. Presentation Goal

Present HIGH STREAK as more than a basic food ordering website. Explain it as a practical restaurant POS workflow with:

- Customer self-ordering
- Dine In and Take Out support
- Menu categories and searchable product cards
- Cart, checkout, order review, and order confirmation
- Queue number generation
- Public order tracking
- Staff portal login
- Role-based access control using Spatie Laravel Permission
- Admin dashboards and operational reports
- Product/category/inventory management
- Stock deduction and restoration
- Order history integrity using order item snapshots
- Activity logs and secured admin actions

Key message:

> HIGH STREAK connects the customer ordering experience with a controlled staff portal, inventory-safe order creation, and permission-based restaurant operations.

## 2. Recommended Demo Flow

Follow this order during the presentation:

1. Open the customer landing page at `/`.
2. Show the customer-facing brand experience and explain that it is intentionally different from the staff/admin UI.
3. Click Start Order.
4. Choose Dine In or Take Out.
5. Show the menu page:
   - Category sidebar
   - Best sellers
   - Search
   - Product images
   - Stock-aware add-to-cart behavior
6. Add items to the cart.
7. Proceed to checkout.
8. Choose payment method.
9. Review order details.
10. Confirm the order.
11. Show the generated queue number and tracking link.
12. Open `/admin`.
13. Explain the staff portal cards:
   - Admin Portal
   - Manager Portal
   - Cashier Portal
   - Kitchen / Cook Portal
   - Inventory Portal
14. Login with an account that matches the selected portal.
15. Show that the dashboard and modules depend on the user's real role and permissions.
16. Demonstrate admin functions:
   - Dashboard
   - Active Queue
   - Order History
   - Products/Menu Inventory
   - Categories
   - Users
   - Roles
   - Permissions
   - Stock Movements
   - Activity Logs

## 3. Customer Ordering Flow

### Route Entry Point

The customer page starts at:

```text
GET /
```

Laravel route:

```php
Route::get('/', [PageController::class, 'index'])->name('home');
```

Controller:

```text
app/Http/Controllers/PageController.php
```

What happens:

- `PageController@index` retrieves available products from the database.
- It loads each product with its category using `Product::with('category')`.
- It filters products where `is_available = true`.
- It retrieves categories ordered by `sort_order`.
- It passes `$products` and `$categories` into `resources/views/customer/index.blade.php`.

The Blade view exposes the data to JavaScript:

```js
const DB_PRODUCTS = @json($products);
const DB_CATEGORIES = @json($categories);
```

The customer JavaScript then uses that data to render:

- Category sidebar
- Product cards
- Best seller section
- Cart items
- Checkout summary
- Review screen

### Customer UI Pages

The customer side is a single-page style Blade experience with multiple sections:

- `page-landing`
- `page-order-type`
- `page-menu`
- `page-checkout`
- `page-review`
- `page-success`

JavaScript changes visible pages using `goToPage(id)`.

Presenter explanation:

> The customer flow is simple for users, but data still comes from Laravel and the database. Products and categories are loaded server-side, then used by JavaScript to make the ordering interface interactive.

## 4. Order Creation Flow

Customer orders are submitted through:

```text
POST /orders
```

Laravel route:

```php
Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
```

Controller:

```text
app/Http/Controllers/OrderController.php
```

### Validation

Before saving, the system validates:

- `order_type` must be `Dine In` or `Take Out`
- `payment_method` must be `Cash` or `Cashless`
- `items` must be an array with at least one item
- Product IDs must exist
- Quantities must be integers greater than zero
- Payment reference is optional

### Database Transaction

Order creation uses a database transaction:

```php
DB::transaction(function () { ... });
```

This is important because order creation affects multiple tables:

- `daily_sequences`
- `orders`
- `order_items`
- `products`
- `stock_movements`

Presenter explanation:

> The transaction makes the order safe. If one part fails, the entire operation rolls back. This prevents partial orders and incorrect stock.

### Product Stock Locking

Products are loaded with:

```php
lockForUpdate()
```

This means product rows are locked while stock is checked and deducted.

Why it matters:

- Two customers cannot safely oversell the same item at the same time.
- Stock cannot go negative if requests happen close together.

### Queue Number Generation

Queue numbers are generated using `daily_sequences`.

Flow:

1. Find or create today's sequence row.
2. Lock that sequence row.
3. Increment `last_number`.
4. Use that number as the order queue number.

This avoids duplicate queue numbers and resets the sequence by date.

### Order Item Snapshots

When saving order items, the system copies product details into `order_items`:

- `product_name`
- `product_price`
- `product_image`
- `category_name`
- `subtotal`

Presenter explanation:

> This protects order history. Even if a product name, price, image, or category changes later, the old order still displays what the customer actually bought at that time.

### Stock Deduction

For each ordered product:

1. Store previous stock.
2. Deduct ordered quantity.
3. Save the new stock.
4. Create a `stock_movements` record with type `subtraction`.

This creates an audit trail for inventory changes.

## 5. Order Tracking

Each order gets a random tracking code during order creation.

Tracking route:

```text
GET /track-order/{code}
```

Laravel route:

```php
Route::get('/track-order/{code}', [TrackingController::class, 'show'])->name('orders.track');
```

Presenter explanation:

> Customers do not need admin access to see their own order status. They only receive a public tracking link tied to a unique tracking code.

## 6. Staff Portal Login Flow

Staff login starts at:

```text
GET /admin
```

Laravel route:

```php
Route::get('/admin', [AdminController::class, 'login'])->name('admin.login');
```

Controller:

```text
app/Http/Controllers/AdminController.php
```

The staff portal shows portal cards:

- Admin Portal
- Manager Portal
- Cashier Portal
- Kitchen / Cook Portal
- Inventory Portal

Important presentation point:

> Portal cards are a user experience feature. They guide staff to the correct workspace, but they do not replace authentication or authorization.

### Portal Selection

The selected portal is passed as a request value, for example:

```text
/admin?portal=manager
```

The selected portal changes the login context, but the system still checks:

- username
- password
- active user status
- assigned role
- assigned permissions

### Authentication

Login is submitted to:

```text
POST /admin/login
```

Laravel route:

```php
Route::post('/admin/login', [AdminController::class, 'authenticate'])->name('admin.authenticate');
```

The system uses:

```php
Auth::attempt($credentials)
```

After successful authentication:

1. The session is regenerated.
2. The user must be active.
3. The user must have an allowed staff role.
4. The user's role must match the selected portal.
5. Login is recorded through `ActivityLogger`.
6. The user is redirected to the matching portal dashboard.

If login fails, the system uses a generic message:

```text
Invalid username or password.
```

Presenter explanation:

> The login message is intentionally generic. It does not reveal whether the username exists, the password was correct, or the account belongs to another portal.

## 7. Portal Redirects

The portal selected at login redirects to the correct dashboard:

- Admin Portal -> `/admin/dashboard`
- Manager Portal -> `/manager/dashboard`
- Cashier Portal -> `/cashier/dashboard`
- Kitchen / Cook Portal -> `/kitchen/dashboard`
- Inventory Portal -> `/inventory/dashboard`

The system also has a default role-priority redirect for already-authenticated users:

1. Super Admin / Admin -> Admin dashboard
2. Manager -> Manager dashboard
3. Cashier -> Cashier dashboard
4. Kitchen Staff / Cook -> Kitchen dashboard
5. Inventory Staff -> Inventory dashboard

## 8. Role-Based Access Control

HIGH STREAK uses Spatie Laravel Permission.

The important files are:

- `database/seeders/PermissionTableSeeder.php`
- `app/Models/User.php`
- `app/Providers/AppServiceProvider.php`
- `routes/web.php`

The User model uses Spatie roles and permissions through the `HasRoles` trait.

### Roles

The system seeds these main roles:

- Super Admin
- Manager
- Cashier
- Kitchen Staff
- Inventory Staff
- legacy `admin` role for compatibility

### Super Admin Bypass

`AppServiceProvider` defines:

```php
Gate::before(function ($user, string $ability) {
    return $user->hasRole('Super Admin') ? true : null;
});
```

Presenter explanation:

> Super Admin can pass all permission checks. Other roles only access features granted by their permissions.

### Route Protection

Protected routes are inside:

```php
Route::middleware('admin.auth')->group(function () { ... });
```

Then each module has permission middleware. Examples:

```php
Route::get('/admin/dashboard', ...)->middleware('permission:view dashboard');
Route::get('/admin/users', ...)->middleware('permission:manage users');
Route::get('/admin/products', ...)->middleware('permission:view products');
Route::patch('/admin/orders/{order}/status', ...)->middleware('permission:update order status|serve orders|cancel orders');
```

Presenter explanation:

> The sidebar can hide buttons, but route middleware is the real security layer. Even if a user manually types a URL, permissions are checked before access is allowed.

## 9. Staff Modules

### Admin

Admin users can manage:

- Dashboard
- Users
- Roles
- Permissions
- Activity logs
- System-level settings and access

### Manager

Managers can monitor:

- Dashboard
- Active orders
- Order history
- Reports
- Revenue-related dashboard data
- Staff performance if permitted

### Cashier

Cashier users can:

- View ready orders
- Serve orders
- Print receipts
- Verify payments where applicable

### Kitchen / Cook

Kitchen staff can:

- View pending/preparing/ready orders
- Start preparing orders
- Mark orders as ready

### Inventory Staff

Inventory staff can:

- View products
- Manage menu items
- Manage categories
- Manage stock
- View stock movements

## 10. Admin Dashboard Data Retrieval

Dashboard route:

```text
GET /admin/dashboard
```

Range update route:

```text
GET /admin/dashboard/range
```

Controller:

```text
AdminController@dashboard
AdminController@dashboardRange
```

The dashboard retrieves data from:

- `orders`
- `order_items`
- `products`
- stock-related fields

Dashboard cards include:

- Revenue
- Total orders
- Served orders
- Cancelled orders
- Average order value
- Average handle time
- Low stock products

Charts and operational widgets include:

- Revenue and orders trend
- Order status breakdown
- Payment mix
- Service type mix
- Live queue
- Top selling products
- Handle time

### Top Selling Products

The `dashboardTopProducts()` method reads from:

- `order_items`
- `orders`
- `products`

It only counts served orders:

```php
where('orders.status', 'Served')
```

It groups sales by product name and calculates:

- units sold
- revenue
- sales share
- product image

Product images come from:

1. `order_items.product_image` snapshot
2. `products.image_url` fallback
3. default category image fallback

Presenter explanation:

> The dashboard uses real completed sales data. Cancelled orders are not counted as revenue, and top products can show historical snapshot images.

## 11. Product and Inventory Flow

Admin product routes:

```text
GET /admin/products
POST /admin/products
PUT /admin/products/{product}
PATCH /admin/products/{product}/restock
DELETE /admin/products/{product}
```

Category routes:

```text
GET /admin/categories
POST /admin/categories
PUT /admin/categories/{category}
DELETE /admin/categories/{category}
```

Inventory safety features:

- Product stock is stored in `stock_quantity`.
- Low stock uses `low_stock_threshold`.
- Availability uses `is_available`.
- Manual restock creates a stock movement.
- Customer orders create stock subtraction movements.
- Cancelled orders create stock restoration movements.
- Products and categories use soft deletes to protect history.

Presenter explanation:

> Inventory changes are not just numbers changing on screen. They are logged as stock movements, so the system can explain why stock increased or decreased.

## 12. Order Workflow

Order statuses:

- Pending
- Preparing
- Ready
- Served
- Cancelled

The active board focuses on active statuses:

- Pending
- Preparing
- Ready

Order history focuses on terminal statuses:

- Served
- Cancelled

Presenter explanation:

> Active operations and historical records are separated. Staff can work on current tickets without mixing them with completed or cancelled orders.

## 13. Cancellation and Stock Restoration

When an order is cancelled:

1. The order items are loaded.
2. Each product is locked.
3. Stock is restored.
4. A `stock_movements` record is created with type `restoration`.
5. `stock_restored_at` is set on the order.

The system prevents double restoration:

```php
if ($this->stock_restored_at !== null) {
    return false;
}
```

Presenter explanation:

> Cancelling the same order twice will not restore stock twice. This protects inventory integrity.

## 14. Order History Integrity

HIGH STREAK stores order item snapshots:

- product name
- product price
- product image
- category name
- subtotal

Why it matters:

- Product names may change.
- Prices may change.
- Products may be deleted or soft deleted.
- Categories may change.

But old orders should still show the original order details.

Presenter explanation:

> Order history is defensible because it does not depend only on the current product table. It stores what was true at the time of the transaction.

## 15. Security Points to Emphasize

Mention these during the defense:

- Admin routes require authentication through `admin.auth`.
- Sensitive routes require specific permissions.
- Logout uses POST with CSRF protection.
- Login errors are generic.
- Inactive users cannot access the staff portal.
- Super Admin bypass is centralized through Laravel Gates.
- Route protection does not rely only on hidden sidebar links.
- Order creation uses validation.
- Stock operations use transactions and row locks.
- Order history uses snapshot fields.

## 16. Suggested Presentation Script

Use this script as your speaking flow:

> HIGH STREAK is a Laravel restaurant POS and ordering system. The customer side lets guests browse the menu, choose Dine In or Take Out, add products to a cart, review payment details, and confirm the order. Once confirmed, the system creates a queue number and tracking code.

> Behind the scenes, the menu is retrieved from the database through PageController. Products are loaded with their categories, filtered by availability, and passed to the Blade view. JavaScript uses that data to render the interactive menu and cart.

> When the customer confirms an order, the request goes to OrderController. The controller validates the order, starts a database transaction, locks the product rows, checks stock, generates a daily queue number, creates the order, saves order item snapshots, deducts stock, and records stock movements.

> The staff side starts at the Staff Portal. Portal cards guide staff to Admin, Manager, Cashier, Kitchen, or Inventory workspaces. These cards are only for user experience. Real access is still controlled by username, password, role, and permission checks.

> HIGH STREAK uses Spatie Laravel Permission. Roles are permission groups, and permissions protect the actual routes. For example, user management requires manage users, product management requires product permissions, kitchen actions require update order status, and cashier actions require serve orders or print receipts.

> The dashboard retrieves operational data from orders and order items. Revenue only counts served orders. Top selling products are calculated from served order items, and product images come from order item snapshots or product image fallbacks.

> The system is built to be realistic for restaurant operations. It protects stock, prevents duplicate queue numbers, separates active orders from history, preserves order records even when products change, and limits staff access based on real roles and permissions.

## 17. Live Demo Checklist

Before presenting, prepare:

- At least one Super Admin account.
- At least one Manager account.
- At least one Cashier account.
- At least one Kitchen Staff or Cook account.
- At least one Inventory Staff account.
- Several realistic products with images.
- A few products marked as best sellers.
- Enough stock for a sample order.
- At least one completed/served order for dashboard reports.
- At least one low-stock product for inventory discussion.

Demo sequence:

1. Customer places an order.
2. Show queue number.
3. Open staff portal.
4. Login as Kitchen Staff and show order preparation.
5. Login as Cashier and mark ready/served flow if available.
6. Login as Admin or Manager and show dashboard.
7. Show product stock decreased.
8. Show order history.
9. Show stock movements.
10. Show user/role/permission management.

## 18. If Asked Technical Questions

### "How does the system get products?"

Answer:

> PageController queries the products table with the category relationship, filters available products, maps them into arrays, and passes them to the customer Blade view. The Blade view exposes the data as JSON for JavaScript rendering.

### "How does the system prevent duplicate queue numbers?"

Answer:

> It uses a daily_sequences table. During order creation, the current day sequence row is locked, incremented, and used as the queue number inside the same transaction.

### "How does the system prevent negative stock?"

Answer:

> Product rows are locked during order creation. The requested quantity is checked against stock before deduction. If any product is insufficient or unavailable, the transaction returns an error and no order is saved.

### "Why use order item snapshots?"

Answer:

> Snapshots preserve historical accuracy. If a product is edited or deleted later, old orders still show the original product name, price, image, category, and subtotal.

### "How does the portal protect access?"

Answer:

> The portal card only selects the login context. After login, Laravel Auth checks the credentials, Spatie checks the user's role and permissions, and route middleware protects each module.

### "What is the difference between roles and permissions?"

Answer:

> Roles are groups such as Manager or Cashier. Permissions are the actual access rules, such as view orders, manage users, or update order status. Routes check permissions, not just role names.

## 19. Closing Statement

End the presentation with:

> HIGH STREAK demonstrates a complete restaurant workflow: customer self-ordering, controlled staff access, queue management, product and category management, stock integrity, order history integrity, and operational reporting. It is designed to be understandable for customers, useful for staff, and defensible as a capstone system because the UI features are backed by real database operations, validation, authorization, and audit records.
