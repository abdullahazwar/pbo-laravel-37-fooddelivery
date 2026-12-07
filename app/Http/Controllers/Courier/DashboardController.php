<?php

namespace App\Http\Controllers\Courier;

use App\Exceptions\OrderException;
use App\Http\Controllers\Concerns\StreamsServerSentEvents;
use App\Http\Controllers\Controller;
use App\Interfaces\WalletLedgerInterface;
use App\Models\Order;
use App\Services\DispatchService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $courier = $request->user();
        $wallet = $this->walletService->getOrCreateUserWallet($courier);

        $priorityOffersCount = Order::whereNull('courier_id')
            ->where('status', Order::STATUS_SEARCHING_DRIVER)
            ->where('offered_courier_id', $courier->id)
            ->count();

        $completedCount = Order::where('courier_id', $courier->id)
            ->where('status', Order::STATUS_COMPLETED)
            ->count();

        return view('courier.dashboard', [
            'courier' => $courier,
            'priorityOffersCount' => $priorityOffersCount,
            'completedOrdersCount' => $completedCount,
            'wallet' => $wallet,
            'ledgers' => $wallet->ledgers()->limit(15)->get(),
            'withdrawals' => $courier->withdrawals()->latest()->limit(10)->get(),
            'totalEarnings' => $wallet->balance,
        ]);
    }

    public function orders(Request $request): View
    {
        $this->dispatchService->processTimeouts($this->orderService);

        $courier = $request->user();
        $wallet = $this->walletService->getOrCreateUserWallet($courier);

        $priorityOffers = Order::with(['restaurant', 'customer', 'items', 'payment'])
            ->whereNull('courier_id')
            ->where('status', Order::STATUS_SEARCHING_DRIVER)
            ->where('offered_courier_id', $courier->id)
            ->latest()
            ->get();

        $availableOrders = Order::with(['restaurant', 'customer', 'items', 'payment'])
            ->whereNull('courier_id')
            ->whereIn('status', [Order::STATUS_SEARCHING_DRIVER, Order::STATUS_PREPARING])
            ->where(function ($q) use ($courier): void {
                $q->whereNull('offered_courier_id')
                    ->orWhere('offer_expires_at', '<=', now())
                    ->orWhere('offered_courier_id', $courier->id);
            })
            ->latest()
            ->get()
            ->reject(fn (Order $o) => $priorityOffers->contains('id', $o->id))
            ->values();

        $myActiveOrders = Order::with(['restaurant', 'customer', 'items', 'payment', 'messages.sender'])
            ->where('courier_id', $courier->id)
            ->whereIn('status', Order::COURIER_ACTIVE_STATUSES)
            ->latest()
            ->get();

        return view('courier.orders', [
            'courier' => $courier,
            'priorityOffers' => $priorityOffers,
            'availableOrders' => $availableOrders,
            'myActiveOrders' => $myActiveOrders,
            'wallet' => $wallet,
        ]);
    }

    public function liveJson(Request $request): JsonResponse
    {
        $this->dispatchService->processTimeouts($this->orderService);

        return response()->json($this->buildCourierLivePayload($request));
    }

    public function stream(Request $request): StreamedResponse
    {
        $this->dispatchService->processTimeouts($this->orderService);

        return $this->sseResponse($this->buildCourierLivePayload($request), 'courier_update', 2500);
    }

    public function toggleOnline(Request $request): RedirectResponse
    {
        $courier = $request->user();
        if (! $courier->is_verified || $courier->is_suspended) {
            return back()->with('error', 'Akun kurir Anda belum diverifikasi atau sedang ditangguhkan oleh Admin.');
        }

        if ($courier->is_online) {
            $hasActive = Order::where('courier_id', $courier->id)
                ->whereIn('status', Order::COURIER_ACTIVE_STATUSES)
                ->exists();
            if ($hasActive) {
                return back()->with('error', 'Selesaikan tugas pengantaran aktif terlebih dahulu sebelum mengubah status ke Offline.');
            }
        }

        $nextOnline = ! $courier->is_online;
        $courier->update([
            'is_online' => $nextOnline,
            'last_gps_at' => $nextOnline ? now() : $courier->last_gps_at,
        ]);

        if ($nextOnline) {
            $unassignedOrders = Order::where('status', Order::STATUS_SEARCHING_DRIVER)
                ->whereNull('courier_id')
                ->whereNull('offered_courier_id')
                ->get();
            foreach ($unassignedOrders as $unassigned) {
                $this->dispatchService->dispatchNextCourier($unassigned);
            }
        }

        return back()->with('success', 'Status kurir sekarang: '.($courier->is_online ? 'Online (Siap Menerima Dispatch)' : 'Offline').'.');
    }

    public function claimOrder(Request $request, Order $order): RedirectResponse
    {
        try {
            $this->orderService->courierClaim($order, $request->user());
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Berhasil menerima order #{$order->order_code}. Segera menuju restoran!");
    }

    public function rejectOffer(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $this->dispatchService->rejectOffer($order, $request->user(), $validated['reason'] ?? null);
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Tawaran order #{$order->order_code} dilewati dan dilempar ke kurir online terdekat berikutnya.");
    }

    public function advanceOrder(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'pickup_proof_photo' => ['nullable', 'url:http,https', 'max:500'],
            'pickup_proof_file' => ['nullable', 'image', 'max:2048'],
            'delivery_proof_photo' => ['nullable', 'url:http,https', 'max:500'],
            'delivery_proof_file' => ['nullable', 'image', 'max:2048'],
        ]);

        $pickupUrl = $validated['pickup_proof_photo'] ?? null;
        if ($request->hasFile('pickup_proof_file')) {
            $pickupUrl = asset('storage/'.$request->file('pickup_proof_file')->store('proofs', 'public'));
        }

        $deliveryUrl = $validated['delivery_proof_photo'] ?? null;
        if ($request->hasFile('delivery_proof_file')) {
            $deliveryUrl = asset('storage/'.$request->file('delivery_proof_file')->store('proofs', 'public'));
        }

        try {
            $updated = $this->orderService->courierAdvanceStatus($order, $request->user(), [
                'pickup_proof_photo' => $pickupUrl,
                'delivery_proof_photo' => $deliveryUrl,
            ]);
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Status #{$updated->order_code} diperbarui menjadi: {$updated->statusLabel()}.");
    }

    public function updateLocation(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $this->orderService->updateCourierGps(
            $request->user(),
            (float) $validated['lat'],
            (float) $validated['lng']
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'lat' => (float) $validated['lat'],
                'lng' => (float) $validated['lng'],
                'recorded_at' => now()->format('H:i:s'),
            ]);
        }

        return back()->with('success', 'Titik koordinat GPS kurir berhasil disiarkan ke peta pelanggan.');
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

        return back()->with('success', "Penarikan pendapatan {$wd->reference_code} sebesar Rp ".number_format($wd->amount, 0, ',', '.').' berhasil diproses!');
    }

    private function buildCourierLivePayload(Request $request): array
    {
        $courier = $request->user();
        $wallet = $this->walletService->getOrCreateUserWallet($courier);

        $offers = Order::with(['restaurant', 'customer'])
            ->whereNull('courier_id')
            ->where('status', Order::STATUS_SEARCHING_DRIVER)
            ->where('offered_courier_id', $courier->id)
            ->get();

        $active = Order::with(['restaurant', 'customer', 'messages.sender'])
            ->where('courier_id', $courier->id)
            ->whereIn('status', Order::COURIER_ACTIVE_STATUSES)
            ->get();

        return [
            'is_online' => $courier->is_online,
            'wallet_balance' => $wallet->balance,
            'lat' => $courier->latitude,
            'lng' => $courier->longitude,
            'last_gps_at' => $courier->last_gps_at?->format('H:i:s'),
            'offers' => $offers->map(fn (Order $o): array => [
                'id' => $o->id,
                'order_code' => $o->order_code,
                'restaurant_name' => $o->restaurant?->name,
                'restaurant_address' => $o->restaurant?->address,
                'delivery_address' => $o->delivery_address,
                'net_earning' => max(0, $o->delivery_fee + $o->tip_amount - $o->driver_commission),
                'remaining_seconds' => $o->offer_expires_at
                    ? max(0, (int) now()->diffInSeconds($o->offer_expires_at, false))
                    : 0,
            ])->values()->all(),
            'active_orders' => $active->map(fn (Order $o): array => [
                'id' => $o->id,
                'order_code' => $o->order_code,
                'status' => $o->status,
                'status_label' => $o->statusLabel(),
                'food_ready' => $o->food_ready_at !== null,
                'messages_count' => $o->messages->count(),
            ])->values()->all(),
        ];
    }
}
