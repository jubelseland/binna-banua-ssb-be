@php
    $loginUrl = auth()->check() ? route('filament.ssb.pages.dashboard') : route('filament.ssb.auth.login');
    $loginLabel = auth()->check() ? 'Buka Dashboard' : 'Masuk ke aplikasi';
    $links = [
        ['href' => '#fitur', 'label' => 'Fitur'],
        ['href' => '#untuk-siapa', 'label' => 'Untuk siapa'],
        ['href' => '#cara-kerja', 'label' => 'Cara kerja'],
    ];
@endphp

<footer data-landing-reveal {{ $attributes->merge(['class' => 'landing-reveal overflow-hidden bg-pitch pt-24 pb-8']) }}>
    <div class="mx-auto max-w-7xl px-6 lg:px-10">
        <div class="relative mb-20">
            <div
                class="mb-8 inline-flex items-center gap-3 text-[11px] font-semibold tracking-[0.22em] text-white uppercase">
                <span class="hidden h-px w-6 bg-ink/15 sm:block"></span>
                <span class="relative flex size-2">
                    <span class="absolute inset-0 rounded-full bg-pitch opacity-60 motion-safe:animate-ping"></span>
                    <span class="relative size-2 rounded-full bg-pitch"></span>
                </span>
                Manajemen Akademi
                <span class="h-px w-6 bg-ink/15"></span>
            </div>

            <h2
                class="text-[42px] leading-[0.95] font-semibold tracking-[-0.035em] sm:text-[56px] md:text-[72px] lg:text-[88px]">
                <span class="block text-slate-100">Rapikan operasional.</span>
                <span class="relative mt-1 block font-normal text-slate-400 italic">
                    Fokus membina pemain.
                    <span
                        class="pointer-events-none absolute right-0 -bottom-2 left-0 h-px bg-linear-to-r from-transparent via-moss/40 to-transparent"></span>
                </span>
            </h2>
        </div>

        <div class="grid grid-cols-1 gap-10 border-b border-line pb-12 md:grid-cols-3">
            <div>
                <h3 class="mb-3 text-sm text-white">Panel Akademi</h3>
                <a href="{{ $loginUrl }}"
                    class="text-lg font-medium text-white transition-colors hover:text-white">
                    {{ $loginLabel }}
                </a>
            </div>
            <div>
                <h3 class="mb-3 text-sm text-white">Platform</h3>
                <a href="{{ url('/admin') }}" class="text-lg font-medium text-white transition-colors hover:text-white">
                    Admin platform
                </a>
            </div>
            <div>
                <h3 class="mb-3 text-sm text-white">Produk</h3>
                <p class="text-lg font-medium text-white">Binna Banua — sistem operasional akademi sepak bola</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-10 py-5 md:grid-cols-3">
            <div>
                <h3 class="mb-4 text-sm text-white">Menu</h3>
                <ul class="flex flex-wrap gap-6 text-sm font-medium text-white">
                    @foreach ($links as $link)
                        <li>
                            <a href="{{ $link['href'] }}"
                                class="transition-colors hover:text-white">{{ $link['label'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h3 class="mb-4 text-sm text-white">Akses</h3>
                <p class="text-sm font-medium text-white">Akun dibuat oleh admin Akademi. Tidak ada pendaftaran mandiri.</p>
            </div>
            <div>
                <h3 class="mb-4 hidden text-sm text-white opacity-0 md:block">Copyright</h3>
                <p class="text-sm font-medium text-white">&copy; {{ now()->year }} Binna Banua</p>
            </div>
        </div>

        <div class="@container mt-1 flex w-full items-end justify-center select-none">
            <p class="landing-wordmark block whitespace-nowrap text-[12cqw] leading-none font-bold tracking-tighter">BINNA BANUA</p>
        </div>
    </div>
</footer>
