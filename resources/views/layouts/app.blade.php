<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kost Putri NVIDIA - @yield('title', 'Home')</title>
    <!-- Tailwind CSS & Alpine.js -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <!-- Google Fonts: Cormorant Garamond (Persis Font Figma) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        body {
            background-color: #EFECE6;
            color: #4A1D1F;
            font-family: 'Cormorant Garamond', Georgia, serif;
        }

        .bg-marun {
            background-color: #4A1D1F;
        }

        .text-marun {
            color: #4A1D1F;
        }

        .border-marun {
            border-color: #4A1D1F;
        }

        .bg-krem {
            background-color: #EFECE6;
        }

        .text-krem {
            color: #EFECE6;
        }
    </style>
</head>

<body class="min-h-screen flex flex-col justify-between antialiased">

    @yield('navbar')

    <main class="flex-grow">
        @yield('content')
    </main>

    @yield('footer')

    <script>
        lucide.createIcons();
    </script>
</body>

</html>