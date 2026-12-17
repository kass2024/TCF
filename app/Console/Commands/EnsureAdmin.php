<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class EnsureAdmin extends Command
{
    protected $signature = 'app:ensure-admin';

    protected $description = 'Create or promote the administrator account from ADMIN_EMAIL and ADMIN_PASSWORD';

    public function handle(): int
    {
        $email = trim((string) env('ADMIN_EMAIL'));
        $password = (string) env('ADMIN_PASSWORD');

        if ($email === '' || $password === '') {
            $this->info('ADMIN_EMAIL / ADMIN_PASSWORD are not set: no administrator created.');

            return self::SUCCESS;
        }

        if (strlen($password) < 10) {
            $this->error('ADMIN_PASSWORD must contain at least 10 characters.');

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->name = $user->name ?: 'Administrateur';
        $user->role = 'admin';

        if (! $user->exists || ! Hash::check($password, $user->password)) {
            $user->password = $password;
        }

        $user->save();

        $this->info('Administrator ready for '.$email.'.');

        return self::SUCCESS;
    }
}
