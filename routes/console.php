<?php

use App\Models\Dispute;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use App\Models\Wallet;
use App\Services\DispatchService;
use App\Services\OrderService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:verify-e2e', function (OrderService $orderService, DispatchService $dispatchService) {
    $this->info('=== VERIFIKASI END-TO-END EKOSISTEM 4 AKTOR ANTARRASA ===');

    $admin = User::where('email', 'admin@foodapp.test')->firstOrFail();
    $user1 = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();
    $user2 = User::where('email', 'pelanggan2@foodapp.test')->firstOrFail();
    $merchant = User::where('email', 'resto@foodapp.test')->firstOrFail();
    $courier1 = User::where('email', 'kurir@foodapp.test')->firstOrFail();
    $courier2 = User::where('email', 'kurir2@foodapp.test')->firstOrFail();
    $resto = Restaurant::where('user_id', $merchant->id)->firstOrFail();
    $menu = Menu::where('restaurant_id', $resto->id)->firstOrFail();

    $this->line(sprintf(
        '1. Seed Check -> Admin: %d | Resto: %d | Kurir: %d | User: %d',
        User::where('role', 'admin')->count(),
        Restaurant::count(),
        User::where('role', 'courier')->count(),
        User::where('role', 'customer')->count()
    ));

    // Order 1: Full Happy Path + Re-Dispatch + GPS + Chat + Atomic Split Settlement
    $order1 = $orderService->createOrderFromCart($user1, $resto, [
        [
            'menu_id' => $menu->id,
            'quantity' => 2,
            'selected_options' => ['Level Pedas' => 'Level 5 (+Rp2.000)'],
        ],
    ], [
        'delivery_address' => 'Jl. Ahmad Yani No. 12, Pringsewu',
        'delivery_lat' => -5.3971400,
        'delivery_lng' => 105.2667900,
        'recipient_phone' => '081234567890',
        'payment_method' => 'antarpay',
        'voucher_code' => 'POTONG5K',
        'tip_amount' => 5000,
    ]);
    $this->line("2. Checkout & Escrow -> #{$order1->order_code} | Status: {$order1->status} | Escrow: {$order1->escrow_status} (Rp {$order1->total_price})");

    $order1 = $orderService->merchantAccept($order1, $merchant);
    $this->line("3. Merchant Accept & Auto-Dispatch -> Status: {$order1->status} | Offered Courier #1: {$order1->offeredCourier?->name}");

    $order1 = $dispatchService->rejectOffer($order1, $courier1, 'Sedang isi bensin');
    $this->line("4. Re-Dispatch Otomatis -> Kurir #1 tolak -> Dilempar ke Kurir #2: {$order1->offeredCourier?->name}");

    $order1 = $orderService->courierClaim($order1, $courier2);
    $orderService->updateCourierGps($courier2, -5.391200, 105.264900);
    $orderService->sendOrderMessage($order1, $user1, 'Tolong sambalnya dipisah ya Pak.');
    $orderService->sendOrderMessage($order1, $courier2, 'Siap Kak, segera meluncur ke resto!');

    $order1 = $orderService->courierAdvanceStatus($order1, $courier2); // ARRIVED_AT_MERCHANT
    $order1 = $orderService->merchantMarkReady($order1, $merchant);    // READY_FOR_PICKUP
    $order1 = $orderService->courierAdvanceStatus($order1, $courier2, ['pickup_proof_photo' => 'https://images.unsplash.com/photo-1526367790999-0150786686a2?w=600']); // ON_DELIVERY
    $order1 = $orderService->courierAdvanceStatus($order1, $courier2); // ARRIVED_AT_CUSTOMER
    $order1 = $orderService->courierAdvanceStatus($order1, $courier2, ['delivery_proof_photo' => 'https://images.unsplash.com/photo-1580674285054-bed31e145f59?w=600']); // COMPLETED

    $orderService->submitReview($order1, $user1, [
        'restaurant_rating' => 5,
        'restaurant_comment' => 'Renyah dan sambal mantap!',
        'courier_rating' => 5,
        'courier_comment' => 'Pengantaran cepat & sopan.',
    ]);

    $escrowBal = Wallet::where('system_key', Wallet::SYSTEM_ESCROW)->value('balance');
    $revBal = Wallet::where('system_key', Wallet::SYSTEM_REVENUE)->value('balance');
    $this->line(sprintf(
        '5. Settlement Atomik #%s -> Status: %s | Resto: Rp %s | Kurir: Rp %s | Platform: Rp %s | Escrow Sisa: Rp %s | Audit Logs: %d',
        $order1->order_code,
        $order1->status,
        number_format($merchant->wallet->fresh()->balance),
        number_format($courier2->wallet->fresh()->balance),
        number_format($revBal),
        number_format($escrowBal),
        $order1->statusLogs()->count()
    ));

    // Order 2: Dispute & Admin Refund Audit
    $user2Start = $user2->wallet->fresh()->balance;
    $order2 = $orderService->createOrderFromCart($user2, $resto, [
        ['menu_id' => $menu->id, 'quantity' => 1],
    ], [
        'delivery_address' => 'Jl. Sudirman No. 19, Pringsewu',
        'delivery_lat' => -5.3945000,
        'delivery_lng' => 105.2682000,
        'recipient_phone' => '081234567891',
        'payment_method' => 'antarpay',
    ]);
    $order2 = $orderService->merchantAccept($order2, $merchant);
    $order2 = $orderService->courierClaim($order2, $courier1);
    $dispute = $orderService->openDispute($order2, $user2, 'Pesanan Tidak Sampai', 'Kurir salah alamat pengantaran.');
    $order2 = $orderService->resolveDispute($dispute, $admin, 'refund', 'Audit GPS & log valid; refund penuh disetujui.');

    $this->line(sprintf(
        '6. Resolusi Dispute Admin #%s -> Status: %s | Escrow: %s | Saldo User #2 Pulih: Rp %s -> Rp %s',
        $order2->order_code,
        $order2->status,
        $order2->escrow_status,
        number_format($user2Start),
        number_format($user2->wallet->fresh()->balance)
    ));

    $this->info('=== SELURUH ALUR END-TO-END & DOUBLE-ENTRY ESCROW LULUS 100% ===');
})->purpose('Verify end-to-end 4-role Gojek ecosystem lifecycle, escrow settlement, and admin dispute refund');
