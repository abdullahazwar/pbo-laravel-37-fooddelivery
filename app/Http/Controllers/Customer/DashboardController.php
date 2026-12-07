<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Interfaces\WalletLedgerInterface;
use App\Models\Order;
use App\Models\Payment;
use App\Services\DispatchService;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly WalletLedgerInterface $walletService,
        private readonly DispatchService $dispatchService,
    ) {}

    public function index(Request $request): View
    {
        $this->dispatchService->processTimeouts($this->orderService);

        $user = $request->user();
        $wallet = $this->walletService->getOrCreateUserWallet($user);

        $orders = Order::with(['restaurant', 'courier', 'payment', 'items', 'review', 'dispute'])
            ->where('customer_id', $user->id)
            ->latest()
            ->get();

        $activeOrders = $orders->filter->isActive()->values();
        $pastOrdersCount = $orders->reject->isActive()->count();
        $defaultPaymentLabel = $user->default_payment_method
            ? (Payment::METHODS[$user->default_payment_method] ?? strtoupper($user->default_payment_method))
            : 'Otomatis (AntarPay jika cukup / QRIS)';

        return view('customer.dashboard', [
            'user' => $user,
            'wallet' => $wallet,
            'ledgers' => $wallet->ledgers()->limit(10)->get(),
            'activeOrders' => $activeOrders,
            'pastOrdersCount' => $pastOrdersCount,
            'defaultPaymentLabel' => $defaultPaymentLabel,
        ]);
    }
}
