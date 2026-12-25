<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Checks access on every request, so that no action depends on the page's middleware alone.
 */
#[Layout('components.layouts.admin')]
abstract class AdminComponent extends Component
{
    use HandlesServiceResponse;

    protected string $ability = 'review';

    public function boot(): void
    {
        abort_unless(Auth::user()?->canUseAdminPanel(), 403);
        $this->authorize($this->ability);
    }

    protected function user(): User
    {
        /** @var User */
        return Auth::user();
    }
}
