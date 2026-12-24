<?php

use App\Models\BotEvent;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('platform:create {email}', function () {
    $email = strtolower($this->argument('email'));
    $password = $this->secret('New password (12–72 bytes)');
    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string) $password) < 12 || strlen($password) > 72 || User::whereEmail($email)->exists()) {
        $this->error('Use an unused valid email and a password of 12–72 bytes.');

        return 1;
    }
    $user = new User(['name' => 'Platform owner', 'email' => $email, 'password' => $password]);
    $user->platform_role = 'super';
    $user->email_verified_at = now();
    $user->save();
    $this->info('Administrator created.');
})->purpose('Create a trusted platform owner');

// Removes assistant analytics older than BotEvent::RETENTION_DAYS.
Schedule::command('model:prune', ['--model' => [BotEvent::class]])->daily();
