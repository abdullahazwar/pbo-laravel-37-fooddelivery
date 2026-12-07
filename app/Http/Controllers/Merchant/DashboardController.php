<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Restaurant;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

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
            'category' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:500'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'open_time' => ['required', 'string', 'max:10'],
            'close_time' => ['required', 'string', 'max:10'],
            'cover_image' => ['nullable', 'url', 'max:500'],
        ]);

        $restaurant->update($validated);

        return back()->with('success', 'Profil restoran berhasil diperbarui.');
    }

    public function storeMenu(Request $request): RedirectResponse
    {
        $restaurant = $request->user()->restaurant;
        abort_unless($restaurant, 404);

        $rawPrice = preg_replace('/[^0-9]/', '', (string) $request->input('price', ''));
        $request->merge(['price' => $rawPrice !== '' ? (int) $rawPrice : null]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'price' => ['required', 'integer', 'min:500'],
            'category' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'url', 'max:2048'],
            'image_file' => ['nullable', 'image', 'max:2048'],
        ]);

        $imageUrl = $validated['image'] ?? null;
        if ($request->hasFile('image_file')) {
            $path = $request->file('image_file')->store('menus', 'public');
            $imageUrl = asset('storage/'.$path);
        }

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
        } catch (InvalidArgumentException $e) {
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
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pesanan {$order->order_code} ditolak dan refund dicatat jika non-tunai.");
    }
}
