<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PasswordManagementController as AdminPasswordManagementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\Courier\DashboardController as CourierDashboardController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Merchant\DashboardController as MerchantDashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\RestaurantController;
use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

// Public Homepage, Blog & Catalog
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/home', [HomeController::class, 'index']);
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/restaurants/{slug}', [RestaurantController::class, 'show'])->name('restaurants.show');

// Live API Endpoints for Homepage
Route::get('/api/restaurants', [HomeController::class, 'restaurants'])->name('api.restaurants');
Route::post('/api/location', [HomeController::class, 'updateLocation'])->name('api.location');

// Payment Gateway Webhook (HMAC Signature Verified)
Route::post('/api/payments/webhook', [OrderController::class, 'webhook'])
    ->middleware('throttle:60,1')
    ->name('api.payments.webhook');

// Authentication
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::get('/daftar-mitra', [AuthController::class, 'showPartnerRegister'])->name('partner.register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.post');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Shared Order Detail, Real-Time SSE Stream, JSON Status, In-App Chat & Account Settings
Route::middleware('auth')->group(function (): void {
    Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings/password', [SettingController::class, 'updatePassword'])->name('settings.password.update');
    Route::put('/settings/payment', [SettingController::class, 'updatePaymentMethod'])->name('settings.payment.update');
    Route::put('/settings/withdrawal', [SettingController::class, 'updateWithdrawal'])->name('settings.withdrawal.update');
    Route::delete('/settings/account', [SettingController::class, 'destroyAccount'])->name('settings.account.destroy');

    Route::get('/orders/{order}', [OrderController::class, 'show'])->whereNumber('order')->name('orders.show');
    Route::get('/orders/{order}/status', [OrderController::class, 'statusJson'])->whereNumber('order')->name('orders.status');
    Route::get('/orders/{order}/stream', [OrderController::class, 'stream'])->whereNumber('order')->name('orders.stream');
    Route::post('/orders/{order}/messages', [OrderController::class, 'sendMessage'])
        ->whereNumber('order')
        ->middleware('throttle:30,1')
        ->name('orders.messages.store');
});

// Customer-Only Dashboard, Cart API, Checkout, Wallet, Rating & Dispute Actions (RBAC: customer)
Route::middleware(['auth', 'role:customer'])->group(function (): void {
    Route::get('/api/cart', [CartController::class, 'show'])->name('api.cart.show');
    Route::post('/api/cart/add', [CartController::class, 'add'])->name('api.cart.add');
    Route::post('/api/cart/voucher', [CartController::class, 'applyVoucher'])->name('api.cart.voucher');
    Route::patch('/api/cart/{menuId}', [CartController::class, 'update'])->name('api.cart.update');
    Route::delete('/api/cart', [CartController::class, 'clear'])->name('api.cart.clear');

    Route::get('/customer/dashboard', [CustomerDashboardController::class, 'index'])->name('customer.dashboard');
    Route::get('/checkout', [OrderController::class, 'checkout'])->name('checkout');
    Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:10,1')->name('orders.store');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::post('/wallet/topup', [OrderController::class, 'topUpWallet'])->name('wallet.topup');
    Route::get('/orders/{order}/pay', [OrderController::class, 'showPayment'])->whereNumber('order')->name('orders.pay');
    Route::post('/orders/{order}/pay/simulate', [OrderController::class, 'simulatePay'])->whereNumber('order')->name('orders.pay.simulate');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->whereNumber('order')->name('orders.cancel');
    Route::post('/orders/{order}/review', [OrderController::class, 'submitReview'])->whereNumber('order')->name('orders.review');
    Route::post('/orders/{order}/dispute', [OrderController::class, 'reportDispute'])->whereNumber('order')->name('orders.dispute');
});

// Merchant Dashboard, Orders Queue & Menu Management (RBAC: merchant)
Route::middleware(['auth', 'role:merchant'])->prefix('merchant')->name('merchant.')->group(function (): void {
    Route::get('/dashboard', [MerchantDashboardController::class, 'index'])->name('dashboard');
    Route::get('/orders', [MerchantDashboardController::class, 'orders'])->name('orders');
    Route::get('/menus', [MerchantDashboardController::class, 'menus'])->name('menus');
    Route::get('/live', [MerchantDashboardController::class, 'liveJson'])->name('live');
    Route::get('/stream', [MerchantDashboardController::class, 'stream'])->name('stream');
    Route::post('/toggle-open', [MerchantDashboardController::class, 'toggleOpen'])->name('toggle-open');
    Route::put('/profile', [MerchantDashboardController::class, 'updateProfile'])->name('profile.update');
    Route::post('/menus', [MerchantDashboardController::class, 'storeMenu'])->name('menus.store');
    Route::put('/menus/{menu}', [MerchantDashboardController::class, 'updateMenu'])->name('menus.update');
    Route::post('/menus/{menu}/toggle-stock', [MerchantDashboardController::class, 'toggleMenuStock'])->name('menus.toggle-stock');
    Route::delete('/menus/{menu}', [MerchantDashboardController::class, 'destroyMenu'])->name('menus.destroy');
    Route::post('/orders/{order}/accept', [MerchantDashboardController::class, 'acceptOrder'])->name('orders.accept');
    Route::post('/orders/{order}/ready', [MerchantDashboardController::class, 'markOrderReady'])->name('orders.ready');
    Route::post('/orders/{order}/reject', [MerchantDashboardController::class, 'rejectOrder'])->name('orders.reject');
    Route::post('/withdraw', [MerchantDashboardController::class, 'withdraw'])->name('withdraw');
});

// Courier Dashboard, Order Queue, Dispatch Timer, GPS Stream & Earnings Wallet (RBAC: courier)
Route::middleware(['auth', 'role:courier'])->prefix('courier')->name('courier.')->group(function (): void {
    Route::get('/dashboard', [CourierDashboardController::class, 'index'])->name('dashboard');
    Route::get('/orders', [CourierDashboardController::class, 'orders'])->name('orders');
    Route::get('/live', [CourierDashboardController::class, 'liveJson'])->name('live');
    Route::get('/stream', [CourierDashboardController::class, 'stream'])->name('stream');
    Route::post('/toggle-online', [CourierDashboardController::class, 'toggleOnline'])->name('toggle-online');
    Route::post('/location', [CourierDashboardController::class, 'updateLocation'])->name('location');
    Route::post('/orders/{order}/claim', [CourierDashboardController::class, 'claimOrder'])->name('orders.claim');
    Route::post('/orders/{order}/reject', [CourierDashboardController::class, 'rejectOffer'])->name('orders.reject');
    Route::post('/orders/{order}/advance', [CourierDashboardController::class, 'advanceOrder'])->name('orders.advance');
    Route::post('/withdraw', [CourierDashboardController::class, 'withdraw'])->name('withdraw');
});

// Admin Backoffice, Live Monitor, Tariff/Commission Settings, Vouchers & Dispute Resolution (RBAC: admin)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/analytics', [AdminDashboardController::class, 'analyticsJson'])->name('analytics');
    Route::get('/orders', [AdminDashboardController::class, 'orders'])->name('orders');
    Route::get('/complaints', [AdminDashboardController::class, 'complaints'])->name('complaints');
    Route::get('/mitra', [AdminDashboardController::class, 'partners'])->name('partners');
    Route::get('/passwords', [AdminPasswordManagementController::class, 'index'])->name('passwords');
    Route::put('/passwords/{user}', [AdminPasswordManagementController::class, 'reset'])->name('passwords.reset');
    Route::delete('/users/{user}', [AdminPasswordManagementController::class, 'destroyUser'])->name('users.destroy');
    Route::get('/live', [AdminDashboardController::class, 'liveJson'])->name('live');
    Route::get('/stream', [AdminDashboardController::class, 'stream'])->name('stream');
    Route::post('/restaurants/{restaurant}/toggle-verify', [AdminDashboardController::class, 'toggleVerifyRestaurant'])->name('restaurants.toggle-verify');
    Route::post('/restaurants/{restaurant}/toggle-suspend', [AdminDashboardController::class, 'toggleSuspendRestaurant'])->name('restaurants.toggle-suspend');
    Route::post('/couriers/{user}/toggle-verify', [AdminDashboardController::class, 'toggleVerifyCourier'])->name('couriers.toggle-verify');
    Route::post('/couriers/{user}/toggle-suspend', [AdminDashboardController::class, 'toggleSuspendCourier'])->name('couriers.toggle-suspend');
    Route::post('/settings', [AdminDashboardController::class, 'updateSettings'])->name('settings.update');
    Route::post('/vouchers', [AdminDashboardController::class, 'storeVoucher'])->name('vouchers.store');
    Route::put('/vouchers/{voucher}', [AdminDashboardController::class, 'updateVoucher'])->name('vouchers.update');
    Route::post('/vouchers/{voucher}/toggle', [AdminDashboardController::class, 'toggleVoucher'])->name('vouchers.toggle');
    Route::delete('/vouchers/{voucher}', [AdminDashboardController::class, 'destroyVoucher'])->name('vouchers.destroy');
    Route::post('/disputes/{dispute}/resolve', [AdminDashboardController::class, 'resolveDispute'])->name('disputes.resolve');
    Route::post('/escrow/{order}/confirm', [AdminDashboardController::class, 'confirmEscrow'])->name('escrow.confirm');
    Route::post('/orders/{order}/cancel', [AdminDashboardController::class, 'cancelDispute'])->name('orders.cancel');
});
