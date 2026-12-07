<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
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
        $validated = $request->validate([
            'default_payment_method' => ['required', 'string', Rule::in(array_keys(Payment::METHODS))],
        ]);

        $request->user()->update([
            'default_payment_method' => $validated['default_payment_method'],
        ]);

        return back()->with('success', 'Metode pembayaran default berhasil disimpan.');
    }
}
