<header class="w-full max-w-7xl mx-auto px-3 sm:px-6 pt-4 sm:pt-6 pb-3 sm:pb-4 flex flex-wrap lg:flex-nowrap items-center justify-between gap-3 sm:gap-4">
    <!-- Logo Rumah + Teks Kost Putri NVIDIA -->
    <a href="{{ route('home') }}" class="flex items-end gap-1 group order-1 shrink-0">
        <svg class="w-10 h-10 sm:w-12 sm:h-12 text-marun shrink-0" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.5">
            <path d="M8 28L32 8L56 28" />
            <path d="M14 24V54H50V24" />
            <path d="M26 54V38H38V54" />
        </svg>
        <div class="leading-none -ml-3 sm:-ml-4 mb-1 bg-krem px-1">
            <span class="block text-[8px] sm:text-[9px] tracking-widest uppercase whitespace-nowrap">kost putri</span>
            <span class="block text-xs sm:text-sm font-semibold tracking-wider whitespace-nowrap">NVIDIA</span>
        </div>
    </a>

    <!-- Pill Navigation: Baris bawah penuh di HP/tablet, tengah di laptop -->
    <nav aria-label="Navigasi Utama"
        class="order-3 lg:order-2 w-full lg:w-auto bg-marun text-krem p-1.5 sm:px-4 sm:py-2 lg:px-6 lg:py-2.5 rounded-full flex items-center justify-between lg:justify-center gap-1 sm:gap-4 lg:gap-10 text-xs sm:text-base lg:text-xl xl:text-2xl tracking-wide shadow-sm">
        <a href="{{ route('home') }}"
            class="flex-1 lg:flex-none text-center px-2 sm:px-4 lg:px-5 py-1.5 sm:py-1 rounded-full whitespace-nowrap transition {{ request()->routeIs('home') ? 'bg-krem text-marun font-semibold' : 'hover:opacity-80' }}">
            HOME
        </a>
        <a href="{{ route('sewa') }}"
            class="flex-1 lg:flex-none text-center px-2 sm:px-4 lg:px-5 py-1.5 sm:py-1 rounded-full whitespace-nowrap transition {{ request()->routeIs('sewa') ? 'bg-krem text-marun font-semibold' : 'hover:opacity-80' }}">
            SEWA KOST
        </a>
        <a href="{{ route('pengaduan.cek') }}"
            class="flex-1 lg:flex-none text-center px-2 sm:px-4 lg:px-5 py-1.5 sm:py-1 rounded-full whitespace-nowrap transition {{ request()->routeIs('pengaduan.*') ? 'bg-krem text-marun font-semibold' : 'hover:opacity-80' }}">
            PENGADUAN
        </a>
    </nav>

    <!-- Tombol Kanan: Hanya untuk Session Penyewa -->
    <div class="order-2 lg:order-3 shrink-0">
        @if(session('penyewa_id'))
            <div class="flex items-center gap-1.5 sm:gap-2">
                <a href="{{ route('penyewa.dashboard') }}"
                    title="Ke Dashboard Penyewa ({{ session('penyewa_email') }})"
                    class="bg-marun text-krem px-3.5 sm:px-6 py-2 sm:py-2.5 rounded-full flex items-center gap-1.5 sm:gap-2.5 text-sm sm:text-lg lg:text-xl xl:text-2xl hover:opacity-90 transition shadow-sm">
                    <i data-lucide="user" class="w-4 h-4 sm:w-5 sm:h-5 shrink-0"></i>
                    <span class="max-w-[100px] sm:max-w-[180px] truncate">{{ session('penyewa_name') }}</span>
                </a>

                <a href="{{ route('logout') }}" title="Keluar ({{ session('penyewa_email') }})"
                    class="border border-marun text-marun p-2 sm:p-2.5 rounded-full hover:bg-marun hover:text-krem transition shrink-0">
                    <i data-lucide="log-out" class="w-4 h-4 sm:w-5 sm:h-5"></i>
                </a>
            </div>
        @else
            <a href="{{ route('login') }}"
                class="bg-marun text-krem px-4 sm:px-7 py-2 sm:py-2.5 rounded-full flex items-center gap-2 sm:gap-3 text-sm sm:text-lg lg:text-xl xl:text-2xl hover:opacity-90 transition shadow-sm whitespace-nowrap">
                <i data-lucide="user" class="w-4 h-4 sm:w-5 sm:h-5 lg:w-6 lg:h-6 shrink-0"></i>
                <span>login</span>
            </a>
        @endif
    </div>
</header>