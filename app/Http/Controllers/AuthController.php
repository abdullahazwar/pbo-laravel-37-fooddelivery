<?php

namespace App\Http\Controllers;

use App\Interfaces\WalletLedgerInterface;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private readonly WalletLedgerInterface $walletService) {}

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

        if ($request->user()->is_suspended) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'Akun Anda sedang ditangguhkan (suspended) oleh Admin.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        return $this->redirectByRole($request->user());
    }

    public function showRegister(Request $request): View|RedirectResponse
    {
        $requestedRole = $request->query('role');
        if ($requestedRole === User::ROLE_COURIER) {
            return redirect()->route('partner.register', ['role' => User::ROLE_COURIER]);
        }
        if ($requestedRole === User::ROLE_MERCHANT) {
            return redirect()->route('partner.register', ['role' => User::ROLE_MERCHANT]);
        }

        return view('auth.register', [
            'defaultRole' => User::ROLE_CUSTOMER,
            'categories' => Restaurant::CATEGORIES,
        ]);
    }

    public function showPartnerRegister(Request $request): View
    {
        $requested = $request->query('role') ?? $request->query('daftar');
        $defaultRole = match ($requested) {
            User::ROLE_MERCHANT, 'mitra' => User::ROLE_MERCHANT,
            default => User::ROLE_COURIER,
        };

        return view('auth.partner-register', [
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
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'in:customer,merchant,courier'],
            'vehicle_plate' => ['nullable', 'string', 'max:30'],
            'restaurant_name' => ['required_if:role,merchant', 'nullable', 'string', 'max:120'],
            'restaurant_category' => ['nullable', Rule::in(Restaurant::CATEGORIES)],
            'restaurant_address' => ['required_if:role,merchant', 'nullable', 'string', 'max:255'],
        ]);

        $defaultLoc = config('delivery.default_location');
        $role = $validated['role'];

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'role' => $role,
            'address' => $validated['restaurant_address'] ?? $defaultLoc['address'],
            'latitude' => $defaultLoc['lat'],
            'longitude' => $defaultLoc['lng'],
            'vehicle_plate' => $role === User::ROLE_COURIER ? ($validated['vehicle_plate'] ?? 'BE 1000 AR') : null,
            'is_online' => false,
            'is_verified' => $role === User::ROLE_CUSTOMER,
            'is_suspended' => false,
        ]);

        $this->walletService->getOrCreateUserWallet($user);

        if ($role === User::ROLE_MERCHANT) {
            $name = $validated['restaurant_name'];
            Restaurant::create([
                'user_id' => $user->id,
                'name' => $name,
                'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
                'category' => $validated['restaurant_category'] ?? Restaurant::CATEGORIES[0],
                'address' => $validated['restaurant_address'],
                'phone' => $validated['phone'],
                'latitude' => $defaultLoc['lat'],
                'longitude' => $defaultLoc['lng'],
                'is_open' => true,
                'is_verified' => false,
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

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
