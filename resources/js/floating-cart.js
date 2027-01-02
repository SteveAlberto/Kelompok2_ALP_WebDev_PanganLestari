export const CART_STORAGE_KEY = 'pl_cart_v1';
const MAX_QTY_PER_ITEM = 99;

function clampItemMaxStock(rawMaxStock) {
    return Math.min(MAX_QTY_PER_ITEM, Math.max(1, Number(rawMaxStock) || 1));
}

function formatRupiah(amount) {
    const num = Math.max(0, Math.round(Number(amount) || 0));
    return 'Rp ' + num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

function formatWeight(totalKg) {
    const kg = Math.max(0, Number(totalKg) || 0);
    if (kg < 1) {
        return `${Math.round(kg * 1000)} gr`;
    }
    const rounded = Math.round(kg * 100) / 100;
    const text = Number.isInteger(rounded)
        ? String(rounded)
        : rounded.toString().replace('.', ',');
    return `${text} kg`;
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function readCart() {
    try {
        const raw = window.localStorage.getItem(CART_STORAGE_KEY);
        if (!raw) return null;
        const parsed = JSON.parse(raw);
        if (!parsed || typeof parsed !== 'object' || !Array.isArray(parsed.items) || parsed.items.length === 0) {
            return null;
        }
        return parsed;
    } catch (_) {
        return null;
    }
}

function saveCart(cart) {
    try {
        if (!cart || !Array.isArray(cart.items) || cart.items.length === 0) {
            window.localStorage.removeItem(CART_STORAGE_KEY);
            return;
        }
        window.localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(cart));
    } catch (_) {}
}

function clearCart() {
    try {
        window.localStorage.removeItem(CART_STORAGE_KEY);
    } catch (_) {}
}

function getTotals(cart) {
    let totalCount = 0;
    let totalPrice = 0;
    let totalSavings = 0;
    let totalWeightKg = 0;
    let maxStart = null;
    let minDeadline = null;

    if (cart && Array.isArray(cart.items)) {
        cart.items.forEach((item) => {
            const qty = Math.max(1, Number(item.quantity) || 1);
            const disc = Number(item.discount_price) || 0;
            const orig = Math.max(disc, Number(item.original_price) || disc);
            totalCount += qty;
            totalPrice += disc * qty;
            totalSavings += (orig - disc) * qty;
            totalWeightKg += (Number(item.weight_kg_per_unit) || 0) * qty;

            if (item.pickup_start) {
                const normalizedStart = String(item.pickup_start).slice(0, 5).replace('.', ':');
                if (maxStart === null || normalizedStart > maxStart) {
                    maxStart = normalizedStart;
                }
            }

            if (item.pickup_deadline) {
                const normalized = String(item.pickup_deadline).slice(0, 5).replace('.', ':');
                if (minDeadline === null || normalized < minDeadline) {
                    minDeadline = normalized;
                }
            }
        });
    }

    return {
        totalCount,
        totalPrice,
        totalSavings,
        totalWeightKg,
        maxStart: maxStart ? maxStart.replace(':', '.') : null,
        minDeadline: (minDeadline || '19:00').replace(':', '.'),
    };
}

function parsePayload(el) {
    try {
        return JSON.parse(el.dataset.product || 'null');
    } catch (_) {
        return null;
    }
}

function initFloatingCart() {
    const root = document.getElementById('pl-cart-root');
    if (!root) return;

    const trashIcon = root.dataset.trashIcon || '/images/icons/trash.svg';
    const catalogUrl = root.dataset.catalogUrl || '/katalog';

    const bar = document.getElementById('pl-floating-cart-bar');
    const barTrigger = document.getElementById('pl-floating-cart-trigger');
    const barCount = document.getElementById('pl-bar-count');
    const barStore = document.getElementById('pl-bar-store');
    const barTotal = document.getElementById('pl-bar-total');

    const modal = document.getElementById('pl-cart-modal');
    const modalClose = document.getElementById('pl-cart-modal-close');
    const modalImpact = document.getElementById('pl-modal-impact');
    const modalStoreName = document.getElementById('pl-modal-store-name');
    const modalStoreAddress = document.getElementById('pl-modal-store-address');
    const modalDeadline = document.getElementById('pl-modal-deadline');
    const modalSyncNotice = document.getElementById('pl-modal-sync-notice');
    const modalItems = document.getElementById('pl-modal-items');
    const modalAddMore = document.getElementById('pl-modal-add-more');
    const modalTotal = document.getElementById('pl-modal-total');
    const checkoutForm = document.getElementById('pl-checkout-form');
    const checkoutSubmit = document.getElementById('pl-checkout-submit');
    const hiddenInputs = document.getElementById('pl-checkout-hidden-inputs');

    const switchModal = document.getElementById('pl-cart-switch-modal');
    const switchMessage = document.getElementById('pl-switch-message');
    const switchCancel = document.getElementById('pl-switch-cancel');
    const switchConfirm = document.getElementById('pl-switch-confirm');

    let pendingAction = null;
    let isSubmittingCheckout = false;

    if (root.dataset.clearCart === '1') {
        clearCart();
    }

    function setSyncNotice(message, isError = false) {
        if (!modalSyncNotice) return;
        if (!message) {
            modalSyncNotice.textContent = '';
            modalSyncNotice.classList.add('hidden');
            return;
        }
        modalSyncNotice.textContent = message;
        modalSyncNotice.classList.remove('hidden', 'bg-warning-bg', 'text-warning-text', 'border-warning-text/30', 'bg-danger-bg', 'text-danger-text', 'border-danger-text/30');
        if (isError) {
            modalSyncNotice.classList.add('bg-danger-bg', 'text-danger-text', 'border-danger-text/30');
        } else {
            modalSyncNotice.classList.add('bg-warning-bg', 'text-warning-text', 'border-warning-text/30');
        }
    }

    async function revalidateCartWithServer(cart) {
        if (!cart || !cart.store_id || !Array.isArray(cart.items) || cart.items.length === 0) {
            return { changed: false, blockedReason: null, messages: [], cart };
        }

        const ids = cart.items.map((i) => Number(i.product_id)).filter((id) => id > 0);
        try {
            const url = `/api/v1/products?store_id=${encodeURIComponent(cart.store_id)}&ids=${encodeURIComponent(ids.join(','))}&limit=${Math.max(50, ids.length)}`;
            const res = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!res.ok) {
                return { changed: false, blockedReason: null, messages: [], cart };
            }

            const json = await res.json();
            const liveProducts = Array.isArray(json?.data) ? json.data : [];
            const byId = new Map(liveProducts.map((p) => [Number(p.id), p]));

            let changed = false;
            const messages = [];
            const nextItems = [];
            let storeClosed = false;

            cart.items.forEach((item) => {
                const live = byId.get(Number(item.product_id));
                if (!live) {
                    changed = true;
                    messages.push(`${item.name} sudah tidak tersedia atau melewati jam ambil.`);
                    return;
                }

                if (live.store && live.store.is_open === false) {
                    storeClosed = true;
                }

                const liveStock = Math.max(0, Number(live.stock) || 0);
                if (live.status !== 'available' || liveStock <= 0) {
                    changed = true;
                    messages.push(`${live.name} saat ini sudah habis.`);
                    return;
                }

                const cappedMax = clampItemMaxStock(liveStock);
                const nextQty = Math.min(cappedMax, Math.max(1, Number(item.quantity) || 1));
                const liveDiscount = Number(live.discount_price) || 0;
                const liveOriginal = Number(live.original_price) || liveDiscount;
                const liveStart = String(live.pickup_start || item.pickup_start || '08:00').slice(0, 5);
                const liveDeadline = String(live.pickup_deadline || item.pickup_deadline || '19:00').slice(0, 5);

                if (nextQty !== Number(item.quantity)) {
                    changed = true;
                    messages.push(`Jumlah ${live.name} disesuaikan ke sisa stok terbaru (${nextQty}).`);
                }
                if (liveDiscount !== Number(item.discount_price)) {
                    changed = true;
                    messages.push(`Harga ${live.name} diperbarui menjadi ${formatRupiah(liveDiscount)}.`);
                }
                if (liveStart !== String(item.pickup_start || '').slice(0, 5) || liveDeadline !== String(item.pickup_deadline || '').slice(0, 5)) {
                    changed = true;
                }

                nextItems.push({
                    ...item,
                    name: String(live.name || item.name),
                    unit: String(live.unit || item.unit),
                    original_price: liveOriginal,
                    discount_price: liveDiscount,
                    quantity: nextQty,
                    max_stock: cappedMax,
                    pickup_start: liveStart,
                    pickup_deadline: liveDeadline,
                    photo_url: live.photo_url || item.photo_url || null,
                });
            });

            const updatedCart = nextItems.length > 0 ? { ...cart, items: nextItems } : null;
            if (changed) {
                saveCart(updatedCart);
                renderAll();
            }

            const hasIncompatibleWindow = updatedCart !== null && (() => {
                const t = getTotals(updatedCart);
                if (!t.maxStart || !t.minDeadline) return false;
                return t.maxStart.replace('.', ':') >= t.minDeadline.replace('.', ':');
            })();

            const blockedReason = storeClosed
                ? `${cart.store_name} saat ini sedang tutup.`
                : (updatedCart === null
                    ? 'Semua item di keranjang sudah habis atau melewati jam ambil.'
                    : (hasIncompatibleWindow
                        ? 'Jam pengambilan bahan di keranjang tidak saling bertemu. Pisahkan pesanan untuk sesi yang berbeda.'
                        : null));

            return { changed, blockedReason, messages, cart: updatedCart };
        } catch (_) {
            return { changed: false, blockedReason: null, messages: [], cart };
        }
    }

    function openModal() {
        const cart = readCart();
        if (!cart || !modal) return;
        setSyncNotice('');
        renderModal(cart);
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');

        revalidateCartWithServer(cart).then((result) => {
            if (result.blockedReason) {
                setSyncNotice(result.blockedReason, true);
            } else if (result.messages.length > 0) {
                setSyncNotice(`Data keranjang diperbarui: ${result.messages.join(' ')}`, false);
            }
        });
    }

    function closeModal() {
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    }

    function openSwitchModal(newStoreName, onConfirm) {
        pendingAction = onConfirm;
        if (!switchModal) {
            onConfirm();
            return;
        }
        if (switchMessage) {
            switchMessage.textContent = `Keranjang hanya mendukung 1 lapak per pesanan. Ganti isi keranjang ke ${newStoreName}?`;
        }
        switchModal.classList.remove('hidden');
        switchModal.classList.add('flex');
    }

    function closeSwitchModal() {
        pendingAction = null;
        if (!switchModal) return;
        switchModal.classList.add('hidden');
        switchModal.classList.remove('flex');
    }

    function buildCartWithItem(payload, quantity) {
        const cappedMax = clampItemMaxStock(payload.max_stock);
        return {
            store_id: Number(payload.store_id),
            store_name: String(payload.store_name || ''),
            store_address: String(payload.store_address || ''),
            items: [
                {
                    product_id: Number(payload.product_id),
                    name: String(payload.name || ''),
                    unit: String(payload.unit || ''),
                    weight_kg_per_unit: Number(payload.weight_kg_per_unit) || 0.5,
                    original_price: Number(payload.original_price) || 0,
                    discount_price: Number(payload.discount_price) || 0,
                    quantity: Math.min(cappedMax, Math.max(1, Number(quantity) || 1)),
                    max_stock: cappedMax,
                    photo_url: payload.photo_url || null,
                    pickup_start: payload.pickup_start || '08:00',
                    pickup_deadline: payload.pickup_deadline || '19:00',
                },
            ],
        };
    }

    function addItem(payload, quantity = 1, openAfterAdd = false) {
        if (!payload || !payload.product_id || !payload.store_id) return;
        const current = readCart();
        const addQty = Math.max(1, Number(quantity) || 1);

        if (current && Number(current.store_id) !== Number(payload.store_id)) {
            openSwitchModal(payload.store_name || 'lapak baru', () => {
                saveCart(buildCartWithItem(payload, addQty));
                renderAll();
                if (openAfterAdd) openModal();
            });
            return;
        }

        const next = current || {
            store_id: Number(payload.store_id),
            store_name: String(payload.store_name || ''),
            store_address: String(payload.store_address || ''),
            items: [],
        };

        const existing = next.items.find((i) => Number(i.product_id) === Number(payload.product_id));
        const maxStock = clampItemMaxStock(payload.max_stock);
        if (existing) {
            existing.quantity = Math.min(maxStock, (Number(existing.quantity) || 1) + addQty);
            existing.max_stock = maxStock;
            if (payload.pickup_start) existing.pickup_start = payload.pickup_start;
            if (payload.pickup_deadline) existing.pickup_deadline = payload.pickup_deadline;
        } else {
            next.items.push({
                product_id: Number(payload.product_id),
                name: String(payload.name || ''),
                unit: String(payload.unit || ''),
                weight_kg_per_unit: Number(payload.weight_kg_per_unit) || 0.5,
                original_price: Number(payload.original_price) || 0,
                discount_price: Number(payload.discount_price) || 0,
                quantity: Math.min(maxStock, addQty),
                max_stock: maxStock,
                photo_url: payload.photo_url || null,
                pickup_start: payload.pickup_start || '08:00',
                pickup_deadline: payload.pickup_deadline || '19:00',
            });
        }

        saveCart(next);
        renderAll();
        if (openAfterAdd) openModal();
    }

    function updateItemQty(productId, delta) {
        const cart = readCart();
        if (!cart) return;
        const idx = cart.items.findIndex((i) => Number(i.product_id) === Number(productId));
        if (idx === -1) return;

        const nextQty = (Number(cart.items[idx].quantity) || 1) + delta;
        if (nextQty <= 0) {
            cart.items.splice(idx, 1);
        } else {
            const maxStock = clampItemMaxStock(cart.items[idx].max_stock);
            cart.items[idx].max_stock = maxStock;
            cart.items[idx].quantity = Math.min(maxStock, nextQty);
        }

        saveCart(cart);
        renderAll();
        if (!readCart()) {
            closeModal();
        }
    }

    function removeItem(productId) {
        const cart = readCart();
        if (!cart) return;
        cart.items = cart.items.filter((i) => Number(i.product_id) !== Number(productId));
        saveCart(cart);
        renderAll();
        if (!readCart()) {
            closeModal();
        }
    }

    function renderBar(cart) {
        if (!bar) return;
        if (!cart) {
            bar.classList.add('hidden');
            return;
        }
        const totals = getTotals(cart);
        if (barCount) barCount.textContent = `${totals.totalCount} item`;
        if (barStore) barStore.textContent = `${cart.store_name}${cart.store_address ? ' · ' + cart.store_address : ''}`;
        if (barTotal) barTotal.textContent = formatRupiah(totals.totalPrice);
        bar.classList.remove('hidden');
    }

    function renderModal(cart) {
        if (!modalItems || !cart) return;
        const totals = getTotals(cart);

        if (modalImpact) {
            modalImpact.textContent = `Hemat ${formatRupiah(totals.totalSavings)} · Selamatkan ${formatWeight(totals.totalWeightKg)} bahan baku!`;
        }
        if (modalStoreName) modalStoreName.textContent = cart.store_name;
        if (modalStoreAddress) modalStoreAddress.textContent = cart.store_address;
        if (modalDeadline) {
            modalDeadline.textContent = totals.maxStart
                ? `Sesi ${totals.maxStart}–${totals.minDeadline} WITA`
                : `Ambil maks. ${totals.minDeadline} WITA`;
        }
        if (modalTotal) modalTotal.textContent = formatRupiah(totals.totalPrice);
        if (modalAddMore) {
            modalAddMore.textContent = `+ Tambah bahan lain dari ${cart.store_name}`;
            modalAddMore.href = `${catalogUrl}?store_id=${encodeURIComponent(cart.store_id)}`;
        }

        modalItems.innerHTML = cart.items.map((item) => {
            const imgMarkup = item.photo_url
                ? `<img src="${escapeHtml(item.photo_url)}" alt="${escapeHtml(item.name)}" class="size-[48px] shrink-0 rounded-[8px] bg-canvas object-cover">`
                : `<div class="size-[48px] shrink-0 rounded-[8px] bg-canvas"></div>`;
            const origMarkup = Number(item.original_price) > Number(item.discount_price)
                ? `<span class="text-[12px] leading-[16px] text-muted line-through tabular-nums">${formatRupiah(item.original_price)}</span>`
                : '';

            return `
                <div class="flex items-center justify-between gap-[10px] py-[12px]">
                    <div class="flex min-w-0 flex-1 items-center gap-[12px]">
                        ${imgMarkup}
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[14px] leading-[20px] font-semibold text-ink">${escapeHtml(item.name)} · ${escapeHtml(item.unit)}</p>
                            <div class="flex items-baseline gap-[6px]">
                                <span class="text-[14px] leading-[20px] font-semibold text-primary tabular-nums">${formatRupiah(item.discount_price)}</span>
                                ${origMarkup}
                            </div>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-[4px]">
                        <div class="flex items-center overflow-hidden rounded-[12px] border border-border-organic bg-canvas">
                            <button type="button" data-modal-dec="${item.product_id}" aria-label="Kurangi jumlah" class="flex size-[32px] cursor-pointer items-center justify-center text-[14px] font-semibold text-primary hover:bg-soft-sage">−</button>
                            <span class="min-w-[20px] text-center text-[12px] font-semibold text-ink tabular-nums">${item.quantity}</span>
                            <button type="button" data-modal-inc="${item.product_id}" aria-label="Tambah jumlah" class="flex size-[32px] cursor-pointer items-center justify-center text-[14px] font-semibold text-primary hover:bg-soft-sage">+</button>
                        </div>
                        <button type="button" data-modal-remove="${item.product_id}" aria-label="Hapus item" class="flex size-[32px] cursor-pointer items-center justify-center rounded-full hover:bg-danger-bg">
                            <img src="${escapeHtml(trashIcon)}" alt="" class="h-[18px] w-[18px]">
                        </button>
                    </div>
                </div>
            `;
        }).join('');

        modalItems.querySelectorAll('[data-modal-dec]').forEach((btn) => {
            btn.addEventListener('click', () => updateItemQty(btn.dataset.modalDec, -1));
        });
        modalItems.querySelectorAll('[data-modal-inc]').forEach((btn) => {
            btn.addEventListener('click', () => updateItemQty(btn.dataset.modalInc, 1));
        });
        modalItems.querySelectorAll('[data-modal-remove]').forEach((btn) => {
            btn.addEventListener('click', () => removeItem(btn.dataset.modalRemove));
        });
    }

    function renderCardControls(cart) {
        document.querySelectorAll('[data-cart-control]').forEach((wrapper) => {
            const payload = parsePayload(wrapper);
            if (!payload) return;
            const variant = wrapper.dataset.variant || 'mobile';
            const found = cart && Number(cart.store_id) === Number(payload.store_id)
                ? cart.items.find((i) => Number(i.product_id) === Number(payload.product_id))
                : null;

            if (found) {
                const widthClass = variant === 'desktop' ? 'w-full justify-between px-[8px]' : 'px-[4px]';
                wrapper.innerHTML = `
                    <div class="flex min-h-[44px] items-center rounded-[12px] border border-primary bg-soft-sage ${widthClass}">
                        <button type="button" data-card-dec="${payload.product_id}" aria-label="Kurangi jumlah" class="flex size-[36px] cursor-pointer items-center justify-center text-[18px] font-bold text-primary">−</button>
                        <span class="min-w-[28px] text-center text-[14px] font-bold text-primary tabular-nums">${found.quantity}</span>
                        <button type="button" data-card-inc="${payload.product_id}" aria-label="Tambah jumlah" class="flex size-[36px] cursor-pointer items-center justify-center text-[18px] font-bold text-primary">+</button>
                    </div>
                `;
                wrapper.querySelector('[data-card-dec]').addEventListener('click', () => updateItemQty(payload.product_id, -1));
                wrapper.querySelector('[data-card-inc]').addEventListener('click', () => updateItemQty(payload.product_id, 1));
            } else {
                const widthClass = variant === 'desktop' ? 'w-full' : 'px-[18px]';
                wrapper.innerHTML = `
                    <button type="button" data-cart-add class="flex min-h-[44px] shrink-0 cursor-pointer items-center justify-center rounded-[12px] bg-primary text-[14px] leading-[18px] font-semibold text-white transition hover:bg-primary-hover ${widthClass}">
                        Pesan
                    </button>
                `;
                wrapper.querySelector('[data-cart-add]').addEventListener('click', () => addItem(payload, 1, false));
            }
        });
    }

    function renderAll() {
        const cart = readCart();
        renderBar(cart);
        renderCardControls(cart);
        if (cart && modal && !modal.classList.contains('hidden')) {
            renderModal(cart);
        }
    }

    if (barTrigger) {
        barTrigger.addEventListener('click', openModal);
    }
    if (modalClose) {
        modalClose.addEventListener('click', closeModal);
    }
    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });
    }
    if (switchCancel) {
        switchCancel.addEventListener('click', closeSwitchModal);
    }
    if (switchConfirm) {
        switchConfirm.addEventListener('click', () => {
            const action = pendingAction;
            closeSwitchModal();
            if (typeof action === 'function') action();
        });
    }
    if (switchModal) {
        switchModal.addEventListener('click', (e) => {
            if (e.target === switchModal) closeSwitchModal();
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (switchModal && !switchModal.classList.contains('hidden')) {
            closeSwitchModal();
        } else if (modal && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    document.querySelectorAll('[data-detail-add]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const payload = parsePayload(btn);
            const qty = parseInt(btn.dataset.quantity || '1', 10) || 1;
            addItem(payload, qty, true);
        });
    });

    if (checkoutForm && hiddenInputs) {
        checkoutForm.addEventListener('submit', async (e) => {
            if (isSubmittingCheckout) return;
            e.preventDefault();

            const cart = readCart();
            if (!cart || !cart.items.length) {
                closeModal();
                return;
            }

            if (checkoutSubmit) {
                checkoutSubmit.disabled = true;
                checkoutSubmit.textContent = 'Memeriksa stok terbaru...';
            }

            const result = await revalidateCartWithServer(cart);

            if (checkoutSubmit) {
                checkoutSubmit.disabled = false;
                checkoutSubmit.textContent = 'Pesan & Dapat Kode PL-XXXX';
            }

            if (result.blockedReason) {
                setSyncNotice(result.blockedReason, true);
                if (!result.cart) {
                    renderAll();
                }
                return;
            }

            if (result.changed && result.messages.length > 0) {
                setSyncNotice(`Stok/harga berubah: ${result.messages.join(' ')} Periksa ulang lalu tekan Pesan kembali.`, false);
                return;
            }

            const finalCart = result.cart || cart;
            const fields = [`<input type="hidden" name="store_id" value="${escapeHtml(finalCart.store_id)}">`];
            finalCart.items.forEach((item, idx) => {
                fields.push(`<input type="hidden" name="items[${idx}][product_id]" value="${escapeHtml(item.product_id)}">`);
                fields.push(`<input type="hidden" name="items[${idx}][quantity]" value="${escapeHtml(item.quantity)}">`);
            });
            hiddenInputs.innerHTML = fields.join('');

            isSubmittingCheckout = true;
            checkoutForm.submit();
        });
    }

    window.PanganLestariCart = {
        getCart: readCart,
        clear: () => {
            clearCart();
            renderAll();
        },
        openModal,
        loadReorder: (reorderCart, onDone) => {
            if (!reorderCart || !reorderCart.store_id) return;
            const current = readCart();
            const normalizedItems = (reorderCart.items || []).map((item) => {
                const maxStock = clampItemMaxStock(item.max_stock);
                return {
                    ...item,
                    max_stock: maxStock,
                    quantity: Math.min(maxStock, Math.max(1, Number(item.quantity) || 1)),
                };
            });
            const nextCart = { ...reorderCart, items: normalizedItems };
            const apply = () => {
                saveCart(nextCart);
                renderAll();
                if (typeof onDone === 'function') onDone();
            };

            if (current && Number(current.store_id) !== Number(nextCart.store_id)) {
                openSwitchModal(nextCart.store_name || 'lapak baru', apply);
                return;
            }
            apply();
        },
    };

    renderAll();

    const params = new URLSearchParams(window.location.search);
    if (params.get('open_cart') === '1' && readCart()) {
        openModal();
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initFloatingCart);
} else {
    initFloatingCart();
}
