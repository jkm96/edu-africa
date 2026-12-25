<?php

namespace App\Services\Submission;

use App\Models\Institution;
use App\Models\Submission;
use App\Utils\Enums\SubmissionKind;
use App\Utils\Enums\SubmissionStatus;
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

    private function looksDuplicate(Submission $submission): bool
    {
        $payload = $submission->payload;

        $queued = Submission::where('dedupe_key', $submission->dedupe_key)
            ->whereKeyNot($submission->id)
            ->where('kind', SubmissionKind::CREATE)
            ->where('status', SubmissionStatus::PENDING)
            ->exists();

        if ($queued || $this->websiteIsKnown($payload['website_url'] ?? null)) {
            return true;
        }

        $name = self::normalise($payload['name']);

        return Institution::withTrashed()
            ->whereHas('location', fn ($query) => $query->where('country', $payload['location']['country']))
            ->select('id', 'name')
            ->lazyById()
            ->contains(fn (Institution $institution) => self::normalise($institution->name) === $name);
    }

    private function websiteIsKnown(?string $url): bool
    {
        $host = Str::lower((string) parse_url((string) $url, PHP_URL_HOST));
        $host = Str::after($host, 'www.') ?: $host;

        if ($host === '') {
            return false;
        }

        return Institution::withTrashed()
            ->where(fn ($query) => $query
                ->where('website_url', 'like', "http%://{$host}%")
                ->orWhere('website_url', 'like', "http%://www.{$host}%"))
            ->exists();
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
