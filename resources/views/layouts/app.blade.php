<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kost Putri NVIDIA - @yield('title', 'Home')</title>

    <!-- Tailwind CSS & Alpine.js -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        serif: ['"Cormorant Garamond"', 'Georgia', 'serif'],
                    },
                    colors: {
                        marun: '#4A1D1F',
                        krem: '#EFECE6',
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Google Fonts: Cormorant Garamond -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        [x-cloak] {
            display: none !important;
        }

        html,
        body {
            background-color: #EFECE6;
            color: #4A1D1F;
            font-family: 'Cormorant Garamond', Georgia, serif;
            overflow-x: clip;
            max-width: 100%;
        }

        img,
        svg,
        video,
        iframe {
            max-width: 100%;
            height: auto;
        }
    </style>
</head>

<body class="min-h-screen w-full flex flex-col justify-between antialiased selection:bg-marun selection:text-krem">

    @section('navbar')
    <header class="w-full px-3 sm:px-6 lg:px-10 pt-3 sm:pt-6">
        <div class="w-full max-w-6xl mx-auto space-y-2.5 sm:space-y-3">
            <!-- Logo -->
            <div class="flex items-center justify-between">
                <a href="/" class="inline-flex items-center gap-2 shrink-0">
                    <i data-lucide="home" class="w-7 h-7 sm:w-8 sm:h-8 text-marun shrink-0"></i>
                    <div class="leading-tight">
                        <span class="block text-[11px] sm:text-xs tracking-[0.18em] uppercase text-marun/80 whitespace-nowrap">KOST PUTRI</span>
                        <span class="block text-lg sm:text-xl font-bold tracking-wider text-marun whitespace-nowrap">NVIDIA</span>
                    </div>
                </a>
            </div>

            <!-- Bar Kapsul Marun + Tombol Login Sejajar Satu Baris -->
            <div class="w-full flex items-center justify-between gap-1.5 sm:gap-3">
                <nav aria-label="Navigasi Utama"
                     class="flex-1 min-w-0 bg-marun text-krem rounded-full p-1 sm:p-1.5 flex items-center justify-between gap-1 sm:gap-2">
                    <a href="/"
                       class="flex-1 min-w-0 text-center py-1.5 sm:py-2 px-1.5 sm:px-4 rounded-full text-[11px] sm:text-sm md:text-base font-semibold tracking-normal sm:tracking-wider uppercase whitespace-nowrap transition {{ request()->is('/') ? 'bg-krem text-marun' : 'text-krem hover:opacity-85' }}">
                        HOME
                    </a>
                    <a href="/sewa-kost"
                       class="flex-1 min-w-0 text-center py-1.5 sm:py-2 px-1.5 sm:px-4 rounded-full text-[11px] sm:text-sm md:text-base font-semibold tracking-normal sm:tracking-wider uppercase whitespace-nowrap transition {{ request()->is('sewa-kost*') ? 'bg-krem text-marun' : 'text-krem hover:opacity-85' }}">
                        SEWA KOST
                    </a>
                    <a href="/pengaduan"
                       class="flex-1 min-w-0 text-center py-1.5 sm:py-2 px-1.5 sm:px-4 rounded-full text-[11px] sm:text-sm md:text-base font-semibold tracking-normal sm:tracking-wider uppercase whitespace-nowrap transition {{ request()->is('pengaduan*') ? 'bg-krem text-marun' : 'text-krem hover:opacity-85' }}">
                        PENGADUAN
                    </a>
                </nav>

                <a href="/login"
                   class="shrink-0 inline-flex items-center justify-center gap-1 sm:gap-2 bg-marun text-krem rounded-full px-3.5 sm:px-6 py-2 sm:py-2.5 text-xs sm:text-base font-semibold whitespace-nowrap hover:opacity-90 transition">
                    <i data-lucide="user" class="w-3.5 h-3.5 sm:w-4 sm:h-4 shrink-0"></i>
                    <span>login</span>
                </a>
            </div>
        </div>
    </header>
    @show

    <main class="flex-grow w-full px-3 sm:px-6 lg:px-8 py-4 sm:py-8">
        @yield('content')
    </main>

    @yield('footer')

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) {
                window.lucide.createIcons();
            }
        });
    </script>
</body>

</html>