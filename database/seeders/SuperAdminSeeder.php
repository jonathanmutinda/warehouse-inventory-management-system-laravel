<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class SuperAdminSeeder extends Seeder
{
    /**
     * Seed or update the initial Super Admin user.
     */
    public function run(): void
    {
        $name = trim((string) config('seeding.super_admin.name', 'Super Admin')) ?: 'Super Admin';
        $email = trim((string) config('seeding.super_admin.email'));
        $password = (string) config('seeding.super_admin.password');

        $oldEmail = 'admin@stockpilot.test';

        if ($email === '') {
            throw new RuntimeException(
                'SEED_SUPER_ADMIN_EMAIL is required.'
            );
        }

        if ($password === '') {
            throw new RuntimeException(
                'SEED_SUPER_ADMIN_PASSWORD is required.'
            );
        }

        DB::transaction(function () use ($name, $email, $password, $oldEmail) {

            $role = Role::query()
                ->where('slug', 'super-admin')
                ->where('is_active', true)
                ->first();

            if (! $role) {
                throw new RuntimeException(
                    'The active super-admin role was not found. Run RoleSeeder first.'
                );
            }

            $hasEmailVerifiedAt = Schema::hasColumn(
                'users',
                'email_verified_at'
            );

            // Find the existing account using either the old or new email.
            $user = User::query()
                ->whereIn('email', [$oldEmail, $email])
                ->lockForUpdate()
                ->first();

            // Do not overwrite a different user's account.
            if ($user && $user->email !== $oldEmail && $user->email !== $email) {
                throw new RuntimeException(
                    'The configured Super Admin email belongs to another account.'
                );
            }

            $attributes = [
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
            ];

            if ($hasEmailVerifiedAt && ! $user?->email_verified_at) {
                $attributes['email_verified_at'] = now();
            }

            if ($user) {
                $user->forceFill($attributes)->save();
            } else {
                $user = new User();
                $user->forceFill($attributes)->save();
            }

            $user->roles()->syncWithoutDetaching([$role->id]);
        });
    }
}
