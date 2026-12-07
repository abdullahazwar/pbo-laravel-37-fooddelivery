<?php

namespace App\Http\Controllers\Merchant;

use App\Exceptions\OrderException;
use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Restaurant;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function index(Request $request): View
    {
        $restaurant = $request->user()->restaurant;
        abort_unless($restaurant, 404, 'Profil restoran tidak ditemukan.');

        $menus = $restaurant->menus()->latest()->get();
        $orders = $restaurant->orders()
            ->with(['customer', 'courier', 'items', 'payment'])
            ->latest()
            ->get();

        return view('merchant.dashboard', [
            'restaurant' => $restaurant,
            'menus' => $menus,
            'orders' => $orders,
            'restaurantCategories' => Restaurant::CATEGORIES,
            'menuCategories' => Menu::CATEGORIES,
        ]);
    }

    public function toggleOpen(Request $request): RedirectResponse
    {
        $restaurant = $request->user()->restaurant;
        abort_unless($restaurant, 404);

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

        $restaurant->menus()->create([
            'name' => $validated['name'],
            'price' => $validated['price'],
            'category' => $validated['category'],
            'description' => $validated['description'] ?? null,
            'image' => $imageUrl,
            'is_available' => true,
        ]);

        return back()->with('success', "Menu \"{$validated['name']}\" berhasil ditambahkan dan langsung tampil untuk pelanggan.");
    }

    public function updateMenu(Request $request, Menu $menu): RedirectResponse
    {
        abort_unless((int) $menu->restaurant_id === (int) $request->user()->restaurant?->id, 403);

        $validated = $this->validateMenuPayload($request);
        $imageUrl = $this->resolveMenuImage($request, $validated['image'] ?? $menu->image);

        $menu->update([
            'name' => $validated['name'],
            'price' => $validated['price'],
            'category' => $validated['category'],
            'description' => $validated['description'] ?? null,
            'image' => $imageUrl,
        ]);

        return back()->with('success', "Menu \"{$validated['name']}\" berhasil diperbarui.");
    }

    public function toggleMenuStock(Request $request, Menu $menu): RedirectResponse
    {
        abort_unless((int) $menu->restaurant_id === (int) $request->user()->restaurant?->id, 403);

        $menu->update(['is_available' => ! $menu->is_available]);

        return back()->with('success', "Stok {$menu->name} diubah menjadi ".($menu->is_available ? 'Tersedia' : 'Habis').'.');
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
            $this->orderService->merchantAccept($order);
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pesanan {$order->order_code} diterima dan sedang disiapkan.");
    }

    public function rejectOrder(Request $request, Order $order): RedirectResponse
    {
        abort_unless((int) $order->restaurant_id === (int) $request->user()->restaurant?->id, 403);

        $validated = $request->validate([
            'reject_reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $this->orderService->merchantReject($order, $validated['reject_reason']);
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pesanan {$order->order_code} ditolak dan refund dicatat jika non-tunai.");
    }

    private function validateMenuPayload(Request $request): array
    {
        $rawPrice = preg_replace('/[^0-9]/', '', (string) $request->input('price', ''));
        $request->merge(['price' => $rawPrice !== '' ? (int) $rawPrice : null]);

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'price' => ['required', 'integer', 'min:500'],
            'category' => ['required', Rule::in(Menu::CATEGORIES)],
            'description' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'url:http,https', 'max:2048'],
            'image_file' => ['nullable', 'image', 'max:2048'],
        ]);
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
