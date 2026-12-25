<?php

namespace App\Livewire\Admin;

use App\Actions\Fortify\ResetUserPassword;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Livewire\Concerns\ConfirmsActions;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * The signed-in person's own account. The role and email address are not theirs to change.
 */
class Profile extends AdminComponent
{
    use ConfirmsActions;

    public string $name = '';

    public string $currentPassword = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $this->name = $this->user()->name;
    }

    public function saveName(): void
    {
        $this->name = trim($this->name);
        $this->validate(['name' => ['required', 'string', 'max:255']]);
        $this->user()->update(['name' => $this->name]);
        $this->toast(__('Name saved'));
    }

    public function changePassword(ResetUserPassword $passwords): void
    {
        $key = 'change-password:'.$this->user()->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['currentPassword' => __('Too many attempts. Wait a minute, then try again.')]);
        }

        RateLimiter::hit($key);
        $this->validate(
            ['currentPassword' => ['required', 'string', 'current_password:admin']],
            ['currentPassword.current_password' => __('This is not your current password.')]
        );
        RateLimiter::clear($key);

        $passwords->reset($this->user(), ['password' => $this->password, 'password_confirmation' => $this->password_confirmation]);
        $this->stayHere(__('Password changed. You are signed out everywhere else.'));
    }

    public function signOutElsewhere(): void
    {
        $this->user()->signOutEverywhere();
        $this->user()->save();
        $this->stayHere(__('You are signed out everywhere else.'));
    }

    /**
     * Keep this session, now that all sessions have ended. A new session needs a new page.
     */
    private function stayHere(string $message): void
    {
        session()->regenerate();
        session([EnsureAccountIsActive::sessionKey('admin') => $this->user()->session_version]);
        session()->flash('success', $message);
        $this->redirectRoute('admin.profile');
    }

    /**
     * @return array<string, array{title: string, message: string}>
     */
    protected function confirmations(): array
    {
        return [
            'signOutElsewhere' => ['title' => __('Sign out everywhere else'), 'message' => __('Sign out everywhere else? This also revokes your API tokens.')],
        ];
    }

    public function render()
    {
        return view('livewire.admin.profile', ['user' => $this->user()])->title(__('Your profile'));
    }
}
