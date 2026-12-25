<?php

namespace App\Livewire\Admin;

use App\Services\Submission\BulkReview;
use Livewire\WithPagination;

class Batches extends AdminComponent
{
    use WithPagination;

    public function render(BulkReview $bulk)
    {
        return view('livewire.admin.batches', ['batches' => $bulk->batches()->data])->title(__('Batches'));
    }
}
