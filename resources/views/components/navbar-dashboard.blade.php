@php
    $resolvedHomeUrl = match (true) {
        request()->is('admin*') => route('admin.dashboard'),
        request()->is('petugas*') => route('petugas.dashboard'),
        request()->is('penyewa*'), request()->is('pengaduan*') => route('penyewa.dashboard'),
        default => $homeUrl ?? route('home'),
    };
@endphp

<header x-data="{ openMenu: false }" class="w-full max-w-7xl mx-auto px-4 sm:px-6 pt-5 pb-3 relative">
    <div class="flex items-center justify-between gap-4">
        <div class="flex items-center gap-4 sm:gap-6 min-w-0">
            <a href="{{ $resolvedHomeUrl }}" class="flex items-center gap-2.5 shrink-0 hover:opacity-85 transition" title="Kembali ke Dashboard">
                <svg class="w-9 h-9 text-marun shrink-0" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path d="M5 18L20 6L35 18" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M9 15.5V33H31V15.5" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M16 33V23H24V33" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <div class="leading-none text-marun">
                    <span class="block text-[9px] tracking-[0.18em] uppercase font-medium">KOST PUTRI</span>
                    <span class="block text-sm font-bold tracking-wider uppercase mt-0.5">NVIDIA</span>
                </div>
            </a>

            @if(!empty($title))
            <h1 class="text-xl sm:text-3xl font-normal text-marun truncate">
                {{ $title }}
            </h1>
            @endif
        </div>

        @if(!empty($menus))
        <div class="relative shrink-0">
            <!-- Tombol Hamburger Marun dengan 3 Garis Tebal Membulat -->
            <button type="button" @click="openMenu = !openMenu"
                class="w-14 h-12 rounded-2xl bg-marun text-krem flex flex-col items-center justify-center gap-1.5 hover:opacity-95 transition cursor-pointer shadow-sm"
                aria-label="Buka Menu">
                <span class="w-7 h-1.5 bg-krem rounded-full block"></span>
                <span class="w-7 h-1.5 bg-krem rounded-full block"></span>
                <span class="w-7 h-1.5 bg-krem rounded-full block"></span>
            </button>

            <!-- Dropdown Menu Marun Solid dengan Garis Pemisah Krem -->
            <div x-show="openMenu"
                @click.outside="openMenu = false"
                x-transition
                style="display: none;"
                class="absolute right-0 mt-2.5 w-64 rounded-3xl bg-marun text-krem shadow-xl pt-2 pb-5 z-50 overflow-hidden">
                @foreach($menus as $menu)
                <a href="{{ $menu['url'] }}"
                    class="block mx-3 px-4 py-3.5 text-lg font-normal text-krem border-b border-krem/70 hover:bg-krem/10 transition text-center">
                    {{ $menu['label'] }}
                </a>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</header>