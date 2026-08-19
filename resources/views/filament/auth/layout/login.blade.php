@php
    $livewire ??= null;
    $productBrand ??= false;
@endphp

<x-filament-panels::layout.base :livewire="$livewire">
    <script>
        document.documentElement.classList.remove('dark');
    </script>

    <div class="sky-login" data-sky-login>
        <aside class="sky-login-sky" aria-hidden="true">
            <div class="sky-login-sky-fill"></div>
            <img
                src="{{ asset('images/landing/sky-hero.jpg') }}"
                alt=""
                class="sky-login-sky-photo"
            >
            <div class="sky-login-cloud-layer">
                <div
                    class="sky-login-cloud-strip"
                    style="background-image: url('{{ asset('images/landing/clouds-photo.jpg') }}')"
                ></div>
            </div>
            <div class="sky-login-cloud-layer">
                <div
                    class="sky-login-cloud-strip sky-login-cloud-strip-slow"
                    style="background-image: url('{{ asset('images/landing/clouds-photo.jpg') }}')"
                ></div>
            </div>
            <div class="sky-login-sky-veil-left"></div>
        </aside>

        <div class="sky-login-form">
            <div class="sky-login-form-inner">
                @if ($productBrand)
                    <a href="{{ route('home') }}" class="sky-login-brand">
                        <img
                            src="{{ asset('images/landing/bb-logo.png') }}"
                            alt=""
                            class="sky-login-brand-mark"
                        >
                        <span>Bina Banua</span>
                    </a>
                @endif

                <main id="fi-main-content" class="sky-login-main" tabindex="-1">
                    {{ $slot }}
                </main>

                @if ($productBrand)
                    <p class="sky-login-footnote">Akun dibuat admin SSB · Tanpa daftar mandiri</p>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::layout.base>
