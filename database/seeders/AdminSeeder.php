<?php

namespace Database\Seeders;

use App\Interfaces\WalletLedgerInterface;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = trim((string) config('admin.email', ''));
        $name = trim((string) config('admin.name', 'Admin Backoffice')) ?: 'Admin Backoffice';
        $plainPassword = (string) config('admin.password', '');

        if ($email === '') {
            if (app()->runningUnitTests()) {
                $email = 'admin@foodapp.test';
            } else {
                $this->command?->warn('AdminSeeder dilewati: variabel environment ADMIN_EMAIL belum diatur.');

                return;
            }
        }

        /** @var WalletLedgerInterface $walletService */
        $walletService = app(WalletLedgerInterface::class);

        $existingAdmin = User::where('email', $email)->first();

        $attributes = [
            'name' => $name,
            'role' => User::ROLE_ADMIN,
            'phone' => $existingAdmin?->phone ?? '081200000001',
            'address' => $existingAdmin?->address ?? 'Jl. Ahmad Yani No. 1, Pusat Kota',
            'latitude' => $existingAdmin?->latitude ?? -5.3971400,
            'longitude' => $existingAdmin?->longitude ?? 105.2667900,
            'is_online' => true,
            'is_verified' => true,
            'is_suspended' => false,
        ];

        if ($plainPassword !== '') {
            $attributes['password'] = Hash::make($plainPassword);
        } elseif (! $existingAdmin) {
            // Fallback hash acak kriptografis: tidak ada password lemah hardcoded di repositori publik.
            $attributes['password'] = Hash::make(Str::random(40));
            $this->command?->warn(
                "ADMIN_PASSWORD belum diatur. Akun admin ({$email}) dibuat dengan hash acak terkunci. "
                .'Set ADMIN_PASSWORD di environment variable lalu jalankan ulang AdminSeeder.'
            );
        }

        $admin = User::updateOrCreate(['email' => $email], $attributes);
        $walletService->getOrCreateUserWallet($admin);
    }
}
