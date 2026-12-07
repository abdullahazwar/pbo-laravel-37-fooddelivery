<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\OrderException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function index(): View
    {
        $restaurants = Restaurant::with('owner')->latest()->get();
        $couriers = User::where('role', User::ROLE_COURIER)->latest()->get();
        $orders = Order::with(['customer', 'restaurant', 'courier', 'payment'])->latest()->limit(50)->get();

        return view('admin.dashboard', [
            'stats' => [
                'total_orders' => Order::count(),
                'active_orders' => Order::whereIn('status', Order::ACTIVE_STATUSES)->count(),
                'total_revenue' => Order::where('status', Order::STATUS_COMPLETED)->sum('total_price'),
                'restaurants_count' => $restaurants->count(),
                'couriers_count' => $couriers->count(),
            ],
            'restaurants' => $restaurants,
            'couriers' => $couriers,
            'orders' => $orders,
        ]);
    }

    public function toggleVerifyRestaurant(Restaurant $restaurant): RedirectResponse
    {
        $restaurant->update(['is_verified' => ! $restaurant->is_verified]);

        return back()->with('success', "Status verifikasi {$restaurant->name} diperbarui.");
    }

    public function toggleVerifyCourier(User $user): RedirectResponse
    {
        abort_unless($user->isCourier(), 404);
        $user->update(['is_verified' => ! $user->is_verified]);

        return back()->with('success', "Status verifikasi kurir {$user->name} diperbarui.");
    }

    public function cancelDispute(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $this->orderService->cancelOrder($order, '[Admin] '.$validated['reason']);
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pesanan {$order->order_code} dibatalkan dan refund diproses bila non-tunai.");
    }
}
