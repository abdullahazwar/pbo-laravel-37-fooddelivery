<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderException;
use App\Models\Payment;
use App\Services\AccountDeletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        private readonly AccountDeletionService $accountDeletionService,
    ) {}

    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('settings.edit', [
            'user' => $user,
            'paymentMethods' => Payment::METHODS,
            'currentDefault' => $user->default_payment_method ?? 'antarpay',
        ]);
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

    public function destroyAccount(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->isAdmin(), 403, 'Akun Admin tidak dapat dihapus.');

        $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
        ], [
            'current_password.required' => 'Masukkan password akun Anda untuk mengonfirmasi penghapusan.',
            'current_password.current_password' => 'Password konfirmasi tidak sesuai.',
        ]);

        try {
            $this->accountDeletionService->deleteAccount($user);
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Akun Anda berhasil dihapus secara permanen.');
    }
}
