@props(['activity'])
@php
    $path = match ($activity) {
        'school' => 'M5 9h14v12H5z M8 9V5h8v4 M8 14h8v5H8z M8 3h8',
        'commute' => 'M5 4h14v15H5z M5 11h14 M8 19v3 M16 19v3 M8 15h1 M15 15h1 M9 7h6',
        'errands' => 'M4 8h16l-2 13H6z M8 8V4h8v4 M9 12v5 M15 12v5',
        'laundry' => 'M8 3l4 3 4-3 6 5-4 4-2-2v11H8V10l-2 2-4-4z',
        'outdoors' => 'M7 3h10l5 9-5 9H7l-5-9z M9 8h6l2 5-5 4-5-4z M12 3v5 M22 12l-5 1 M17 21l-5-4 M7 21l5-4 M2 12l5 1',
        'exercise' => 'M9 3h5v5H9z M10 8l-4 5H2 M14 8l3 5h5 M12 9v6l-5 7 M12 15l7 7',
        'cycling' => 'M2 14h6v6H2z M16 14h6v6h-6z M5 17l5-9 9 9 M5 17h9l-4-9 M8 5h5 M16 6h3l-2 5',
        'picnic' => 'M3 4h18v16H3z M3 9h18 M3 15h18 M8 4v16 M15 4v16',
        'gardening' => 'M12 22V8 M12 14H7L3 10V5h5l4 4 M12 11h5l4-4V2h-5l-4 4',
        default => 'M14 2l4 3-7 10 M7 12l7 5-5 6-7-5z M5 16l5 4',
    };
@endphp
<svg {{ $attributes->class(['activity-icon']) }} width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="miter" aria-hidden="true"><path d="{{ $path }}" /></svg>
