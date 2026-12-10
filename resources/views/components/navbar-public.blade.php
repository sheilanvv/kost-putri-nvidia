<header class="w-full max-w-7xl mx-auto px-6 pt-6 pb-4 flex flex-wrap items-center justify-between gap-4">
    <!-- Logo Rumah + Teks Kost Putri NVIDIA -->
    <a href="{{ route('home') }}" class="flex items-end gap-1 group">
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

    <!-- Pill Navigation Tengah -->
    <nav class="bg-marun text-krem px-6 py-2.5 rounded-full flex items-center gap-6 md:gap-12 text-xl md:text-2xl tracking-wide shadow-sm">
        <a href="{{ route('home') }}"
            class="px-5 py-0.5 rounded-full transition {{ request()->routeIs('home') ? 'bg-krem text-marun font-semibold' : 'hover:opacity-80' }}">
            HOME
        </a>
        <a href="{{ route('sewa') }}"
            class="px-5 py-0.5 rounded-full transition {{ request()->routeIs('sewa') ? 'bg-krem text-marun font-semibold' : 'hover:opacity-80' }}">
            SEWA KOST
        </a>
        <a href="{{ route('pengaduan.cek') }}"
            class="px-5 py-0.5 rounded-full transition {{ request()->routeIs('pengaduan.*') ? 'bg-krem text-marun font-semibold' : 'hover:opacity-80' }}">
            PENGADUAN
        </a>
    </nav>

    <!-- Tombol Kanan: Hanya untuk Session Penyewa -->
    @if(session('penyewa_id'))
        <div class="flex items-center gap-2">
            <a href="{{ route('penyewa.dashboard') }}"
                title="Ke Dashboard Penyewa ({{ session('penyewa_email') }})"
                class="bg-marun text-krem px-6 py-2.5 rounded-full flex items-center gap-2.5 text-xl md:text-2xl hover:opacity-90 transition shadow-sm">
                <i data-lucide="user" class="w-5 h-5 shrink-0"></i>
                <span class="max-w-[180px] truncate">{{ session('penyewa_name') }}</span>
            </a>

            <a href="{{ route('logout') }}" title="Keluar ({{ session('penyewa_email') }})"
                class="border border-marun text-marun p-2.5 rounded-full hover:bg-marun hover:text-krem transition">
                <i data-lucide="log-out" class="w-5 h-5"></i>
            </a>
        </div>
    @else
        <a href="{{ route('login') }}"
            class="bg-marun text-krem px-7 py-2.5 rounded-full flex items-center gap-3 text-2xl hover:opacity-90 transition shadow-sm">
            <i data-lucide="user" class="w-6 h-6"></i>
            <span>login</span>
        </a>
    @endif
</header>