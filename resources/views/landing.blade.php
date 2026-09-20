@extends('layouts.marketing')

@section('content')
    <x-marketing.header />

    <main id="main-content">
        <section class="landing-reveal is-visible relative overflow-hidden bg-white" data-landing-reveal>
            <x-marketing.hero-sky />
            <x-marketing.splash-cursor />

            <div class="relative z-10 mx-auto flex max-w-6xl flex-col items-center px-6 pt-36 pb-0 text-center md:pt-44">
                <span class="rounded-full bg-mist px-3 py-1 text-xs font-semibold tracking-[0.18em] text-pitch uppercase">
                    Sistem operasional SSB
                </span>
                <h1 class="mt-6 max-w-4xl text-4xl leading-[1.05] font-bold tracking-tight text-balance md:text-6xl">
                    Rapikan operasional
                    <span class="mt-1 block text-pitch">Pantau perkembangan anak</span>
                </h1>
                <p class="mt-5 max-w-xl text-base text-pretty text-mute md:text-lg">
                    Bina Banua menyatukan siswa, jadwal, absensi, skill, SPP, dan turnamen. Pengelola kerja dari web,
                    pelatih
                    dan orang tua dari HP.
                </p>
                <div class="mt-8 flex w-full flex-col justify-center gap-3 sm:flex-row">
                    <a href="#pwa-download"
                        class="inline-flex h-12 items-center justify-center rounded-xl bg-pitch px-8 text-base font-semibold text-white hover:bg-moss">
                        Unduh aplikasi
                    </a>
                    <a href="#cara-kerja"
                        class="inline-flex h-12 items-center justify-center rounded-xl border border-line bg-white px-8 text-base font-semibold text-ink hover:bg-mist">
                        Lihat cara kerja
                    </a>
                </div>
                <p class="mt-4 text-sm font-medium text-mute">Akun dibuat admin SSB · Tanpa daftar mandiri</p>

                <div class="landing-hero-preview relative z-20 mt-12 w-full max-w-6xl">
                    <div class="overflow-hidden rounded-t-[1.75rem]">
                        <div class="h-80 w-full md:h-112">
                            <img src="{{ asset('images/landing/sec1.jpeg') }}" alt="Sesi latihan Sekolah Sepak Bola"
                                class="size-full object-cover object-top">
                        </div>
                    </div>
                    <div
                        class="pointer-events-none absolute inset-0 bg-linear-to-t from-white from-0% via-white/55 via-42% to-transparent to-78%">
                    </div>
                </div>
            </div>

            <div class="relative z-10 pt-4 pb-10 md:pb-12" aria-label="Mitra visual">
                <p class="px-6 text-center text-xl font-bold text-mute">Dirancang untuk ekosistem sepak bola Indonesia</p>
                <div class="landing-logo-mask relative mt-8 overflow-hidden">
                    <div class="landing-logo-marquee flex w-max items-center gap-x-14 px-8 md:gap-x-20">
                        @foreach ([['pssi.png', 'PSSI'], ['bri-liga.svg', 'BRI Liga 1'], ['kemenpora.png', 'Kemenpora'], ['bb-logo.png', 'Bina Banua'], ['pssi.png', 'PSSI'], ['bri-liga.svg', 'BRI Liga 1'], ['kemenpora.png', 'Kemenpora'], ['bb-logo.png', 'Bina Banua']] as [$file, $name])
                            <div class="flex shrink-0 items-center gap-2 opacity-80">
                                <img src="{{ asset('images/landing/' . $file) }}" alt=""
                                    class="h-8 w-auto object-contain md:h-9">
                                <span class="text-lg font-semibold tracking-tight text-ink/70">{{ $name }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <section id="fitur" class="landing-reveal relative scroll-mt-28 bg-white" data-landing-reveal>
            <div class="relative z-10 mx-auto flex w-full max-w-6xl flex-col gap-10 px-6 py-16 md:py-20">
                <div class="max-w-2xl text-left">
                    <h2 class="text-3xl font-bold tracking-tight text-balance text-ink md:text-4xl">
                        Fitur yang dipakai dari ruang admin sampai pinggir lapangan
                    </h2>
                    <p class="mt-3 text-base text-pretty text-mute md:text-lg">
                        Operasional satu SSB, tanpa direktori publik atau pendaftaran mandiri yang belum diperlukan.
                    </p>
                </div>

                <div class="grid gap-4 lg:grid-cols-2">
                    @foreach ([['01', 'Siswa', 'biodata dan kelompok usia', 'Siswa & KU tertata.', 'Kelola biodata, dokumen, dan kelompok usia. Setiap pemain masuk batch yang tepat.', ['Biodata siswa & pelatih', 'Pengelompokan KU', 'Status aktif / alumni'], 'sec3.png'], ['02', 'Lapangan', 'dicatat saat sesi berjalan', 'Jadwal & absensi dari HP.', 'Pelatih isi kehadiran dari PWA ketika latihan masih berlangsung, bukan setelah pulang.', ['Jadwal per kelompok', 'Absensi di lapangan', 'Riwayat kehadiran'], 'login-img.jpeg'], ['03', 'Skill', 'catatan yang ikut tumbuh', 'Penilaian skill yang kebaca orang tua.', 'Teknik, fisik, taktik, dan mental tercatat dari waktu ke waktu.', ['Kurikulum SSB', 'Riwayat perkembangan', 'Dipantau orang tua & siswa'], 'sec1.jpeg'], ['04', 'SPP', 'tagihan yang bisa dibayar', 'SPP dan pembayaran online.', 'Admin generate tagihan. Orang tua lihat riwayat dan bayar dari HP.', ['Tagihan bulanan', 'VA, e-wallet, QRIS', 'Log transaksi terpisah'], 'sec4.jpeg']] as [$code, $tab, $tagline, $title, $description, $points, $image])
                        <article
                            class="relative flex min-h-[26rem] flex-col justify-end overflow-hidden rounded-[1.75rem] text-white md:min-h-[30rem]">
                            <img src="{{ asset('images/landing/'.$image) }}" alt=""
                                class="absolute inset-0 size-full object-cover">
                            <div
                                class="relative z-10 bg-linear-to-t from-black/80 from-0% via-black/55 via-[38%] to-transparent px-6 pt-12 pb-6 md:px-8 md:pt-14 md:pb-8">
                                <div class="flex items-center gap-3">
                                    <span class="size-1.5 rounded-full bg-white"></span>
                                    <span class="font-mono text-sm text-white/70">{{ $code }}</span>
                                    <span
                                        class="text-sm font-semibold tracking-[0.16em] uppercase">{{ $tab }}</span>
                                    <span class="hidden text-sm text-white/70 md:inline">{{ $tagline }}</span>
                                </div>
                                <h3 class="mt-6 text-2xl font-bold tracking-tight md:text-3xl">{{ $title }}</h3>
                                <p class="mt-3 text-sm text-white/80 md:text-base">{{ $description }}</p>
                                <ul class="mt-5 flex flex-col gap-2.5">
                                    @foreach ($points as $point)
                                        <li class="flex items-center gap-3 text-sm">
                                            <span
                                                class="flex size-5 items-center justify-center rounded-full bg-white text-pitch">
                                                <svg class="size-3" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                    <path d="M5 10.5 8.2 13.5 15 6.5" stroke="currentColor"
                                                        stroke-width="1.8" stroke-linecap="round"
                                                        stroke-linejoin="round" />
                                                </svg>
                                            </span>
                                            {{ $point }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="landing-reveal relative bg-white pt-4 pb-28 md:pb-36" data-landing-reveal>
            <div class="pointer-events-none absolute inset-0">
                <img src="{{ asset('images/landing/sky-hero.jpg') }}" alt=""
                    class="landing-sky-field absolute inset-0 size-full object-cover">
                <div
                    class="absolute inset-0 bg-linear-to-b from-white from-0% via-white/25 via-[28%] via-transparent via-[48%] to-white to-[86%]">
                </div>
            </div>
            <div class="relative z-10 mx-auto grid max-w-6xl items-center gap-12 px-6 md:grid-cols-2 md:gap-16">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight md:text-4xl">Kenapa Memilih SSB Bina Banua?</h2>
                    <p class="mt-4 mb-8 text-lg text-mute">
                        Dibangun untuk ritme lapangan: data harus rapi tanpa menunda pelatih, dan orang tua tidak perlu
                        bertanya satu per satu.
                    </p>
                    <ul class="flex flex-col gap-4">
                        @foreach (['Admin kelola data berat dari web, bukan spreadsheet tercecer', 'Pelatih input absensi dan skill langsung di lapangan', 'Orang tua pantau kehadiran, progres, dan tagihan dari HP', 'Data siswa, jadwal, dan perkembangan tersusun dalam satu sistem', 'Tagihan SPP dan riwayat pembayaran dalam satu alur', 'Siap multi-tenant nanti, tanpa merombak operasional fase 1'] as $benefit)
                            <li class="flex items-center gap-3">
                                <span
                                    class="flex size-5 shrink-0 items-center justify-center rounded-full bg-pitch text-white">
                                    <svg class="size-3" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                        <path d="M5 10.5 8.2 13.5 15 6.5" stroke="currentColor" stroke-width="1.8"
                                            stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </span>
                                <span class="font-medium">{{ $benefit }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="landing-photo-collage grid grid-cols-2 gap-4">
                    <img src="{{ asset('images/landing/sec7.jpeg') }}" alt=""
                        class="aspect-4/5 rounded-[2rem] object-cover" loading="lazy">
                    <img src="{{ asset('images/landing/sec5.jpeg') }}" alt=""
                        class="mt-10 aspect-4/5 rounded-[2rem] object-cover" loading="lazy">
                    <img src="{{ asset('images/landing/sec4.jpeg') }}" alt=""
                        class="-mt-6 aspect-4/5 rounded-[2rem] object-cover" loading="lazy">
                    <img src="{{ asset('images/landing/login-img.jpeg') }}" alt=""
                        class="mt-4 aspect-4/5 rounded-[2rem] object-cover" loading="lazy">
                </div>
            </div>
        </section>

        <section id="untuk-siapa" class="landing-reveal scroll-mt-28 bg-white py-16 md:py-20" data-landing-reveal>
            <div class="mx-auto grid max-w-6xl items-start gap-12 px-6 lg:grid-cols-[0.9fr_1.1fr] lg:gap-16">
                <div class="lg:sticky lg:top-28">
                    <span
                        class="inline-flex h-7 items-center rounded-full bg-mist px-3 text-xs font-semibold text-pitch">Untuk
                        siapa</span>
                    <h2 class="mt-5 text-3xl font-bold tracking-tight text-balance md:text-5xl">
                        Setiap peran melihat yang mereka perlukan.
                    </h2>
                    <p class="mt-4 max-w-md text-lg text-mute">
                        Admin di layar besar. Pelatih, orang tua, dan siswa lewat PWA.
                    </p>
                    <a href="{{ url('/app/login') }}"
                        class="mt-8 inline-flex h-11 items-center rounded-full bg-pitch px-6 text-sm font-semibold text-white hover:bg-moss">
                        Masuk
                    </a>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ([['Admin', 'Web Dashboard', 'Mengelola siswa, pelatih, jadwal, tagihan, perkembangan, dan turnamen dari satu panel.'], ['Pelatih', 'Mobile Pelatih', 'Isi absensi dan penilaian skill dari HP saat sesi latihan berlangsung.'], ['Orang tua', 'Mobile Orang Tua', 'Pantau kehadiran dan progres anak, lalu lihat dan bayar tagihan.'], ['Siswa', 'Mobile Siswa', 'Lihat jadwal, kehadiran, skill, dan hasil turnamen. Akun dibuat admin.']] as [$role, $channel, $copy])
                        <article class="rounded-3xl border border-line bg-white p-6 shadow-sm">
                            <p class="text-xs font-semibold tracking-wide text-mute uppercase">{{ $channel }}</p>
                            <h3 class="mt-3 text-xl font-bold">{{ $role }}</h3>
                            <p class="mt-3 text-sm leading-relaxed text-mute">{{ $copy }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <x-marketing.how-it-works />

        <section id="pwa-pelatih-orang-tua"
            class="landing-reveal relative scroll-mt-28 overflow-hidden pt-20 pb-24 md:pt-24 md:pb-28"
            data-landing-reveal>
            <x-marketing.sky-wash />

            <div class="relative z-10 mx-auto flex max-w-6xl flex-col items-center gap-16 px-6 lg:flex-row lg:gap-24">
                <div class="relative flex w-full justify-center py-10 lg:w-1/2">
                    <div
                        class="absolute top-1/2 left-1/2 aspect-square w-[90%] -translate-1/2 rounded-full border-[1.5rem] border-white/35">
                    </div>
                    <div
                        class="absolute top-1/2 left-1/2 aspect-square w-[60%] -translate-1/2 rounded-full border border-white/50 bg-white/15">
                    </div>
                    <div
                        class="relative z-10 h-[520px] w-[250px] overflow-hidden rounded-[2.5rem] border-[10px] border-ink bg-white shadow-2xl">
                        <img src="{{ asset('images/landing/mock2.png') }}" alt="Pratinjau aplikasi orang tua"
                            class="size-full object-cover" loading="lazy">
                    </div>
                </div>
                <div class="w-full lg:w-1/2">
                    <p class="text-sm font-semibold tracking-[0.16em] text-pitch uppercase">PWA pelatih & orang tua</p>
                    <h2 class="mt-3 text-3xl font-bold tracking-tight md:text-5xl">Pantau perkembangan anak dari HP.</h2>
                    <p class="mt-4 text-lg text-mute">
                        Jadwal, absensi, rapor skill, tagihan, dan hasil turnamen ada di genggaman — sesuai peran
                        masing-masing.
                    </p>
                    <ul class="mt-8 flex flex-col gap-4">
                        @foreach (['Jadwal latihan yang selalu sama dengan panel admin.', 'Absensi dan penilaian skill dari lapangan, bukan dari ingatan.', 'Tagihan SPP dan notifikasi penting sampai ke orang tua.'] as $item)
                            <li class="flex items-start gap-3">
                                <span
                                    class="mt-1 flex size-5 shrink-0 items-center justify-center rounded-full bg-pitch/10 text-pitch">
                                    <svg class="size-3" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                        <path d="M5 10.5 8.2 13.5 15 6.5" stroke="currentColor" stroke-width="1.8"
                                            stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </span>
                                <span class="font-medium">{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <a id="pwa-download" href="https://app-dev.jubelse.com" target="_blank" rel="noopener noreferrer"
                        class="mt-8 scroll-mt-28 inline-flex items-center gap-3 rounded-2xl border-0 bg-white/40 px-5 py-3 text-sm font-semibold text-pitch shadow-[0_12px_32px_rgba(255,255,255,0.24)] ring-1 ring-inset ring-white/75 backdrop-blur-2xl transition hover:bg-white/55 hover:shadow-[0_14px_36px_rgba(255,255,255,0.3)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        <svg class="h-3.5 w-auto shrink-0" id="Layer_1" data-name="Layer 1"
                            xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 192.77" role="img"
                            aria-label="PWA">
                            <defs>
                                <style>
                                    .cls-1 { fill: #3d3d3d; }
                                    .cls-2 { fill: #5a0fc8; }
                                </style>
                            </defs>
                            <title>PWA</title>
                            <path class="cls-1"
                                d="M376.82,158.24l14.79-37.4h42.71L414.05,64.1,439.4,0,512,192.77H458.46l-12.41-34.53Z" />
                            <path class="cls-2"
                                d="M331.14,192.77,408.86,0H357.34L304.17,124.57,266.36,0H226.75L186.16,124.57,157.53,67.81l-25.91,79.81,26.31,45.15h50.71L245.32,81.06l35,111.71Z" />
                            <path class="cls-1"
                                d="M48.91,126.59H80.65a93.79,93.79,0,0,0,25.68-3.21l8.21-25.29,22.94-70.68a55.61,55.61,0,0,0-6-7.85Q113.84,0,79.8,0H0V192.77H48.91Zm42-82.24q6.9,6.94,6.9,18.59T91.75,81.55q-6.65,7.64-24.5,7.64H48.91V37.4H67.39Q84,37.4,90.92,44.35Z" />
                        </svg>
                        <span>Unduh aplikasi</span>
                    </a>
                </div>
            </div>
        </section>

        <section class="landing-reveal bg-white py-16 md:py-20" data-landing-reveal>
            <div class="mx-auto grid max-w-6xl items-start gap-12 px-6 lg:grid-cols-[0.85fr_1.15fr] lg:gap-16">
                <div class="lg:sticky lg:top-28">
                    <p class="text-sm font-semibold tracking-[0.16em] text-pitch uppercase">FAQ</p>
                    <h2 class="mt-3 text-3xl font-bold tracking-tight text-balance md:text-5xl">Pertanyaan yang sering
                        muncul.</h2>
                    <p class="mt-4 max-w-md text-base text-mute md:text-lg">
                        Jawaban singkat untuk pengelola yang baru pindah dari buku dan grup chat.
                    </p>
                </div>

                <div class="flex flex-col gap-3">
                    @foreach ([['Siapa yang boleh masuk panel web?', 'Hanya admin SSB yang aktif dan punya tenant. Pelatih, orang tua, dan siswa memakai PWA.'], ['Apakah siswa bisa daftar sendiri?', 'Tidak. Akun siswa dibuat admin saat pendaftaran. Kredensial awal dikirim ke orang tua.'], ['Bagaimana data siswa dikelola?', 'Data siswa, jadwal, absensi, perkembangan, dan tagihan dikelola dalam satu sistem dengan akses sesuai peran.'], ['Apakah ini direktori SSB publik?', 'Belum. Fase 1 fokus operasional satu SSB. Direktori dan profil publik menyusul di fase 2.']] as [$question, $answer])
                        <details class="group rounded-3xl border border-line bg-white px-5 shadow-sm md:px-6">
                            <summary class="cursor-pointer list-none py-5 text-base font-semibold md:text-lg">
                                <span class="flex items-center justify-between gap-4">
                                    {{ $question }}
                                    <span class="text-mute group-open:hidden">+</span>
                                    <span class="hidden text-mute group-open:inline">×</span>
                                </span>
                            </summary>
                            <p class="pb-5 text-sm leading-relaxed text-mute md:text-base">{{ $answer }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="landing-reveal bg-white px-6 py-12 md:px-10 md:py-16" data-landing-reveal>
            <div class="relative mx-auto max-w-6xl overflow-hidden rounded-[1.75rem] px-6 py-14 text-white md:rounded-[2rem] md:px-12 md:py-20">
                <img
                    src="{{ asset('images/landing/login-img.jpeg') }}"
                    alt=""
                    class="absolute inset-0 size-full object-cover object-center"
                >
                <div class="absolute inset-0 bg-linear-to-r from-black/75 via-black/45 to-black/20"></div>

                <div class="relative z-10 flex flex-col gap-8 lg:flex-row lg:items-center lg:justify-between lg:gap-16">
                    <div class="max-w-xl">
                        <h2 class="text-3xl font-bold tracking-tight text-balance md:text-5xl">
                            Mulai operasional SSB yang lebih rapi hari ini.
                        </h2>
                        <p class="mt-4 text-base text-white/85 md:text-lg">
                            Masuk ke panel admin dan lanjutkan pekerjaan tim dari satu sistem yang terhubung.
                        </p>
                    </div>
                    <a href="#pwa-pelatih-orang-tua"
                        class="inline-flex h-12 shrink-0 items-center justify-center rounded-xl bg-white px-8 text-base font-semibold text-pitch hover:bg-white/90">
                        Masuk
                    </a>
                </div>
            </div>
        </section>
    </main>

    <x-marketing.footer />
@endsection
