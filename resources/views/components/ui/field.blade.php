{{-- A labelled input, select or textarea. The error is linked to the field for screen readers. --}}
@props([
    'label',
    'type' => 'text', // any input type, or select, textarea
    'options' => [],  // value => label, for a select
    'blank' => null,  // text of a select's empty option
    'hint' => null,
    'name' => null,
])

@php
    $model = $attributes->wire('model')->value() ?: null;
    $key = $name ?? $model;
    $id = $attributes->get('id') ?? 'f-'.\Illuminate\Support\Str::slug(str_replace(['.', '_'], '-', $key));
    $invalid = $errors->has($key);
    $described = trim(($hint ? "$id-hint " : '').($invalid ? "$id-error" : ''));
    $shared = $attributes->except('id')->merge([
        'id' => $id,
        'name' => $name ?? $key,
        'aria-invalid' => $invalid ? 'true' : null,
        'aria-describedby' => $described ?: null,
    ])->class([
        'mt-1 block w-full min-h-10 rounded-lg border bg-background-surface px-3 py-2 text-base text-text-primary sm:text-sm',
        $invalid ? 'border-text-danger' : 'border-border-field',
    ]);
@endphp

<div class="w-full text-start">
    <label for="{{ $id }}" class="block text-sm font-medium text-text-primary">
        {{ $label }}
        @if ($attributes->has('required'))
            <span class="text-text-danger" aria-hidden="true">*</span>
        @endif
    </label>

    @if ($type === 'select')
        <select {{ $shared }}>
            @if ($blank !== null)
                <option value="">{{ $blank }}</option>
            @endif
            @foreach ($options as $value => $text)
                <option value="{{ $value }}">{{ $text }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea rows="3" {{ $shared }}>{{ $slot }}</textarea>
    @else
        <input type="{{ $type }}" {{ $shared }}>
    @endif

    @if ($hint)
        <p id="{{ $id }}-hint" class="mt-1 text-xs text-text-muted">{{ $hint }}</p>
    @endif
    @if ($invalid)
        <p id="{{ $id }}-error" class="mt-1 text-sm text-text-danger">{{ $errors->first($key) }}</p>
    @endif
</div>
