@extends('layouts.app')

@section('title', 'Daftar — PanganLestari')

@section('content')
@php
    $oldStr = static function (string $key, mixed $default = ''): string {
        $val = old($key, $default);
        return is_scalar($val) ? (string) $val : '';
    };
    $selectedRole = $oldStr('role', request('role') === 'seller' ? 'seller' : 'buyer');
    if (! in_array($selectedRole, ['buyer', 'seller'], true)) {
        $selectedRole = 'buyer';
    }
@endphp

<main class="mx-auto flex min-h-screen w-full max-w-[448px] flex-col items-start justify-center gap-[16px] px-[16px] py-[39px]">
    <header class="flex w-full flex-col items-center gap-[8px]">
        <div class="flex items-center gap-[8px]">
            <div class="flex size-[44px] shrink-0 items-center justify-center rounded-full bg-soft-sage">
                <img src="{{ asset('images/icons/logo-leaf.svg') }}" alt="Logo PanganLestari" class="h-[26px] w-[26px]">
            </div>
            <h1 class="text-[24px] leading-[32px] font-bold tracking-[-0.6px] text-ink">
                PanganLestari
            </h1>
        </div>
        <p class="max-w-[300px] text-center text-[14px] leading-[20px] font-normal text-muted">
            Selamatkan bahan baku segar, hemat belanja harian.
        </p>
    </header>

    <section class="flex w-full flex-col gap-[16px] rounded-[16px] border border-border-organic bg-surface p-[17px] shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
        <nav aria-label="Pilih masuk atau daftar" class="grid w-full grid-cols-2 gap-[4px] rounded-[12px] border border-border-organic bg-canvas p-[5px]">
            <a href="{{ route('login') }}"
               class="flex min-h-[48px] items-center justify-center rounded-[8px] px-4 text-center text-[14px] leading-[18px] font-semibold text-muted transition hover:text-ink">
                Masuk
            </a>
            <span aria-current="page"
                  class="flex min-h-[48px] items-center justify-center rounded-[8px] bg-primary px-4 text-center text-[14px] leading-[18px] font-semibold text-white">
                Daftar
            </span>
        </nav>

        <form method="POST" action="{{ route('register.submit') }}" class="flex w-full flex-col gap-[16px]">
            @csrf
            <input type="hidden" name="role" id="role-input" value="{{ $selectedRole }}">

            <div class="flex w-full flex-col gap-[4px]">
                <span class="text-[14px] leading-[18px] font-semibold text-ink">
                    Daftar sebagai
                </span>
                <div class="grid w-full grid-cols-2 gap-[8px]" role="radiogroup" aria-label="Pilih peran akun">
                    <button type="button"
                            data-role="buyer"
                            role="radio"
                            aria-checked="{{ $selectedRole === 'buyer' ? 'true' : 'false' }}"
                            class="role-card flex flex-col items-start gap-[4px] rounded-[12px] p-[13px] text-left transition {{ $selectedRole === 'buyer' ? 'border-2 border-primary bg-soft-sage' : 'border border-border-organic bg-surface hover:border-primary/40' }}">
                        <img src="{{ asset('images/icons/role-buyer.svg') }}" alt="" class="h-[24px] w-[24px] shrink-0">
                        <span class="text-[16px] leading-[22px] font-semibold text-ink">Pembeli</span>
                        <span class="text-[14px] leading-[20px] font-normal text-muted">Cari bahan masak hemat</span>
                    </button>

                    <button type="button"
                            data-role="seller"
                            role="radio"
                            aria-checked="{{ $selectedRole === 'seller' ? 'true' : 'false' }}"
                            class="role-card flex flex-col items-start gap-[4px] rounded-[12px] p-[13px] text-left transition {{ $selectedRole === 'seller' ? 'border-2 border-primary bg-soft-sage' : 'border border-border-organic bg-surface hover:border-primary/40' }}">
                        <img src="{{ asset('images/icons/role-seller.svg') }}" alt="" class="h-[24px] w-[24px] shrink-0">
                        <span class="text-[16px] leading-[22px] font-semibold text-ink">Mitra Penjual</span>
                        <span class="text-[14px] leading-[20px] font-normal text-muted">Jual cepat stok harian &amp; berlebih</span>
                    </button>
                </div>
                @error('role')
                    <p class="mt-1 text-[12px] font-medium text-danger-text">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex w-full flex-col gap-[12px]">
                <div class="flex w-full flex-col gap-[4px]">
                    <label for="name" class="text-[14px] leading-[18px] font-semibold text-ink">
                        Nama Lengkap
                    </label>
                    <input type="text"
                           id="name"
                           name="name"
                           value="{{ $oldStr('name') }}"
                           required
                           autocomplete="name"
                           placeholder="Contoh: Daeng Rani"
                           class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-canvas px-[13px] py-[12px] text-[14px] leading-[20px] text-ink placeholder:text-muted focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15 focus:outline-none">
                    @error('name')
                        <p class="text-[12px] font-medium text-danger-text">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex w-full flex-col gap-[4px]">
                    <label for="phone" class="text-[14px] leading-[18px] font-semibold text-ink">
                        Nomor WhatsApp (Wajib)
                    </label>
                    <input type="tel"
                           id="phone"
                           name="phone"
                           value="{{ $oldStr('phone') }}"
                           required
                           autocomplete="tel"
                           inputmode="tel"
                           placeholder="Contoh: 0813-4567-8910"
                           class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-canvas px-[13px] py-[12px] text-[14px] leading-[20px] text-ink tabular-nums placeholder:text-muted focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15 focus:outline-none">
                    <p class="text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-muted">
                        Dipakai untuk koordinasi pengambilan di lapak
                    </p>
                    @error('phone')
                        <p class="text-[12px] font-medium text-danger-text">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex w-full flex-col gap-[4px]">
                    <label for="password" class="text-[14px] leading-[18px] font-semibold text-ink">
                        Kata Sandi
                    </label>
                    <div class="relative flex w-full items-center">
                        <input type="password"
                               id="password"
                               name="password"
                               minlength="8"
                               required
                               autocomplete="new-password"
                               placeholder="Minimal 8 karakter"
                               class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-canvas py-[12px] pr-[49px] pl-[13px] text-[14px] leading-[20px] text-ink placeholder:text-muted focus:border-primary focus:bg-surface focus:ring-2 focus:ring-primary/15 focus:outline-none">
                        <button type="button"
                                data-toggle-password="password"
                                aria-label="Tampilkan kata sandi"
                                aria-pressed="false"
                                class="absolute top-0 right-0 flex size-[48px] cursor-pointer items-center justify-center rounded-r-[12px] text-muted transition hover:text-ink focus-visible:ring-2 focus-visible:ring-primary/30 focus-visible:outline-none">
                            <svg data-icon-show width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg data-icon-hide width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="hidden" aria-hidden="true">
                                <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                                <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                                <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                                <line x1="2" x2="22" y1="2" y2="22"/>
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-[12px] font-medium text-danger-text">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-[4px]">
                    <button type="submit"
                            id="register-submit-btn"
                            class="flex min-h-[48px] w-full cursor-pointer items-center justify-center rounded-[12px] bg-primary px-[16px] py-[14px] text-center text-[15px] leading-[20px] font-semibold text-white transition hover:bg-primary-hover focus:ring-2 focus:ring-primary/30 focus:outline-none">
                        {{ $selectedRole === 'seller' ? 'Lanjut Isi Data Lapak' : 'Daftar Sekarang' }}
                    </button>
                </div>
            </div>

            <p class="text-center text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-muted">
                Dengan mendaftar, kamu menyetujui
                <button type="button"
                        id="open-terms-modal"
                        class="cursor-pointer font-semibold text-primary underline underline-offset-2 hover:text-primary-hover focus-visible:ring-2 focus-visible:ring-primary/30 focus-visible:outline-none">
                    Syarat &amp; Ketentuan PanganLestari
                </button>.
            </p>

            <div class="flex w-full items-center justify-center gap-[4px] text-[14px] leading-[20px]">
                <span class="text-muted">Sudah punya akun?</span>
                <a href="{{ route('login') }}"
                   class="inline-flex min-h-[48px] items-center font-semibold text-primary transition hover:text-primary-hover">
                    Masuk di sini
                </a>
            </div>
        </form>
    </section>
</main>

<div id="terms-modal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="terms-modal-title"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-ink/55 p-[16px] backdrop-blur-[1.5px]">
    <div class="w-full max-w-[440px] rounded-[20px] border border-border-organic bg-surface p-[20px] shadow-2xl">
        <div class="flex items-center justify-between gap-[12px]">
            <h2 id="terms-modal-title" class="text-[18px] leading-[24px] font-bold text-ink">
                Syarat &amp; Ketentuan PanganLestari
            </h2>
            <button type="button"
                    id="close-terms-modal"
                    aria-label="Tutup syarat dan ketentuan"
                    class="flex size-[36px] cursor-pointer items-center justify-center rounded-full text-muted transition hover:bg-canvas hover:text-ink">
                ×
            </button>
        </div>
        <ul class="mt-[12px] list-disc space-y-[8px] pl-[20px] text-[14px] leading-[20px] text-muted">
            <li>Stok dikunci selama <strong class="font-semibold text-ink">60 menit</strong> setelah pesanan dibuat (maks. batas jam sesi lapak).</li>
            <li>Perpanjangan <strong class="font-semibold text-ink">+45 menit</strong> dapat dipakai 1 kali saat sisa waktu ≤ 15 menit.</li>
            <li>Pembayaran dilakukan langsung di lapak saat pengambilan (<strong class="font-semibold text-ink">Tunai / QRIS</strong>).</li>
            <li>Setiap akun memiliki <strong class="font-semibold text-ink">1 peran permanen</strong> (Pembeli atau Mitra Penjual) dan nomor WhatsApp aktif untuk koordinasi pengambilan.</li>
            <li>Penjual wajib memastikan bahan baku layak konsumsi dan sesuai deskripsi kondisi yang dicantumkan.</li>
        </ul>
        <button type="button"
                id="accept-terms-modal"
                class="mt-[16px] flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-[12px] bg-primary px-[16px] text-[14px] font-semibold text-white transition hover:bg-primary-hover">
            Saya Mengerti
        </button>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const roleInput = document.getElementById('role-input');
        const submitBtn = document.getElementById('register-submit-btn');
        const roleCards = document.querySelectorAll('.role-card');

        function setRole(role) {
            if (!roleInput) return;
            roleInput.value = role;

            roleCards.forEach((card) => {
                const isActive = card.dataset.role === role;
                card.setAttribute('aria-checked', isActive ? 'true' : 'false');
                card.classList.toggle('border-2', isActive);
                card.classList.toggle('border-primary', isActive);
                card.classList.toggle('bg-soft-sage', isActive);
                card.classList.toggle('border', !isActive);
                card.classList.toggle('border-border-organic', !isActive);
                card.classList.toggle('bg-surface', !isActive);
                card.classList.toggle('hover:border-primary/40', !isActive);
            });

            if (submitBtn) {
                submitBtn.textContent = role === 'seller'
                    ? 'Lanjut Isi Data Lapak'
                    : 'Daftar Sekarang';
            }
        }

        roleCards.forEach((card) => {
            card.addEventListener('click', () => setRole(card.dataset.role));
        });

        document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = document.getElementById(btn.dataset.togglePassword);
                if (!target) return;
                const isPassword = target.type === 'password';
                target.type = isPassword ? 'text' : 'password';
                btn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
                btn.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                btn.querySelector('[data-icon-show]')?.classList.toggle('hidden', isPassword);
                btn.querySelector('[data-icon-hide]')?.classList.toggle('hidden', !isPassword);
            });
        });

        const termsModal = document.getElementById('terms-modal');
        const openTermsBtn = document.getElementById('open-terms-modal');
        const closeTermsBtn = document.getElementById('close-terms-modal');
        const acceptTermsBtn = document.getElementById('accept-terms-modal');
        const closeTerms = () => {
            if (!termsModal) return;
            termsModal.classList.add('hidden');
            termsModal.classList.remove('flex');
        };
        openTermsBtn?.addEventListener('click', () => {
            if (!termsModal) return;
            termsModal.classList.remove('hidden');
            termsModal.classList.add('flex');
        });
        closeTermsBtn?.addEventListener('click', closeTerms);
        acceptTermsBtn?.addEventListener('click', closeTerms);
        termsModal?.addEventListener('click', (e) => {
            if (e.target === termsModal) closeTerms();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && termsModal && !termsModal.classList.contains('hidden')) {
                closeTerms();
            }
        });
    })();
</script>
@endpush
