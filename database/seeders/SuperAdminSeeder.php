<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use LogicException;

class SuperAdminSeeder extends Seeder
{
    public const EMAIL = 'superadmin@market.test';

    public function run(): void
    {
        if (! app()->runningInConsole() || ! app()->environment(['local', 'testing']) || ! config('business.local_market')) {
            throw new LogicException('This seeder is for the isolated local market only. Use platform:create for a production administrator.');
        }
        $existing = User::whereEmail(self::EMAIL)->first();
        if ($existing) {
            if ($existing->platform_role !== 'super') {
                throw new LogicException('The local admin address is already in use. Existing users cannot be promoted by the seeder.');
            }
            $this->command?->info('Local super admin already exists. No credentials changed.');

            return;
        }
        $password = config('business.local_admin_password');
        $generate = $password === null || $password === '';
        if ($generate) {
            if (! $this->command || ! defined('STDOUT') || ! stream_isatty(STDOUT) || $this->command->option('no-interaction')) {
                throw new LogicException('Set LOCAL_SUPER_ADMIN_PASSWORD for non-interactive local seeding.');
            }
            $password = Str::random(24);
        }
        if (! is_string($password) || strlen($password) < 12 || strlen($password) > 72 || trim($password) !== $password) {
            throw new LogicException('Choose a password of 12 to 72 bytes without leading or trailing spaces.');
        }
        $user = new User;
        $user->name = 'Local platform administrator';
        $user->email = self::EMAIL;
        $user->password = $password;
        $user->platform_role = 'super';
        $user->email_verified_at = now();
        $user->save();
        $this->command?->info('Created local super admin '.self::EMAIL);
        if ($generate) {
            $this->command->line('Generated local password (shown once): '.$password);
        }
    }
}
