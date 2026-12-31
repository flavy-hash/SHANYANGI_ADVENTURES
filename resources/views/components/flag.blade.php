@props(['code'])

{{-- Small country flag for the language menu, drawn in SVG so it looks the same everywhere
     (Windows does not draw flag emojis). Keyed by the Google Translate language code. --}}
@php
    $lang = strtolower(strtok($code, '-'));
    $uid = 'flag-'.\Illuminate\Support\Str::random(6);
    // Unit star (radius 1), placed with transform.
    $star = '0,-1 0.2245,-0.309 0.951,-0.309 0.363,0.118 0.588,0.809 0,0.382 -0.588,0.809 -0.363,0.118 -0.951,-0.309 -0.2245,-0.309';
@endphp

@switch($lang)
    @case('en')
        <svg {{ $attributes->class('tm-flag') }} viewBox="0 0 60 30" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
            <clipPath id="{{ $uid }}"><path d="M30,15 h30 v15 z v15 h-30 z h-30 v-15 z v-15 h30 z"/></clipPath>
            <rect width="60" height="30" fill="#012169"/>
            <path d="M0,0 L60,30 M60,0 L0,30" stroke="#fff" stroke-width="6"/>
            <path d="M0,0 L60,30 M60,0 L0,30" clip-path="url(#{{ $uid }})" stroke="#c8102e" stroke-width="4"/>
            <path d="M30,0 v30 M0,15 h60" stroke="#fff" stroke-width="10"/>
            <path d="M30,0 v30 M0,15 h60" stroke="#c8102e" stroke-width="6"/>
        </svg>
        @break
    @case('de')
        <svg {{ $attributes->class('tm-flag') }} viewBox="0 0 5 3" preserveAspectRatio="none" aria-hidden="true">
            <rect width="5" height="1" fill="#000"/>
            <rect y="1" width="5" height="1" fill="#dd0000"/>
            <rect y="2" width="5" height="1" fill="#ffce00"/>
        </svg>
        @break
    @case('fr')
        <svg {{ $attributes->class('tm-flag') }} viewBox="0 0 3 2" preserveAspectRatio="none" aria-hidden="true">
            <rect width="1" height="2" fill="#002654"/>
            <rect x="1" width="1" height="2" fill="#fff"/>
            <rect x="2" width="1" height="2" fill="#ed2939"/>
        </svg>
        @break
    @case('sw')
        {{-- Tanzania --}}
        <svg {{ $attributes->class('tm-flag') }} viewBox="0 0 72 48" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0,0 H72 L0,48 Z" fill="#1eb53a"/>
            <path d="M72,0 V48 H0 Z" fill="#00a3dd"/>
            <path d="M-12,56 L84,-8" stroke="#fcd116" stroke-width="20"/>
            <path d="M-12,56 L84,-8" stroke="#000" stroke-width="13"/>
        </svg>
        @break
    @case('zh')
        <svg {{ $attributes->class('tm-flag') }} viewBox="0 0 30 20" preserveAspectRatio="none" aria-hidden="true">
            <rect width="30" height="20" fill="#ee1c25"/>
            <polygon points="{{ $star }}" fill="#ffff00" transform="translate(5 5) scale(3)"/>
            <polygon points="{{ $star }}" fill="#ffff00" transform="translate(10 2) scale(1)"/>
            <polygon points="{{ $star }}" fill="#ffff00" transform="translate(12 4) scale(1)"/>
            <polygon points="{{ $star }}" fill="#ffff00" transform="translate(12 7) scale(1)"/>
            <polygon points="{{ $star }}" fill="#ffff00" transform="translate(10 9) scale(1)"/>
        </svg>
        @break
    @case('nl')
        <svg {{ $attributes->class('tm-flag') }} viewBox="0 0 9 6" preserveAspectRatio="none" aria-hidden="true">
            <rect width="9" height="2" fill="#ae1c28"/>
            <rect y="2" width="9" height="2" fill="#fff"/>
            <rect y="4" width="9" height="2" fill="#21468b"/>
        </svg>
        @break
    @case('es')
        <svg {{ $attributes->class('tm-flag') }} viewBox="0 0 3 2" preserveAspectRatio="none" aria-hidden="true">
            <rect width="3" height="2" fill="#aa151b"/>
            <rect y="0.5" width="3" height="1" fill="#f1bf00"/>
        </svg>
        @break
    @default
        <svg {{ $attributes->class('tm-flag tm-flag-globe') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <circle cx="12" cy="12" r="9"/>
            <path d="M3 12h18M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3Z"/>
        </svg>
@endswitch
