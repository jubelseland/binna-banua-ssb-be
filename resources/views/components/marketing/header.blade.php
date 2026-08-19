@php
    $loginUrl = url('/app/login');
    $links = [
        ['href' => '#fitur', 'label' => 'Fitur'],
        ['href' => '#untuk-siapa', 'label' => 'Untuk siapa'],
        ['href' => '#cara-kerja', 'label' => 'Cara kerja'],
    ];
@endphp

<header
    x-data="{ open: false }"
    {{ $attributes->merge(['class' => 'pointer-events-none fixed inset-x-0 top-0 z-50 p-3 md:p-4']) }}
>
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-3">
        <a
            href="{{ route('home') }}"
            class="pointer-events-auto inline-flex items-center gap-2 rounded-full border border-line/80 bg-white/90 px-2.5 py-1.5 shadow-sm backdrop-blur-xl"
        >
            <img
                src="{{ asset('images/landing/bb-logo.png') }}"
                alt=""
                class="size-9 rounded-full object-cover md:size-10"
            >
            <span class="pr-1.5 text-sm font-semibold tracking-tight">Bina Banua</span>
        </a>

        <nav class="pointer-events-auto hidden md:block" aria-label="Navigasi utama">
            <div class="rounded-full border border-line/80 bg-white/80 p-1 shadow-sm backdrop-blur-xl">
                <ul class="flex items-center">
                    @foreach ($links as $link)
                        <li>
                            <a
                                href="{{ $link['href'] }}"
                                class="inline-flex h-8 items-center rounded-full px-3 text-sm font-medium text-ink hover:bg-mist"
                            >
                                {{ $link['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </nav>

        <div class="pointer-events-auto flex items-center gap-2">
            <a
                href="{{ $loginUrl }}"
                class="hidden h-10 items-center rounded-full bg-pitch px-4 text-sm font-semibold text-white hover:bg-moss md:inline-flex"
            >
                Masuk
            </a>

            <button
                type="button"
                class="inline-flex size-10 items-center justify-center rounded-full border border-line bg-white/80 shadow-sm backdrop-blur-xl md:hidden"
                @click="open = true"
                aria-label="Buka menu"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                </svg>
            </button>
        </div>
    </div>

    <div
        x-show="open"
        x-cloak
        class="pointer-events-auto fixed inset-0 z-50 bg-ink/20 md:hidden"
        @click.self="open = false"
    >
        <div class="absolute inset-y-0 right-0 flex w-80 flex-col bg-paper shadow-2xl">
            <div class="flex items-center justify-between px-5 py-4">
                <p class="inline-flex items-center gap-2 text-sm font-semibold">
                    <img src="{{ asset('images/landing/bb-logo.png') }}" alt="" class="size-8 rounded-full object-cover">
                    Bina Banua
                </p>
                <button type="button" class="rounded-full p-2 hover:bg-mist" @click="open = false" aria-label="Tutup menu">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M6 6l12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                    </svg>
                </button>
            </div>
            <nav class="flex flex-col gap-1 px-4" aria-label="Menu seluler">
                @foreach ($links as $link)
                    <a href="{{ $link['href'] }}" class="rounded-xl px-3 py-2.5 text-sm font-medium hover:bg-mist" @click="open = false">
                        {{ $link['label'] }}
                    </a>
                @endforeach
            </nav>
            <div class="mt-auto p-4">
                <a href="{{ $loginUrl }}" class="flex h-11 items-center justify-center rounded-xl bg-pitch text-sm font-semibold text-white">
                    Masuk
                </a>
            </div>
        </div>
    </div>
</header>
