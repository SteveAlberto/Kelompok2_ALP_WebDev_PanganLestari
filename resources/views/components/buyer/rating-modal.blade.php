<div id="pl-rating-modal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="pl-rating-modal-title"
     class="fixed inset-0 z-50 hidden items-end justify-center bg-[#1C241E]/55 backdrop-blur-[1.5px] lg:items-center lg:p-6">
    <div class="flex max-h-[90vh] w-full flex-col overflow-hidden rounded-t-[24px] border-t border-[#E8E6DF] bg-[#FFFFFF] shadow-2xl lg:max-w-[460px] lg:rounded-[20px] lg:border">
        <div class="shrink-0 px-[16px] pt-[12px] pb-[12px]">
            <div class="mx-auto mb-[12px] h-[4px] w-[40px] rounded-full bg-[#DCDAD2] lg:hidden"></div>
            <div class="flex items-center justify-between gap-[12px]">
                <h2 id="pl-rating-modal-title" class="text-[20px] leading-[28px] font-bold tracking-[-0.2px] text-[#1C241E]">
                    Beri Rating Lapak
                </h2>
                <button type="button"
                        id="pl-rating-close"
                        aria-label="Tutup pop-up rating"
                        class="flex size-[40px] shrink-0 cursor-pointer items-center justify-center rounded-full transition hover:bg-[#FAF9F5]">
                    <img src="{{ asset('images/icons/close.svg') }}" alt="" class="h-[22px] w-[22px]">
                </button>
            </div>
        </div>

        <form id="pl-rating-form" method="POST" action="" class="flex flex-1 flex-col overflow-hidden">
            @csrf
            <input type="hidden" name="rating" id="pl-rating-input" value="5">

            <div class="flex flex-1 flex-col gap-[16px] overflow-y-auto px-[16px] pb-[16px]">
                <div class="flex items-center gap-[12px] rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] p-[12px]">
                    <img id="pl-rating-photo"
                         src="{{ asset('images/demo/wortel.png') }}"
                         alt=""
                         class="size-[48px] shrink-0 rounded-[8px] bg-[#FFFFFF] object-cover">
                    <div class="min-w-0 flex-1">
                        <p id="pl-rating-store" class="truncate text-[15px] leading-[20px] font-semibold text-[#1C241E]"></p>
                        <p id="pl-rating-item" class="truncate text-[13px] leading-[18px] text-[#5C6860]"></p>
                    </div>
                </div>

                <div class="flex flex-col items-center gap-[8px]">
                    <div class="flex items-center justify-center gap-[8px]" role="radiogroup" aria-label="Pilih nilai bintang">
                        @for ($star = 1; $star <= 5; $star++)
                            <button type="button"
                                    data-star-value="{{ $star }}"
                                    aria-label="{{ $star }} bintang"
                                    class="flex size-[44px] cursor-pointer items-center justify-center rounded-full text-[32px] leading-none text-[#F59E0B] transition hover:scale-110">
                                ★
                            </button>
                        @endfor
                    </div>
                    <p id="pl-rating-label" class="text-[14px] leading-[20px] font-semibold text-[#1F5E3B] tabular-nums">
                        5/5 — Sangat Memuaskan
                    </p>
                </div>

                <div class="flex flex-col gap-[8px]">
                    <span class="text-[14px] leading-[18px] font-semibold text-[#1C241E]">
                        Apa yang paling bagus?
                    </span>
                    <div class="flex flex-wrap gap-[8px]">
                        @foreach ([
                            'sesuai_foto' => 'Sesuai foto',
                            'layak_masak' => 'Masih layak masak',
                            'penjual_ramah' => 'Penjual ramah',
                            'ambil_cepat' => 'Ambil cepat',
                        ] as $tagKey => $tagLabel)
                            <label class="pl-rating-tag cursor-pointer rounded-full border border-[#E8E6DF] bg-[#FFFFFF] px-[14px] py-[8px] text-[13px] leading-[18px] font-semibold text-[#1C241E] transition has-[:checked]:border-[#1F5E3B] has-[:checked]:bg-[#EAF3ED] has-[:checked]:text-[#1F5E3B]">
                                <input type="checkbox" name="tags[]" value="{{ $tagKey }}" class="sr-only">
                                <span>{{ $tagLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex flex-col gap-[6px]">
                    <label for="pl-rating-comment" class="text-[14px] leading-[18px] font-semibold text-[#1C241E]">
                        Ulasan Singkat (Opsional)
                    </label>
                    <textarea id="pl-rating-comment"
                              name="comment"
                              rows="3"
                              maxlength="500"
                              placeholder="Ceritakan kondisi bahan baku saat diambil..."
                              class="w-full rounded-[12px] border border-[#E8E6DF] bg-[#FAF9F5] p-[12px] text-[14px] leading-[20px] text-[#1C241E] placeholder:text-[#5C6860] focus:border-[#1F5E3B] focus:bg-[#FFFFFF] focus:ring-2 focus:ring-[#1F5E3B]/15 focus:outline-none"></textarea>
                </div>
            </div>

            <footer class="shrink-0 border-t border-[#E8E6DF] bg-[#FFFFFF] px-[16px] pt-[12px] pb-[16px]">
                <button type="submit"
                        class="flex min-h-[48px] w-full cursor-pointer items-center justify-center rounded-[12px] bg-[#1F5E3B] px-[16px] text-[15px] leading-[20px] font-semibold text-white transition hover:bg-[#16442B]">
                    Kirim Rating
                </button>
            </footer>
        </form>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        const modal = document.getElementById('pl-rating-modal');
        if (!modal) return;

        const form = document.getElementById('pl-rating-form');
        const closeBtn = document.getElementById('pl-rating-close');
        const ratingInput = document.getElementById('pl-rating-input');
        const ratingLabel = document.getElementById('pl-rating-label');
        const storeEl = document.getElementById('pl-rating-store');
        const itemEl = document.getElementById('pl-rating-item');
        const photoEl = document.getElementById('pl-rating-photo');
        const commentEl = document.getElementById('pl-rating-comment');
        const starBtns = modal.querySelectorAll('[data-star-value]');

        const labels = {
            1: '1/5 — Sangat Kurang',
            2: '2/5 — Kurang',
            3: '3/5 — Cukup',
            4: '4/5 — Bagus',
            5: '5/5 — Sangat Memuaskan',
        };

        function setStars(value) {
            const val = Math.min(5, Math.max(1, Number(value) || 5));
            ratingInput.value = String(val);
            ratingLabel.textContent = labels[val] || labels[5];
            starBtns.forEach((btn) => {
                const s = Number(btn.dataset.starValue);
                btn.classList.toggle('text-[#F59E0B]', s <= val);
                btn.classList.toggle('text-[#DCDAD2]', s > val);
            });
        }

        function closeModal() {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        }

        starBtns.forEach((btn) => {
            btn.addEventListener('click', () => setStars(btn.dataset.starValue));
        });

        closeBtn.addEventListener('click', closeModal);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeModal();
            }
        });

        window.addEventListener('pl:open-rating', (e) => {
            const detail = e.detail || {};
            form.action = `/pesanan/${encodeURIComponent(detail.orderId || '')}/rating`;
            storeEl.textContent = `${detail.storeName || ''} · ${detail.orderCode || ''}`;
            itemEl.textContent = detail.itemSummary || '';
            if (detail.itemPhoto) {
                photoEl.src = detail.itemPhoto;
                photoEl.classList.remove('hidden');
            }
            modal.querySelectorAll('input[name="tags[]"]').forEach((cb) => {
                cb.checked = false;
            });
            commentEl.value = '';
            setStars(5);
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
        });
    })();
</script>
@endpush
