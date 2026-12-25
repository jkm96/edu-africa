<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Utils\Enums\UserRole;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class IssueApiToken extends Command
{
    protected $signature = 'api:token
        {email : Owner of the token; created if new}
        {--role= : Set the role: contributor, partner, moderator or admin}
        {--abilities= : Comma-separated subset of the role\'s abilities}
        {--days=90 : Days until the token expires, at most 365}';

    protected $description = 'Issue an API token';

    public function handle(): int
    {
        $email = Str::lower($this->argument('email'));
        $role = $this->option('role');
        $days = (int) $this->option('days');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->fail('Invalid email address.');
        }

        if ($role !== null && UserRole::tryFrom($role) === null) {
            return $this->fail('Unknown role. Use one of: '.implode(', ', UserRole::values()));
        }

        if ($days < 1 || $days > 365) {
            return $this->fail('Days must be between 1 and 365.');
        }

        $user = User::firstOrNew(['email' => $email], [
            'name' => Str::before($email, '@'),
            'password' => Str::random(40),
        ]);

        if ($role !== null) {
            $user->role = UserRole::from($role);
        }

        $allowed = $user->role->abilities();
        $abilities = $this->option('abilities') ? explode(',', $this->option('abilities')) : $allowed;

        if ($unknown = array_diff($abilities, $allowed)) {
            return $this->fail("The {$user->role->value} role does not allow: ".implode(', ', $unknown));
        }

        $user->save();
        $token = $user->createToken('cli', $abilities, now()->addDays($days));

        $this->info("Token for {$email} ({$user->role->value}), valid for {$days} days. It is shown only once:");
        $this->line($token->plainTextToken);

        return self::SUCCESS;
    }
}
