<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PageController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AgentEffectivenessController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PermissionManagementController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\RoleManagementController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\UserManagementController;

// ─── Customer ────────────────────────────────────────────────────────────────
Route::get('/', [PageController::class, 'index'])->name('home');
Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
Route::get('/track-order/{code}', [TrackingController::class, 'show'])->name('orders.track');

// ─── Admin Auth (no middleware) ───────────────────────────────────────────────
Route::get('/admin', [AdminController::class, 'login'])->name('admin.login');
Route::post('/admin/login', [AdminController::class, 'authenticate'])->name('admin.authenticate');

// ─── Admin Panel (protected) ──────────────────────────────────────────────────
Route::middleware('admin.auth')->group(function () {

    Route::post('/admin/logout', [AdminController::class, 'logout'])->name('admin.logout');
    Route::get('/admin/dashboard', [AdminController::class, 'dashboard'])->middleware('permission:view dashboard')->name('admin.dashboard');
    Route::get('/admin/dashboard/range', [AdminController::class, 'dashboardRange'])->middleware('permission:view dashboard')->name('admin.dashboard.range');
    Route::get('/manager/dashboard', [AdminController::class, 'dashboard'])->middleware('permission:view dashboard')->name('manager.dashboard');
    Route::get('/cashier/dashboard', [CashierController::class, 'index'])->middleware('permission:serve orders')->name('cashier.dashboard');
    Route::get('/kitchen/dashboard', [KitchenController::class, 'index'])->middleware('permission:update order status')->name('kitchen.dashboard');
    Route::get('/inventory/dashboard', [AdminController::class, 'products'])->middleware('permission:view products')->name('inventory.dashboard');
    Route::get('/admin/agent-effectiveness', [AgentEffectivenessController::class, 'index'])->middleware('permission:view reports')->name('admin.agent-effectiveness');
    Route::prefix('/admin/agent-effectiveness')->name('admin.agent-effectiveness.')->middleware('permission:view reports')->group(function () {
        Route::get('/overview', [AgentEffectivenessController::class, 'overview'])->name('overview');
        Route::get('/leaderboard', [AgentEffectivenessController::class, 'leaderboard'])->name('leaderboard');
        Route::get('/performance-chart', [AgentEffectivenessController::class, 'performanceChart'])->name('performance-chart');
        Route::get('/handle-time-distribution', [AgentEffectivenessController::class, 'handleTimeDistribution'])->name('handle-time-distribution');
        Route::get('/activity-timeline', [AgentEffectivenessController::class, 'activityTimeline'])->name('activity-timeline');
    });

    // Orders
    Route::get('/admin/orders', [AdminController::class, 'orders'])->middleware('permission:view orders')->name('admin.orders');
    Route::get('/admin/all-orders', [AdminController::class, 'allOrders'])->middleware('permission:view order history')->name('admin.all-orders');
    Route::patch('/admin/orders/{order}/status', [AdminController::class, 'updateOrderStatus'])->middleware('permission:update order status|serve orders|cancel orders')->name('admin.orders.status');
    Route::get('/admin/orders/{order}/receipt', [ReceiptController::class, 'show'])->middleware('permission:print receipts')->name('admin.orders.receipt');
    Route::patch('/admin/orders/{order}/payment', [CashierController::class, 'verifyPayment'])->middleware('permission:serve orders')->name('admin.orders.payment');

    Route::get('/admin/kitchen', [KitchenController::class, 'index'])->middleware('permission:update order status')->name('admin.kitchen');
    Route::get('/admin/cashier', [CashierController::class, 'index'])->middleware('permission:serve orders')->name('admin.cashier');

    // Products
    Route::get('/admin/products', [AdminController::class, 'products'])->middleware('permission:view products')->name('admin.products');
    Route::post('/admin/products', [ProductController::class, 'store'])->middleware('permission:create products|manage products')->name('admin.products.store');
    Route::put('/admin/products/{product}', [ProductController::class, 'update'])->middleware('permission:edit products|manage products')->name('admin.products.update');
    Route::patch('/admin/products/{product}/restock', [ProductController::class, 'restock'])->middleware('permission:manage stock')->name('admin.products.restock');
    Route::delete('/admin/products/{product}', [ProductController::class, 'destroy'])->middleware('permission:delete products|manage products')->name('admin.products.destroy');

    // Categories
    Route::get('/admin/categories', [AdminController::class, 'categories'])->middleware('permission:manage categories')->name('admin.categories');
    Route::post('/admin/categories', [ProductController::class, 'storeCategory'])->middleware('permission:manage categories')->name('admin.categories.store');
    Route::put('/admin/categories/{category}', [ProductController::class, 'updateCategory'])->middleware('permission:manage categories')->name('admin.categories.update');
    Route::delete('/admin/categories/{category}', [ProductController::class, 'destroyCategory'])->middleware('permission:manage categories')->name('admin.categories.destroy');

    // Users
    Route::get('/admin/users', [UserManagementController::class, 'index'])->middleware('permission:manage users')->name('admin.users.index');
    Route::post('/admin/users', [UserManagementController::class, 'store'])->middleware('permission:create users')->name('admin.users.store');
    Route::put('/admin/users/{user}', [UserManagementController::class, 'update'])->middleware('permission:edit users')->name('admin.users.update');
    Route::patch('/admin/users/{user}/status', [UserManagementController::class, 'updateStatus'])->middleware('permission:edit users|delete users')->name('admin.users.status');
    Route::delete('/admin/users/{user}', [UserManagementController::class, 'destroy'])->middleware('permission:delete users')->name('admin.users.destroy');

    // Roles and permissions
    Route::get('/admin/roles', [RoleManagementController::class, 'index'])->middleware('permission:manage roles')->name('admin.roles.index');
    Route::post('/admin/roles', [RoleManagementController::class, 'store'])->middleware('permission:manage roles')->name('admin.roles.store');
    Route::put('/admin/roles/{role}', [RoleManagementController::class, 'update'])->middleware('permission:manage roles')->name('admin.roles.update');
    Route::delete('/admin/roles/{role}', [RoleManagementController::class, 'destroy'])->middleware('permission:manage roles')->name('admin.roles.destroy');

    Route::get('/admin/permissions', [PermissionManagementController::class, 'index'])->middleware('permission:manage permissions')->name('admin.permissions.index');
    Route::post('/admin/permissions', [PermissionManagementController::class, 'store'])->middleware('permission:manage permissions')->name('admin.permissions.store');
    Route::put('/admin/permissions/{permission}', [PermissionManagementController::class, 'update'])->middleware('permission:manage permissions')->name('admin.permissions.update');
    Route::delete('/admin/permissions/{permission}', [PermissionManagementController::class, 'destroy'])->middleware('permission:manage permissions')->name('admin.permissions.destroy');

    Route::get('/admin/stock-movements', [StockMovementController::class, 'index'])->middleware('permission:view stock movements')->name('admin.stock-movements.index');
    Route::get('/admin/activity-logs', [ActivityLogController::class, 'index'])->middleware('permission:view activity logs')->name('admin.activity-logs.index');
});
