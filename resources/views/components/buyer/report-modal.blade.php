<div id="pl-report-modal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="pl-report-modal-title"
     class="fixed inset-0 z-50 hidden items-end justify-center bg-[#1C241E]/55 backdrop-blur-[1.5px] lg:items-center lg:p-6">
    <div class="flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-[24px] border-t border-[#E8E6DF] bg-[#FFFFFF] shadow-2xl lg:max-w-[460px] lg:rounded-[20px] lg:border">
        <div class="shrink-0 px-[16px] pt-[12px] pb-[12px]">
            <div class="mx-auto mb-[12px] h-[4px] w-[40px] rounded-full bg-[#DCDAD2] lg:hidden"></div>
            <div class="flex items-center justify-between gap-[12px]">
                <div class="flex items-center gap-[8px]">
                    <span class="flex size-[32px] shrink-0 items-center justify-center rounded-full bg-[#FEECEB]">
                        <img src="{{ asset('images/icons/flag-red.svg') }}" alt="" class="h-[18px] w-[18px]">
                    </span>
                    <h2 id="pl-report-modal-title" class="text-[20px] leading-[28px] font-bold tracking-[-0.2px] text-[#1C241E]">
                        Laporkan Lapak
                    </h2>
                </div>
                <button type="button"
                        id="pl-report-close"
                        aria-label="Tutup pop-up laporan"
                        class="flex size-[40px] shrink-0 cursor-pointer items-center justify-center rounded-full transition hover:bg-[#FAF9F5]">
                    <img src="{{ asset('images/icons/close.svg') }}" alt="" class="h-[22px] w-[22px]">
                </button>
            </div>
        </div>

        <form id="pl-report-form" method="POST" action="" enctype="multipart/form-data" class="flex flex-1 flex-col overflow-hidden">
            @csrf

            <div class="flex flex-1 flex-col gap-[12px] overflow-y-auto px-[16px] pb-[16px]">
                <div class="flex items-center gap-[12px] rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] p-[12px]">
                    <span class="flex size-[40px] shrink-0 items-center justify-center rounded-full border border-[#E8E6DF] bg-[#FFFFFF]">
                        <img src="{{ asset('images/icons/store-green.svg') }}" alt="" class="h-[20px] w-[20px]">
                    </span>
                    <div class="min-w-0 flex-1">
                        <p id="pl-report-store" class="truncate text-[15px] leading-[20px] font-semibold text-[#1C241E]"></p>
                        <p id="pl-report-item" class="truncate text-[12px] leading-[16px] font-semibold text-[#5C6860]"></p>
                    </div>
                </div>

                <fieldset class="flex flex-col gap-[8px]">
                    <legend class="mb-[4px] text-[14px] leading-[18px] font-semibold text-[#1C241E]">
                        Pilih Alasan Laporan
                    </legend>
                    @foreach ([
                        'bahan_busuk' => 'Bahan sudah busuk / tidak layak olah',
                        'foto_tidak_sesuai' => 'Foto tidak sesuai kondisi asli',
                        'harga_tidak_sesuai' => 'Harga berbeda saat bayar di lapak',
                        'lapak_tutup' => 'Lapak tutup atau penjual tidak ada',
                        'lainnya' => 'Alasan lainnya',
                    ] as $reasonKey => $reasonLabel)
                        <label class="flex min-h-[48px] cursor-pointer items-center gap-[10px] rounded-[12px] border border-[#E8E6DF] bg-[#FFFFFF] px-[13px] py-[10px] text-[14px] leading-[18px] font-semibold text-[#1C241E] transition has-[:checked]:border-[#B42318] has-[:checked]:bg-[#FEECEB] has-[:checked]:text-[#B42318]">
                            <input type="radio"
                                   name="reason"
                                   value="{{ $reasonKey }}"
                                   {{ $reasonKey === 'bahan_busuk' ? 'checked' : '' }}
                                   class="size-[16px] accent-[#B42318]">
                            <span>{{ $reasonLabel }}</span>
                        </label>
                    @endforeach
                </fieldset>

                <div class="flex flex-col gap-[6px]">
                    <label for="pl-report-description" class="text-[14px] leading-[18px] font-semibold text-[#1C241E]">
                        Keterangan Tambahan
                        <span id="pl-report-desc-req" class="hidden text-[12px] font-semibold text-[#B42318]">(Wajib untuk alasan lainnya)</span>
                    </label>
                    <textarea id="pl-report-description"
                              name="description"
                              rows="2"
                              maxlength="500"
                              placeholder="Jelaskan singkat kendala yang kamu alami..."
                              class="w-full rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] p-[12px] text-[14px] leading-[20px] text-[#1C241E] placeholder:text-[#5C6860] focus:border-[#B42318] focus:bg-[#FFFFFF] focus:ring-2 focus:ring-[#B42318]/15 focus:outline-none"></textarea>
                </div>

                <div class="flex flex-col gap-[8px]">
                    <input type="file"
                           id="pl-report-photo"
                           name="photo"
                           accept="image/jpeg,image/png,image/webp"
                           class="sr-only">
                    <label for="pl-report-photo"
                           class="flex min-h-[48px] w-full cursor-pointer items-center justify-center gap-[8px] rounded-[12px] border border-dashed border-[#1F5E3B]/45 bg-[#FAF9F5] px-[14px] text-[14px] font-semibold text-[#1F5E3B] transition hover:bg-[#EAF3ED]">
                        <img src="{{ asset('images/icons/camera-green.svg') }}" alt="" class="h-[20px] w-[20px] shrink-0">
                        <span>Tambah Foto Bukti (Opsional)</span>
                    </label>
                    <p id="pl-report-photo-error" class="hidden text-[12px] font-semibold text-[#B42318]"></p>
                    <div id="pl-report-photo-preview-wrap" class="hidden items-center gap-[10px] rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] p-[8px]">
                        <img id="pl-report-photo-preview" src="" alt="Preview bukti" class="size-[48px] rounded-[8px] object-cover">
                        <span id="pl-report-photo-name" class="min-w-0 flex-1 truncate text-[12px] font-semibold text-[#1C241E]"></span>
                        <button type="button"
                                id="pl-report-photo-remove"
                                class="cursor-pointer rounded-[8px] px-[8px] py-[4px] text-[12px] font-semibold text-[#B42318] hover:bg-[#FEECEB]">
                            Hapus
                        </button>
                    </div>
                </div>

                <p class="rounded-[12px] bg-[#FAF9F5] px-[12px] py-[10px] text-[12px] leading-[18px] text-[#5C6860]">
                    Laporan akan ditinjau tim PanganLestari untuk menjaga kualitas lapak.
                </p>
            </div>

            <footer class="shrink-0 border-t border-[#E8E6DF] bg-[#FFFFFF] px-[16px] pt-[12px] pb-[16px]">
                <button type="submit"
                        class="flex min-h-[48px] w-full cursor-pointer items-center justify-center rounded-[12px] bg-[#B42318] px-[16px] text-[15px] leading-[20px] font-semibold text-white transition hover:bg-[#912018]">
                    Kirim Laporan
                </button>
            </footer>
        </form>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const modal = document.getElementById('pl-report-modal');
        if (!modal) return;

        const form = document.getElementById('pl-report-form');
        const closeBtn = document.getElementById('pl-report-close');
        const storeEl = document.getElementById('pl-report-store');
        const itemEl = document.getElementById('pl-report-item');
        const descEl = document.getElementById('pl-report-description');
        const descReq = document.getElementById('pl-report-desc-req');
        const photoInput = document.getElementById('pl-report-photo');
        const photoErr = document.getElementById('pl-report-photo-error');
        const previewWrap = document.getElementById('pl-report-photo-preview-wrap');
        const previewImg = document.getElementById('pl-report-photo-preview');
        const previewName = document.getElementById('pl-report-photo-name');
        const removePhotoBtn = document.getElementById('pl-report-photo-remove');

        function syncReasonRequirement() {
            const selected = modal.querySelector('input[name="reason"]:checked');
            const isOther = selected && selected.value === 'lainnya';
            descEl.required = Boolean(isOther);
            descReq.classList.toggle('hidden', !isOther);
        }

        function clearPhoto() {
            photoInput.value = '';
            photoErr.classList.add('hidden');
            photoErr.textContent = '';
            previewWrap.classList.add('hidden');
            previewWrap.classList.remove('flex');
            previewImg.src = '';
            previewName.textContent = '';
        }

        function closeModal() {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        }

        modal.querySelectorAll('input[name="reason"]').forEach((radio) => {
            radio.addEventListener('change', syncReasonRequirement);
        });

        photoInput.addEventListener('change', () => {
            const file = photoInput.files && photoInput.files[0];
            if (!file) {
                clearPhoto();
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                clearPhoto();
                photoErr.textContent = 'Ukuran foto maksimal 2 MB.';
                photoErr.classList.remove('hidden');
                return;
            }
            photoErr.classList.add('hidden');
            previewName.textContent = file.name;
            previewImg.src = URL.createObjectURL(file);
            previewWrap.classList.remove('hidden');
            previewWrap.classList.add('flex');
        });

        removePhotoBtn.addEventListener('click', clearPhoto);
        closeBtn.addEventListener('click', closeModal);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeModal();
            }
        });

        window.addEventListener('pl:open-report', (e) => {
            const detail = e.detail || {};
            form.action = `/pesanan/${encodeURIComponent(detail.orderId || '')}/report`;
            storeEl.textContent = `${detail.storeName || ''} · ${detail.orderCode || ''}`;
            itemEl.textContent = detail.itemSummary || '';
            const firstRadio = modal.querySelector('input[name="reason"][value="bahan_busuk"]');
            if (firstRadio) firstRadio.checked = true;
            descEl.value = '';
            clearPhoto();
            syncReasonRequirement();
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
        });
    })();
</script>
@endpush
