@if ($submission->status === \App\Utils\Enums\SubmissionStatus::APPROVED)
{{ $submission->kind === \App\Utils\Enums\SubmissionKind::UPDATE
    ? __('Thank you. Your correction was approved and your changes are now public.')
    : __('Thank you. Your submission was approved and is now public.') }}
@else
{{ __('Your submission was not approved.') }}

{{ __('Reason:') }} {!! $submission->rejection_reason !!}
@endif

{{ __('Reference:') }} {{ $submission->reference }}
{!! $url !!}
