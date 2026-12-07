<?php

namespace Tests\Feature;

use App\Exceptions\PaymentException;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FoodDeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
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

    public function test_rbac_protects_role_dashboards_and_customer_checkout(): void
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

        // T3: Non-customer roles cannot checkout or create orders
        foreach ([$merchant, $courier, $admin] as $nonCustomer) {
            $this->actingAs($nonCustomer)->get('/checkout')->assertForbidden();
            $this->actingAs($nonCustomer)->post('/orders', [
                'delivery_address' => 'Jl. Ahmad Yani No. 12',
                'recipient_phone' => '081234567890',
                'payment_method' => 'cod',
            ])->assertForbidden();
        }
    }

    public function test_full_order_lifecycle_and_webhook_signature_without_leaking_secret(): void
    {
        $customer = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();
        $merchant = User::where('email', 'resto@foodapp.test')->firstOrFail();
        $courier = User::where('email', 'kurir@foodapp.test')->firstOrFail();
        $restaurant = Restaurant::where('user_id', $merchant->id)->firstOrFail();
        $menu = Menu::where('restaurant_id', $restaurant->id)->firstOrFail();

        // 1. Add to cart & checkout with QRIS
        $this->actingAs($customer)
            ->postJson('/api/cart/add', ['menu_id' => $menu->id, 'quantity' => 2])
            ->assertOk()
            ->assertJsonPath('count', 2);

        $this->actingAs($customer)
            ->post('/orders', [
                'delivery_address' => 'Jl. Ahmad Yani No. 12',
                'recipient_phone' => '081234567890',
                'payment_method' => 'qris',
            ])
            ->assertRedirect();

        $order = Order::where('customer_id', $customer->id)->latest('id')->firstOrFail();
        $order->load('payment');
        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $order->status);

        $sig = app(OrderService::class)->computeWebhookSignature(
            $order->order_code,
            'paid',
            $order->payment->amount,
            $order->payment->gateway_reference
        );

        // K2: Payment page must NOT leak the HMAC webhook signature
        $this->actingAs($customer)
            ->get("/orders/{$order->id}/pay")
            ->assertOk()
            ->assertDontSee($sig)
            ->assertDontSee('Webhook Endpoint');

        // 2. Webhook rejects invalid signature
        $this->postJson('/api/payments/webhook', [
            'order_code' => $order->order_code,
            'status' => 'paid',
            'amount' => $order->payment->amount,
            'gateway_reference' => $order->payment->gateway_reference,
            'signature' => 'invalid-signature',
        ])->assertUnauthorized();

        // 3. Webhook accepts valid HMAC signature -> waiting_merchant
        $this->postJson('/api/payments/webhook', [
            'order_code' => $order->order_code,
            'status' => 'paid',
            'amount' => $order->payment->amount,
            'gateway_reference' => $order->payment->gateway_reference,
            'signature' => $sig,
        ])->assertOk()->assertJsonPath('status', Order::STATUS_WAITING_MERCHANT);

        // 4. Merchant accepts -> preparing
        $this->actingAs($merchant)
            ->post("/merchant/orders/{$order->id}/accept")
            ->assertRedirect();
        $this->assertSame(Order::STATUS_PREPARING, $order->fresh()->status);

        // 5. Courier claims -> driver_assigned -> on_delivery -> completed
        $this->actingAs($courier)
            ->post("/courier/orders/{$order->id}/claim")
            ->assertRedirect();
        $this->assertSame(Order::STATUS_DRIVER_ASSIGNED, $order->fresh()->status);

        $this->actingAs($courier)
            ->post("/courier/orders/{$order->id}/advance")
            ->assertRedirect();
        $this->assertSame(Order::STATUS_ON_DELIVERY, $order->fresh()->status);

        $this->actingAs($courier)
            ->post("/courier/orders/{$order->id}/advance")
            ->assertRedirect();
        $this->assertSame(Order::STATUS_COMPLETED, $order->fresh()->status);
    }

    public function test_customer_cannot_simulate_payment_when_simulation_disabled(): void
    {
        config(['services.payment_gateway.simulation_enabled' => false]);

        $customer = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();
        $restaurant = Restaurant::where('is_open', true)->where('is_verified', true)->firstOrFail();
        $menu = $restaurant->menus()->where('is_available', true)->firstOrFail();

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

        $this->actingAs($customer)
            ->post("/orders/{$order->id}/pay/simulate")
            ->assertNotFound();

        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $order->fresh()->status);
        $this->assertSame(Payment::STATUS_PENDING, $order->fresh()->payment->status);
    }

    public function test_late_failed_webhook_and_admin_dispute_cannot_cancel_completed_order(): void
    {
        $customer = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();
        $admin = User::where('email', 'admin@foodapp.test')->firstOrFail();
        $courier = User::where('email', 'kurir@foodapp.test')->firstOrFail();
        $restaurant = Restaurant::where('is_open', true)->where('is_verified', true)->firstOrFail();
        $menu = $restaurant->menus()->where('is_available', true)->firstOrFail();

        $orderService = app(OrderService::class);
        $order = $orderService->createOrderFromCart(
            $customer,
            $restaurant,
            [['menu_id' => $menu->id, 'quantity' => 1]],
            [
                'delivery_address' => 'Jl. Ahmad Yani No. 12',
                'recipient_phone' => '081234567890',
                'payment_method' => 'qris',
            ]
        );

        $order = $orderService->markPaymentPaid($order, $order->payment->gateway_reference, $order->payment->amount);
        $order = $orderService->merchantAccept($order);
        $order = $orderService->courierClaim($order, $courier);
        $order = $orderService->courierAdvanceStatus($order, $courier);
        $order = $orderService->courierAdvanceStatus($order, $courier);

        $this->assertSame(Order::STATUS_COMPLETED, $order->status);

        // K3 Test 2: Late failed webhook must NOT cancel completed order
        $failedSig = $orderService->computeWebhookSignature(
            $order->order_code,
            'failed',
            $order->payment->amount,
            $order->payment->gateway_reference
        );

        $this->postJson('/api/payments/webhook', [
            'order_code' => $order->order_code,
            'status' => 'failed',
            'amount' => $order->payment->amount,
            'gateway_reference' => $order->payment->gateway_reference,
            'signature' => $failedSig,
        ]);

        $this->assertSame(Order::STATUS_COMPLETED, $order->fresh()->status);
        $this->assertSame(Payment::STATUS_PAID, $order->fresh()->payment->status);

        // K3/S8 Test 3: Admin cancelling completed order flashes error and preserves completed state
        $this->actingAs($admin)
            ->post("/admin/orders/{$order->id}/cancel", ['reason' => 'Sengketa terlambat'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(Order::STATUS_COMPLETED, $order->fresh()->status);
        $this->assertSame(Payment::STATUS_PAID, $order->fresh()->payment->status);
    }

    public function test_cod_order_cannot_be_marked_paid_by_gateway_and_settles_on_completion(): void
    {
        $customer = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();
        $courier = User::where('email', 'kurir@foodapp.test')->firstOrFail();
        $restaurant = Restaurant::where('is_open', true)->where('is_verified', true)->firstOrFail();
        $menu = $restaurant->menus()->where('is_available', true)->firstOrFail();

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

        // Test 4: markPaymentPaid on COD throws PaymentException
        try {
            $orderService->markPaymentPaid($order);
            $this->fail('Expected PaymentException for COD order was not thrown.');
        } catch (PaymentException) {
            $this->assertSame(Payment::STATUS_PENDING, $order->fresh()->payment->status);
        }

        // Settles to PAID only when courier completes delivery
        $orderService->merchantAccept($order);
        $orderService->courierClaim($order, $courier);
        $orderService->courierAdvanceStatus($order, $courier);
        $completed = $orderService->courierAdvanceStatus($order, $courier);

        $this->assertSame(Order::STATUS_COMPLETED, $completed->status);
        $this->assertSame(Payment::STATUS_PAID, $completed->payment->status);
    }

    public function test_unverified_courier_and_concurrent_or_multiple_active_claims_are_rejected(): void
    {
        $courier = User::where('email', 'kurir@foodapp.test')->firstOrFail();
        $order1 = Order::where('order_code', 'ORD-9021')->firstOrFail();

        // T4 Test 6: Unverified courier cannot claim
        $courier->update(['is_verified' => false]);
        $this->actingAs($courier)
            ->post("/courier/orders/{$order1->id}/claim")
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertNull($order1->fresh()->courier_id);

        // Re-verify courier -> first claim succeeds
        $courier->update(['is_verified' => true]);
        $this->actingAs($courier)
            ->post("/courier/orders/{$order1->id}/claim")
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame($courier->id, $order1->fresh()->courier_id);

        // Second courier trying to claim already-claimed order1 fails atomically (K4)
        $courier2 = User::factory()->create([
            'role' => User::ROLE_COURIER,
            'is_online' => true,
            'is_verified' => true,
        ]);
        $this->actingAs($courier2)
            ->post("/courier/orders/{$order1->id}/claim")
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame($courier->id, $order1->fresh()->courier_id);

        // S6: Courier 1 with an active order cannot claim a second order
        $customer = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();
        $restaurant = Restaurant::where('is_open', true)->where('is_verified', true)->firstOrFail();
        $menu = $restaurant->menus()->where('is_available', true)->firstOrFail();
        $order2 = app(OrderService::class)->createOrderFromCart(
            $customer,
            $restaurant,
            [['menu_id' => $menu->id, 'quantity' => 1]],
            [
                'delivery_address' => 'Jl. Ahmad Yani No. 12',
                'recipient_phone' => '081234567890',
                'payment_method' => 'cod',
            ]
        );
        app(OrderService::class)->merchantAccept($order2);

        $this->actingAs($courier)
            ->post("/courier/orders/{$order2->id}/claim")
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertNull($order2->fresh()->courier_id);
    }

    public function test_unverified_restaurant_and_out_of_radius_coordinates_are_rejected(): void
    {
        $customer = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();
        $merchant = User::where('email', 'resto@foodapp.test')->firstOrFail();
        $restaurant = Restaurant::where('user_id', $merchant->id)->firstOrFail();
        $menu = Menu::where('restaurant_id', $restaurant->id)->firstOrFail();

        // Add to cart while verified
        $this->actingAs($customer)
            ->postJson('/api/cart/add', ['menu_id' => $menu->id, 'quantity' => 1])
            ->assertOk();

        // T1 Test 8: Out-of-radius (> 15 km, e.g. Jakarta coordinates) rejected
        $this->actingAs($customer)
            ->post('/orders', [
                'delivery_address' => 'Jakarta Pusat',
                'delivery_lat' => -6.200000,
                'delivery_lng' => 106.816666,
                'recipient_phone' => '081234567890',
                'payment_method' => 'cod',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        // T2 Test 7: Admin revokes verification -> cannot add to cart or create order
        $restaurant->update(['is_verified' => false]);

        $this->actingAs($customer)
            ->postJson('/api/cart/add', ['menu_id' => $menu->id, 'quantity' => 1])
            ->assertStatus(422);

        $this->actingAs($customer)
            ->post('/orders', [
                'delivery_address' => 'Jl. Ahmad Yani No. 12',
                'delivery_lat' => -5.3971400,
                'delivery_lng' => 105.2667900,
                'recipient_phone' => '081234567890',
                'payment_method' => 'cod',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        // Operating hours check when enforced
        $restaurant->update(['is_verified' => true, 'open_time' => '09:00', 'close_time' => '21:00']);
        config(['delivery.enforce_operating_hours' => true]);
        Carbon::setTestNow(Carbon::parse('2026-12-07 23:30:00', 'Asia/Jakarta'));

        $this->actingAs($customer)
            ->postJson('/api/cart/add', ['menu_id' => $menu->id, 'quantity' => 1])
            ->assertStatus(422);

        Carbon::setTestNow();
    }

    public function test_merchant_reject_refunds_paid_non_cash_order(): void
    {
        $customer = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();
        $merchant = User::where('email', 'resto@foodapp.test')->firstOrFail();
        $restaurant = Restaurant::where('user_id', $merchant->id)->firstOrFail();
        $menu = Menu::where('restaurant_id', $restaurant->id)->firstOrFail();

        $orderService = app(OrderService::class);
        $order = $orderService->createOrderFromCart(
            $customer,
            $restaurant,
            [['menu_id' => $menu->id, 'quantity' => 1]],
            [
                'delivery_address' => 'Jl. Ahmad Yani No. 12',
                'recipient_phone' => '081234567890',
                'payment_method' => 'qris',
            ]
        );
        $orderService->markPaymentPaid($order, $order->payment->gateway_reference, $order->payment->amount);

        $this->actingAs($merchant)
            ->post("/merchant/orders/{$order->id}/reject", ['reject_reason' => 'Bahan habis'])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame(Order::STATUS_CANCELLED, $order->status);
        $this->assertSame(Payment::STATUS_REFUNDED, $order->payment->status);
    }

    public function test_merchant_menu_crud_validation_and_cart_live_price_sync(): void
    {
        $customer = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();
        $merchant = User::where('email', 'resto@foodapp.test')->firstOrFail();
        $restaurant = Restaurant::where('user_id', $merchant->id)->firstOrFail();

        // S4: Invalid category & unsafe URL scheme rejected
        $this->actingAs($merchant)
            ->post('/merchant/menus', [
                'name' => 'Menu Ilegal',
                'price' => '20000',
                'category' => 'Kategori Ngawur',
                'image' => 'javascript:alert(1)',
            ])
            ->assertSessionHasErrors(['category', 'image']);

        // Valid create
        $this->actingAs($merchant)
            ->post('/merchant/menus', [
                'name' => 'Paket Hemat Spesial',
                'price' => '24.000',
                'category' => 'Paket Hemat',
                'description' => 'Ayam dada + nasi + sambal + es teh',
            ])
            ->assertRedirect();

        $menu = Menu::where('restaurant_id', $restaurant->id)
            ->where('name', 'Paket Hemat Spesial')
            ->firstOrFail();

        // Appears on homepage, storefront, and search
        $this->get('/')->assertOk()->assertSee('Paket Hemat Spesial');
        $this->get("/restaurants/{$restaurant->slug}")->assertOk()->assertSee('Paket Hemat Spesial');
        $this->getJson('/api/restaurants?q=Paket%20Hemat%20Spesial')
            ->assertOk()
            ->assertJsonPath('restaurants.0.name', $restaurant->name);

        // S1: Quantity accumulation capped at 50
        $this->actingAs($customer)
            ->postJson('/api/cart/add', ['menu_id' => $menu->id, 'quantity' => 40])
            ->assertOk();
        $this->actingAs($customer)
            ->postJson('/api/cart/add', ['menu_id' => $menu->id, 'quantity' => 30])
            ->assertOk()
            ->assertJsonPath('count', 50);

        // Reset to quantity 2
        $this->actingAs($customer)
            ->patchJson("/api/cart/{$menu->id}", ['quantity' => 2])
            ->assertOk()
            ->assertJsonPath('subtotal', 48000);

        // S3: Merchant updates menu price & name via PUT /merchant/menus/{menu}
        $this->actingAs($merchant)
            ->put("/merchant/menus/{$menu->id}", [
                'name' => 'Paket Hemat Spesial Baru',
                'price' => '30.000',
                'category' => 'Paket Hemat',
                'description' => 'Diperbarui dengan porsi jumbo',
            ])
            ->assertRedirect();

        $this->assertSame(30000, $menu->fresh()->price);
        $this->assertSame('Paket Hemat Spesial Baru', $menu->fresh()->name);

        // S2: Cart & Checkout immediately reflect updated DB price (2 * 30.000 = 60.000)
        $this->actingAs($customer)
            ->getJson('/api/cart')
            ->assertOk()
            ->assertJsonPath('subtotal', 60000);

        $this->actingAs($customer)
            ->get('/checkout')
            ->assertOk()
            ->assertSee('60.000');
    }

    public function test_newly_registered_merchant_and_courier_require_admin_verification(): void
    {
        $this->post('/register', [
            'name' => 'Kurir Baru',
            'email' => 'kurirbaru@foodapp.test',
            'phone' => '081277778888',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'courier',
        ])->assertRedirect('/courier/dashboard');

        $newCourier = User::where('email', 'kurirbaru@foodapp.test')->firstOrFail();
        $this->assertFalse($newCourier->is_verified);
        $this->assertFalse($newCourier->is_online);

        auth()->logout();

        $this->post('/register', [
            'name' => 'Mitra Baru',
            'email' => 'mitrabaru@foodapp.test',
            'phone' => '081299990000',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'merchant',
            'restaurant_name' => 'Warung Mitra Baru',
            'restaurant_category' => 'Nasi & Lauk',
            'restaurant_address' => 'Jl. Veteran No. 10',
        ])->assertRedirect('/merchant/dashboard');

        $newMerchant = User::where('email', 'mitrabaru@foodapp.test')->firstOrFail();
        $this->assertFalse($newMerchant->is_verified);
        $this->assertFalse($newMerchant->restaurant->is_verified);
    }

    public function test_search_matches_restaurant_and_menu_across_name_category_and_description(): void
    {
        // Search "ayam" should match restaurants with "ayam" in name/category/description/menu name/menu description
        $response = $this->getJson('/api/restaurants?q=ayam')
            ->assertOk();

        $restaurantNames = collect($response->json('restaurants'))->pluck('name')->all();
        $this->assertContains('Warung Geprek Mantap', $restaurantNames);
        $this->assertContains('Martabak & Dimsum 99', $restaurantNames);
        $this->assertContains('Bakso Solo Pak Kumis', $restaurantNames);
        $this->assertContains('RM Padang Minang Raya', $restaurantNames);
        // GreenBowl only mentions "ayam" inside Grilled Chicken Caesar Bowl description ("Dada ayam panggang...")
        $this->assertContains('GreenBowl Healthy Kitchen', $restaurantNames);

        $greenBowl = collect($response->json('restaurants'))->firstWhere('name', 'GreenBowl Healthy Kitchen');
        $this->assertNotEmpty($greenBowl['matched_menus']);
        $this->assertSame('Grilled Chicken Caesar Bowl', $greenBowl['matched_menus'][0]['name']);

        $menuNames = collect($response->json('menus'))->pluck('name')->all();
        $this->assertContains('Paket Ayam Geprek Original', $menuNames);
        $this->assertContains('Grilled Chicken Caesar Bowl', $menuNames);
        $this->assertContains('Dimsum Ayam Udang (Isi 6)', $menuNames);

        // Search "kaldu" matches restaurant description ("kuah kaldu gurih" on Bakso Solo Pak Kumis)
        $this->getJson('/api/restaurants?q=kaldu')
            ->assertOk()
            ->assertJsonPath('restaurants.0.name', 'Bakso Solo Pak Kumis');
    }
}
