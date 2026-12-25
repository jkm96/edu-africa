<?php

namespace App\Livewire\Forms;

use App\Models\Institution;
use App\Models\Submission;
use App\Utils\Labels;
use App\Utils\Rules\InstitutionRules;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Form;

/**
 * The fields of an institution, for new ones, corrections and edits.
 */
class InstitutionForm extends Form
{
    private const FIELDS = [
        'name', 'type', 'ownership_type', 'accreditation_status', 'accreditation_body', 'accreditation_expires_on',
        'founded_year', 'website_url', 'email', 'phone', 'logo_url',
    ];

    private const PLACE = ['country', 'region', 'city', 'postal_code', 'latitude', 'longitude', 'timezone'];

    private const PROGRAM = [
        'name' => '', 'level' => '', 'mode' => '', 'duration' => '', 'faculty_or_school' => '',
        'entry_requirements' => '', 'tuition_fee' => '', 'currency' => '', 'language_of_instruction' => '',
    ];

    /** @var array<string, mixed> The institution, its location and its programs */
    public array $data = [];

    public string $source_url = '';

    public function start(): void
    {
        $this->data = self::blank();
    }

    public function fillFrom(Institution $institution): void
    {
        $this->data = self::current($institution);
    }

    /**
     * Show a submission: complete for a new institution, on top of the current values for a correction.
     */
    public function fillFromSubmission(Submission $submission): void
    {
        $base = $submission->institution && $submission->kind->value === 'update'
            ? self::current($submission->institution)
            : self::blank();
        $payload = $submission->payload;

        $this->data = array_merge($base, Arr::except($payload, ['location', 'programs']));
        $this->data['location'] = array_merge($base['location'], $payload['location'] ?? []);
        $this->data['programs'] = array_map(fn ($program) => array_merge(self::PROGRAM, $program), $payload['programs'] ?? []);
        $this->source_url = (string) $submission->source_url;
    }

    public function addProgram(): void
    {
        if (count($this->data['programs']) < 50) {
            $this->data['programs'][] = self::PROGRAM;
        }
    }

    public function removeProgram(int $index): void
    {
        unset($this->data['programs'][$index]);
        $this->data['programs'] = array_values($this->data['programs']);
    }

    /**
     * Everything needed to create an institution, without empty fields.
     *
     * @throws ValidationException
     */
    public function complete(): array
    {
        $this->component->resetErrorBag();
        $data = self::clean($this->data);
        $data['programs'] = array_map(self::withoutEmpty(...), array_filter((array) ($data['programs'] ?? []), is_array(...)));
        $data['location'] = is_array($data['location'] ?? null) ? self::withoutEmpty($data['location']) : null;

        return $this->check(self::withoutEmpty($data));
    }

    /**
     * Only what differs from the institution. A changed place is returned whole.
     *
     * @throws ValidationException
     */
    public function changes(Institution $institution): array
    {
        $this->component->resetErrorBag();
        $changes = $this->diff($institution);

        if ($changes === []) {
            throw ValidationException::withMessages(['form.data' => __('Change at least one field.')]);
        }

        return $this->check($changes, $institution->id);
    }

    public function isChanged(Institution $institution): bool
    {
        return $this->diff($institution) !== [];
    }

    /**
     * @throws ValidationException
     */
    public function source(): ?string
    {
        $url = trim($this->source_url);

        $this->validateAs(['source_url' => $url === '' ? null : $url], ['source_url' => ['nullable', 'url:http,https', 'max:255']]);

        return $url === '' ? null : $url;
    }

    private function diff(Institution $institution): array
    {
        $new = self::clean($this->data);
        $old = self::current($institution);
        $differs = fn (mixed $a, mixed $b) => ! is_scalar($a ?? '') || (string) $a !== (string) $b;

        $changes = array_filter(
            Arr::only($new, self::FIELDS),
            fn ($value, $field) => $differs($value, $old[$field]),
            ARRAY_FILTER_USE_BOTH
        );

        $place = Arr::only((array) ($new['location'] ?? []), self::PLACE);

        if (array_filter($place, fn ($value, $field) => $differs($value, $old['location'][$field]), ARRAY_FILTER_USE_BOTH)) {
            $changes['location'] = self::withoutEmpty($place);
        }

        return $changes;
    }

    private function check(array $data, ?int $institutionId = null): array
    {
        $partial = $institutionId !== null;

        return $this->validateAs(['data' => $data], InstitutionRules::nestedSubmission('data', $partial, $institutionId))['data'];
    }

    /**
     * Validate cleaned values, but report errors under the names that the page uses.
     */
    private function validateAs(array $values, array $rules): array
    {
        $names = [];

        foreach (array_keys($rules) as $key) {
            $names[$key] = Str::lcfirst(Labels::field(Str::after(Str::after($key, 'data.'), 'programs.*.')));
        }

        $validator = Validator::make($values, $rules, [], $names);

        if ($validator->fails()) {
            throw ValidationException::withMessages(
                collect($validator->errors()->messages())->mapWithKeys(fn ($messages, $key) => ["form.{$key}" => $messages])->all()
            );
        }

        return $validator->validated();
    }

    private static function blank(): array
    {
        return array_fill_keys(self::FIELDS, '') + ['location' => array_fill_keys(self::PLACE, ''), 'programs' => []];
    }

    private static function current(Institution $institution): array
    {
        $values = fn ($model, array $fields) => array_map(
            fn ($value) => $value === null ? '' : (string) $value,
            array_merge(array_fill_keys($fields, ''), Arr::only($model->getRawOriginal(), $fields))
        );

        return $values($institution, self::FIELDS) + ['location' => $values($institution->location, self::PLACE), 'programs' => []];
    }

    private static function clean(array $data): array
    {
        array_walk_recursive($data, function (&$value) {
            $value = is_string($value) ? trim($value) : $value;
            $value = $value === '' ? null : $value;
        });

        return $data;
    }

    private static function withoutEmpty(array $data): array
    {
        return array_filter($data, fn ($value) => $value !== null && $value !== []);
    }
}
