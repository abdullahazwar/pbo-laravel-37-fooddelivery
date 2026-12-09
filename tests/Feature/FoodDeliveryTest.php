<?php

namespace Tests\Feature;

use App\Exceptions\PaymentException;
use App\Models\Dispute;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Restaurant;
use App\Models\User;
use App\Models\Wallet;
use App\Services\DispatchService;
use App\Services\OrderService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FoodDeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeder_creates_exact_dummy_actors_wallets_and_vouchers(): void
    {
        $this->assertSame(1, User::where('role', User::ROLE_ADMIN)->count());
        $this->assertSame(2, User::where('role', User::ROLE_MERCHANT)->count());
        $this->assertSame(2, Restaurant::count());
        $this->assertSame(3, User::where('role', User::ROLE_COURIER)->count());
        $this->assertSame(2, User::where('role', User::ROLE_CUSTOMER)->count());

        $customer = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();
        $this->assertSame(250000, $customer->wallet->balance);
    }

    public function test_homepage_and_live_restaurant_search_work(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Cicipin macam-macam resto paling top');

        $this->getJson('/api/restaurants?q=Geprek&open_only=1')
            ->assertOk()
            ->assertJsonPath('restaurants.0.name', 'Warung Geprek Mantap');

        $this->getJson('/api/restaurants?category=Minuman%20%26%20Kopi')
            ->assertOk()
            ->assertJsonPath('restaurants.0.name', 'Kedai Kopi Senja');
    }

    public function test_rbac_protects_role_dashboards_suspended_accounts_and_checkout(): void
    {
        $customer = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();
        $merchant = User::where('email', 'resto@foodapp.test')->firstOrFail();
        $courier = User::where('email', 'kurir@foodapp.test')->firstOrFail();
        $admin = User::where('email', 'admin@foodapp.test')->firstOrFail();

        $this->actingAs($customer)->get('/merchant/dashboard')->assertForbidden();
        $this->actingAs($customer)->get('/courier/dashboard')->assertForbidden();
        $this->actingAs($customer)->get('/admin/dashboard')->assertForbidden();

        $this->actingAs($merchant)->get('/merchant/dashboard')->assertOk();
        $this->actingAs($courier)->get('/courier/dashboard')->assertOk();
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();

        foreach ([$merchant, $courier, $admin] as $nonCustomer) {
            $this->actingAs($nonCustomer)->get('/checkout')->assertForbidden();
            $this->actingAs($nonCustomer)->post('/orders', [
                'delivery_address' => 'Jl. Ahmad Yani No. 12',
                'recipient_phone' => '081234567890',
                'payment_method' => 'cod',
            ])->assertForbidden();
        }

        // Admin suspends courier -> courier is immediately blocked by RoleMiddleware
        $this->actingAs($admin)
            ->post("/admin/couriers/{$courier->id}/toggle-suspend")
            ->assertRedirect();
        $this->assertTrue($courier->fresh()->is_suspended);

        $this->actingAs($courier->fresh())
            ->getJson('/courier/live')
            ->assertForbidden();
    }

    public function test_end_to_end_gojek_flow_escrow_settlement_gps_chat_rating_and_audit_logs(): void
    {
        $customer = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();
        $merchant = User::where('email', 'resto@foodapp.test')->firstOrFail();
        $nearestCourier = User::where('email', 'kurir@foodapp.test')->firstOrFail();
        $restaurant = Restaurant::where('user_id', $merchant->id)->firstOrFail();
        $menu = Menu::where('restaurant_id', $restaurant->id)
            ->where('name', 'Paket Ayam Geprek Original')
            ->firstOrFail();

        $initialStock = $menu->stock;
        $initialCustomerBalance = $customer->wallet->balance; // 250.000

        // 1. Add 2x menu with paid variant (+Rp2.000) & apply promo voucher POTONG5K
        $this->actingAs($customer)
            ->postJson('/api/cart/add', [
                'menu_id' => $menu->id,
                'quantity' => 2,
                'selected_options' => ['Level Pedas' => 'Level 5 (+Rp2.000)'],
            ])
            ->assertOk()
            ->assertJsonPath('subtotal', 48000); // 2 * (22.000 + 2.000)

        $this->actingAs($customer)
            ->postJson('/api/cart/voucher', ['voucher_code' => 'POTONG5K'])
            ->assertOk()
            ->assertJsonPath('discount_amount', 5000);

        // 2. Checkout using Saldo AntarPay + Tip Rp 5.000
        $this->actingAs($customer)
            ->post('/orders', [
                'delivery_address' => 'Jl. Ahmad Yani No. 12, Pringsewu',
                'delivery_lat' => -5.3971400,
                'delivery_lng' => 105.2667900,
                'recipient_phone' => '081234567890',
                'payment_method' => 'antarpay',
                'voucher_code' => 'POTONG5K',
                'tip_amount' => 5000,
            ])
            ->assertRedirect();

        $order = Order::where('customer_id', $customer->id)->latest('id')->firstOrFail();

        // Stock decremented atomically
        $this->assertSame($initialStock - 2, $menu->fresh()->stock);

        // Order progressed PENDING_PAYMENT -> PAID -> WAITING_MERCHANT and funds held in Escrow!
        $this->assertSame(Order::STATUS_WAITING_MERCHANT, $order->status);
        $this->assertSame(Order::ESCROW_HELD, $order->escrow_status);
        $this->assertSame($initialCustomerBalance - $order->total_price, $customer->wallet->fresh()->balance);

        $escrowWallet = Wallet::where('system_key', Wallet::SYSTEM_ESCROW)->firstOrFail();
        $this->assertSame($order->total_price, $escrowWallet->balance);

        // Chat locked before courier is assigned
        $this->actingAs($customer)
            ->postJson("/orders/{$order->id}/messages", ['message' => 'Halo?'])
            ->assertStatus(422);

        // 3. Merchant accepts -> PREPARING -> SEARCHING_DRIVER & auto-dispatches to nearest courier (Budi)
        $this->actingAs($merchant)
            ->post("/merchant/orders/{$order->id}/accept")
            ->assertRedirect();

        $order->refresh();
        $this->assertSame(Order::STATUS_SEARCHING_DRIVER, $order->status);
        $this->assertSame($nearestCourier->id, $order->offered_courier_id);

        // 4. Nearest courier claims -> DRIVER_ASSIGNED (idempotent on duplicate call)
        $this->actingAs($nearestCourier)
            ->post("/courier/orders/{$order->id}/claim")
            ->assertRedirect();
        $this->assertSame(Order::STATUS_DRIVER_ASSIGNED, $order->fresh()->status);

        // Idempotency check on duplicate claim by same courier
        $sameClaim = app(OrderService::class)->courierClaim($order->fresh(), $nearestCourier);
        $this->assertSame($nearestCourier->id, $sameClaim->courier_id);

        // 5. Real-time GPS streaming & In-App Chat between Customer and Courier
        $this->actingAs($nearestCourier)
            ->postJson('/courier/location', ['lat' => -5.391000, 'lng' => 105.265000])
            ->assertOk();

        $this->actingAs($customer)
            ->postJson("/orders/{$order->id}/messages", ['message' => 'Sambalnya jangan lupa ya Pak'])
            ->assertOk();

        $this->actingAs($nearestCourier)
            ->postJson("/orders/{$order->id}/messages", ['message' => 'Siap Kak, sedang menuju resto!'])
            ->assertOk();

        $statusPayload = $this->actingAs($customer)
            ->getJson("/orders/{$order->id}/status")
            ->assertOk()
            ->json();

        $this->assertTrue($statusPayload['chat_open']);
        $this->assertFalse($statusPayload['courier']['gps_stale']);
        $this->assertCount(2, $statusPayload['messages']);

        // SSE stream endpoint works cleanly
        $this->actingAs($customer)
            ->get("/orders/{$order->id}/stream")
            ->assertOk()
            ->assertHeader('Content-Type', 'text/event-stream; charset=UTF-8');

        // 6. Courier arrives at restaurant -> ARRIVED_AT_MERCHANT
        $this->actingAs($nearestCourier)
            ->post("/courier/orders/{$order->id}/advance")
            ->assertRedirect();
        $this->assertSame(Order::STATUS_ARRIVED_AT_MERCHANT, $order->fresh()->status);

        // Courier CANNOT skip READY_FOR_PICKUP before Merchant marks ready!
        $this->actingAs($nearestCourier)
            ->post("/courier/orders/{$order->id}/advance")
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(Order::STATUS_ARRIVED_AT_MERCHANT, $order->fresh()->status);

        // 7. Merchant marks food ready -> READY_FOR_PICKUP
        $this->actingAs($merchant)
            ->post("/merchant/orders/{$order->id}/ready")
            ->assertRedirect();
        $this->assertSame(Order::STATUS_READY_FOR_PICKUP, $order->fresh()->status);

        // 8. Courier picks up with photo proof -> ON_DELIVERY
        $this->actingAs($nearestCourier)
            ->post("/courier/orders/{$order->id}/advance", [
                'pickup_proof_photo' => 'https://images.unsplash.com/photo-1526367790999-0150786686a2?w=600',
            ])
            ->assertRedirect();
        $this->assertSame(Order::STATUS_ON_DELIVERY, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->pickup_proof_photo);

        // 9. Courier arrives at customer -> ARRIVED_AT_CUSTOMER
        $this->actingAs($nearestCourier)
            ->post("/courier/orders/{$order->id}/advance")
            ->assertRedirect();
        $this->assertSame(Order::STATUS_ARRIVED_AT_CUSTOMER, $order->fresh()->status);

        // 10. Courier completes delivery with handover proof -> COMPLETED + Atomic Split Settlement!
        $this->actingAs($nearestCourier)
            ->post("/courier/orders/{$order->id}/advance", [
                'delivery_proof_photo' => 'https://images.unsplash.com/photo-1580674285054-bed31e145f59?w=600',
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame(Order::STATUS_COMPLETED, $order->status);
        $this->assertSame(Order::ESCROW_SETTLED, $order->escrow_status);
        $this->assertNotNull($order->settled_at);

        // Verify Atomic Split Settlement Math:
        // Subtotal = 48.000, Merchant Comm (15%) = 7.200 => Resto Net = 40.800
        // Delivery Fee = 4.000 (1.0 km), Driver Comm (10%) = 400, Tip = 5.000 => Kurir Net = 8.600
        // Platform Gross = 7.200 + 400 + 2.000 (service) = 9.600, minus Promo Subsidy 5.000 => Platform Net = 4.600
        // Sum = 40.800 + 8.600 + 4.600 = 54.000 == Total Paid by Customer (48.000 + 4.000 + 2.000 + 5.000 - 5.000)!
        $expectedMerchantNet = $order->subtotal - $order->merchant_commission;
        $expectedCourierNet = $order->delivery_fee + $order->tip_amount - $order->driver_commission;
        $expectedPlatformNet = $order->merchant_commission + $order->driver_commission + $order->service_fee - $order->discount_amount;

        $this->assertSame(0, $escrowWallet->fresh()->balance);
        $this->assertSame($expectedMerchantNet, $merchant->wallet->fresh()->balance);
        $this->assertSame($expectedCourierNet, $nearestCourier->wallet->fresh()->balance);
        $this->assertSame($expectedPlatformNet, Wallet::where('system_key', Wallet::SYSTEM_REVENUE)->firstOrFail()->balance);

        // Chat automatically locks once COMPLETED
        $this->actingAs($customer)
            ->postJson("/orders/{$order->id}/messages", ['message' => 'Chat setelah selesai'])
            ->assertStatus(422);

        // 11. Separate Rating for Resto & Kurir
        $this->actingAs($customer)
            ->post("/orders/{$order->id}/review", [
                'restaurant_rating' => 5,
                'restaurant_comment' => 'Ayam geprek renyah mantap!',
                'courier_rating' => 5,
                'courier_comment' => 'Kurir sangat ramah dan cepat.',
            ])
            ->assertRedirect();
        $this->assertNotNull($order->fresh()->review);

        // 12. Merchant Withdrawal works & updates ledger
        $this->actingAs($merchant)
            ->post('/merchant/withdraw', [
                'amount' => 20000,
                'bank_name' => 'BCA',
                'account_number' => '1234567890',
                'account_holder' => 'Ibu Sari',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame($expectedMerchantNet - 20000, $merchant->wallet->fresh()->balance);

        // 13. Full 11-phase audit logs stored for Admin
        $loggedStatuses = $order->statusLogs()->pluck('new_status')->all();
        $this->assertSame([
            Order::STATUS_PENDING_PAYMENT,
            Order::STATUS_PAID,
            Order::STATUS_WAITING_MERCHANT,
            Order::STATUS_PREPARING,
            Order::STATUS_SEARCHING_DRIVER,
            Order::STATUS_DRIVER_ASSIGNED,
            Order::STATUS_ARRIVED_AT_MERCHANT,
            Order::STATUS_READY_FOR_PICKUP,
            Order::STATUS_ON_DELIVERY,
            Order::STATUS_ARRIVED_AT_CUSTOMER,
            Order::STATUS_COMPLETED,
        ], $loggedStatuses);
    }

    public function test_webhook_hmac_signature_verification_and_gateway_escrow_flow(): void
    {
        $customer = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();
        $restaurant = Restaurant::where('is_open', true)->firstOrFail();
        $menu = $restaurant->menus()->firstOrFail();

        $order = app(OrderService::class)->createOrderFromCart(
            $customer,
            $restaurant,
            [['menu_id' => $menu->id, 'quantity' => 1]],
            [
                'delivery_address' => 'Jl. Ahmad Yani No. 12',
                'recipient_phone' => '081234567890',
                'payment_method' => 'qris',
            ]
        );

        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $order->status);

        $sig = app(OrderService::class)->computeWebhookSignature(
            $order->order_code,
            'paid',
            $order->payment->amount,
            $order->payment->gateway_reference
        );

        // Payment page never leaks HMAC webhook signature
        $this->actingAs($customer)
            ->get("/orders/{$order->id}/pay")
            ->assertOk()
            ->assertDontSee($sig);

        // Invalid signature rejected 401
        $this->postJson('/api/payments/webhook', [
            'order_code' => $order->order_code,
            'status' => 'paid',
            'amount' => $order->payment->amount,
            'gateway_reference' => $order->payment->gateway_reference,
            'signature' => 'invalid-signature',
        ])->assertUnauthorized();

        // Valid signature transitions PENDING_PAYMENT -> PAID -> WAITING_MERCHANT and holds Escrow
        $this->postJson('/api/payments/webhook', [
            'order_code' => $order->order_code,
            'status' => 'paid',
            'amount' => $order->payment->amount,
            'gateway_reference' => $order->payment->gateway_reference,
            'signature' => $sig,
        ])->assertOk()
            ->assertJsonPath('status', Order::STATUS_WAITING_MERCHANT)
            ->assertJsonPath('escrow_status', Order::ESCROW_HELD);
    }

    public function test_merchant_timeout_auto_cancels_restores_stock_and_refunds_escrow(): void
    {
        $customer = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();
        $restaurant = Restaurant::where('is_open', true)->firstOrFail();
        $menu = $restaurant->menus()->firstOrFail();

        $startBalance = $customer->wallet->balance;
        $startStock = $menu->stock;

        $order = app(OrderService::class)->createOrderFromCart(
            $customer,
            $restaurant,
            [['menu_id' => $menu->id, 'quantity' => 3]],
            [
                'delivery_address' => 'Jl. Ahmad Yani No. 12',
                'recipient_phone' => '081234567890',
                'payment_method' => 'antarpay',
            ]
        );

        $this->assertSame(Order::STATUS_WAITING_MERCHANT, $order->status);
        $this->assertSame($startStock - 3, $menu->fresh()->stock);
        $this->assertSame($startBalance - $order->total_price, $customer->wallet->fresh()->balance);

        // Simulate time advancing past merchant_deadline_at (e.g. +5 minutes)
        Carbon::setTestNow(now()->addMinutes(5));
        $result = app(DispatchService::class)->processTimeouts(app(OrderService::class));
        Carbon::setTestNow();

        $this->assertSame(1, $result['merchant_timeouts']);
        $order->refresh();
        $this->assertSame(Order::STATUS_CANCELLED_BY_SYSTEM, $order->status);
        $this->assertSame(Order::ESCROW_REFUNDED, $order->escrow_status);
        $this->assertSame($startBalance, $customer->wallet->fresh()->balance);
        $this->assertSame($startStock, $menu->fresh()->stock);
    }

    public function test_driver_reject_and_timeout_automatically_redispatch_to_next_nearest_courier(): void
    {
        $customer = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();
        $merchant = User::where('email', 'resto@foodapp.test')->firstOrFail();
        $courier1 = User::where('email', 'kurir@foodapp.test')->firstOrFail();
        $courier2 = User::where('email', 'kurir2@foodapp.test')->firstOrFail();
        $courier3 = User::where('email', 'kurir3@foodapp.test')->firstOrFail();
        $courier3->update(['is_online' => true]);

        $restaurant = Restaurant::where('user_id', $merchant->id)->firstOrFail();
        $menu = $restaurant->menus()->firstOrFail();

        $orderService = app(OrderService::class);
        $dispatchService = app(DispatchService::class);

        $order = $orderService->createOrderFromCart(
            $customer,
            $restaurant,
            [['menu_id' => $menu->id, 'quantity' => 1]],
            [
                'delivery_address' => 'Jl. Ahmad Yani No. 12',
                'recipient_phone' => '081234567890',
                'payment_method' => 'antarpay',
            ]
        );

        // Merchant accepts -> offered to nearest courier1
        $order = $orderService->merchantAccept($order, $merchant);
        $this->assertSame($courier1->id, $order->offered_courier_id);

        // Courier 2 trying to snatch while Courier 1 holds active exclusive offer is blocked!
        $this->actingAs($courier2)
            ->post("/courier/orders/{$order->id}/claim")
            ->assertRedirect()
            ->assertSessionHas('error');

        // Courier 1 rejects -> immediately re-dispatches to Courier 2!
        $this->actingAs($courier1)
            ->post("/courier/orders/{$order->id}/reject", ['reason' => 'Ban kempes'])
            ->assertRedirect();
        $this->assertSame($courier2->id, $order->fresh()->offered_courier_id);

        // Courier 2 does not respond (timeout) -> automatically re-dispatches to Courier 3!
        Carbon::setTestNow(now()->addMinutes(2));
        $sweep = $dispatchService->processTimeouts($orderService);
        Carbon::setTestNow();

        $this->assertSame(1, $sweep['driver_redispatches']);
        $this->assertSame($courier3->id, $order->fresh()->offered_courier_id);
    }

    public function test_dispute_resolution_refunds_customer_atomically_even_after_settlement(): void
    {
        $customer = User::where('email', 'pelanggan2@foodapp.test')->firstOrFail();
        $merchant = User::where('email', 'resto@foodapp.test')->firstOrFail();
        $courier = User::where('email', 'kurir@foodapp.test')->firstOrFail();
        $admin = User::where('email', 'admin@foodapp.test')->firstOrFail();
        $restaurant = Restaurant::where('user_id', $merchant->id)->firstOrFail();
        $menu = $restaurant->menus()->firstOrFail();

        $startCustomerBalance = $customer->wallet->balance;
        $orderService = app(OrderService::class);

        $order = $orderService->createOrderFromCart(
            $customer,
            $restaurant,
            [['menu_id' => $menu->id, 'quantity' => 1]],
            [
                'delivery_address' => 'Jl. Sudirman No. 19',
                'recipient_phone' => '081234567891',
                'payment_method' => 'antarpay',
            ]
        );

        $order = $orderService->merchantAccept($order, $merchant);
        $order = $orderService->merchantMarkReady($order, $merchant);
        $order = $orderService->courierClaim($order, $courier);
        $order = $orderService->courierAdvanceStatus($order, $courier); // ARRIVED_AT_MERCHANT -> auto READY_FOR_PICKUP
        $order = $orderService->courierAdvanceStatus($order, $courier); // ON_DELIVERY
        $order = $orderService->courierAdvanceStatus($order, $courier); // ARRIVED_AT_CUSTOMER
        $order = $orderService->courierAdvanceStatus($order, $courier); // COMPLETED + Settled

        $this->assertSame(Order::STATUS_COMPLETED, $order->status);
        $this->assertGreaterThan(0, $merchant->wallet->fresh()->balance);

        // Customer files complaint ("Lapor Masalah")
        $this->actingAs($customer)
            ->post("/orders/{$order->id}/dispute", [
                'category' => 'Makanan Tidak Sesuai / Kurang',
                'description' => 'Pesanan tertukar dengan pesanan orang lain.',
            ])
            ->assertRedirect();

        $this->assertSame(Order::STATUS_DISPUTED, $order->fresh()->status);
        $dispute = Dispute::where('order_id', $order->id)->firstOrFail();

        // Admin approves refund -> reverses settlement & restores full Customer Wallet balance!
        $this->actingAs($admin)
            ->post("/admin/disputes/{$dispute->id}/resolve", [
                'decision' => 'refund',
                'admin_note' => 'Bukti foto valid, refund penuh disetujui.',
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame(Order::STATUS_REFUNDED, $order->status);
        $this->assertSame(Order::ESCROW_REFUNDED, $order->escrow_status);
        $this->assertSame($startCustomerBalance, $customer->wallet->fresh()->balance);
        $this->assertSame(0, $merchant->wallet->fresh()->balance);
        $this->assertSame(0, $courier->wallet->fresh()->balance);
    }

    public function test_edge_cases_out_of_stock_emergency_close_no_driver_and_gps_connection_drop(): void
    {
        $customer = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();
        $merchant = User::where('email', 'resto@foodapp.test')->firstOrFail();
        $courier = User::where('email', 'kurir@foodapp.test')->firstOrFail();
        $restaurant = Restaurant::where('user_id', $merchant->id)->firstOrFail();
        $menu = $restaurant->menus()->firstOrFail();

        // Edge Case 1: Stock runs out just before checkout -> throws clear error
        $menu->update(['stock' => 1]);
        $this->actingAs($customer)
            ->postJson('/api/cart/add', ['menu_id' => $menu->id, 'quantity' => 1])
            ->assertOk();

        // Another buyer takes the last stock before checkout POST
        $menu->update(['stock' => 0, 'is_available' => false]);
        $this->actingAs($customer)
            ->post('/orders', [
                'delivery_address' => 'Jl. Ahmad Yani No. 12',
                'recipient_phone' => '081234567890',
                'payment_method' => 'antarpay',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        // Restore stock & create valid order
        $menu->update(['stock' => 20, 'is_available' => true]);
        $startBal = $customer->wallet->fresh()->balance;
        $order1 = app(OrderService::class)->createOrderFromCart(
            $customer,
            $restaurant,
            [['menu_id' => $menu->id, 'quantity' => 1]],
            [
                'delivery_address' => 'Jl. Ahmad Yani No. 12',
                'recipient_phone' => '081234567890',
                'payment_method' => 'antarpay',
            ]
        );

        // Edge Case 2: Restaurant sudden emergency close -> auto-cancels & refunds waiting queue
        $this->actingAs($merchant)
            ->post('/merchant/toggle-open', ['emergency_close' => 1])
            ->assertRedirect();

        $this->assertFalse($restaurant->fresh()->is_open);
        $this->assertSame(Order::STATUS_CANCELLED_BY_MERCHANT, $order1->fresh()->status);
        $this->assertSame($startBal, $customer->wallet->fresh()->balance);

        // Re-open restaurant & set ALL couriers offline (Edge Case 3: No courier available in radius)
        $restaurant->refresh()->update(['is_open' => true]);
        User::where('role', User::ROLE_COURIER)->update(['is_online' => false]);

        $order2 = app(OrderService::class)->createOrderFromCart(
            $customer,
            $restaurant,
            [['menu_id' => $menu->id, 'quantity' => 1]],
            [
                'delivery_address' => 'Jl. Ahmad Yani No. 12',
                'recipient_phone' => '081234567890',
                'payment_method' => 'antarpay',
            ]
        );
        $order2 = app(OrderService::class)->merchantAccept($order2, $merchant);
        $this->assertSame(Order::STATUS_SEARCHING_DRIVER, $order2->status);
        $this->assertNull($order2->offered_courier_id);

        // When courier comes online -> automatically receives dispatch offer!
        $this->actingAs($courier->fresh())
            ->post('/courier/toggle-online')
            ->assertRedirect();
        $this->assertSame($courier->id, $order2->fresh()->offered_courier_id);

        // Edge Case 4: Courier claims, then GPS signal drops (> 45 seconds stale)
        $order2 = app(OrderService::class)->courierClaim($order2->fresh(), $courier->fresh());
        $courier->update(['last_gps_at' => now()->subMinutes(2)]);

        $this->actingAs($customer)
            ->getJson("/orders/{$order2->id}/status")
            ->assertOk()
            ->assertJsonPath('courier.gps_stale', true);
    }

    public function test_cod_order_cannot_be_marked_paid_by_gateway_and_settles_on_completion(): void
    {
        $customer = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();
        $merchant = User::where('email', 'resto@foodapp.test')->firstOrFail();
        $courier = User::where('email', 'kurir@foodapp.test')->firstOrFail();
        $restaurant = Restaurant::where('user_id', $merchant->id)->firstOrFail();
        $menu = $restaurant->menus()->firstOrFail();

        $orderService = app(OrderService::class);
        $order = $orderService->createOrderFromCart(
            $customer,
            $restaurant,
            [['menu_id' => $menu->id, 'quantity' => 1]],
            [
                'delivery_address' => 'Jl. Ahmad Yani No. 12',
                'recipient_phone' => '081234567890',
                'payment_method' => 'cod',
            ]
        );

        $this->assertSame(Order::STATUS_WAITING_MERCHANT, $order->status);

        try {
            $orderService->markPaymentPaid($order);
            $this->fail('Expected PaymentException for COD order was not thrown.');
        } catch (PaymentException) {
            $this->assertSame(Payment::STATUS_PENDING, $order->fresh()->payment->status);
        }

        $order = $orderService->merchantAccept($order, $merchant);
        $order = $orderService->merchantMarkReady($order, $merchant);
        $order = $orderService->courierClaim($order, $courier);
        $order = $orderService->courierAdvanceStatus($order, $courier); // ARRIVED + READY
        $order = $orderService->courierAdvanceStatus($order, $courier); // ON_DELIVERY
        $order = $orderService->courierAdvanceStatus($order, $courier); // ARRIVED_AT_CUSTOMER
        $completed = $orderService->courierAdvanceStatus($order, $courier); // COMPLETED

        $this->assertSame(Order::STATUS_COMPLETED, $completed->status);
        $this->assertSame(Payment::STATUS_PAID, $completed->payment->status);
        $this->assertSame(Order::ESCROW_SETTLED, $completed->escrow_status);
    }

    public function test_role_based_ordered_menus_customer_dashboard_and_settings(): void
    {
        $customer = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();
        $merchant = User::where('email', 'resto@foodapp.test')->firstOrFail();
        $courier = User::where('email', 'kurir@foodapp.test')->firstOrFail();
        $admin = User::where('email', 'admin@foodapp.test')->firstOrFail();

        // Customer dashboard RBAC & 3-item PC menu (Dashboard -> Riwayat -> Pengaturan)
        $this->actingAs($customer)->get('/customer/dashboard')
            ->assertOk()
            ->assertSeeInOrder([
                'Dashboard',
                'Riwayat',
                'Pengaturan',
            ])
            ->assertSee('Saldo')
            ->assertSee('Pesanan Saya');

        foreach ([$merchant, $courier, $admin] as $nonCustomer) {
            $this->actingAs($nonCustomer)->get('/customer/dashboard')->assertForbidden();
        }

        // Courier, Merchant, Admin dashboards follow 3-item order and exclude Riwayat Pesanan
        $this->actingAs($courier)->get('/courier/dashboard')
            ->assertOk()
            ->assertSeeInOrder([
                'Dashboard',
                'Pesanan',
                'Pengaturan',
            ])
            ->assertDontSee('Riwayat Pesanan');

        $this->actingAs($merchant)->get('/merchant/dashboard')
            ->assertOk()
            ->assertSeeInOrder([
                'Dashboard',
                'Pesanan',
                'Pengaturan',
            ])
            ->assertDontSee('Riwayat Pesanan');

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSeeInOrder([
                'Dashboard',
                'Pesanan',
                'Pengaturan',
            ])
            ->assertDontSee('Riwayat Pesanan');

        // Logout confirmation modal is inside Setting page for every role; Hapus Akun only for non-admin
        foreach ([$customer, $courier, $merchant] as $actor) {
            $this->actingAs($actor)->get('/settings')
                ->assertOk()
                ->assertSee('Keluar dari Akun')
                ->assertSee('Yakin ingin keluar dari akun?')
                ->assertSee('Ya, Keluar Sekarang')
                ->assertSee('Hapus Akun Permanen');
        }

        $this->actingAs($admin)->get('/settings')
            ->assertOk()
            ->assertSee('Keluar dari Akun')
            ->assertDontSee('Hapus Akun Permanen');

        $this->actingAs($admin)->delete('/settings/account', [
            'current_password' => 'password',
        ])->assertForbidden();

        // Settings: change password (rejects wrong current password, accepts valid update)
        $this->actingAs($customer)
            ->from('/settings')
            ->put('/settings/password', [
                'current_password' => 'wrong-password',
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ])
            ->assertRedirect('/settings')
            ->assertSessionHasErrors('current_password');

        $this->actingAs($customer)
            ->from('/settings')
            ->put('/settings/password', [
                'current_password' => 'password',
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ])
            ->assertRedirect('/settings')
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('newpassword123', $customer->fresh()->password));

        // Settings: update default payment method -> reflected on checkout
        $this->actingAs($customer)
            ->from('/settings')
            ->put('/settings/payment', [
                'default_payment_method' => 'qris',
            ])
            ->assertRedirect('/settings')
            ->assertSessionHas('success');

        $this->assertSame('qris', $customer->fresh()->default_payment_method);

        $menu = Menu::firstOrFail();
        $this->actingAs($customer->fresh())
            ->postJson('/api/cart/add', ['menu_id' => $menu->id, 'quantity' => 1])
            ->assertOk();

        $this->actingAs($customer->fresh())
            ->get('/checkout')
            ->assertOk()
            ->assertViewHas('defaultPaymentMethod', 'qris');

        // Responsive mobile bottom panel & PC scroll navigation rendered across home and dashboards
        $this->get('/')
            ->assertOk()
            ->assertSee('Lokasimu:')
            ->assertSee('Navigasi Mobile');

        $this->actingAs($customer->fresh())
            ->get('/')
            ->assertOk()
            ->assertSee('Lokasimu:')
            ->assertSee('Navigasi Mobile')
            ->assertSee('Saldo Saat Ini')
            ->assertSeeInOrder(['Beranda', 'Dashboard', 'Riwayat', 'Pengaturan']);

        $this->actingAs($courier)
            ->get('/courier/dashboard')
            ->assertOk()
            ->assertSee('Navigasi Profil')
            ->assertSee('Navigasi Mobile')
            ->assertSee('Riwayat Penarikan Dana')
            ->assertSeeInOrder(['Dashboard', 'Pesanan', 'Pengaturan'])
            ->assertDontSee('Pengantaran Aktif Saya')
            ->assertDontSee('Lokasimu:')
            ->assertDontSee('Pilih Lokasi Pengantaran')
            ->assertDontSee('Keranjang Belanja')
            ->assertDontSee('Keranjang Pesanan')
            ->assertDontSee('Navigasi Dasbor')
            ->assertDontSee('Riwayat Pesanan');

        $this->actingAs($courier)
            ->get('/courier/orders')
            ->assertOk()
            ->assertSee('Pengantaran Aktif Saya')
            ->assertSee('Antrean Terbuka Siap Diambil');

        $this->actingAs($merchant)
            ->get('/merchant/dashboard')
            ->assertOk()
            ->assertSee('Navigasi Mobile')
            ->assertSee('Riwayat Penarikan Dana')
            ->assertSeeInOrder(['Dashboard', 'Pesanan', 'Menu', 'Pengaturan'])
            ->assertDontSee('Antrean Pesanan Baru')
            ->assertDontSee('Manajemen Menu, Varian')
            ->assertDontSee('Lokasimu:')
            ->assertDontSee('Pilih Lokasi Pengantaran')
            ->assertDontSee('Keranjang Belanja')
            ->assertDontSee('Keranjang Pesanan');

        $this->actingAs($merchant)
            ->get('/merchant/orders')
            ->assertOk()
            ->assertSee('Antrean Pesanan Baru')
            ->assertSee('Pesanan Sedang Diproses');

        $this->actingAs($merchant)
            ->get('/merchant/menus')
            ->assertOk()
            ->assertSee('Manajemen Menu, Varian')
            ->assertSee('Profil Restoran');

        $this->actingAs($customer->fresh())
            ->get('/merchant/orders')
            ->assertForbidden();

        $this->actingAs($customer->fresh())
            ->get('/merchant/menus')
            ->assertForbidden();

        $this->actingAs($customer->fresh())
            ->get('/courier/orders')
            ->assertForbidden();

        $this->actingAs($customer->fresh())
            ->get('/customer/dashboard')
            ->assertOk()
            ->assertSee('Keranjang Belanja')
            ->assertDontSee('Lokasimu:');

        // Settings role-specific panel: Customer = Pembayaran Default, Mitra (Merchant/Courier) = Penarikan Default
        $this->actingAs($customer->fresh())
            ->get('/settings')
            ->assertOk()
            ->assertSee('Metode Pembayaran Default')
            ->assertDontSee('Penarikan Default');

        $this->actingAs($customer->fresh())
            ->put('/settings/withdrawal', [
                'default_bank_name' => 'BCA',
                'default_account_number' => '999999',
                'default_account_holder' => 'Raka',
            ])
            ->assertForbidden();

        foreach ([$merchant, $courier] as $mitra) {
            $this->actingAs($mitra)
                ->get('/settings')
                ->assertOk()
                ->assertSee('Penarikan Default')
                ->assertDontSee('Metode Pembayaran Default');

            $this->actingAs($mitra)
                ->put('/settings/payment', ['default_payment_method' => 'qris'])
                ->assertForbidden();
        }

        $this->actingAs($merchant)
            ->from('/settings')
            ->put('/settings/withdrawal', [
                'default_bank_name' => 'Mandiri',
                'default_account_number' => '1122334455',
                'default_account_holder' => 'Warung Geprek Mantap',
            ])
            ->assertRedirect('/settings')
            ->assertSessionHas('success');

        $this->actingAs($merchant->fresh())
            ->get('/merchant/dashboard')
            ->assertOk()
            ->assertSee('Mandiri')
            ->assertSee('1122334455')
            ->assertSee('Warung Geprek Mantap');

        $this->actingAs($admin)
            ->get('/settings')
            ->assertOk()
            ->assertDontSee('Metode Pembayaran Default')
            ->assertDontSee('Penarikan Default');
    }

    public function test_cart_is_hidden_for_guests_and_aligned_with_customer_dashboard_navigation(): void
    {
        $restaurant = Restaurant::where('is_open', true)->firstOrFail();
        $menu = $restaurant->menus()->where('is_available', true)->firstOrFail();
        $customer = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();
        $merchant = User::where('email', 'resto@foodapp.test')->firstOrFail();

        // Guest session: no cart button, no cart drawer, no cart API access, location picker still available
        $this->get('/')
            ->assertOk()
            ->assertSee('Lokasimu:')
            ->assertSee('Pilih Lokasi Pengantaran')
            ->assertDontSee('Keranjang Belanja')
            ->assertDontSee('Keranjang Pesanan')
            ->assertSeeInOrder(['Beranda', 'Eksplor', 'Masuk']);

        $this->get(route('restaurants.show', $restaurant->slug))
            ->assertOk()
            ->assertSee('Masuk untuk Pesan')
            ->assertDontSee('Keranjang Belanja')
            ->assertDontSee('Keranjang Pesanan');

        $this->getJson('/api/cart')->assertUnauthorized();
        $this->postJson('/api/cart/add', ['menu_id' => $menu->id, 'quantity' => 1])->assertUnauthorized();
        $this->actingAs($merchant)->getJson('/api/cart')->assertForbidden();

        // Customer session: cart appears inline with dashboard navigation & in desktop header
        $this->actingAs($customer)
            ->get('/')
            ->assertOk()
            ->assertSee('Keranjang Belanja')
            ->assertSee('Keranjang Pesanan')
            ->assertSeeInOrder(['Beranda', 'Dashboard', 'Keranjang', 'Riwayat', 'Pengaturan']);

        $this->actingAs($customer)
            ->get('/customer/dashboard')
            ->assertOk()
            ->assertSee('Keranjang Belanja')
            ->assertSeeInOrder(['Beranda', 'Dashboard', 'Keranjang', 'Riwayat', 'Pengaturan']);
    }

    public function test_admin_pages_separation_flexible_sales_chart_complaints_escrow_and_settings(): void
    {
        $admin = User::where('email', 'admin@foodapp.test')->firstOrFail();
        $customer = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();
        $merchant = User::where('email', 'resto@foodapp.test')->firstOrFail();
        $courier = User::where('email', 'kurir@foodapp.test')->firstOrFail();
        $restaurant = Restaurant::where('user_id', $merchant->id)->firstOrFail();
        $menu = $restaurant->menus()->firstOrFail();
        $orderService = app(OrderService::class);

        // 1. Create & complete one order so flexible sales analytics has real data
        $completedOrder = $orderService->createOrderFromCart(
            $customer,
            $restaurant,
            [['menu_id' => $menu->id, 'quantity' => 2]],
            [
                'delivery_address' => 'Jl. Ahmad Yani No. 12',
                'recipient_phone' => '081234567890',
                'payment_method' => 'antarpay',
            ]
        );
        $completedOrder = $orderService->merchantAccept($completedOrder, $merchant);
        $completedOrder = $orderService->merchantMarkReady($completedOrder, $merchant);
        $completedOrder = $orderService->courierClaim($completedOrder, $courier);
        $completedOrder = $orderService->courierAdvanceStatus($completedOrder, $courier);
        $completedOrder = $orderService->courierAdvanceStatus($completedOrder, $courier);
        $completedOrder = $orderService->courierAdvanceStatus($completedOrder, $courier);
        $completedOrder = $orderService->courierAdvanceStatus($completedOrder, $courier);
        $this->assertSame(Order::STATUS_COMPLETED, $completedOrder->status);

        // 2. Admin Dashboard: flexible sales chart + ledger log, separated from orders/complaints/partner management
        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSeeInOrder(['Dashboard', 'Pesanan', 'Keluhan', 'Pengaturan'])
            ->assertSee('Grafik Penjualan Fleksibel')
            ->assertSee('Per Hari')
            ->assertSee('Per Minggu')
            ->assertSee('Per Bulan')
            ->assertSee('Audit Ledger Keuangan Double-Entry Terbaru')
            ->assertDontSee('Pantauan Seluruh Order & Eksekusi Pembatalan Paksa', false)
            ->assertDontSee('Keputusan Komplain')
            ->assertDontSee('Manajemen & Verifikasi Mitra Restoran', false)
            ->assertDontSee('Manajemen & Verifikasi Mitra Kurir', false);

        // 3. Flexible analytics JSON endpoint supports daily, weekly, monthly & reflects completed order sales
        $dailyRes = $this->actingAs($admin)
            ->getJson('/admin/analytics?period=daily&window=7')
            ->assertOk()
            ->assertJsonPath('period', 'daily')
            ->assertJsonPath('window', 7)
            ->assertJsonPath('summary.total_sales.total', $completedOrder->total_price)
            ->assertJsonPath('summary.merchant_sales.total', $completedOrder->subtotal)
            ->json();
        $this->assertCount(7, $dailyRes['points']);

        $weeklyRes = $this->actingAs($admin)
            ->getJson('/admin/analytics?period=weekly&window=4')
            ->assertOk()
            ->assertJsonPath('period', 'weekly')
            ->assertJsonPath('window', 4)
            ->assertJsonPath('summary.total_sales.total', $completedOrder->total_price)
            ->json();
        $this->assertCount(4, $weeklyRes['points']);

        $monthlyRes = $this->actingAs($admin)
            ->getJson('/admin/analytics?period=monthly&window=6')
            ->assertOk()
            ->assertJsonPath('period', 'monthly')
            ->assertJsonPath('window', 6)
            ->assertJsonPath('summary.total_sales.total', $completedOrder->total_price)
            ->json();
        $this->assertCount(6, $monthlyRes['points']);

        // 4. Separate Admin Pesanan page
        $this->actingAs($admin)
            ->get('/admin/orders')
            ->assertOk()
            ->assertSee('Pantauan Seluruh Order & Eksekusi Pembatalan Paksa', false)
            ->assertSee($completedOrder->order_code);

        // 5. New Admin Keluhan page: Konfirmasi Dana Tertahan + Komplain
        $balanceBeforeHeld = $customer->wallet->fresh()->balance;
        $heldOrder = $orderService->createOrderFromCart(
            $customer,
            $restaurant,
            [['menu_id' => $menu->id, 'quantity' => 1]],
            [
                'delivery_address' => 'Jl. Ahmad Yani No. 12',
                'recipient_phone' => '081234567890',
                'payment_method' => 'antarpay',
            ]
        );
        $this->assertSame(Order::ESCROW_HELD, $heldOrder->escrow_status);

        $this->actingAs($admin)
            ->get('/admin/complaints')
            ->assertOk()
            ->assertSee('Konfirmasi Dana Tertahan (Escrow)')
            ->assertSee('Keputusan Komplain')
            ->assertSee($heldOrder->order_code);

        // Premature release while still WAITING_MERCHANT is blocked cleanly by state machine
        $this->actingAs($admin)
            ->post("/admin/escrow/{$heldOrder->id}/confirm", [
                'decision' => 'release',
                'admin_note' => 'Coba cairkan dini',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(Order::ESCROW_HELD, $heldOrder->fresh()->escrow_status);

        // Refund confirmation on held escrow restores customer wallet cleanly
        $this->actingAs($admin)
            ->post("/admin/escrow/{$heldOrder->id}/confirm", [
                'decision' => 'refund',
                'admin_note' => 'Resto tidak merespons, dana dikembalikan ke pelanggan.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Order::ESCROW_REFUNDED, $heldOrder->fresh()->escrow_status);
        $this->assertSame($balanceBeforeHeld, $customer->wallet->fresh()->balance);

        // Release confirmation on held escrow at ARRIVED_AT_CUSTOMER settles funds cleanly
        $releaseOrder = $orderService->createOrderFromCart(
            $customer,
            $restaurant,
            [['menu_id' => $menu->id, 'quantity' => 1]],
            [
                'delivery_address' => 'Jl. Ahmad Yani No. 12',
                'recipient_phone' => '081234567890',
                'payment_method' => 'antarpay',
            ]
        );
        $releaseOrder = $orderService->merchantAccept($releaseOrder, $merchant);
        $releaseOrder = $orderService->merchantMarkReady($releaseOrder, $merchant);
        $releaseOrder = $orderService->courierClaim($releaseOrder, $courier);
        $releaseOrder = $orderService->courierAdvanceStatus($releaseOrder, $courier);
        $releaseOrder = $orderService->courierAdvanceStatus($releaseOrder, $courier);
        $releaseOrder = $orderService->courierAdvanceStatus($releaseOrder, $courier); // ARRIVED_AT_CUSTOMER
        $this->assertSame(Order::STATUS_ARRIVED_AT_CUSTOMER, $releaseOrder->status);

        $this->actingAs($admin)
            ->post("/admin/escrow/{$releaseOrder->id}/confirm", [
                'decision' => 'release',
                'admin_note' => 'Pengantaran terkonfirmasi sampai, cairkan dana ke mitra.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Order::STATUS_COMPLETED, $releaseOrder->fresh()->status);
        $this->assertSame(Order::ESCROW_SETTLED, $releaseOrder->fresh()->escrow_status);

        // 6. Admin Settings page contains Ganti Password and Keluar dari Akun, while Mitra & Promo lives on /admin/mitra
        $this->actingAs($admin)
            ->get('/settings')
            ->assertOk()
            ->assertSee('Ganti Password')
            ->assertSee('Keluar dari Akun');

        $this->actingAs($admin)
            ->get('/admin/mitra')
            ->assertOk()
            ->assertSee('Manajemen & Verifikasi Mitra Restoran', false)
            ->assertSee('Manajemen & Verifikasi Mitra Kurir', false)
            ->assertSee('Manajemen Promo & Diskon', false)
            ->assertSee('Pengaturan Tarif Ongkir, Komisi & Timer', false);

        // Admin can reset forgotten password for Customer, Merchant, and Courier (and cannot reset Admin)
        $this->actingAs($admin)
            ->get('/admin/passwords')
            ->assertOk()
            ->assertSee('Manajemen Password Akun (Lupa Password)', false)
            ->assertSee($customer->email)
            ->assertSee($merchant->email)
            ->assertSee($courier->email);

        $this->actingAs($admin)
            ->put("/admin/passwords/{$courier->id}", [
                'new_password' => 'KurirBaru123',
                'new_password_confirmation' => 'KurirBaru123',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('KurirBaru123', $courier->fresh()->password));

        $this->actingAs($admin)
            ->put("/admin/passwords/{$admin->id}", [
                'new_password' => 'AdminBaru123',
                'new_password_confirmation' => 'AdminBaru123',
            ])
            ->assertForbidden();

        // Admin can create, edit, and delete promo voucher
        $this->actingAs($admin)
            ->post('/admin/vouchers', [
                'code' => 'PROMO10',
                'title' => 'Diskon Sepuluh Persen',
                'discount_type' => 'percentage',
                'discount_value' => 10,
                'max_discount' => 15000,
                'min_order' => 20000,
                'quota' => 50,
            ])
            ->assertRedirect();

        $createdVoucher = Voucher::where('code', 'PROMO10')->firstOrFail();

        $this->actingAs($admin)
            ->put("/admin/vouchers/{$createdVoucher->id}", [
                'code' => 'PROMO20',
                'title' => 'Diskon Dua Puluh Ribu',
                'discount_type' => 'fixed',
                'discount_value' => 20000,
                'min_order' => 30000,
                'quota' => 25,
            ])
            ->assertRedirect();

        $this->assertSame('PROMO20', $createdVoucher->fresh()->code);
        $this->assertSame(20000, $createdVoucher->fresh()->discount_value);

        $this->actingAs($admin)
            ->delete("/admin/vouchers/{$createdVoucher->id}")
            ->assertRedirect();

        $this->assertNull(Voucher::find($createdVoucher->id));

        // 7. RBAC: non-admin cannot access admin endpoints
        foreach ([$customer, $merchant, $courier] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get('/admin/orders')->assertForbidden();
            $this->actingAs($nonAdmin)->get('/admin/complaints')->assertForbidden();
            $this->actingAs($nonAdmin)->get('/admin/mitra')->assertForbidden();
            $this->actingAs($nonAdmin)->get('/admin/passwords')->assertForbidden();
            $this->actingAs($nonAdmin)->delete("/admin/users/{$customer->id}")->assertForbidden();
            $this->actingAs($nonAdmin)->getJson('/admin/analytics')->assertForbidden();
            $this->actingAs($nonAdmin)->get('/settings')
                ->assertOk()
                ->assertDontSee('Manajemen & Verifikasi Mitra Restoran', false)
                ->assertDontSee('Manajemen & Verifikasi Mitra Kurir', false);
        }
    }

    public function test_blog_page_hosts_partner_registration_and_redirects_legacy_partner_register_links(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('blog.index'), false)
            ->assertSee('Tentang &amp; Blog AntarRasa', false);

        $this->get('/blog')
            ->assertOk()
            ->assertSee('Navigasi Blog AntarRasa')
            ->assertSee('Gabung Mitra')
            ->assertSee('Perusahaan')
            ->assertDontSee('>Masuk</a>', false)
            ->assertSee('Gabung jadi Mitra Kurir AntarRasa')
            ->assertSee('Daftarkan Restoran Anda')
            ->assertSee(route('partner.register', ['role' => 'courier']), false)
            ->assertSee(route('partner.register', ['role' => 'merchant']), false)
            ->assertDontSee('id="form-pendaftaran-mitra"', false);

        $this->get('/register')
            ->assertOk()
            ->assertSee(route('partner.register', ['role' => 'courier']), false);

        $this->get('/daftar-mitra')
            ->assertOk()
            ->assertSee('Create Account')
            ->assertSee('Daftar Mitra Sebagai')
            ->assertSee('Mitra Kurir')
            ->assertSee('Mitra Restoran');

        $this->get('/register?role=courier')
            ->assertRedirect(route('partner.register', ['role' => 'courier']));

        $this->get('/register?role=merchant')
            ->assertRedirect(route('partner.register', ['role' => 'merchant']));

        // Register a new courier via the dedicated /daftar-mitra page
        $this->from('/daftar-mitra?role=courier')
            ->post('/register', [
                'role' => 'courier',
                'name' => 'Kurir Blog Baru',
                'phone' => '081234560001',
                'email' => 'kurir.blog@foodapp.test',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'vehicle_plate' => 'BE 7788 AR',
            ])
            ->assertRedirect(route('courier.dashboard'));

        $this->assertDatabaseHas('users', [
            'email' => 'kurir.blog@foodapp.test',
            'role' => User::ROLE_COURIER,
            'vehicle_plate' => 'BE 7788 AR',
        ]);

        auth()->logout();

        // Register a new merchant via the dedicated /daftar-mitra page
        $this->from('/daftar-mitra?role=merchant')
            ->post('/register', [
                'role' => 'merchant',
                'name' => 'Owner Resto Blog',
                'phone' => '081234560002',
                'email' => 'resto.blog@foodapp.test',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'restaurant_name' => 'Warung Blog Sedap',
                'restaurant_category' => Restaurant::CATEGORIES[0],
                'restaurant_address' => 'Jl. Sudirman No. 88, Pringsewu',
            ])
            ->assertRedirect(route('merchant.dashboard'));

        $this->assertDatabaseHas('restaurants', [
            'name' => 'Warung Blog Sedap',
            'address' => 'Jl. Sudirman No. 88, Pringsewu',
        ]);
    }
}
