<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\HandlesServiceResponse;
use App\Models\Admin;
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
        // Gates and @can must see the admin, so the admin guard has to be the current one.
        $admin = Auth::user();
        abort_unless($admin instanceof Admin && $admin->canUseAdminPanel(), 403);
        $this->authorize($this->ability);
    }

    protected function user(): Admin
    {
        /** @var Admin */
        return Auth::user();
    }
}
