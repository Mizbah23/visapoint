<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('admin:create {email}', function (string $email): int {
    $email = strtolower(trim($email));
    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        $this->error('Enter a valid email address.');

        return 1;
    }

    if (User::query()->where('email', $email)->exists()) {
        $this->error('This email already has an account.');

        return 1;
    }

    $password = $this->secret('Admin password (at least 8 characters)');
    if (mb_strlen($password ?? '') < 8 || strlen($password) > 72 || $password !== $this->secret('Confirm password')) {
        $this->error('Passwords must match, contain at least 8 characters, and fit within 72 bytes.');

        return 1;
    }

    $admin = new User(['name' => 'AirVisaMate Admin', 'email' => $email, 'password' => $password]);
    $admin->is_admin = true;
    $admin->save();

    $this->info('Admin account created.');

    return 0;
})->purpose('Create an AirVisaMate administrator');
