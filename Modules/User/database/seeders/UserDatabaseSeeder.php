<?php

namespace Modules\User\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Role\Models\Role;
use Modules\User\Models\User;

class UserDatabaseSeeder extends Seeder
{
    /**
     * Hash of the development password. Only used on a developer's machine.
     */
    public const STOCK_PASSWORD_HASH = '$2y$10$l3I4AT/nB7xVAFZdhFkLCOKRxN6Njhs1DRd7prsTY8v4HyZgcBGsW';

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Only for a new installation.
        if (User::query()->exists()) {
            return;
        }

        // A developer's machine keeps the CMS's stock account. Anywhere else the account gets its
        // own email (INSTALL_ADMIN_EMAIL) and a password that is shown once.
        $local = app()->environment('local');
        $password = $local ? null : Str::password(16, symbols: false);
        $email = $local ? 'admin@gmail.com' : (string) config('user.install_admin_email');

        User::insert([
            [
                'role_id' => Role::where('slug', 'master_admin')->value('id') ?? 1,
                'name' => 'Admin',
                'email' => $email,
                'email_verified_at' => null,
                'password' => $password ? Hash::make($password) : self::STOCK_PASSWORD_HASH,
                'status' => '1',
                'remember_token' => null,
                'deleted_at' => null,
                'created_at' => '2020-10-31 06:09:26',
                'updated_at' => '2021-01-12 12:02:22',
            ],

        ]);

        if ($password) {
            $this->command?->warn("Admin account: {$email} / {$password}  (shown once: change it after signing in)");
        }
    }
}
