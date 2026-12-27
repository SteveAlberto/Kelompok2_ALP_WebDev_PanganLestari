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
    <style>
        select.appearance-none {
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            appearance: none !important;
            background-image: none !important;
        }
        select.appearance-none::-ms-expand {
            display: none !important;
        }
        select.appearance-none::picker-icon {
            display: none !important;
        }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen bg-[#FAF9F5] text-[#1C241E] font-sans antialiased">
    @yield('content')

    @if (session('success') || session('error'))
        <div id="pl-toast-container"
             class="pointer-events-none fixed inset-x-[16px] top-[74px] z-[70] flex flex-col gap-[8px] sm:right-[16px] sm:left-auto sm:w-full sm:max-w-[380px] lg:top-[88px] lg:right-[24px] lg:max-w-[420px]">
            @if (session('success'))
                <div data-pl-toast
                     role="status"
                     class="pointer-events-auto flex items-center justify-between gap-[12px] rounded-[14px] border border-[#1F5E3B]/25 bg-[#EAF3ED] px-[14px] py-[10px] text-[13px] font-semibold text-[#1F5E3B] shadow-lg transition duration-300">
                    <span>{{ session('success') }}</span>
                    <button type="button" data-pl-toast-close aria-label="Tutup notifikasi" class="cursor-pointer rounded-[8px] px-[6px] py-[2px] text-[18px] leading-none text-[#1F5E3B]/70 hover:bg-[#1F5E3B]/10 hover:text-[#1F5E3B]">×</button>
                </div>
            @endif
            @if (session('error'))
                <div data-pl-toast
                     role="alert"
                     class="pointer-events-auto flex items-center justify-between gap-[12px] rounded-[14px] border border-[#B42318]/25 bg-[#FEECEB] px-[14px] py-[10px] text-[13px] font-semibold text-[#B42318] shadow-lg transition duration-300">
                    <span>{{ session('error') }}</span>
                    <button type="button" data-pl-toast-close aria-label="Tutup notifikasi" class="cursor-pointer rounded-[8px] px-[6px] py-[2px] text-[18px] leading-none text-[#B42318]/70 hover:bg-[#B42318]/10 hover:text-[#B42318]">×</button>
                </div>
            @endif
        </div>
        <script>
            (function () {
                const dismiss = (el) => {
                    if (!el || el.dataset.dismissed) return;
                    el.dataset.dismissed = '1';
                    el.classList.add('opacity-0', '-translate-y-2');
                    setTimeout(() => el.remove(), 300);
                };
                document.querySelectorAll('[data-pl-toast]').forEach((toast) => {
                    const btn = toast.querySelector('[data-pl-toast-close]');
                    if (btn) {
                        btn.addEventListener('click', () => dismiss(toast));
                    }
                    setTimeout(() => dismiss(toast), 4500);
                });
            })();
        </script>
    @endif

    @stack('scripts')
</body>
</html>
