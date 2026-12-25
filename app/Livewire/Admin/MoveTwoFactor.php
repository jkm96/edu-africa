<?php

namespace App\Livewire\Admin;

/**
 * Asks before two-factor authentication is removed. The form in the modal goes to Fortify, which removes it.
 */
class MoveTwoFactor extends AdminComponent
{
    public bool $asking = false;

    public function render()
    {
        return view('livewire.admin.move-two-factor');
    }
}
