<?php

namespace Database\Seeders;

use App\Models\User;
use App\Utils\Enums\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

/**
 * Creates the system admin from ADMIN_EMAIL and ADMIN_PASSWORD, without an invitation.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $validator = Validator::make([
            'ADMIN_EMAIL' => config('app.admin.email'),
            'ADMIN_PASSWORD' => config('app.admin.password'),
        ], [
            'ADMIN_EMAIL' => ['required', 'email', 'max:255'],
            'ADMIN_PASSWORD' => ['required', 'string', Password::defaults(), 'max:200'],
        ], attributes: ['ADMIN_EMAIL' => 'ADMIN_EMAIL', 'ADMIN_PASSWORD' => 'ADMIN_PASSWORD']);

        if ($validator->fails()) {
            throw new RuntimeException('Check your .env file. '.implode(' ', $validator->errors()->all()));
        }

        $email = Str::lower($validator->validated()['ADMIN_EMAIL']);
        $user = User::firstOrNew(['email' => $email]);

        // Running this again must not undo a later password change, or enable a disabled account.
        if ($user->exists && ($user->isStaff() || $user->isDisabled())) {
            $this->command->warn("{$email} already exists as {$user->role->value}. Nothing was changed.");

            return;
        }

        $user->name ??= 'System admin';
        $user->password = $validator->validated()['ADMIN_PASSWORD'];
        $user->forceFill(['role' => UserRole::ADMIN, 'email_verified_at' => now(), 'password_set_at' => now()]);
        $user->signOutEverywhere();
        $user->save();

        $this->command->info("Admin {$email} is ready. Sign in at ".route('login').'.');
    }
}
