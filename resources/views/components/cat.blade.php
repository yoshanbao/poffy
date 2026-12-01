@props(['kind' => 'orange', 'locked' => false])
@php
    $buddy = config('poffy.rewards.'.$kind);
    $coats = [
        'orange' => ['#bf6743', '#eda35c', '#ffd391'],
        'tuxedo' => ['#42445d', '#62657a', '#f3ebe3'],
        'silver' => ['#757e9a', '#adb9ca', '#e5e8e5'],
        'calico' => ['#ac765e', '#e2ae77', '#fff0cb'],
        'lilac' => ['#967a9e', '#c6a6c5', '#f1d4df'],
    ];
@endphp
<svg viewBox="0 0 48 48" shape-rendering="crispEdges" {{ $attributes->class(['cat-art', 'cat-locked' => $locked]) }} role="img" aria-label="{{ $buddy['name'] }}">
    @if($kind === 'aaron')
        <path fill="#142033" d="M15 8h18v4h3v14h-4v5h6v3h3v11H7V34h3v-3h6v-5h-4V12h3z"/>
        <path fill="#e7ad88" d="M16 15h16v10h-3v4H19v-4h-3z"/>
        <path fill="#50394d" d="M15 11h18v7h-5v-4h-4v5h-8z"/>
        <path fill="#182236" d="M18 21h3v2h-3zm9 0h3v2h-3z"/>
        <path fill="#9ecebd" d="M12 33h8l4 4 4-4h8v3h3v7H9v-7h3z"/>
    @else
        @php([$shade, $coat, $cream] = $coats[$kind])
        <path fill="#101a2b" d="M8 7h10v4h13V7h9v23h-4v9h-3v5H14v-4h-4v-5H6v-5H3V1F9h5z"/>
        <path fill="{{ $shade }}" d="M10 9h6v7h17V9h5v19h-4v10h-3v4H16v-4h-4V27h-2z"/>
        <path fill="{{ $coat }}" d="M12 15h23v4h3v9h-5v8H14v-8h-4V19h2zM10 35H6v-5H5v-9h3v8h3z"/>
        <path fill="{{ $cream }}" d="M13 17h20v4h3v6h-6v6H17v-6h-5v-6h1zM17 38h4v4h-4zm9 0h5v4h-5zM5 21h3v5H5z"/>
        @if($kind === 'tuxedo' || $kind === 'calico')
            <path fill="{{ $kind === 'calico' ? '#584950' : $shade }}" d="M12 16h10v3h-2v5h-4v3h-4z"/>
        @else
            <path fill="{{ $shade }}" d="M21 15h3v5h-3zm5 0h3v5h-3zM10 22h4v3h-4zm23 0h5v3h-5z"/>
        @endif
        <path fill="#eeb3aa" d="M12 11h2v5h-2zm23 0h2v5h-2z"/>
        <path fill="#172238" d="M17 22h3v4h-3zm11 0h3v4h-3zM23 28h3v2h-3zm-2 3h3v2h-3zm5 0h3v2h-3z"/>
        <path fill="#fff0cf" d="M17 22h1v1h-1zm11 0h1v1h-1z"/>
        <path fill="{{ $kind === 'lilac' ? '#ffe0a6' : '#72dcca' }}" d="M13 33h20v3H22v5h-4v-5h-5z"/>
    @endif
</svg>
