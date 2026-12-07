<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        return $this->redirectByRole($request->user());
    }

    public function showRegister(Request $request): View
    {
        $defaultRole = in_array($request->query('role'), ['customer', 'merchant', 'courier'], true)
            ? $request->query('role')
            : 'customer';

        return view('auth.register', [
            'defaultRole' => $defaultRole,
            'categories' => Restaurant::CATEGORIES,
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'role' => ['required', 'in:customer,merchant,courier'],
            'restaurant_name' => ['required_if:role,merchant', 'nullable', 'string', 'max:120'],
            'restaurant_category' => ['nullable', 'string', 'max:60'],
            'restaurant_address' => ['required_if:role,merchant', 'nullable', 'string', 'max:255'],
        ]);

        $role = $validated['role'];
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'role' => $role,
            'address' => $validated['restaurant_address'] ?? 'Jl. Ahmad Yani No. 12',
            'latitude' => -5.3971400,
            'longitude' => 105.2667900,
            'is_online' => $role === User::ROLE_COURIER,
            'is_verified' => true,
        ]);

        if ($role === User::ROLE_MERCHANT) {
            $name = $validated['restaurant_name'];
            Restaurant::create([
                'user_id' => $user->id,
                'name' => $name,
                'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
                'category' => $validated['restaurant_category'] ?? 'Nasi & Lauk',
                'address' => $validated['restaurant_address'],
                'phone' => $validated['phone'],
                'latitude' => -5.3971400,
                'longitude' => 105.2667900,
                'is_open' => true,
                'is_verified' => true,
            ]);
        }

        Auth::login($user);

        return $this->redirectByRole($user);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function redirectByRole(User $user): RedirectResponse
    {
        return match ($user->role) {
            User::ROLE_MERCHANT => redirect()->route('merchant.dashboard'),
            User::ROLE_COURIER => redirect()->route('courier.dashboard'),
            User::ROLE_ADMIN => redirect()->route('admin.dashboard'),
            default => redirect()->route('home'),
        };
    }
}
