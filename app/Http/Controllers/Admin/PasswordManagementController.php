<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\OrderException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountDeletionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PasswordManagementController extends Controller
{
    private const MANAGEABLE_ROLES = [
        User::ROLE_CUSTOMER,
        User::ROLE_MERCHANT,
        User::ROLE_COURIER,
    ];

    public function __construct(
        private readonly AccountDeletionService $accountDeletionService,
    ) {}

    public function index(Request $request): View
    {
        $roleFilter = (string) $request->query('role', 'all');
        $search = trim((string) $request->query('q', ''));

        $usersQuery = User::with('restaurant')
            ->whereIn('role', self::MANAGEABLE_ROLES)
            ->orderBy('role')
            ->orderBy('name');

        if (in_array($roleFilter, self::MANAGEABLE_ROLES, true)) {
            $usersQuery->where('role', $roleFilter);
        }

        if ($search !== '') {
            $usersQuery->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhereHas('restaurant', fn ($q) => $q->where('name', 'like', "%{$search}%"));
            });
        }

        return view('admin.passwords', [
            'users' => $usersQuery->limit(150)->get(),
            'activeRole' => in_array($roleFilter, self::MANAGEABLE_ROLES, true) ? $roleFilter : 'all',
            'search' => $search,
            'stats' => [
                'total' => User::whereIn('role', self::MANAGEABLE_ROLES)->count(),
                'customers' => User::where('role', User::ROLE_CUSTOMER)->count(),
                'merchants' => User::where('role', User::ROLE_MERCHANT)->count(),
                'couriers' => User::where('role', User::ROLE_COURIER)->count(),
            ],
        ]);
    }

    public function reset(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 403, 'Password akun Admin tidak dapat direset melalui panel ini.');

        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'new_password.required' => 'Password baru wajib diisi.',
            'new_password.min' => 'Password baru minimal 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user->update([
            'password' => Hash::make($validated['new_password']),
        ]);

        return back()->with('success', "Password akun {$user->name} ({$user->email}) berhasil diatur ulang.");
    }

    public function destroyUser(User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 403, 'Akun Admin tidak dapat dihapus melalui panel ini.');

        $identity = "{$user->name} ({$user->email})";

        try {
            $this->accountDeletionService->deleteAccount($user);
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Akun {$identity} berhasil dihapus secara permanen.");
    }
}
