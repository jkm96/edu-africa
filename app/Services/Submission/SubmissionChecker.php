<?php

namespace App\Services\Submission;

use App\Models\Institution;
use App\Models\Submission;
use App\Utils\Enums\SubmissionKind;
use App\Utils\Enums\SubmissionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Finds reasons why a person should look closely at a submission.
 */
class SubmissionChecker
{
    /**
     * @return list<string>
     */
    public function flags(Submission $submission): array
    {
        $payload = $submission->payload;

        return array_keys(array_filter([
            'missing_source' => empty($submission->source_url),
            'suspicious_content' => $this->looksSuspicious($payload),
            'accreditation_change' => $submission->kind === SubmissionKind::UPDATE
                && array_intersect_key($payload, array_flip(['accreditation_status', 'accreditation_body', 'accreditation_expires_on'])) !== [],
            'possible_duplicate' => $submission->kind === SubmissionKind::CREATE && $this->looksDuplicate($submission),
        ]));
    }

    public static function dedupeKey(array $payload): ?string
    {
        if (empty($payload['name']) || empty($payload['location']['country'])) {
            return null;
        }

        return hash('sha256', self::normalise($payload['name']).'|'.self::normalise($payload['location']['country']));
    }

    private static function normalise(string $value): string
    {
        $words = (array) preg_split('/[^\p{L}\p{N}]+/u', Str::lower(Str::ascii($value)), -1, PREG_SPLIT_NO_EMPTY);
        $words = array_values(array_diff($words, ['the', 'of', 'and', 'for']));
        sort($words);

        // Names in scripts that cannot be transliterated still need a usable key.
        return $words === [] ? Str::lower($value) : implode(' ', $words);
    }

    /**
     * Institutions that may be the same as a proposed one, deleted ones included.
     *
     * @return Collection<int, Institution>
     */
    public function matches(Submission $submission): Collection
    {
        if ($submission->kind !== SubmissionKind::CREATE) {
            return new Collection;
        }

        $payload = $submission->payload;
        $name = self::normalise($payload['name']);
        $ids = Institution::withTrashed()
            ->whereHas('location', fn ($query) => $query->where('country', $payload['location']['country']))
            ->select('id', 'name')
            ->lazyById()
            ->filter(fn (Institution $institution) => self::normalise($institution->name) === $name)
            ->pluck('id')
            ->merge($this->idsWithWebsite($payload['website_url'] ?? null));

        return Institution::withTrashed()->with('location')
            // An approved submission must not be listed as its own duplicate.
            ->whereKeyNot($submission->institution_id ?? 0)
            ->whereKey($ids->unique()->take(20)->all())
            ->get();
    }

    /**
     * Other waiting submissions for the same institution.
     *
     * @return Builder<Submission>
     */
    public function queuedMatches(Submission $submission): Builder
    {
        return Submission::where('dedupe_key', $submission->dedupe_key)
            ->whereNotNull('dedupe_key')
            ->whereKeyNot($submission->id)
            ->where('kind', SubmissionKind::CREATE)
            ->where('status', SubmissionStatus::PENDING);
    }

    private function looksDuplicate(Submission $submission): bool
    {
        return $this->queuedMatches($submission)->exists() || $this->matches($submission)->isNotEmpty();
    }

    /**
     * @return list<int>
     */
    private function idsWithWebsite(?string $url): array
    {
        $host = Str::lower((string) parse_url((string) $url, PHP_URL_HOST));
        $host = Str::after($host, 'www.') ?: $host;

        return $host === '' ? [] : Institution::withTrashed()
            ->where(fn ($query) => $query
                ->where('website_url', 'like', "http%://{$host}%")
                ->orWhere('website_url', 'like', "http%://www.{$host}%"))
            ->limit(20)
            ->pluck('id')
            ->all();
    }

    private function looksSuspicious(array $payload): bool
    {
        $text = Arr::except(Arr::dot($payload), ['website_url', 'logo_url', 'email']);

        foreach ($text as $value) {
            if (is_string($value) && preg_match('~<[a-z!/]|https?://|www\.~i', $value)) {
                return true;
            }
        }

        return false;
    }
}
