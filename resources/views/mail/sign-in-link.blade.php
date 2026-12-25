@if ($isStaff)
{{ __('Moderators and admins sign in with their password and a code:') }}
@else
{{ __('Open this link within 15 minutes and press Sign in. It works once.') }}
@endif

{!! $url !!}

{{ __('If you did not ask for this, ignore this email.') }}
