<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class BootstrapAdminAccount extends Command
{
    protected $signature = 'sportmanager:bootstrap-admin';

    protected $description = 'Create or refresh the administrator account from server environment variables';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) config('services.bootstrap_admin.email')));
        $password = (string) config('services.bootstrap_admin.password');

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('ADMIN_EMAIL doit contenir une adresse courriel valide.');

            return self::FAILURE;
        }

        if (mb_strlen($password) < 12) {
            $this->error('ADMIN_PASSWORD doit contenir au moins 12 caractères.');

            return self::FAILURE;
        }

        $admin = User::firstOrNew(['email' => $email]);
        $admin->name = config('services.bootstrap_admin.name') ?: 'Administrateur';
        $admin->password = Hash::make($password);
        $admin->role = User::ROLE_ADMIN;
        $admin->email_verified_at ??= now();
        $admin->save();

        $this->info("Compte administrateur prêt pour {$email}.");

        return self::SUCCESS;
    }
}
