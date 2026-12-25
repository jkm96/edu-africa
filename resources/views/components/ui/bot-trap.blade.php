{{-- Hidden from people. Only simple bots fill it in, and the server then refuses the form. --}}
<div class="sr-only" aria-hidden="true">
    <label>{{ __('Leave this empty') }} <input type="text" {{ $attributes }} tabindex="-1" autocomplete="off"></label>
</div>
@error('nickname')<x-ui.notice tone="danger">{{ $message }}</x-ui.notice>@enderror
