@props(['title' => 'Selamat datang', 'menus' => []])

<header class="w-full max-w-7xl mx-auto px-6 pt-6 pb-4 flex items-center justify-between relative" x-data="{ openMenu: false }">
    <!-- Kiri: Logo + Judul Halaman -->
    <div class="flex items-center gap-4">
        <a href="{{ route('home') }}" class="flex items-end gap-1">
            <svg class="w-12 h-12 text-marun" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M8 28L32 8L56 28" />
                <path d="M14 24V54H50V24" />
                <path d="M26 54V38H38V54" />
            </svg>
            <div class="leading-none -ml-4 mb-1 bg-krem px-1">
                <span class="block text-[9px] tracking-widest uppercase">kost putri</span>
                <span class="block text-sm font-semibold tracking-wider">NVIDIA</span>
            </div>
        </a>
        <h1 class="text-3xl md:text-4xl font-normal text-marun tracking-wide">{{ $title }}</h1>
    </div>

    <!-- Kanan: Tombol Hamburger Marun -->
    <div class="relative">
        <button @click="openMenu = !openMenu" class="bg-marun text-krem w-16 h-12 rounded-2xl flex flex-col items-center justify-center gap-1.5 shadow-md hover:opacity-95 transition">
            <span class="w-8 h-1 bg-krem rounded-full"></span>
            <span class="w-8 h-1 bg-krem rounded-full"></span>
            <span class="w-8 h-1 bg-krem rounded-full"></span>
        </button>

        <!-- Dropdown Menu -->
        <div x-show="openMenu" @click.away="openMenu = false" x-transition
            class="absolute right-0 mt-2 w-64 bg-marun text-krem rounded-2xl shadow-xl overflow-hidden z-50 divide-y divide-krem/30">
            @foreach($menus as $menu)
            <a href="{{ $menu['url'] }}" class="block px-6 py-4 text-center text-xl hover:bg-white/10 transition">
                {{ $menu['label'] }}
            </a>
            @endforeach
        </div>
    </div>
</header>