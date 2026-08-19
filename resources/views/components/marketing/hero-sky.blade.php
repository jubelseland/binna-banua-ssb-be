<div {{ $attributes->merge(['class' => 'pointer-events-none absolute inset-0 z-0 overflow-hidden']) }} data-hero-sky aria-hidden="true">
    <div class="absolute inset-0 bg-[#e7f4fb]"></div>

    <img
        src="{{ asset('images/landing/sky-hero.jpg') }}"
        alt=""
        class="hero-sky-photo absolute inset-y-0 left-0 h-[70%] w-[140%] max-w-none object-cover object-top"
    >

    <img
        src="{{ asset('images/landing/sky-hero.jpg') }}"
        alt=""
        class="hero-sky-photo-b absolute inset-y-0 left-0 h-[70%] w-[140%] max-w-none object-cover object-[center_18%]"
    >

    <div class="hero-meteor-frame absolute inset-x-0 top-0 h-[55%]">
        @foreach ([
            ['delay' => '0s', 'dur' => '9.5s', 'scale' => '1', 'top' => '8%', 'shift' => '0%'],
            ['delay' => '1.4s', 'dur' => '11s', 'scale' => '0.72', 'top' => '14%', 'shift' => '12%'],
            ['delay' => '2.8s', 'dur' => '8.2s', 'scale' => '1.15', 'top' => '6%', 'shift' => '-8%'],
            ['delay' => '0.6s', 'dur' => '12.4s', 'scale' => '0.9', 'top' => '22%', 'shift' => '18%'],
            ['delay' => '4.1s', 'dur' => '10.1s', 'scale' => '0.8', 'top' => '11%', 'shift' => '28%'],
            ['delay' => '5.5s', 'dur' => '13s', 'scale' => '1.25', 'top' => '18%', 'shift' => '-4%'],
            ['delay' => '3.2s', 'dur' => '7.8s', 'scale' => '0.66', 'top' => '4%', 'shift' => '36%'],
            ['delay' => '6.4s', 'dur' => '9.8s', 'scale' => '1.05', 'top' => '26%', 'shift' => '8%'],
            ['delay' => '7.1s', 'dur' => '11.6s', 'scale' => '0.88', 'top' => '12%', 'shift' => '22%'],
            ['delay' => '2.1s', 'dur' => '14s', 'scale' => '0.75', 'top' => '30%', 'shift' => '40%'],
            ['delay' => '8.3s', 'dur' => '8.8s', 'scale' => '1.35', 'top' => '7%', 'shift' => '16%'],
            ['delay' => '4.8s', 'dur' => '12.2s', 'scale' => '0.7', 'top' => '20%', 'shift' => '-12%'],
        ] as $meteor)
            <span
                class="hero-meteor"
                style="--delay: {{ $meteor['delay'] }}; --dur: {{ $meteor['dur'] }}; --scale: {{ $meteor['scale'] }}; --shift: {{ $meteor['shift'] }}; top: {{ $meteor['top'] }}"
            >
                <span class="hero-meteor-body">
                    <span class="hero-meteor-head"></span>
                </span>
            </span>
        @endforeach
    </div>

    <div class="absolute inset-0 bg-white/25"></div>
    <div class="absolute inset-0 bg-linear-to-b from-transparent from-0% via-transparent via-[32%] via-white/80 via-[58%] to-white to-[72%]"></div>
</div>
