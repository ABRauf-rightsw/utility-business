<?php

use App\Models\BotEvent;
use App\Models\LiveDemoWorkspace;
use App\Models\SeededBusiness;
use App\Models\User;
use App\Services\LiveDemoCleanup;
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

Artisan::command('market:logins', function () {
    foreach (SeededBusiness::with('owner')->orderBy('industry')->get() as $row) {
        $this->line($row->industry.'  '.$row->owner->email);
    }
})->purpose('List the accounts created by MarketBusinessSeeder');

Artisan::command('market:clear', function (LiveDemoCleanup $cleanup) {
    $rows = SeededBusiness::orderBy('id')->get();
    if ($rows->isEmpty()) {
        $this->info('No seeded businesses.');

        return 0;
    }
    $this->warn('Permanently delete '.$rows->count().' seeded businesses, including all later transactions and uploads.');
    if ($this->ask('Type DELETE SEEDED BUSINESSES to continue') !== 'DELETE SEEDED BUSINESSES') {
        return 1;
    }
    foreach ($rows as $row) {
        $cleanup->remove($row);
        $this->line('Removed '.$row->industry);
    }
})->purpose('Remove businesses created by MarketBusinessSeeder');

Artisan::command('demo:logins', function () {
    foreach (LiveDemoWorkspace::with('owner')->orderBy('industry')->get() as $row) {
        $this->line($row->industry.'  '.$row->owner->email);
    }
})->purpose('List demo business emails');

Artisan::command('demo:clear', function (LiveDemoCleanup $cleanup) {
    $rows = LiveDemoWorkspace::orderBy('id')->get();
    if ($rows->isEmpty()) {
        $this->info('No demo workspaces.');

        return 0;
    }
    $this->warn('This permanently deletes all data and uploads in '.$rows->count().' registered demo workspaces, including later edits.');
    if ($this->ask('Type DELETE DEMOS to continue') !== 'DELETE DEMOS') {
        return 1;
    }
    foreach ($rows as $row) {
        $cleanup->remove($row);
        $this->line('Removed demo '.$row->industry);
    }
    $this->info('Demo cleanup complete.');
})->purpose('Remove registered demo workspaces and their dedicated logins');

// Removes assistant analytics older than BotEvent::RETENTION_DAYS.
Schedule::command('model:prune', ['--model' => [BotEvent::class]])->daily();
