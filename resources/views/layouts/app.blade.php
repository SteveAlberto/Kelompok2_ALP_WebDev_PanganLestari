<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'PanganLestari — Selamatkan Bahan Baku Segar Makassar')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen bg-[#FAF9F5] text-[#1C241E] font-sans antialiased">
    @if (session('success'))
        <div class="mx-auto max-w-6xl px-4 pt-4">
            <div class="rounded-2xl border border-[#1F5E3B]/20 bg-[#EAF3ED] px-4 py-3 text-sm font-medium text-[#1F5E3B]">
                {{ session('success') }}
            </div>
        </div>
    @endif

    @if (session('error'))
        <div class="mx-auto max-w-6xl px-4 pt-4">
            <div class="rounded-2xl border border-[#B42318]/20 bg-[#FEECEB] px-4 py-3 text-sm font-medium text-[#B42318]">
                {{ session('error') }}
            </div>
        </div>
    @endif

    @yield('content')

    @stack('scripts')
</body>
</html>
