<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('medibridge:create-admin {email} {--name=MediBridge Admin} {--phone=}', function () {
    $password = $this->secret('Choose a password (minimum 8 characters)');

    if (! $password || mb_strlen($password) < 8) {
        $this->error('The password must contain at least 8 characters.');

        return 1;
    }

    $admin = User::updateOrCreate(['email' => $this->argument('email')], [
        'name' => $this->option('name'),
        'phone' => $this->option('phone') ?: null,
        'role' => 'admin',
        'password' => Hash::make($password),
    ]);

    $this->info("Admin account ready: {$admin->email}");

    return 0;
})->purpose('Create or promote a MediBridge administrator');
