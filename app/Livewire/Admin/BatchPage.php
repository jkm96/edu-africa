<?php

namespace App\Livewire\Admin;

use App\Services\Submission\BulkReview;
use Livewire\Attributes\Locked;

class BatchPage extends AdminComponent
{
    #[Locked]
    public string $batch;

    public bool $confirming = false;

    public string $action = 'approve';

    public string $reason = '';

    /** @var array{would_process: int, would_skip: int}|null */
    #[Locked]
    public ?array $preview = null;

    public function start(string $action, BulkReview $bulk): void
    {
        $this->action = in_array($action, ['approve', 'reject', 'revert'], true) ? $action : 'approve';
        $this->reason = '';
        $response = $bulk->previewBatch($this->batch, $this->action);

        if ($this->toastOnFailure($response)) {
            $this->preview = $response->data;
            $this->confirming = true;
        }
    }

    public function confirm(BulkReview $bulk): void
    {
        $this->validate([
            'action' => ['required', 'in:approve,reject,revert'],
            'reason' => ['required_if:action,reject', 'nullable', 'string', 'max:500'],
        ], ['reason.required_if' => __('Give a reason. The submitter will see it.')]);

        $this->toastResponse($bulk->batch($this->batch, $this->action, $this->user(), $this->reason ?: null));
        $this->confirming = false;
    }

    public function render(BulkReview $bulk)
    {
        $progress = $bulk->progress($this->batch);
        abort_if($progress->failed(), 404);

        return view('livewire.admin.batch-page', $progress->data)->title(__('Batch'));
    }
}
