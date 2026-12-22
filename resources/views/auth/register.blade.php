@extends('layouts.app')

@section('title', 'Daftar — PanganLestari')

@section('content')
@php
    $selectedRole = old('role', request('role') === 'seller' ? 'seller' : 'buyer');
    if (! in_array($selectedRole, ['buyer', 'seller'], true)) {
        $selectedRole = 'buyer';
    }
@endphp

<main class="mx-auto flex min-h-screen w-full max-w-[448px] flex-col items-start justify-center gap-[16px] px-[16px] py-[39px]">
    {{-- Top Branding --}}
    <header class="flex w-full flex-col items-center gap-[8px]">
        <div class="flex items-center gap-[8px]">
            <div class="flex size-[44px] shrink-0 items-center justify-center rounded-full bg-[#EAF3ED]">
                <img src="{{ asset('images/icons/logo-leaf.svg') }}" alt="Logo PanganLestari" class="h-[26px] w-[26px]">
            </div>
            <h1 class="text-[24px] leading-[32px] font-bold tracking-[-0.6px] text-[#1C241E]">
                PanganLestari
            </h1>
        </div>
        <p class="max-w-[300px] text-center text-[14px] leading-[20px] font-normal text-[#5C6860]">
            Selamatkan bahan baku segar, hemat belanja harian.
        </p>
    </header>

    {{-- Main White Card --}}
    <section class="flex w-full flex-col gap-[16px] rounded-[16px] border border-[#E8E6DF] bg-[#FFFFFF] p-[17px] shadow-[0_2px_4px_rgba(28,36,30,0.04)]">
        {{-- Tab Switcher --}}
        <nav aria-label="Pilih masuk atau daftar" class="grid w-full grid-cols-2 gap-[4px] rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] p-[5px]">
            <a href="{{ route('login') }}"
               class="flex min-h-[48px] items-center justify-center rounded-[8px] px-4 text-center text-[14px] leading-[18px] font-semibold text-[#5C6860] transition hover:text-[#1C241E]">
                Masuk
            </a>
            <span aria-current="page"
                  class="flex min-h-[48px] items-center justify-center rounded-[8px] bg-[#1F5E3B] px-4 text-center text-[14px] leading-[18px] font-semibold text-white">
                Daftar
            </span>
        </nav>

        {{-- Form Daftar Step 1 --}}
        <form method="POST" action="{{ route('register.submit') }}" class="flex w-full flex-col gap-[16px]">
            @csrf
            <input type="hidden" name="role" id="role-input" value="{{ $selectedRole }}">

            {{-- Role Selector --}}
            <div class="flex w-full flex-col gap-[4px]">
                <span class="text-[14px] leading-[18px] font-semibold text-[#1C241E]">
                    Daftar sebagai
                </span>
                <div class="grid w-full grid-cols-2 gap-[8px]" role="radiogroup" aria-label="Pilih peran akun">
                    <button type="button"
                            data-role="buyer"
                            role="radio"
                            aria-checked="{{ $selectedRole === 'buyer' ? 'true' : 'false' }}"
                            class="role-card flex flex-col items-start gap-[4px] rounded-[12px] p-[13px] text-left transition {{ $selectedRole === 'buyer' ? 'border-2 border-[#1F5E3B] bg-[#EAF3ED]' : 'border border-[#E8E6DF] bg-[#FFFFFF] hover:border-[#1F5E3B]/40' }}">
                        <img src="{{ asset('images/icons/role-buyer.svg') }}" alt="" class="h-[24px] w-[24px] shrink-0">
                        <span class="text-[16px] leading-[22px] font-semibold text-[#1C241E]">Pembeli</span>
                        <span class="text-[14px] leading-[20px] font-normal text-[#5C6860]">Cari bahan masak hemat</span>
                    </button>

                    <button type="button"
                            data-role="seller"
                            role="radio"
                            aria-checked="{{ $selectedRole === 'seller' ? 'true' : 'false' }}"
                            class="role-card flex flex-col items-start gap-[4px] rounded-[12px] p-[13px] text-left transition {{ $selectedRole === 'seller' ? 'border-2 border-[#1F5E3B] bg-[#EAF3ED]' : 'border border-[#E8E6DF] bg-[#FFFFFF] hover:border-[#1F5E3B]/40' }}">
                        <img src="{{ asset('images/icons/role-seller.svg') }}" alt="" class="h-[24px] w-[24px] shrink-0">
                        <span class="text-[16px] leading-[22px] font-semibold text-[#1C241E]">Mitra Penjual</span>
                        <span class="text-[14px] leading-[20px] font-normal text-[#5C6860]">Jual cepat stok harian &amp; berlebih</span>
                    </button>
                </div>
                @error('role')
                    <p class="mt-1 text-[12px] font-medium text-[#B42318]">{{ $message }}</p>
                @enderror
            </div>

            {{-- Form Fields --}}
            <div class="flex w-full flex-col gap-[12px]">
                <div class="flex w-full flex-col gap-[4px]">
                    <label for="name" class="text-[14px] leading-[18px] font-semibold text-[#1C241E]">
                        Nama Lengkap
                    </label>
                    <input type="text"
                           id="name"
                           name="name"
                           value="{{ old('name') }}"
                           required
                           autocomplete="name"
                           placeholder="Contoh: Daeng Rani"
                           class="min-h-[48px] w-full rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] px-[13px] py-[12px] text-[14px] leading-[20px] text-[#1C241E] placeholder:text-[#5C6860] focus:border-[#1F5E3B] focus:bg-[#FFFFFF] focus:ring-2 focus:ring-[#1F5E3B]/15 focus:outline-none">
                    @error('name')
                        <p class="text-[12px] font-medium text-[#B42318]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex w-full flex-col gap-[4px]">
                    <label for="phone" class="text-[14px] leading-[18px] font-semibold text-[#1C241E]">
                        Nomor WhatsApp (Wajib)
                    </label>
                    <input type="tel"
                           id="phone"
                           name="phone"
                           value="{{ old('phone') }}"
                           required
                           autocomplete="tel"
                           inputmode="tel"
                           placeholder="Contoh: 0813-4567-8910"
                           class="min-h-[48px] w-full rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] px-[13px] py-[12px] text-[14px] leading-[20px] text-[#1C241E] tabular-nums placeholder:text-[#5C6860] focus:border-[#1F5E3B] focus:bg-[#FFFFFF] focus:ring-2 focus:ring-[#1F5E3B]/15 focus:outline-none">
                    <p class="text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-[#5C6860]">
                        Dipakai untuk koordinasi pengambilan di lapak
                    </p>
                    @error('phone')
                        <p class="text-[12px] font-medium text-[#B42318]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex w-full flex-col gap-[4px]">
                    <label for="password" class="text-[14px] leading-[18px] font-semibold text-[#1C241E]">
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
                               class="min-h-[48px] w-full rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] py-[12px] pr-[49px] pl-[13px] text-[14px] leading-[20px] text-[#1C241E] placeholder:text-[#5C6860] focus:border-[#1F5E3B] focus:bg-[#FFFFFF] focus:ring-2 focus:ring-[#1F5E3B]/15 focus:outline-none">
                        <button type="button"
                                data-toggle-password="password"
                                aria-label="Tampilkan kata sandi"
                                aria-pressed="false"
                                class="absolute top-0 right-0 flex size-[48px] items-center justify-center rounded-r-[12px] opacity-80 transition hover:opacity-100 focus:outline-none">
                            <img src="{{ asset('images/icons/eye.svg') }}" alt="" class="h-[20px] w-[20px]">
                        </button>
                    </div>
                    @error('password')
                        <p class="text-[12px] font-medium text-[#B42318]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-[4px]">
                    <button type="submit"
                            id="register-submit-btn"
                            class="flex min-h-[48px] w-full cursor-pointer items-center justify-center rounded-[12px] bg-[#1F5E3B] px-[16px] py-[14px] text-center text-[15px] leading-[20px] font-semibold text-white transition hover:bg-[#16442B] focus:ring-2 focus:ring-[#1F5E3B]/30 focus:outline-none">
                        {{ $selectedRole === 'seller' ? 'Lanjut Isi Data Lapak' : 'Daftar Sekarang' }}
                    </button>
                </div>
            </div>

            {{-- Legal Agreement --}}
            <p class="text-center text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-[#5C6860]">
                Dengan mendaftar, kamu menyetujui Syarat &amp; Ketentuan PanganLestari.
            </p>

            {{-- Bottom Link --}}
            <div class="flex w-full items-center justify-center gap-[4px] text-[14px] leading-[20px]">
                <span class="text-[#5C6860]">Sudah punya akun?</span>
                <a href="{{ route('login') }}"
                   class="inline-flex min-h-[48px] items-center font-semibold text-[#1F5E3B] transition hover:text-[#16442B]">
                    Masuk di sini
                </a>
            </div>
        </form>
    </section>
</main>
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
                card.classList.toggle('border-[#1F5E3B]', isActive);
                card.classList.toggle('bg-[#EAF3ED]', isActive);
                card.classList.toggle('border', !isActive);
                card.classList.toggle('border-[#E8E6DF]', !isActive);
                card.classList.toggle('bg-[#FFFFFF]', !isActive);
                card.classList.toggle('hover:border-[#1F5E3B]/40', !isActive);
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
                btn.classList.toggle('opacity-100', isPassword);
                btn.classList.toggle('opacity-80', !isPassword);
            });
        });
    })();
</script>
@endpush
