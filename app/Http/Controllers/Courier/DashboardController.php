<?php

namespace App\Http\Controllers\Courier;

use App\Exceptions\OrderException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function index(Request $request): View
    {
        $courier = $request->user();

        $availableOrders = Order::with(['restaurant', 'customer', 'items', 'payment'])
            ->whereNull('courier_id')
            ->where('status', Order::STATUS_PREPARING)
            ->latest()
            ->get();

        $myActiveOrders = Order::with(['restaurant', 'customer', 'items', 'payment'])
            ->where('courier_id', $courier->id)
            ->whereIn('status', [Order::STATUS_DRIVER_ASSIGNED, Order::STATUS_ON_DELIVERY])
            ->latest()
            ->get();

        $completedOrders = Order::with(['restaurant', 'customer'])
            ->where('courier_id', $courier->id)
            ->where('status', Order::STATUS_COMPLETED)
            ->latest()
            ->get();

        return view('courier.dashboard', [
            'courier' => $courier,
            'availableOrders' => $availableOrders,
            'myActiveOrders' => $myActiveOrders,
            'completedOrders' => $completedOrders,
            'totalEarnings' => $completedOrders->sum('delivery_fee'),
        ]);
    }

    public function toggleOnline(Request $request): RedirectResponse
    {
        $courier = $request->user();
        if (! $courier->is_verified) {
            return back()->with('error', 'Akun kurir Anda belum diverifikasi oleh Admin.');
        }

        $courier->update(['is_online' => ! $courier->is_online]);

        return back()->with('success', 'Status kurir sekarang: '.($courier->is_online ? 'Online' : 'Offline').'.');
    }

    public function claimOrder(Request $request, Order $order): RedirectResponse
    {
        try {
            $this->orderService->courierClaim($order, $request->user());
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Berhasil mengambil tugas pengantaran {$order->order_code}.");
    }

    public function advanceOrder(Request $request, Order $order): RedirectResponse
    {
        try {
            $updated = $this->orderService->courierAdvanceStatus($order, $request->user());
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Status {$updated->order_code} diperbarui menjadi {$updated->statusLabel()}.");
    }
}
