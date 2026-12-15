<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\OrderException;
use App\Http\Controllers\Concerns\StreamsServerSentEvents;
use App\Http\Controllers\Controller;
use App\Interfaces\WalletLedgerInterface;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use App\Models\Voucher;
use App\Models\Wallet;
use App\Models\WalletLedger;
use App\Services\AdminAnalyticsService;
use App\Services\DispatchService;
use App\Services\OrderService;
use App\Services\PlatformConfigService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    use StreamsServerSentEvents;

    public function __construct(
        private readonly OrderService $orderService,
        private readonly WalletLedgerInterface $walletService,
        private readonly DispatchService $dispatchService,
        private readonly PlatformConfigService $configService,
        private readonly AdminAnalyticsService $analyticsService,
    ) {}

    public function index(): View
    {
        $this->dispatchService->processTimeouts($this->orderService);

        $escrowWallet = $this->walletService->getOrCreateSystemWallet(Wallet::SYSTEM_ESCROW);
        $revenueWallet = $this->walletService->getOrCreateSystemWallet(Wallet::SYSTEM_REVENUE);

        $platformLedgers = WalletLedger::with(['wallet.user', 'order'])
            ->latest('id')
            ->limit(25)
            ->get();

        return view('admin.dashboard', [
            'stats' => [
                'total_orders' => Order::count(),
                'active_orders' => Order::whereIn('status', Order::ACTIVE_STATUSES)->count(),
                'open_disputes' => Dispute::where('status', Dispute::STATUS_OPEN)->count(),
                'held_orders' => Order::where('escrow_status', Order::ESCROW_HELD)->count(),
                'total_revenue' => Order::where('status', Order::STATUS_COMPLETED)->sum('total_price'),
                'escrow_balance' => $escrowWallet->balance,
                'platform_revenue' => $revenueWallet->balance,
                'restaurants_count' => Restaurant::count(),
                'couriers_count' => User::where('role', User::ROLE_COURIER)->count(),
            ],
            'salesAnalytics' => $this->analyticsService->buildAllPeriods(),
            'platformLedgers' => $platformLedgers,
        ]);
    }

    public function analyticsJson(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'period' => ['nullable', 'in:daily,weekly,monthly'],
            'window' => ['nullable', 'integer', 'in:4,6,7,8,12,14,30'],
        ]);

        $period = (string) ($validated['period'] ?? AdminAnalyticsService::PERIOD_DAILY);
        $window = isset($validated['window']) ? (int) $validated['window'] : null;

        return response()->json($this->analyticsService->buildSeries($period, $window));
    }

    public function orders(Request $request): View
    {
        $this->dispatchService->processTimeouts($this->orderService);

        $filter = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));

        $ordersQuery = Order::with(['customer', 'restaurant', 'courier', 'payment', 'statusLogs', 'dispute'])
            ->latest();

        if ($filter === 'active') {
            $ordersQuery->whereIn('status', Order::ACTIVE_STATUSES);
        } elseif ($filter === 'completed') {
            $ordersQuery->where('status', Order::STATUS_COMPLETED);
        } elseif ($filter === 'disputed') {
            $ordersQuery->where('status', Order::STATUS_DISPUTED);
        } elseif ($filter === 'cancelled') {
            $ordersQuery->whereIn('status', Order::CANCELLED_STATUSES);
        }

        if ($search !== '') {
            $ordersQuery->where(function ($query) use ($search): void {
                $query->where('order_code', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('restaurant', fn ($q) => $q->where('name', 'like', "%{$search}%"));
            });
        }

        return view('admin.orders', [
            'orders' => $ordersQuery->limit(100)->get(),
            'activeFilter' => in_array($filter, ['all', 'active', 'completed', 'disputed', 'cancelled'], true) ? $filter : 'all',
            'search' => $search,
            'stats' => [
                'total_orders' => Order::count(),
                'active_orders' => Order::whereIn('status', Order::ACTIVE_STATUSES)->count(),
                'completed_orders' => Order::where('status', Order::STATUS_COMPLETED)->count(),
                'cancelled_orders' => Order::whereIn('status', Order::CANCELLED_STATUSES)->count(),
            ],
        ]);
    }

    public function partners(): View
    {
        $restaurants = Restaurant::with('owner.wallet')->latest()->get();
        $couriers = User::with('wallet')->where('role', User::ROLE_COURIER)->latest()->get();
        $vouchers = Voucher::latest()->get();

        return view('admin.partners', [
            'restaurants' => $restaurants,
            'couriers' => $couriers,
            'vouchers' => $vouchers,
            'adminSettings' => [
                'base_fee' => $this->configService->getBaseFee(),
                'per_km_fee' => $this->configService->getPerKmFee(),
                'max_radius_km' => $this->configService->getMaxRadiusKm(),
                'service_fee' => $this->configService->getServiceFee(),
                'merchant_commission_percent' => $this->configService->getMerchantCommissionPercent(),
                'driver_commission_percent' => $this->configService->getDriverCommissionPercent(),
                'merchant_accept_timeout_sec' => $this->configService->getMerchantAcceptTimeoutSec(),
                'driver_offer_timeout_sec' => $this->configService->getDriverOfferTimeoutSec(),
            ],
            'stats' => [
                'restaurants_total' => $restaurants->count(),
                'restaurants_verified' => $restaurants->where('is_verified', true)->count(),
                'couriers_total' => $couriers->count(),
                'couriers_verified' => $couriers->where('is_verified', true)->count(),
                'couriers_online' => $couriers->where('is_online', true)->count(),
                'vouchers_total' => $vouchers->count(),
                'vouchers_active' => $vouchers->where('is_active', true)->count(),
            ],
        ]);
    }

    public function complaints(): View
    {
        $this->dispatchService->processTimeouts($this->orderService);

        $escrowWallet = $this->walletService->getOrCreateSystemWallet(Wallet::SYSTEM_ESCROW);

        $heldOrders = Order::with(['customer', 'restaurant', 'courier', 'payment', 'dispute', 'statusLogs'])
            ->where('escrow_status', Order::ESCROW_HELD)
            ->latest()
            ->get();

        $disputes = Dispute::with(['order.customer', 'order.restaurant', 'order.courier', 'order.statusLogs', 'order.messages.sender', 'reporter', 'admin'])
            ->orderByRaw("CASE WHEN status = 'OPEN' THEN 0 ELSE 1 END")
            ->latest()
            ->get();

        return view('admin.complaints', [
            'heldOrders' => $heldOrders,
            'disputes' => $disputes,
            'stats' => [
                'escrow_balance' => $escrowWallet->balance,
                'held_orders_count' => $heldOrders->count(),
                'open_disputes' => $disputes->where('status', Dispute::STATUS_OPEN)->count(),
                'resolved_disputes' => $disputes->where('status', '!=', Dispute::STATUS_OPEN)->count(),
            ],
        ]);
    }

    public function confirmEscrow(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:release,refund'],
            'admin_note' => ['required', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->orderService->adminConfirmEscrow(
                $order,
                $request->user(),
                $validated['decision'],
                $validated['admin_note']
            );
        } catch (OrderException|InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $actionLabel = $validated['decision'] === 'release'
            ? 'dikonfirmasi dan dicairkan (Settlement) ke mitra'
            : 'dibatalkan dan dikembalikan (Refund) ke saldo pelanggan';

        return back()->with('success', "Dana tertahan pesanan #{$updated->order_code} berhasil {$actionLabel}.");
    }

    public function liveJson(): JsonResponse
    {
        $this->dispatchService->processTimeouts($this->orderService);

        return response()->json($this->buildAdminLivePayload());
    }

    public function stream(): StreamedResponse
    {
        $this->dispatchService->processTimeouts($this->orderService);

        return $this->sseResponse($this->buildAdminLivePayload(), 'admin_update', 3000);
    }

    public function toggleVerifyRestaurant(Restaurant $restaurant): RedirectResponse
    {
        $nextVerified = ! $restaurant->is_verified;
        $restaurant->update(['is_verified' => $nextVerified]);
        $restaurant->owner?->update(['is_verified' => $nextVerified]);

        return back()->with('success', "Status verifikasi {$restaurant->name} diperbarui.");
    }

    public function toggleSuspendRestaurant(Restaurant $restaurant): RedirectResponse
    {
        $owner = $restaurant->owner;
        abort_unless($owner, 404);

        $nextSuspended = ! $owner->is_suspended;
        $owner->update(['is_suspended' => $nextSuspended]);
        if ($nextSuspended) {
            $restaurant->update(['is_open' => false]);
        }

        return back()->with('success', "Akun mitra {$restaurant->name} ".($nextSuspended ? 'ditangguhkan (Suspended).' : 'diaktifkan kembali.'));
    }

    public function toggleVerifyCourier(User $user): RedirectResponse
    {
        abort_unless($user->isCourier(), 404);
        $user->update(['is_verified' => ! $user->is_verified]);

        return back()->with('success', "Status verifikasi kurir {$user->name} diperbarui.");
    }

    public function toggleSuspendCourier(User $user): RedirectResponse
    {
        abort_unless($user->isCourier(), 404);
        $nextSuspended = ! $user->is_suspended;
        $user->update([
            'is_suspended' => $nextSuspended,
            'is_online' => $nextSuspended ? false : $user->is_online,
        ]);

        return back()->with('success', "Akun kurir {$user->name} ".($nextSuspended ? 'ditangguhkan (Suspended).' : 'diaktifkan kembali.'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'base_fee' => ['required', 'integer', 'min:0', 'max:100000'],
            'per_km_fee' => ['required', 'integer', 'min:0', 'max:50000'],
            'max_radius_km' => ['required', 'numeric', 'min:1', 'max:100'],
            'service_fee' => ['required', 'integer', 'min:0', 'max:50000'],
            'merchant_commission_percent' => ['required', 'integer', 'min:0', 'max:80'],
            'driver_commission_percent' => ['required', 'integer', 'min:0', 'max:80'],
            'merchant_accept_timeout_sec' => ['required', 'integer', 'min:30', 'max:3600'],
            'driver_offer_timeout_sec' => ['required', 'integer', 'min:15', 'max:600'],
        ]);

        try {
            $this->configService->updateSettings($validated);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Konfigurasi tarif ongkir, komisi platform, dan timer dispatch berhasil disimpan.');
    }

    public function storeVoucher(Request $request): RedirectResponse
    {
        $validated = $this->validateVoucherPayload($request);
        $validated['code'] = strtoupper($validated['code']);
        $validated['max_discount'] = $validated['discount_type'] === Voucher::TYPE_PERCENTAGE
            ? ($validated['max_discount'] ?? null)
            : null;
        $validated['is_active'] = true;

        Voucher::create($validated);

        return back()->with('success', "Voucher promo {$validated['code']} berhasil diterbitkan!");
    }

    public function updateVoucher(Request $request, Voucher $voucher): RedirectResponse
    {
        $validated = $this->validateVoucherPayload($request, $voucher);
        $validated['code'] = strtoupper($validated['code']);
        $validated['max_discount'] = $validated['discount_type'] === Voucher::TYPE_PERCENTAGE
            ? ($validated['max_discount'] ?? null)
            : null;

        $voucher->update($validated);

        return back()->with('success', "Voucher promo {$voucher->code} berhasil diperbarui.");
    }

    public function toggleVoucher(Voucher $voucher): RedirectResponse
    {
        $voucher->update(['is_active' => ! $voucher->is_active]);

        return back()->with('success', "Status voucher {$voucher->code} diubah menjadi ".($voucher->is_active ? 'Aktif' : 'Nonaktif').'.');
    }

    public function destroyVoucher(Voucher $voucher): RedirectResponse
    {
        $code = $voucher->code;
        $voucher->delete();

        return back()->with('success', "Voucher promo {$code} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateVoucherPayload(Request $request, ?Voucher $ignore = null): array
    {
        $codeRule = Rule::unique('vouchers', 'code');
        if ($ignore) {
            $codeRule->ignore($ignore->id);
        }

        return $request->validate([
            'code' => ['required', 'string', 'max:40', 'alpha_dash', $codeRule],
            'title' => ['required', 'string', 'max:120'],
            'discount_type' => ['required', 'in:fixed,percentage'],
            'discount_value' => [
                'required',
                'integer',
                'min:1',
                Rule::when($request->input('discount_type') === Voucher::TYPE_PERCENTAGE, ['max:100']),
            ],
            'max_discount' => ['nullable', 'integer', 'min:0'],
            'min_order' => ['required', 'integer', 'min:0'],
            'quota' => ['required', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
        ]);
    }

    public function resolveDispute(Request $request, Dispute $dispute): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:refund,release'],
            'admin_note' => ['required', 'string', 'max:500'],
        ]);

        try {
            $order = $this->orderService->resolveDispute(
                $dispute,
                $request->user(),
                $validated['decision'],
                $validated['admin_note']
            );
        } catch (OrderException|InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $actionLabel = $validated['decision'] === 'refund'
            ? 'disetujui Refund penuh ke saldo pelanggan'
            : 'ditolak dan dana diteruskan (Settlement) ke mitra';

        return back()->with('success', "Dispute pesanan #{$order->order_code} {$actionLabel}.");
    }

    public function cancelDispute(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $this->orderService->systemCancel($order, '[Admin] '.$validated['reason'], $request->user());
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pesanan {$order->order_code} dibatalkan paksa oleh Admin dan dana Escrow telah dikembalikan.");
    }

    private function buildAdminLivePayload(): array
    {
        $escrowWallet = $this->walletService->getOrCreateSystemWallet(Wallet::SYSTEM_ESCROW);
        $revenueWallet = $this->walletService->getOrCreateSystemWallet(Wallet::SYSTEM_REVENUE);

        $activeOrders = Order::with(['customer', 'restaurant', 'courier'])
            ->whereIn('status', Order::ACTIVE_STATUSES)
            ->latest()
            ->limit(25)
            ->get();

        return [
            'total_orders' => Order::count(),
            'active_orders_count' => Order::whereIn('status', Order::ACTIVE_STATUSES)->count(),
            'open_disputes_count' => Dispute::where('status', Dispute::STATUS_OPEN)->count(),
            'escrow_balance' => $escrowWallet->balance,
            'platform_revenue' => $revenueWallet->balance,
            'active_orders' => $activeOrders->map(fn (Order $o): array => [
                'id' => $o->id,
                'order_code' => $o->order_code,
                'status' => $o->status,
                'status_label' => $o->statusLabel(),
                'customer' => $o->customer?->name,
                'restaurant' => $o->restaurant?->name,
                'courier' => $o->courier?->name ?? 'Belum ditugaskan',
                'total_price' => $o->total_price,
                'escrow_status' => $o->escrow_status,
            ])->values()->all(),
        ];
    }
}
