<?php

namespace App\Http\Requests\Submission;

use App\Models\Institution;
use App\Utils\Enums\SubmissionKind;
use App\Utils\Rules\InstitutionRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSubmissionRequest extends FormRequest
{
    private ?Institution $target = null;

    public function authorize(): bool
    {
        $user = $this->user('sanctum');

        return $user === null || $user->hasAbility('submit');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isUpdate = $this->input('kind') === SubmissionKind::UPDATE->value;

        return [
            'kind' => ['required', Rule::enum(SubmissionKind::class)],
            'institution' => ['exclude_unless:kind,update', 'required', 'string', 'max:255'],
            'source_url' => ['nullable', 'url:http,https', 'max:255'],
            'email' => [$this->user('sanctum') ? 'exclude' : 'required', 'email', 'max:255'],
            'accept_licence' => ['accepted'],
            'data' => ['required', 'array'],
        ] + InstitutionRules::nestedSubmission('data', $isUpdate, $isUpdate ? $this->target()?->id : null);
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($this->input('kind') !== SubmissionKind::UPDATE->value || $validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->target() === null) {
                $validator->errors()->add('institution', 'The institution does not exist.');
            } elseif (empty($validator->validated()['data'])) {
                $validator->errors()->add('data', 'Send at least one field to change.');
            }
        }];
    }

    public function target(): ?Institution
    {
        $key = $this->input('kind') === SubmissionKind::UPDATE->value ? $this->input('institution') : null;

        if ($this->target === null && is_string($key)) {
            $institution = Institution::findByIdOrSlug($key);
            $this->target = $institution?->isActive() ? $institution : null;
        }

        return $this->target;
    }

    public function bodyParameters(): array
    {
        return [
            'kind' => ['description' => 'Use create for a new institution, update for a correction.', 'example' => 'create'],
            'institution' => ['description' => 'ID or slug of the institution to correct. Only for updates.'],
            'source_url' => ['description' => 'A page that confirms the data. Submissions without one are reviewed last.'],
            'email' => ['description' => 'Required without a token. The submission waits until this address is confirmed.'],
            'accept_licence' => ['description' => 'Must be true: you agree to publish the data under CC BY 4.0 and have the right to do so.', 'example' => true],
            'data' => ['description' => 'The institution, or only the changed fields for an update.'],
        ];
    }
}
