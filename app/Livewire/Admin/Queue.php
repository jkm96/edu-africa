<?php

namespace App\Livewire\Admin;

use App\Services\Admin\DashboardStats;
use App\Services\Submission\BulkReview;
use App\Services\Submission\SubmissionServiceInterface;
use App\Utils\Enums\SubmissionStatus;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

class Queue extends AdminComponent
{
    use WithPagination;

    /** @var array<string, string> */
    #[Url(as: 'f')]
    public array $filters = [];

    /** @var list<string> */
    public array $selected = [];

    public bool $reviewing = false;

    public string $action = 'approve';

    public string $reason = '';

    public bool $includeFlagged = false;

    /** @var array<string, mixed>|null Result of the last preview or review */
    public ?array $result = null;

    public bool $finished = false;

    public function mount(): void
    {
        $this->filters += ['status' => SubmissionStatus::PENDING->value];
    }

    public function updated(string $property): void
    {
        if (str_starts_with($property, 'filters')) {
            $this->resetPage();
            $this->selected = [];
        }

        // A preview is only valid for the choices it was made with.
        if (in_array($property, ['action', 'reason', 'includeFlagged'], true)) {
            $this->result = null;
        }
    }

    public function clearFilters(): void
    {
        $this->filters = ['status' => SubmissionStatus::PENDING->value];
        $this->resetPage();
        $this->selected = [];
    }

    public function start(string $action): void
    {
        $this->reset('reason', 'includeFlagged', 'result', 'finished');
        $this->action = $action === 'reject' ? 'reject' : 'approve';
        $this->reviewing = true;
    }

    public function preview(BulkReview $bulk): void
    {
        $this->run($bulk, dryRun: true);
    }

    public function confirm(BulkReview $bulk): void
    {
        if ($this->run($bulk, dryRun: false)) {
            $this->finished = true;
            $this->selected = [];
        }
    }

    private function run(BulkReview $bulk, bool $dryRun): bool
    {
        $this->validate([
            'action' => ['required', 'in:approve,reject'],
            'selected' => ['required', 'array', 'max:100'],
            'selected.*' => ['string', 'ulid'],
            'reason' => ['required_if:action,reject', 'nullable', 'string', 'max:500'],
        ], ['reason.required_if' => __('Give a reason. The submitter will see it.')]);

        $response = $bulk->references(
            array_values(array_unique($this->selected)), $this->action, $this->user(), $this->reason, $this->includeFlagged, $dryRun
        );

        if ($this->toastOnFailure($response)) {
            $this->result = $response->data;
        }

        return $response->succeeded();
    }

    public function render(SubmissionServiceInterface $submissions, DashboardStats $stats)
    {
        $filters = array_filter($this->filters, is_string(...));
        $waiting = ($filters['status'] ?? null) === SubmissionStatus::PENDING->value;

        $response = $submissions->index([
            'review_order' => $waiting,
            'page_size' => 25,
            'page_number' => $this->getPage(),
        ] + $filters);

        $counts = $stats->byStatus();

        return view('livewire.admin.queue', [
            // Totals, whatever the other filters are. The remaining statuses are in the status filter.
            'tabs' => collect(['pending', 'approved', 'rejected'])
                ->mapWithKeys(fn ($status) => [$status => [__("panel.status.{$status}"), $counts[$status]]])
                ->put('', [__('All'), array_sum($counts)])->all(),
            'submissions' => $response->data,
            'waiting' => $waiting,
        ])->title(__('Review'));
    }
}
