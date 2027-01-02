<div id="pl-report-modal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="pl-report-modal-title"
     class="fixed inset-0 z-50 hidden items-end justify-center bg-ink/55 backdrop-blur-[1.5px] lg:items-center lg:p-6">
    <div class="flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-[24px] border-t border-border-organic bg-surface shadow-2xl lg:max-w-[460px] lg:rounded-[20px] lg:border">
        <div class="shrink-0 px-[16px] pt-[12px] pb-[12px]">
            <div class="mx-auto mb-[12px] h-[4px] w-[40px] rounded-full bg-[#DCDAD2] lg:hidden"></div>
            <div class="flex items-center justify-between gap-[12px]">
                <div class="flex items-center gap-[8px]">
                    <span class="flex size-[32px] shrink-0 items-center justify-center rounded-full bg-danger-bg">
                        <img src="{{ asset('images/icons/flag-red.svg') }}" alt="" class="h-[18px] w-[18px]">
                    </span>
                    <h2 id="pl-report-modal-title" class="text-[20px] leading-[28px] font-bold tracking-[-0.2px] text-ink">
                        Laporkan Lapak
                    </h2>
                </div>
                <button type="button"
                        id="pl-report-close"
                        aria-label="Tutup pop-up laporan"
                        class="flex size-[40px] shrink-0 cursor-pointer items-center justify-center rounded-full transition hover:bg-canvas">
                    <img src="{{ asset('images/icons/close.svg') }}" alt="" class="h-[22px] w-[22px]">
                </button>
            </div>
        </div>

        <form id="pl-report-form" method="POST" action="" enctype="multipart/form-data" class="flex flex-1 flex-col overflow-hidden">
            @csrf

            <div class="flex flex-1 flex-col gap-[12px] overflow-y-auto px-[16px] pb-[16px]">
                <div class="flex items-center gap-[12px] rounded-[12px] border border-border-organic bg-canvas p-[12px]">
                    <span class="flex size-[40px] shrink-0 items-center justify-center rounded-full border border-border-organic bg-surface">
                        <img src="{{ asset('images/icons/store-green.svg') }}" alt="" class="h-[20px] w-[20px]">
                    </span>
                    <div class="min-w-0 flex-1">
                        <p id="pl-report-store" class="truncate text-[15px] leading-[20px] font-semibold text-ink"></p>
                        <p id="pl-report-item" class="truncate text-[12px] leading-[16px] font-semibold text-muted"></p>
                    </div>
                </div>

                <fieldset class="flex flex-col gap-[8px]">
                    <legend class="mb-[4px] text-[14px] leading-[18px] font-semibold text-ink">
                        Pilih Alasan Laporan
                    </legend>
                    @foreach ([
                        'bahan_busuk' => ['label' => 'Bahan sudah busuk / tidak layak olah', 'completed_only' => true],
                        'foto_tidak_sesuai' => ['label' => 'Foto tidak sesuai kondisi asli', 'completed_only' => true],
                        'harga_tidak_sesuai' => ['label' => 'Harga berbeda saat bayar di lapak', 'completed_only' => false],
                        'lapak_tutup' => ['label' => 'Lapak tutup atau penjual tidak ada', 'completed_only' => false],
                        'lainnya' => ['label' => 'Alasan lainnya', 'completed_only' => false],
                    ] as $reasonKey => $reasonMeta)
                        <label @if ($reasonMeta['completed_only']) data-completed-only="1" @endif
                               class="flex min-h-[48px] cursor-pointer items-center gap-[10px] rounded-[12px] border border-border-organic bg-surface px-[13px] py-[10px] text-[14px] leading-[18px] font-semibold text-ink transition has-[:checked]:border-danger-text has-[:checked]:bg-danger-bg has-[:checked]:text-danger-text">
                            <input type="radio"
                                   name="reason"
                                   value="{{ $reasonKey }}"
                                   {{ $reasonKey === 'bahan_busuk' ? 'checked' : '' }}
                                   class="size-[16px] accent-danger-text">
                            <span>{{ $reasonMeta['label'] }}</span>
                        </label>
                    @endforeach
                </fieldset>

                <div class="flex flex-col gap-[6px]">
                    <label for="pl-report-description" class="text-[14px] leading-[18px] font-semibold text-ink">
                        Keterangan Tambahan
                        <span id="pl-report-desc-req" class="hidden text-[12px] font-semibold text-danger-text">(Wajib untuk alasan lainnya)</span>
                    </label>
                    <textarea id="pl-report-description"
                              name="description"
                              rows="2"
                              maxlength="500"
                              placeholder="Jelaskan singkat kendala yang kamu alami..."
                              class="w-full rounded-[12px] border border-border-organic bg-canvas p-[12px] text-[14px] leading-[20px] text-ink placeholder:text-muted focus:border-danger-text focus:bg-surface focus:ring-2 focus:ring-danger-text/15 focus:outline-none"></textarea>
                </div>

                <div class="flex flex-col gap-[8px]">
                    <input type="file"
                           id="pl-report-photo"
                           name="photo"
                           accept="image/jpeg,image/png,image/webp"
                           class="sr-only">
                    <label for="pl-report-photo"
                           class="flex min-h-[48px] w-full cursor-pointer items-center justify-center gap-[8px] rounded-[12px] border border-dashed border-primary/45 bg-canvas px-[14px] text-[14px] font-semibold text-primary transition hover:bg-soft-sage">
                        <img src="{{ asset('images/icons/camera-green.svg') }}" alt="" class="h-[20px] w-[20px] shrink-0">
                        <span>Tambah Foto Bukti (Opsional)</span>
                    </label>
                    <p id="pl-report-photo-error" class="hidden text-[12px] font-semibold text-danger-text"></p>
                    <div id="pl-report-photo-preview-wrap" class="hidden items-center gap-[10px] rounded-[12px] border border-border-organic bg-canvas p-[8px]">
                        <img id="pl-report-photo-preview" src="" alt="Preview bukti" class="size-[48px] rounded-[8px] object-cover">
                        <span id="pl-report-photo-name" class="min-w-0 flex-1 truncate text-[12px] font-semibold text-ink"></span>
                        <button type="button"
                                id="pl-report-photo-remove"
                                class="cursor-pointer rounded-[8px] px-[8px] py-[4px] text-[12px] font-semibold text-danger-text hover:bg-danger-bg">
                            Hapus
                        </button>
                    </div>
                </div>

                <p class="rounded-[12px] bg-canvas px-[12px] py-[10px] text-[12px] leading-[18px] text-muted">
                    Laporan akan ditinjau tim PanganLestari untuk menjaga kualitas lapak.
                </p>
            </div>

            <footer class="shrink-0 border-t border-border-organic bg-surface px-[16px] pt-[12px] pb-[16px]">
                <button type="submit"
                        class="flex min-h-[48px] w-full cursor-pointer items-center justify-center rounded-[12px] bg-danger-text px-[16px] text-[15px] leading-[20px] font-semibold text-white transition hover:bg-[#912018]">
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
            const isCompleted = (detail.orderStatus || 'completed') === 'completed';
            form.action = `/pesanan/${encodeURIComponent(detail.orderId || '')}/report`;
            storeEl.textContent = `${detail.storeName || ''} · ${detail.orderCode || ''}`;
            itemEl.textContent = detail.itemSummary || '';

            modal.querySelectorAll('[data-completed-only="1"]').forEach((labelEl) => {
                labelEl.classList.toggle('hidden', !isCompleted);
                const inputEl = labelEl.querySelector('input[type="radio"]');
                if (inputEl) {
                    inputEl.disabled = !isCompleted;
                }
            });

            const defaultReason = isCompleted ? 'bahan_busuk' : 'lapak_tutup';
            const defaultRadio = modal.querySelector(`input[name="reason"][value="${defaultReason}"]`);
            if (defaultRadio) defaultRadio.checked = true;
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
