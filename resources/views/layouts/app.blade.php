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
<body class="min-h-screen bg-canvas text-ink font-sans antialiased">
    @yield('content')

    @php
        $toastSuccess = session('success');
        $toastError = session('error');
        $validationFallbackError = (! $toastError && isset($errors) && $errors->any())
            ? $errors->first()
            : null;
    @endphp

    @if ($toastSuccess || $toastError || $validationFallbackError)
        <div id="pl-toast-container"
             class="pointer-events-none fixed inset-x-[16px] top-[74px] z-[70] flex flex-col gap-[8px] sm:right-[16px] sm:left-auto sm:w-full sm:max-w-[380px] lg:top-auto lg:right-[24px] lg:bottom-[24px] lg:max-w-[420px]">
            @if ($toastSuccess)
                <div data-pl-toast
                     role="status"
                     aria-live="polite"
                     class="pointer-events-auto flex items-center justify-between gap-[12px] rounded-[14px] border border-primary/25 bg-soft-sage px-[14px] py-[10px] text-[13px] font-semibold text-primary shadow-lg transition duration-300">
                    <span>{{ $toastSuccess }}</span>
                    <button type="button" data-pl-toast-close aria-label="Tutup notifikasi" class="cursor-pointer rounded-[8px] px-[6px] py-[2px] text-[18px] leading-none text-primary/70 hover:bg-primary/10 hover:text-primary">×</button>
                </div>
            @endif
            @if ($toastError || $validationFallbackError)
                <div data-pl-toast
                     role="alert"
                     aria-live="assertive"
                     class="pointer-events-auto flex items-center justify-between gap-[12px] rounded-[14px] border border-danger-text/25 bg-danger-bg px-[14px] py-[10px] text-[13px] font-semibold text-danger-text shadow-lg transition duration-300">
                    <span>{{ $toastError ?? $validationFallbackError }}</span>
                    <button type="button" data-pl-toast-close aria-label="Tutup notifikasi" class="cursor-pointer rounded-[8px] px-[6px] py-[2px] text-[18px] leading-none text-danger-text/70 hover:bg-danger-text/10 hover:text-danger-text">×</button>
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
