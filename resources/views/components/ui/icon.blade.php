@props(['name'])

@php
    $paths = [
        'menu' => 'M4 7h16M4 12h16M4 17h16',
        'check' => 'm5 12.5 4.5 4.5L19 7.5',
        'x' => 'M6 6l12 12M18 6 6 18',
        'alert' => 'M12 9v4m0 3.5v.01M10.3 4.2 2.9 17a2 2 0 0 0 1.7 3h14.8a2 2 0 0 0 1.7-3L13.7 4.2a2 2 0 0 0-3.4 0Z',
        'info' => 'M12 11v5m0-8.5v.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'clock' => 'M12 7v5l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'flag' => 'M5 21V4m0 1h12l-2 4 2 4H5',
        'mail' => 'M4 6h16v12H4zM4 7l8 6 8-6',
        'plus' => 'M12 5v14M5 12h14',
        'arrow' => 'M5 12h14m-6-6 6 6-6 6',
        'inbox' => 'M4 13h4l1.5 3h5L16 13h4M4 13l2.5-8h11L20 13v6H4z',
        'undo' => 'M9 7 4 12l5 5M4 12h10a6 6 0 0 1 6 6',
        'upload' => 'M12 16V4m-5 5 5-5 5 5M4 20h16',
        'external' => 'M14 4h6v6m0-6-9 9M18 14v6H4V6h6',
    ];
@endphp

<svg {{ $attributes->class('size-5 shrink-0') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$name] }}" /></svg>
