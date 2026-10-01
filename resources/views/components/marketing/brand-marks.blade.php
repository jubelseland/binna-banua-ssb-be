@props([
    'showName' => true,
    'large' => false,
])

@php
    $brandLogoClass = $large ? 'size-12' : 'size-9 md:size-10';
    $partnerLogoClass = $large ? 'size-10' : 'size-9 md:size-10';
    $brandMarksClass = $large ? 'brand-marks inline-flex shrink-0 items-center gap-2 md:gap-2.5' : 'brand-marks inline-flex shrink-0 items-center gap-1.5';
@endphp

<span {{ $attributes->merge(['class' => $brandMarksClass]) }}>
    <img src="{{ asset('images/landing/bb-logo.png') }}" alt="Binna Banua" width="48" height="48"
        class="{{ $brandLogoClass }} rounded-full object-cover">
    <span class="px-0.5 text-xs font-semibold text-mute md:text-xl" aria-hidden="true">×</span>
    <img src="{{ asset('images/landing/fcb.webp') }}" alt="FC Bayern München" width="40" height="40"
        class="{{ $partnerLogoClass }} rounded-full object-contain">
    @if ($showName)
        <span class="pr-1.5 text-sm font-semibold tracking-tight">Binna Banua</span>
    @endif
</span>
