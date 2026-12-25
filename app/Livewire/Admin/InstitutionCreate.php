<?php

namespace App\Livewire\Admin;

use App\Livewire\Forms\InstitutionForm;
use App\Services\Institution\InstitutionServiceInterface;

class InstitutionCreate extends AdminComponent
{
    protected string $ability = 'write';

    public InstitutionForm $form;

    public function mount(): void
    {
        $this->form->start();
    }

    public function addProgram(): void
    {
        $this->form->addProgram();
    }

    public function removeProgram(int $index): void
    {
        $this->form->removeProgram($index);
    }

    public function save(InstitutionServiceInterface $institutions): void
    {
        $data = $this->form->complete() + ['source_url' => $this->form->source()];
        $response = $institutions->storeComplete($data);

        if ($this->toastOnFailure($response)) {
            session()->flash('success', $response->message);
            $this->redirectRoute('admin.institution', $response->data);
        }
    }

    public function render()
    {
        return view('livewire.admin.institution-create')->title(__('Add an institution'));
    }
}
