<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_rbac_protects_role_dashboards(): void
    {
        $customer = User::where('email', 'pelanggan@foodapp.test')->firstOrFail();

        $this->actingAs($customer)->get('/merchant/dashboard')->assertForbidden();
        $this->actingAs($customer)->get('/courier/dashboard')->assertForbidden();
        $this->actingAs($customer)->get('/admin/dashboard')->assertForbidden();

        $merchant = User::where('email', 'resto@foodapp.test')->firstOrFail();
        $this->actingAs($merchant)->get('/merchant/dashboard')->assertOk();

        $courier = User::where('email', 'kurir@foodapp.test')->firstOrFail();
        $this->actingAs($courier)->get('/courier/dashboard')->assertOk();

        $admin = User::where('email', 'admin@foodapp.test')->firstOrFail();
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
    }

    public function test_full_order_lifecycle_and_webhook_signature(): void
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
        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $order->status);

        // 2. Webhook rejects invalid signature
        $this->postJson('/api/payments/webhook', [
            'order_code' => $order->order_code,
            'status' => 'paid',
            'signature' => 'invalid-signature',
        ])->assertUnauthorized();

        // 3. Webhook accepts valid HMAC signature -> waiting_merchant
        $sig = app(OrderService::class)->computeWebhookSignature($order->order_code, 'paid');
        $this->postJson('/api/payments/webhook', [
            'order_code' => $order->order_code,
            'status' => 'paid',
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
        $orderService->markPaymentPaid($order);

        $this->actingAs($merchant)
            ->post("/merchant/orders/{$order->id}/reject", ['reject_reason' => 'Bahan habis'])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame(Order::STATUS_CANCELLED, $order->status);
        $this->assertSame(Payment::STATUS_REFUNDED, $order->payment->status);
    }

    public function test_merchant_added_menu_appears_immediately_for_customers(): void
    {
        $merchant = User::where('email', 'resto@foodapp.test')->firstOrFail();
        $restaurant = Restaurant::where('user_id', $merchant->id)->firstOrFail();

        $this->actingAs($merchant)
            ->post('/merchant/menus', [
                'name' => 'Paket Hemat Spesial',
                'price' => '24.000',
                'category' => 'Paket Hemat',
                'description' => 'Ayam dada + nasi + sambal + es teh',
            ])
            ->assertRedirect();

        // Appears on customer homepage immediately
        $this->get('/')
            ->assertOk()
            ->assertSee('Paket Hemat Spesial');

        // Appears on restaurant storefront page
        $this->get("/restaurants/{$restaurant->slug}")
            ->assertOk()
            ->assertSee('Paket Hemat Spesial');

        // Searchable via live search API
        $this->getJson('/api/restaurants?q=Paket%20Hemat%20Spesial')
            ->assertOk()
            ->assertJsonPath('restaurants.0.name', $restaurant->name);
    }
}
