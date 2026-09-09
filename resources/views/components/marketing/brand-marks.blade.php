@props([
    'showName' => true,
])

<span {{ $attributes->merge(['class' => 'brand-marks inline-flex shrink-0 items-center gap-1.5']) }}>
    <img src="{{ asset('images/landing/bb-logo.png') }}" alt="Bina Banua" width="40" height="40"
        class="size-9 rounded-full object-cover md:size-10">
    <span class="px-0.5 text-xs font-semibold text-mute md:text-xl" aria-hidden="true">×</span>
    <img src="{{ asset('images/landing/fcb.webp') }}" alt="FC Bayern München" width="40" height="40"
        class="size-9 rounded-full object-contain md:size-10">
    @if ($showName)
        <span class="pr-1.5 text-sm font-semibold tracking-tight">Bina Banua</span>
    @endif
</span>
