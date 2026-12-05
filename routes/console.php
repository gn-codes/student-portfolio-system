<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('app:create-admin', function () {
    $data = [
        'name' => $this->ask('Admin name (use a fictional name)'),
        'email' => $this->ask('Admin email (example: admin@example.com)'),
        'password' => $this->secret('Password (at least 8 characters, hidden while typing)'),
    ];

    $validator = Validator::make($data, [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'string', 'min:8'],
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    $user = new User($data);
    $user->role = User::ROLE_ADMIN;
    $user->save();

    $this->info('Admin account created.');

    return 0;
})->purpose('Create a local Admin account');

Artisan::command('app:reset-password {email}', function (string $email) {
    $user = User::where('email', $email)->where('role', User::ROLE_ADMIN)->first();
    if (! $user) {
        $this->error('No Admin account with that email.');

        return 1;
    }
    $password = (string) $this->secret('New password (at least 8 characters)');
    if (strlen($password) < 8) {
        $this->error('Password is too short.');

        return 1;
    }
    $user->forceFill(['password' => $password, 'is_active' => true])->save();
    $user->endSessions();
    $this->info('Admin password updated.');

    return 0;
})->purpose('Reset a local Admin password');
