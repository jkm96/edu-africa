<?php

namespace App\Http\Requests\Contact;

use App\Utils\Enums\ContactType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertContactRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $required = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];
        $isEmail = $this->input('type') === ContactType::EMAIL->value;

        return [
            'type' => [...$required, Rule::enum(ContactType::class)],
            'label' => [...$required, 'string', 'max:100'],
            // A new type needs a value that fits it.
            'value' => [...($this->has('type') ? ['required'] : $required), 'string', 'max:255', ...($isEmail ? ['email'] : [])],
        ];
    }
}
