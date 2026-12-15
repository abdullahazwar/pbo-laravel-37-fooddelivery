<?php

namespace App\Http\Controllers\Merchant;

use App\Exceptions\OrderException;
use App\Http\Controllers\Concerns\StreamsServerSentEvents;
use App\Http\Controllers\Controller;
use App\Interfaces\WalletLedgerInterface;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Restaurant;
use App\Services\DispatchService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    use StreamsServerSentEvents;

    public function __construct(
        private readonly OrderService $orderService,
        private readonly WalletLedgerInterface $walletService,
        private readonly DispatchService $dispatchService,
    ) {}

    public function index(Request $request): View
    {
        $this->dispatchService->processTimeouts($this->orderService);

        $user = $request->user();
        $restaurant = $user->restaurant;
        abort_unless($restaurant, 404, 'Profil restoran tidak ditemukan.');

        $wallet = $this->walletService->getOrCreateUserWallet($user);
        $incomingCount = $restaurant->orders()
            ->where('status', Order::STATUS_WAITING_MERCHANT)
            ->count();

        return view('merchant.dashboard', [
            'restaurant' => $restaurant,
            'incomingOrdersCount' => $incomingCount,
            'wallet' => $wallet,
            'ledgers' => $wallet->ledgers()->limit(15)->get(),
            'withdrawals' => $user->withdrawals()->latest()->limit(10)->get(),
        ]);
    }

    public function orders(Request $request): View
    {
        $this->dispatchService->processTimeouts($this->orderService);

        $user = $request->user();
        $restaurant = $user->restaurant;
        abort_unless($restaurant, 404, 'Profil restoran tidak ditemukan.');

        $wallet = $this->walletService->getOrCreateUserWallet($user);
        $orders = $restaurant->orders()
            ->with(['customer', 'courier', 'offeredCourier', 'items', 'payment', 'review'])
            ->latest()
            ->get();

        return view('merchant.orders', [
            'restaurant' => $restaurant,
            'wallet' => $wallet,
            'incomingOrders' => $orders->where('status', Order::STATUS_WAITING_MERCHANT)->values(),
            'processingOrders' => $orders->whereIn('status', [
                Order::STATUS_PREPARING,
                Order::STATUS_SEARCHING_DRIVER,
                Order::STATUS_DRIVER_ASSIGNED,
                Order::STATUS_ARRIVED_AT_MERCHANT,
                Order::STATUS_READY_FOR_PICKUP,
                Order::STATUS_ON_DELIVERY,
                Order::STATUS_ARRIVED_AT_CUSTOMER,
            ])->values(),
            'historyOrders' => $orders->whereIn('status', [
                Order::STATUS_COMPLETED,
                Order::STATUS_CANCELLED_BY_USER,
                Order::STATUS_CANCELLED_BY_MERCHANT,
                Order::STATUS_CANCELLED_BY_SYSTEM,
                Order::STATUS_DISPUTED,
                Order::STATUS_REFUNDED,
            ])->values(),
        ]);
    }

    public function menus(Request $request): View
    {
        $user = $request->user();
        $restaurant = $user->restaurant;
        abort_unless($restaurant, 404, 'Profil restoran tidak ditemukan.');

        return view('merchant.menus', [
            'restaurant' => $restaurant,
            'menus' => $restaurant->menus()->latest()->get(),
            'restaurantCategories' => Restaurant::CATEGORIES,
            'menuCategories' => Menu::CATEGORIES,
        ]);
    }

    public function liveJson(Request $request): JsonResponse
    {
        $this->dispatchService->processTimeouts($this->orderService);
        $restaurant = $request->user()->restaurant;
        abort_unless($restaurant, 404);

        return response()->json($this->buildMerchantLivePayload($request, $restaurant));
    }

    public function stream(Request $request): StreamedResponse
    {
        $this->dispatchService->processTimeouts($this->orderService);
        $restaurant = $request->user()->restaurant;
        abort_unless($restaurant, 404);

        return $this->sseResponse($this->buildMerchantLivePayload($request, $restaurant), 'merchant_update', 2500);
    }

    public function toggleOpen(Request $request): RedirectResponse
    {
        $restaurant = $request->user()->restaurant;
        abort_unless($restaurant, 404);

        if ($restaurant->is_open && $request->boolean('emergency_close')) {
            try {
                $cancelled = $this->orderService->merchantEmergencyClose(
                    $restaurant,
                    $request->user(),
                    'Restoran tutup mendadak — dana dikembalikan otomatis.'
                );
            } catch (OrderException $e) {
                return back()->with('error', $e->getMessage());
            }

            return back()->with('success', "Restoran ditutup darurat. {$cancelled} antrean pesanan baru dibatalkan & di-refund otomatis.");
        }

        $restaurant->update(['is_open' => ! $restaurant->is_open]);

        return back()->with('success', 'Status restoran diubah menjadi '.($restaurant->is_open ? 'Buka' : 'Tutup Sementara').'.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $restaurant = $request->user()->restaurant;
        abort_unless($restaurant, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::in(Restaurant::CATEGORIES)],
            'description' => ['nullable', 'string', 'max:500'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'open_time' => ['required', 'date_format:H:i'],
            'close_time' => ['required', 'date_format:H:i'],
            'cover_image' => ['nullable', 'url:http,https', 'max:500'],
        ]);

        $restaurant->update($validated);

        return back()->with('success', 'Profil restoran berhasil diperbarui.');
    }

    public function storeMenu(Request $request): RedirectResponse
    {
        $restaurant = $request->user()->restaurant;
        abort_unless($restaurant, 404);

        $validated = $this->validateMenuPayload($request);
        $imageUrl = $this->resolveMenuImage($request, $validated['image'] ?? null);
        $stock = (int) ($validated['stock'] ?? 50);

        $restaurant->menus()->create([
            'name' => $validated['name'],
            'price' => $validated['price'],
            'category' => $validated['category'],
            'description' => $validated['description'] ?? null,
            'image' => $imageUrl,
            'stock' => $stock,
            'is_available' => $stock > 0,
            'options' => $this->parseOptionsText($validated['options_text'] ?? null),
        ]);

        return back()->with('success', "Menu \"{$validated['name']}\" berhasil ditambahkan dan langsung tampil untuk pelanggan.");
    }

    public function updateMenu(Request $request, Menu $menu): RedirectResponse
    {
        abort_unless((int) $menu->restaurant_id === (int) $request->user()->restaurant?->id, 403);

        $validated = $this->validateMenuPayload($request);
        $imageUrl = $this->resolveMenuImage($request, $validated['image'] ?? $menu->image);
        $stock = isset($validated['stock']) ? (int) $validated['stock'] : (int) $menu->stock;

        $updatePayload = [
            'name' => $validated['name'],
            'price' => $validated['price'],
            'category' => $validated['category'],
            'description' => $validated['description'] ?? null,
            'image' => $imageUrl,
            'stock' => $stock,
            'is_available' => $stock > 0 ? $menu->is_available : false,
        ];

        if ($request->has('options_text')) {
            $updatePayload['options'] = $this->parseOptionsText($validated['options_text'] ?? null);
        }

        $menu->update($updatePayload);

        return back()->with('success', "Menu \"{$validated['name']}\" berhasil diperbarui.");
    }

    public function toggleMenuStock(Request $request, Menu $menu): RedirectResponse
    {
        abort_unless((int) $menu->restaurant_id === (int) $request->user()->restaurant?->id, 403);

        $nextAvailable = ! $menu->is_available;
        $nextStock = $nextAvailable && $menu->stock <= 0 ? 25 : $menu->stock;

        $menu->update([
            'is_available' => $nextAvailable,
            'stock' => $nextStock,
        ]);

        return back()->with('success', "Stok {$menu->name} diubah menjadi ".($menu->is_available ? "Tersedia ({$menu->stock})" : 'Habis').'.');
    }

    public function destroyMenu(Request $request, Menu $menu): RedirectResponse
    {
        abort_unless((int) $menu->restaurant_id === (int) $request->user()->restaurant?->id, 403);

        $menu->delete();

        return back()->with('success', 'Menu berhasil dihapus.');
    }

    public function acceptOrder(Request $request, Order $order): RedirectResponse
    {
        abort_unless((int) $order->restaurant_id === (int) $request->user()->restaurant?->id, 403);

        try {
            $this->orderService->merchantAccept($order, $request->user());
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pesanan {$order->order_code} diterima, sedang disiapkan, dan sistem mulai mencari kurir terdekat.");
    }

    public function markOrderReady(Request $request, Order $order): RedirectResponse
    {
        abort_unless((int) $order->restaurant_id === (int) $request->user()->restaurant?->id, 403);

        try {
            $this->orderService->merchantMarkReady($order, $request->user());
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pesanan {$order->order_code} ditandai Siap Diambil oleh kurir!");
    }

    public function rejectOrder(Request $request, Order $order): RedirectResponse
    {
        abort_unless((int) $order->restaurant_id === (int) $request->user()->restaurant?->id, 403);

        $validated = $request->validate([
            'reject_reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $this->orderService->merchantReject($order, $validated['reject_reason'], $request->user());
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pesanan {$order->order_code} ditolak dan dana Escrow dikembalikan ke pelanggan.");
    }

    public function withdraw(Request $request): RedirectResponse
    {
        $rawAmount = preg_replace('/[^0-9]/', '', (string) $request->input('amount', ''));
        $request->merge(['amount' => $rawAmount !== '' ? (int) $rawAmount : null]);

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:10000'],
            'bank_name' => ['required', 'string', 'max:60'],
            'account_number' => ['required', 'string', 'max:50'],
            'account_holder' => ['required', 'string', 'max:120'],
        ]);

        try {
            $wd = $this->walletService->withdraw(
                $request->user(),
                (int) $validated['amount'],
                $validated['bank_name'],
                $validated['account_number'],
                $validated['account_holder']
            );
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Penarikan saldo {$wd->reference_code} sebesar Rp ".number_format($wd->amount, 0, ',', '.').' berhasil diproses!');
    }

    private function buildMerchantLivePayload(Request $request, Restaurant $restaurant): array
    {
        $wallet = $this->walletService->getOrCreateUserWallet($request->user());
        $activeOrders = $restaurant->orders()
            ->whereIn('status', Order::ACTIVE_STATUSES)
            ->with(['customer', 'courier', 'items', 'payment'])
            ->latest()
            ->get();

        return [
            'is_open' => $restaurant->is_open,
            'wallet_balance' => $wallet->balance,
            'incoming_count' => $activeOrders->where('status', Order::STATUS_WAITING_MERCHANT)->count(),
            'active_orders' => $activeOrders->map(fn (Order $o): array => [
                'id' => $o->id,
                'order_code' => $o->order_code,
                'status' => $o->status,
                'status_label' => $o->statusLabel(),
                'customer_name' => $o->customer?->name,
                'courier_name' => $o->courier?->name,
                'subtotal' => $o->subtotal,
                'total_price' => $o->total_price,
                'food_ready' => $o->food_ready_at !== null,
                'deadline_seconds' => $o->status === Order::STATUS_WAITING_MERCHANT && $o->merchant_deadline_at
                    ? max(0, (int) now()->diffInSeconds($o->merchant_deadline_at, false))
                    : null,
                'items_summary' => $o->items->map(fn ($i) => "{$i->quantity}x {$i->menu_name}")->implode(', '),
            ])->values()->all(),
        ];
    }

    private function validateMenuPayload(Request $request): array
    {
        $rawPrice = preg_replace('/[^0-9]/', '', (string) $request->input('price', ''));
        $request->merge(['price' => $rawPrice !== '' ? (int) $rawPrice : null]);

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'price' => ['required', 'integer', 'min:500'],
            'stock' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'category' => ['required', Rule::in(Menu::CATEGORIES)],
            'description' => ['nullable', 'string', 'max:500'],
            'options_text' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'url:http,https', 'max:2048'],
            'image_file' => ['nullable', 'image', 'max:2048'],
        ]);
    }

    /**
     * Format example: "Level Pedas: Level 1, Level 3, Level 5 (+Rp2.000) | Ukuran: Reguler, Jumbo (+Rp4.000)"
     */
    private function parseOptionsText(?string $raw): ?array
    {
        $text = trim((string) $raw);
        if ($text === '') {
            return null;
        }

        $result = [];
        foreach (explode('|', $text) as $groupChunk) {
            if (! str_contains($groupChunk, ':')) {
                continue;
            }
            [$groupName, $choicesCsv] = explode(':', $groupChunk, 2);
            $groupName = trim($groupName);
            $choices = array_values(array_filter(array_map('trim', explode(',', $choicesCsv))));
            if ($groupName !== '' && ! empty($choices)) {
                $result[$groupName] = $choices;
            }
        }

        return ! empty($result) ? $result : null;
    }

    private function resolveMenuImage(Request $request, ?string $fallbackUrl): ?string
    {
        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store('menus', 'public');

            return asset('storage/'.$path);
        }

        return $fallbackUrl;
    }
}
