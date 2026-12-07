<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\Courier\DashboardController as CourierDashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Merchant\DashboardController as MerchantDashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\RestaurantController;
use Illuminate\Support\Facades\Route;

// Public Homepage & Catalog
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/home', [HomeController::class, 'index']);
Route::get('/restaurants/{slug}', [RestaurantController::class, 'show'])->name('restaurants.show');

// Live API Endpoints for Homepage & Cart
Route::get('/api/restaurants', [HomeController::class, 'restaurants'])->name('api.restaurants');
Route::post('/api/location', [HomeController::class, 'updateLocation'])->name('api.location');

Route::get('/api/cart', [CartController::class, 'show'])->name('api.cart.show');
Route::post('/api/cart/add', [CartController::class, 'add'])->name('api.cart.add');
Route::patch('/api/cart/{menuId}', [CartController::class, 'update'])->name('api.cart.update');
Route::delete('/api/cart', [CartController::class, 'clear'])->name('api.cart.clear');

// Payment Gateway Webhook (HMAC Signature Verified)
Route::post('/api/payments/webhook', [OrderController::class, 'webhook'])
    ->middleware('throttle:60,1')
    ->name('api.payments.webhook');

// Authentication
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.post');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Shared Order Detail & Live Polling (authorized per order participant/admin)
Route::middleware('auth')->group(function (): void {
    Route::get('/orders/{order}', [OrderController::class, 'show'])->whereNumber('order')->name('orders.show');
    Route::get('/orders/{order}/status', [OrderController::class, 'statusJson'])->whereNumber('order')->name('orders.status');
});

// Customer-Only Checkout & Order Actions (RBAC: customer)
Route::middleware(['auth', 'role:customer'])->group(function (): void {
    Route::get('/checkout', [OrderController::class, 'checkout'])->name('checkout');
    Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:10,1')->name('orders.store');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}/pay', [OrderController::class, 'showPayment'])->whereNumber('order')->name('orders.pay');
    Route::post('/orders/{order}/pay/simulate', [OrderController::class, 'simulatePay'])->whereNumber('order')->name('orders.pay.simulate');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->whereNumber('order')->name('orders.cancel');
});

// Merchant Dashboard (RBAC: merchant)
Route::middleware(['auth', 'role:merchant'])->prefix('merchant')->name('merchant.')->group(function (): void {
    Route::get('/dashboard', [MerchantDashboardController::class, 'index'])->name('dashboard');
    Route::post('/toggle-open', [MerchantDashboardController::class, 'toggleOpen'])->name('toggle-open');
    Route::put('/profile', [MerchantDashboardController::class, 'updateProfile'])->name('profile.update');
    Route::post('/menus', [MerchantDashboardController::class, 'storeMenu'])->name('menus.store');
    Route::put('/menus/{menu}', [MerchantDashboardController::class, 'updateMenu'])->name('menus.update');
    Route::post('/menus/{menu}/toggle-stock', [MerchantDashboardController::class, 'toggleMenuStock'])->name('menus.toggle-stock');
    Route::delete('/menus/{menu}', [MerchantDashboardController::class, 'destroyMenu'])->name('menus.destroy');
    Route::post('/orders/{order}/accept', [MerchantDashboardController::class, 'acceptOrder'])->name('orders.accept');
    Route::post('/orders/{order}/reject', [MerchantDashboardController::class, 'rejectOrder'])->name('orders.reject');
});

// Courier Dashboard (RBAC: courier)
Route::middleware(['auth', 'role:courier'])->prefix('courier')->name('courier.')->group(function (): void {
    Route::get('/dashboard', [CourierDashboardController::class, 'index'])->name('dashboard');
    Route::post('/toggle-online', [CourierDashboardController::class, 'toggleOnline'])->name('toggle-online');
    Route::post('/orders/{order}/claim', [CourierDashboardController::class, 'claimOrder'])->name('orders.claim');
    Route::post('/orders/{order}/advance', [CourierDashboardController::class, 'advanceOrder'])->name('orders.advance');
});

// Admin Dashboard (RBAC: admin)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::post('/restaurants/{restaurant}/toggle-verify', [AdminDashboardController::class, 'toggleVerifyRestaurant'])->name('restaurants.toggle-verify');
    Route::post('/couriers/{user}/toggle-verify', [AdminDashboardController::class, 'toggleVerifyCourier'])->name('couriers.toggle-verify');
    Route::post('/orders/{order}/cancel', [AdminDashboardController::class, 'cancelDispute'])->name('orders.cancel');
});
