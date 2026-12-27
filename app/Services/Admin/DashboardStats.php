<?php

namespace App\Services\Admin;

use App\Models\Institution;
use App\Models\Program;
use App\Models\Submission;
use App\Utils\Enums\SubmissionStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The numbers on the overview, the review tabs and the homepage. Deleted and deactivated institutions never count.
 */
class DashboardStats
{
    public const DAYS = 30;

    /**
     * @return array<string, int> Every status, also those without submissions
     */
    public function byStatus(): array
    {
        $counts = Submission::toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return collect(SubmissionStatus::cases())
            ->mapWithKeys(fn (SubmissionStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)])->all();
    }

    /**
     * @return array{flagged: int, failed: int, oldest: ?Carbon, checksAreLate: bool}
     */
    public function waiting(): array
    {
        $waiting = fn () => Submission::where('status', SubmissionStatus::PENDING);

        return [
            'flagged' => $waiting()->whereNotNull('flags')->count(),
            'failed' => $waiting()->whereNotNull('last_error')->count(),
            'oldest' => $waiting()->oldest('id')->first()?->created_at,
            // Confirming an email changes updated_at, so this counts from when the check was due.
            'checksAreLate' => $waiting()->whereNull('checked_at')->where('updated_at', '<', now()->subMinutes(10))->exists(),
        ];
    }

    public function approvedSince(Carbon $time): int
    {
        return Submission::where('status', SubmissionStatus::APPROVED)->where('reviewed_at', '>=', $time)->count();
    }

    /**
     * Share of decisions that were approvals, in percent. Null without decisions.
     *
     * @param  array<string, int>  $statuses
     */
    public static function approvalRate(array $statuses): ?int
    {
        $approved = $statuses[SubmissionStatus::APPROVED->value];
        $decided = $approved + $statuses[SubmissionStatus::REJECTED->value];

        return $decided === 0 ? null : (int) round($approved / $decided * 100);
    }

    /**
     * @return array{institutions: int, programs: int, countries: int}
     */
    public function catalogue(): array
    {
        return [
            'institutions' => Institution::active()->count(),
            'programs' => Program::visible()->count(),
            'countries' => $this->located()->distinct()->count('locations.country'),
        ];
    }

    /**
     * @return array{accreditation: int, source: int, verified: int, expired: int}
     */
    public function quality(): array
    {
        return [
            'accreditation' => Institution::active()->where(fn ($query) => $query->whereNull('accreditation_status')->orWhere('accreditation_status', 'unknown'))->count(),
            'source' => Institution::active()->where(fn ($query) => $query->whereNull('source_url')->orWhere('source_url', ''))->count(),
            'verified' => Institution::active()->where(fn ($query) => $query->whereNull('last_verified_on')->orWhere('last_verified_on', '<', today()->subYear()->toDateString()))->count(),
            'expired' => Institution::active()->where('accreditation_expires_on', '<', today()->toDateString())->count(),
        ];
    }

    /**
     * @return array<string, int> Type => count, largest first
     */
    public function byType(): array
    {
        return Institution::active()->toBase()->selectRaw('type, count(*) as total')->groupBy('type')
            ->orderByDesc('total')->orderBy('type')->pluck('total', 'type')->map(fn (mixed $total) => (int) $total)->all();
    }

    /**
     * @return array<string, int> Country code => count, largest first
     */
    public function topCountries(int $limit = 5): array
    {
        return $this->located()->toBase()->selectRaw('locations.country as country, count(*) as total')->groupBy('locations.country')
            ->orderByDesc('total')->orderBy('country')->limit($limit)->pluck('total', 'country')->map(fn (mixed $total) => (int) $total)->all();
    }

    /**
     * Submissions received, and approved, on each of the last days, oldest first and today last.
     *
     * @return list<array{date: Carbon, received: int, approved: int}>
     */
    public function activity(): array
    {
        $from = today()->subDays(self::DAYS - 1);
        $perDay = fn (Builder $query, string $column) => $query->where($column, '>=', $from)->toBase()
            ->selectRaw("date({$column}) as day, count(*) as total")->groupBy('day')->pluck('total', 'day');

        $received = $perDay(Submission::query(), 'created_at');
        $approved = $perDay(Submission::where('status', SubmissionStatus::APPROVED), 'reviewed_at');

        return array_map(function (int $offset) use ($from, $received, $approved) {
            $date = $from->copy()->addDays($offset);
            $day = $date->toDateString();

            return ['date' => $date, 'received' => (int) ($received[$day] ?? 0), 'approved' => (int) ($approved[$day] ?? 0)];
        }, range(0, self::DAYS - 1));
    }

    /**
     * @return Collection<int, Submission>
     */
    public function recentDecisions(int $limit = 5): Collection
    {
        return Submission::with('institution', 'reviewer')
            ->whereIn('status', [SubmissionStatus::APPROVED, SubmissionStatus::REJECTED, SubmissionStatus::REVERTED])
            ->whereNotNull('reviewed_at')->orderByDesc('reviewed_at')->orderByDesc('id')->limit($limit)->get();
    }

    /**
     * @return Builder<Institution>
     */
    private function located(): Builder
    {
        return Institution::active()->join('locations', 'locations.id', '=', 'institutions.location_id');
    }
}
