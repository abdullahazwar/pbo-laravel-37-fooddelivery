<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Restaurant;
use App\Models\User;
use App\Models\Voucher;
use App\Services\PlatformConfigService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        private readonly PlatformConfigService $configService,
    ) {}

    public function edit(Request $request): View
    {
        $user = $request->user();

        $viewData = [
            'user' => $user,
            'paymentMethods' => Payment::METHODS,
            'currentDefault' => $user->default_payment_method ?? 'antarpay',
        ];

        if ($user->isAdmin()) {
            $viewData['adminSettings'] = [
                'base_fee' => $this->configService->getBaseFee(),
                'per_km_fee' => $this->configService->getPerKmFee(),
                'max_radius_km' => $this->configService->getMaxRadiusKm(),
                'service_fee' => $this->configService->getServiceFee(),
                'merchant_commission_percent' => $this->configService->getMerchantCommissionPercent(),
                'driver_commission_percent' => $this->configService->getDriverCommissionPercent(),
                'merchant_accept_timeout_sec' => $this->configService->getMerchantAcceptTimeoutSec(),
                'driver_offer_timeout_sec' => $this->configService->getDriverOfferTimeoutSec(),
            ];
            $viewData['vouchers'] = Voucher::latest()->get();
            $viewData['restaurants'] = Restaurant::with('owner.wallet')->latest()->get();
            $viewData['couriers'] = User::with('wallet')->where('role', User::ROLE_COURIER)->latest()->get();
        }

        return view('settings.edit', $viewData);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Password akun berhasil diperbarui.');
    }

    public function updatePaymentMethod(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isCustomer(), 403);

        $validated = $request->validate([
            'default_payment_method' => ['required', 'string', Rule::in(array_keys(Payment::METHODS))],
        ]);

        $request->user()->update([
            'default_payment_method' => $validated['default_payment_method'],
        ]);

        return back()->with('success', 'Metode pembayaran default berhasil disimpan.');
    }

    public function updateWithdrawal(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isMerchant() || $request->user()->isCourier(), 403);

        $validated = $request->validate([
            'default_bank_name' => ['required', 'string', 'max:60'],
            'default_account_number' => ['required', 'string', 'max:50'],
            'default_account_holder' => ['required', 'string', 'max:120'],
        ]);

        $request->user()->update($validated);

        return back()->with('success', 'Penarikan default berhasil disimpan.');
    }
}
