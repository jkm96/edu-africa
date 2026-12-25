@props(['name' => null])

@php
    $key = $name ?? $attributes->wire('model')->value();
    $id = $attributes->get('id') ?? 'f-'.\Illuminate\Support\Str::slug(str_replace(['.', '_'], '-', $key.'-'.$attributes->get('value')));
@endphp

<div class="text-start">
    <label for="{{ $id }}" class="flex min-h-10 cursor-pointer items-start gap-3 py-2 text-sm">
        <input type="checkbox" {{ $attributes->except('id')->merge(['id' => $id, 'name' => $key, 'aria-describedby' => $errors->has($key) ? "$id-error" : null])->class('mt-0.5 size-5 shrink-0 accent-primary') }}>
        <span>{{ $slot }}</span>
    </label>
    @error($key)
        <p id="{{ $id }}-error" class="text-sm text-text-danger">{{ $message }}</p>
    @enderror
</div>
