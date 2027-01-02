@extends('layouts.app')

@php
    $isEdit = isset($product) && !empty($product);
    $productObj = $isEdit ? (is_array($product) ? (object) $product : $product) : null;

    $storeObj = is_array($store ?? null) ? (object) $store : ($store ?? (object) [
        'id' => 1,
        'slug' => 'daeng-rani',
        'store_name' => 'Lapak Daeng Rani',
        'address' => 'Pasar Terong Blok B, Makassar',
        'short_address' => 'Pasar Terong Blok B',
        'is_open' => true,
        'rating_avg' => 4.8,
        'rating_count' => 24,
    ]);

    $defaultCategories = [
        (object) ['id' => 1, 'name' => 'Tomat & Cabai', 'slug' => 'tomat-cabai'],
        (object) ['id' => 2, 'name' => 'Sayur Daun', 'slug' => 'sayur-daun'],
        (object) ['id' => 3, 'name' => 'Umbi & Bumbu', 'slug' => 'umbi-bumbu'],
        (object) ['id' => 4, 'name' => 'Buah', 'slug' => 'buah'],
        (object) ['id' => 5, 'name' => 'Paket Hemat', 'slug' => 'paket-hemat'],
    ];

    $categoryList = collect($categories ?? $defaultCategories)->map(fn ($c) => is_array($c) ? (object) $c : $c);
    $catIdBySlug = $categoryList->mapWithKeys(fn ($c) => [($c->slug ?? \Illuminate\Support\Str::slug($c->name)) => (int) $c->id]);
    $defaultCatId = $catIdBySlug->get('tomat-cabai', (int) ($categoryList->first()?->id ?? 1));

    $existingCategoryIds = [];
    if ($isEdit) {
        if (!empty($productObj->category_ids) && is_iterable($productObj->category_ids)) {
            $existingCategoryIds = collect($productObj->category_ids)->map(fn ($v) => (int) $v)->all();
        } elseif (isset($productObj->categories) && is_iterable($productObj->categories)) {
            $existingCategoryIds = collect($productObj->categories)->map(fn ($c) => (int) (is_array($c) ? $c['id'] : $c->id))->all();
        }
    }
    $oldStr = static function (string $key, mixed $default = ''): string {
        $val = old($key, $default);
        return is_scalar($val) ? (string) $val : '';
    };
    $oldInt = static function (string $key, int $default = 0): int {
        $val = old($key, $default);
        return is_scalar($val) && is_numeric($val) ? (int) $val : $default;
    };

    $rawCategoryOld = old('category_ids', $isEdit ? $existingCategoryIds : [$defaultCatId]);
    $selectedCategoryIds = collect(is_array($rawCategoryOld) ? $rawCategoryOld : [$rawCategoryOld])
        ->filter(fn ($v) => is_scalar($v) && is_numeric($v))
        ->map(fn ($v) => (int) $v)
        ->values()
        ->all();

    $selectedUnit = $oldStr('unit', (string) ($productObj->unit ?? '1 kg'));
    if (!in_array($selectedUnit, ['250 gr', '500 gr', '1 kg'], true)) {
        $selectedUnit = '1 kg';
    }

    $conditionOptions = [
        'Bentuk kurang mulus',
        'Ukuran campur',
        'Mulai sedikit layu',
        'Stok berlebih',
    ];
    $selectedCondition = $oldStr('condition_note', (string) ($productObj->condition_note ?? 'Bentuk kurang mulus'));
    if ($selectedCondition !== '' && !in_array($selectedCondition, $conditionOptions, true)) {
        array_unshift($conditionOptions, $selectedCondition);
    }

    $productNameVal = $oldStr('name', (string) ($productObj->name ?? ''));
    $originalPriceVal = $oldStr('original_price', (string) ($productObj->original_price ?? ''));
    $discountPriceVal = $oldStr('discount_price', (string) ($productObj->discount_price ?? ''));
    $stockVal = ($isEdit && isset($errors) && $errors->has('stock'))
        ? (int) ($productObj->stock ?? 0)
        : $oldInt('stock', (int) ($productObj->stock ?? 5));
    $expectedStockVal = ($isEdit && isset($errors) && $errors->has('stock'))
        ? (int) ($productObj->stock ?? 0)
        : $oldInt('expected_stock', (int) ($productObj->stock ?? 0));
    $pickupStartVal = $oldStr('pickup_start', substr((string) ($productObj->pickup_start ?? '08:00'), 0, 5));
    $pickupDeadlineVal = $oldStr('pickup_deadline', substr((string) ($productObj->pickup_deadline ?? '11:00'), 0, 5));
    $descriptionVal = $oldStr('description', (string) ($productObj->description ?? ''));
    $statusVal = $oldStr('status', (string) ($productObj->status ?? 'available'));

    $existingPhoto1 = $productObj->photo_url ?? null;
    $existingPhoto2 = $productObj->photo_2_url ?? null;

    $formAction = $isEdit
        ? (\Illuminate\Support\Facades\Route::has('seller.products.update')
            ? route('seller.products.update', ['id' => $productObj->id])
            : url('/lapak/produk/' . $productObj->id))
        : (\Illuminate\Support\Facades\Route::has('seller.products.store')
            ? route('seller.products.store')
            : url('/lapak/produk'));

    $dashboardUrl = \Illuminate\Support\Facades\Route::has('seller.dashboard')
        ? route('seller.dashboard')
        : url('/lapak');

    $quickChips = [
        ['label' => 'Tomat', 'name' => 'Tomat Merah Lokal', 'cats' => array_values(array_filter([$catIdBySlug->get('tomat-cabai'), $catIdBySlug->get('buah')]))],
        ['label' => 'Cabai', 'name' => 'Cabai Rawit Merah', 'cats' => array_values(array_filter([$catIdBySlug->get('tomat-cabai')]))],
        ['label' => 'Wortel', 'name' => 'Wortel Segar Malino', 'cats' => array_values(array_filter([$catIdBySlug->get('umbi-bumbu')]))],
        ['label' => 'Buncis', 'name' => 'Buncis Hijau Lokal', 'cats' => array_values(array_filter([$catIdBySlug->get('sayur-daun')]))],
        ['label' => 'Bawang Merah', 'name' => 'Bawang Merah Enrekang', 'cats' => array_values(array_filter([$catIdBySlug->get('umbi-bumbu')]))],
        ['label' => 'Bayam', 'name' => 'Bayam Hijau Segar', 'cats' => array_values(array_filter([$catIdBySlug->get('sayur-daun')]))],
    ];
@endphp

@section('title', ($isEdit ? 'Edit Stok Bahan Baku' : 'Tambah Stok Bahan Baku') . ' — PanganLestari')

@section('content')
<x-seller.shell
    :store="$storeObj"
    active-nav="create"
    :pending-count="$pendingCount ?? 2"
    :hide-bottom-nav="true"
>
    <header class="sticky top-0 z-20 flex min-h-[64px] items-center border-b border-border-organic bg-canvas/95 px-4 py-2 backdrop-blur-sm lg:hidden">
        <div class="flex min-h-[48px] items-center gap-2">
            <a href="{{ $dashboardUrl }}"
               aria-label="Kembali ke dasbor lapak"
               class="-ml-2 flex size-12 items-center justify-center rounded-[12px] text-ink transition hover:bg-border-organic/50">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m12 19-7-7 7-7"/>
                    <path d="M19 12H5"/>
                </svg>
            </a>
            <p class="text-[18px] leading-[24px] font-bold tracking-[-0.1px] text-ink">
                {{ $isEdit ? 'Edit Stok Bahan Baku' : 'Tambah Stok Bahan Baku' }}
            </p>
        </div>
    </header>

    <header class="mb-6 hidden items-center justify-between gap-4 lg:flex">
        <div class="flex items-center gap-3">
            <a href="{{ $dashboardUrl }}"
               class="inline-flex size-11 items-center justify-center rounded-[12px] border border-border-organic bg-surface text-ink transition hover:bg-canvas"
               aria-label="Kembali ke dasbor lapak">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m12 19-7-7 7-7"/>
                    <path d="M19 12H5"/>
                </svg>
            </a>
            <div>
                <h1 class="text-[24px] leading-[32px] font-bold tracking-[-0.4px] text-ink">
                    {{ $isEdit ? 'Edit Stok Bahan Baku' : 'Tambah Stok Bahan Baku' }}
                </h1>
                <p class="text-[14px] leading-[20px] text-muted">
                    {{ $isEdit ? 'Perbarui harga, jumlah stok, foto, atau sesi pengambilan bahan baku di lapak Anda.' : 'Unggah bahan baku segar berlebih dengan cepat agar segera diselamatkan pembeli Makassar.' }}
                </p>
            </div>
        </div>
    </header>

    @if ($errors->any())
        <div class="mx-4 mt-4 rounded-[16px] border border-danger-text/25 bg-danger-bg p-4 text-[14px] text-danger-text lg:mx-0 lg:mt-0 lg:mb-5">
            <p class="font-semibold">Mohon periksa kembali isian formulir:</p>
            <ul class="mt-1.5 list-disc pl-5 space-y-0.5 text-[13px]">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="product-stock-form"
          method="POST"
          action="{{ $formAction }}"
          enctype="multipart/form-data"
          class="px-4 pt-4 lg:px-0 lg:pt-0">
        @csrf
        @if ($isEdit)
            @method('PATCH')
            <input type="hidden" name="expected_stock" value="{{ $expectedStockVal }}">
        @endif

        <div class="flex flex-col gap-5 lg:max-w-[760px] lg:rounded-[16px] lg:border lg:border-border-organic lg:bg-surface lg:p-6 lg:shadow-[0_2px_8px_rgba(28,36,30,0.04)]">

            <section class="flex flex-col gap-2.5">
                <div class="flex items-center justify-between">
                    <label class="text-[14px] leading-[18px] font-semibold text-ink">
                        Foto Bahan Baku <span class="text-danger-text">*</span>
                    </label>
                    <span class="text-[12px] leading-[16px] font-medium text-muted">Maks. 2 foto · 2 MB/foto (JPG/PNG/WebP)</span>
                </div>

                <button type="button"
                        id="photo-upload-trigger"
                        class="flex min-h-[120px] w-full flex-col items-center justify-center gap-1.5 rounded-[16px] border-2 border-dashed border-primary bg-soft-sage px-4 py-6 text-center transition hover:bg-[#dfeee4] cursor-pointer">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" class="text-primary" aria-hidden="true">
                        <path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/>
                        <circle cx="12" cy="13" r="3"/>
                        <path d="M19 3v4"/>
                        <path d="M17 5h4"/>
                    </svg>
                    <span id="photo-trigger-title" class="text-[15px] leading-[20px] font-semibold text-primary">
                        {{ $existingPhoto1 ? ($existingPhoto2 ? 'Ganti Foto Tambahan (2/2 terisi)' : '+ Tambah Foto Kedua (1/2 terisi)') : '+ Pilih Foto Utama (Maks. 2 foto)' }}
                    </span>
                    <span id="photo-trigger-subtitle" class="text-[12px] leading-[16px] text-muted">
                        {{ $existingPhoto1 ? 'Ketuk untuk memilih Foto 2, atau gunakan tombol "Ganti Foto" pada slot di bawah' : 'Ketuk untuk memilih Foto 1 (Utama)' }}
                    </span>
                </button>
                <p class="text-[14px] leading-[20px] text-muted">
                    Foto apa adanya di lapak, tidak perlu diedit.
                </p>

                <div id="photo-validation-error"
                     role="alert"
                     class="hidden rounded-[12px] border border-danger-text/25 bg-danger-bg px-3.5 py-2.5 text-[13px] font-medium text-danger-text">
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="flex flex-col gap-2 rounded-[14px] border border-border-organic bg-canvas p-3">
                        <div class="flex items-center justify-between">
                            <span class="text-[12px] font-semibold text-ink">
                                Foto 1 (Utama) @unless($isEdit)<span class="text-danger-text">*</span>@endunless
                            </span>
                            <label for="input-photo-1" class="text-[12px] font-semibold text-primary underline-offset-2 hover:underline cursor-pointer">
                                {{ $existingPhoto1 ? 'Ganti Foto' : 'Pilih File' }}
                            </label>
                        </div>

                        <div id="preview-wrap-1" class="relative h-36 w-full overflow-hidden rounded-[12px] border border-border-organic bg-surface flex items-center justify-center">
                            <img id="preview-img-1"
                                 src="{{ $existingPhoto1 ?? '' }}"
                                 alt="Preview foto utama"
                                 class="{{ $existingPhoto1 ? 'size-full object-cover' : 'hidden size-full object-cover' }}">
                            <div id="preview-placeholder-1" class="{{ $existingPhoto1 ? 'hidden' : 'flex' }} flex-col items-center gap-1 text-muted">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <rect width="18" height="18" x="3" y="3" rx="2" ry="2"/>
                                    <circle cx="9" cy="9" r="2"/>
                                    <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>
                                </svg>
                                <span class="text-[12px]">Belum ada foto utama</span>
                            </div>
                        </div>

                        <input id="input-photo-1"
                               name="photo"
                               type="file"
                               accept="image/jpeg,image/png,image/webp"
                               class="sr-only">
                        <p id="photo-meta-1" class="truncate text-[12px] text-muted">
                            {{ $existingPhoto1 ? 'Foto tersimpan saat ini' : 'Wajib diisi · Maks. 2 MB' }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-2 rounded-[14px] border border-border-organic bg-canvas p-3">
                        <div class="flex items-center justify-between">
                            <span class="text-[12px] font-semibold text-ink">Foto 2 (Opsional)</span>
                            <label for="input-photo-2" class="text-[12px] font-semibold text-primary underline-offset-2 hover:underline cursor-pointer">
                                {{ $existingPhoto2 ? 'Ganti Foto' : 'Pilih File' }}
                            </label>
                        </div>

                        <div id="preview-wrap-2" class="relative h-36 w-full overflow-hidden rounded-[12px] border border-border-organic bg-surface flex items-center justify-center">
                            <img id="preview-img-2"
                                 src="{{ $existingPhoto2 ?? '' }}"
                                 alt="Preview foto tambahan"
                                 class="{{ $existingPhoto2 ? 'size-full object-cover' : 'hidden size-full object-cover' }}">
                            <div id="preview-placeholder-2" class="{{ $existingPhoto2 ? 'hidden' : 'flex' }} flex-col items-center gap-1 text-muted">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <rect width="18" height="18" x="3" y="3" rx="2" ry="2"/>
                                    <circle cx="9" cy="9" r="2"/>
                                    <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>
                                </svg>
                                <span class="text-[12px]">Opsional (sudut lain/detail)</span>
                            </div>
                            <span id="photo-2-removed-badge"
                                  class="hidden absolute inset-0 items-center justify-center bg-ink/60 text-[13px] font-semibold text-surface">
                                Foto 2 akan dihapus saat disimpan
                            </span>
                        </div>

                        <input id="input-photo-2"
                               name="photo_2"
                               type="file"
                               accept="image/jpeg,image/png,image/webp"
                               class="sr-only">

                        <div class="flex items-center justify-between gap-2">
                            <p id="photo-meta-2" class="truncate text-[12px] text-muted">
                                {{ $existingPhoto2 ? 'Foto tambahan tersimpan' : 'Opsional · Maks. 2 MB' }}
                            </p>
                            @if ($isEdit && $existingPhoto2)
                                <label class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-danger-text/30 bg-danger-bg px-2.5 py-1 text-[12px] font-semibold text-danger-text cursor-pointer">
                                    <input type="checkbox"
                                           id="remove-photo-2-checkbox"
                                           name="remove_photo_2"
                                           value="1"
                                           @checked(is_scalar(old('remove_photo_2')) && (bool) old('remove_photo_2'))
                                           class="size-3.5 accent-danger-text">
                                    <span>Hapus Foto 2</span>
                                </label>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            <section class="flex flex-col gap-2">
                <label for="input-product-name" class="text-[14px] leading-[18px] font-semibold text-ink">
                    Nama Bahan <span class="text-danger-text">*</span>
                </label>
                <input id="input-product-name"
                       name="name"
                       type="text"
                       required
                       maxlength="120"
                       value="{{ $productNameVal }}"
                       placeholder="Contoh: Tomat Merah Lokal"
                       class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-surface px-3.5 py-3 text-[16px] leading-[24px] text-ink placeholder:text-muted/70 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">

                <div class="flex flex-wrap gap-2 pt-0.5" aria-label="Pilihan cepat nama bahan">
                    @foreach ($quickChips as $chip)
                        <button type="button"
                                data-quick-name="{{ $chip['name'] }}"
                                data-quick-cats="{{ implode(',', $chip['cats']) }}"
                                class="min-h-[40px] rounded-full border border-border-organic bg-surface px-3.5 py-2 text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-ink transition hover:border-primary hover:bg-soft-sage hover:text-primary cursor-pointer">
                            {{ $chip['label'] }}
                        </button>
                    @endforeach
                </div>
            </section>

            <section class="flex flex-col gap-2.5">
                <div class="flex items-center justify-between gap-2 rounded-[12px] bg-soft-sage px-3 py-2.5">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-primary" aria-hidden="true">
                            <path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z"/>
                            <path d="M7 7h.01"/>
                        </svg>
                        <p id="selected-categories-summary" class="truncate text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-primary">
                            Kategori dipilih: Tomat &amp; Cabai
                        </p>
                    </div>
                    <span class="shrink-0 text-[12px] leading-[16px] font-semibold text-primary">Min. 1</span>
                </div>

                <div>
                    <p class="mb-2 text-[14px] leading-[18px] font-semibold text-ink">
                        Kategori Bahan Baku <span class="text-muted font-normal">(bisa pilih lebih dari satu)</span> <span class="text-danger-text">*</span>
                    </p>
                    <div class="flex flex-wrap gap-2" id="category-checkbox-group">
                        @foreach ($categoryList as $cat)
                            @php
                                $checked = in_array((int) $cat->id, $selectedCategoryIds, true);
                            @endphp
                            <label class="category-pill inline-flex min-h-[44px] items-center gap-2 rounded-full border px-3.5 py-2 text-[13px] font-semibold transition cursor-pointer select-none {{ $checked ? 'border-primary bg-primary text-surface' : 'border-border-organic bg-surface text-ink hover:border-primary/50' }}">
                                <input type="checkbox"
                                       name="category_ids[]"
                                       value="{{ $cat->id }}"
                                       data-category-name="{{ $cat->name }}"
                                       @checked($checked)
                                       class="sr-only category-checkbox">
                                <span class="category-check-dot flex size-4 items-center justify-center rounded-full border {{ $checked ? 'border-surface bg-surface text-primary' : 'border-muted/40 bg-transparent text-transparent' }}">
                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="20 6 9 17 4 12"/>
                                    </svg>
                                </span>
                                <span>{{ $cat->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p id="category-error-msg" class="mt-1.5 hidden text-[12px] font-semibold text-danger-text">
                        Pilih minimal 1 kategori bahan baku.
                    </p>
                </div>
            </section>

            <section class="flex flex-col gap-2">
                <p class="text-[14px] leading-[18px] font-semibold text-ink">
                    Berat / Satuan Baku <span class="text-danger-text">*</span>
                </p>

                <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Pilih berat atau satuan baku">
                    @foreach (['250 gr', '500 gr', '1 kg'] as $unitOption)
                        @php $isUnitActive = $selectedUnit === $unitOption; @endphp
                        <label class="unit-pill inline-flex min-h-[48px] items-center justify-center rounded-full border px-5 py-3 text-[14px] leading-[18px] font-semibold transition cursor-pointer select-none {{ $isUnitActive ? 'border-primary bg-primary text-surface' : 'border-border-organic bg-surface text-ink hover:border-primary/50' }}">
                            <input type="radio"
                                   name="unit"
                                   value="{{ $unitOption }}"
                                   @checked($isUnitActive)
                                   required
                                   class="sr-only unit-radio">
                            <span>{{ $unitOption }}</span>
                        </label>
                    @endforeach
                </div>

                <div class="flex items-center gap-2 rounded-[12px] border border-border-organic bg-canvas px-3.5 py-2.5 text-[13px] leading-[18px] text-muted">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-primary" aria-hidden="true">
                        <path d="M12 3v18"/>
                        <path d="m16 7-4-4-4 4"/>
                        <path d="m8 17 4 4 4-4"/>
                    </svg>
                    <span id="unit-weight-helper" class="tabular-nums">
                        Label stok: <strong class="font-semibold text-ink">kg</strong> · Bobot penyelamatan: <strong class="font-semibold text-primary">1.0 kg</strong> per satuan
                    </span>
                </div>
            </section>

            <section class="flex flex-col gap-2">
                <p class="text-[14px] leading-[18px] font-semibold text-ink">
                    Kondisi Bahan <span class="text-danger-text">*</span>
                </p>

                <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Pilih kondisi bahan">
                    @foreach ($conditionOptions as $cond)
                        @php $isCondActive = $selectedCondition === $cond; @endphp
                        <label class="condition-pill inline-flex min-h-[48px] items-center justify-center rounded-full border px-4 py-3 text-[14px] leading-[18px] font-semibold transition cursor-pointer select-none {{ $isCondActive ? 'border-primary bg-primary text-surface' : 'border-border-organic bg-surface text-ink hover:border-primary/50' }}">
                            <input type="radio"
                                   name="condition_note"
                                   value="{{ $cond }}"
                                   @checked($isCondActive)
                                   required
                                   class="sr-only condition-radio">
                            <span>{{ $cond }}</span>
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="flex flex-col gap-2">
                <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                    <div class="flex flex-col gap-1">
                        <label for="input-original-price" class="text-[14px] leading-[18px] font-semibold text-ink">
                            Harga Normal (Rp) <span class="text-danger-text">*</span>
                        </label>
                        <input id="input-original-price"
                               name="original_price"
                               type="number"
                               inputmode="numeric"
                               min="100"
                               step="1"
                               required
                               value="{{ $originalPriceVal }}"
                               placeholder="14000"
                               class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-surface px-3.5 py-3 text-[16px] leading-[24px] text-ink tabular-nums focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="input-discount-price" class="text-[14px] leading-[18px] font-semibold text-ink">
                            Harga Miring (Rp) <span class="text-danger-text">*</span>
                        </label>
                        <input id="input-discount-price"
                               name="discount_price"
                               type="number"
                               inputmode="numeric"
                               min="100"
                               step="1"
                               required
                               value="{{ $discountPriceVal }}"
                               placeholder="7500"
                               class="min-h-[48px] w-full rounded-[12px] border border-primary bg-surface px-3.5 py-3 text-[16px] leading-[22px] font-semibold text-primary tabular-nums focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    </div>
                </div>

                <div id="discount-helper-pill"
                     class="flex items-center gap-1.5 rounded-[12px] bg-soft-sage px-3 py-2 text-[14px] leading-[18px] font-semibold text-primary tabular-nums">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true">
                        <path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z"/>
                        <path d="M7 7h.01"/>
                    </svg>
                    <span id="discount-helper-text">Masukkan harga normal dan harga miring untuk menghitung diskon.</span>
                </div>
            </section>

            <section class="flex flex-col gap-1.5">
                <label for="input-stock" class="text-[14px] leading-[18px] font-semibold text-ink">
                    Jumlah Stok Tersedia <span class="text-danger-text">*</span>
                </label>

                <div class="flex flex-wrap items-center gap-3">
                    <div class="inline-flex items-center overflow-hidden rounded-[12px] border border-border-organic bg-surface">
                        <button type="button"
                                id="stock-decrement"
                                aria-label="Kurangi jumlah stok"
                                class="flex size-12 items-center justify-center text-[18px] font-bold text-ink transition hover:bg-canvas cursor-pointer">
                            −
                        </button>
                        <input id="input-stock"
                               name="stock"
                               type="number"
                               min="{{ $isEdit ? 0 : 1 }}"
                               max="999"
                               required
                               value="{{ $stockVal }}"
                               class="h-12 w-16 border-x border-border-organic bg-surface text-center text-[16px] font-semibold text-ink tabular-nums focus:outline-none">
                        <button type="button"
                                id="stock-increment"
                                aria-label="Tambah jumlah stok"
                                class="flex size-12 items-center justify-center text-[18px] font-bold text-ink transition hover:bg-canvas cursor-pointer">
                            +
                        </button>
                    </div>

                    <div class="flex flex-col">
                        <span id="stock-unit-label" class="text-[16px] leading-[22px] font-semibold text-ink">kg</span>
                        <span id="stock-total-weight" class="text-[12px] leading-[16px] text-muted tabular-nums">Potensi selamatkan 5.0 kg</span>
                    </div>
                </div>
            </section>

            <section class="flex flex-col gap-1.5">
                <p class="text-[14px] leading-[18px] font-semibold text-ink">
                    Sesi Tersedia di Lapak (WITA) <span class="text-danger-text">*</span>
                </p>

                <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                    <div class="flex flex-col gap-1">
                        <label for="input-pickup-start" class="text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-muted">
                            Jam Mulai
                        </label>
                        <input id="input-pickup-start"
                               name="pickup_start"
                               type="time"
                               required
                               value="{{ $pickupStartVal }}"
                               class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-surface px-3.5 py-3 text-[14px] leading-[20px] font-medium text-ink tabular-nums focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="input-pickup-deadline" class="text-[12px] leading-[16px] font-semibold tracking-[0.1px] text-muted">
                            Jam Selesai
                        </label>
                        <input id="input-pickup-deadline"
                               name="pickup_deadline"
                               type="time"
                               required
                               value="{{ $pickupDeadlineVal }}"
                               class="min-h-[48px] w-full rounded-[12px] border border-border-organic bg-surface px-3.5 py-3 text-[14px] leading-[20px] font-medium text-ink tabular-nums focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    </div>
                </div>
            </section>

            @if ($isEdit)
                @php
                    $wasExpired = $statusVal === 'expired';
                    $effectiveStatusVal = $wasExpired ? ((int) $stockVal > 0 ? 'available' : 'sold_out') : $statusVal;
                @endphp
                <section class="flex flex-col gap-2">
                    <p class="text-[14px] leading-[18px] font-semibold text-ink">
                        Status Stok di Lapak
                    </p>
                    @if ($wasExpired)
                        <div class="rounded-[12px] border border-[#F3D9B1] bg-warning-bg px-3.5 py-2.5 text-[13px] leading-[18px] text-warning-text">
                            Stok ini sebelumnya berstatus <strong class="font-semibold">Kedaluwarsa</strong> karena melewati jam pengambilan. Perbarui jam sesi dan simpan sebagai <strong class="font-semibold">Tersedia</strong> untuk menayangkan kembali.
                        </div>
                    @endif
                    <div class="grid grid-cols-2 gap-2">
                        <label class="status-pill flex min-h-[48px] items-center justify-center gap-2 rounded-[12px] border px-3 py-3 text-[14px] font-semibold transition cursor-pointer {{ $effectiveStatusVal === 'available' ? 'border-primary bg-soft-sage text-primary' : 'border-border-organic bg-surface text-muted' }}">
                            <input type="radio" name="status" value="available" @checked($effectiveStatusVal === 'available') class="sr-only status-radio">
                            <span class="size-2 rounded-full bg-primary"></span>
                            <span>Tersedia</span>
                        </label>
                        <label class="status-pill flex min-h-[48px] items-center justify-center gap-2 rounded-[12px] border px-3 py-3 text-[14px] font-semibold transition cursor-pointer {{ $effectiveStatusVal === 'sold_out' ? 'border-discount bg-warning-bg text-warning-text' : 'border-border-organic bg-surface text-muted' }}">
                            <input type="radio" name="status" value="sold_out" @checked($effectiveStatusVal === 'sold_out') class="sr-only status-radio">
                            <span class="size-2 rounded-full bg-discount"></span>
                            <span>Habis Terjual</span>
                        </label>
                    </div>
                </section>
            @else
                <input type="hidden" name="status" value="available">
            @endif

            <section class="flex flex-col gap-1.5">
                <label for="input-description" class="text-[14px] leading-[18px] font-semibold text-ink">
                    Deskripsi Singkat (Opsional)
                </label>
                <textarea id="input-description"
                          name="description"
                          rows="3"
                          maxlength="1000"
                          placeholder="Kulit kurang mulus tapi daging padat &amp; segar. Cocok untuk sambal/tumis."
                          class="w-full rounded-[12px] border border-border-organic bg-surface px-3.5 py-3 text-[14px] leading-[20px] text-ink placeholder:text-muted/70 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">{{ $descriptionVal }}</textarea>
            </section>

            <div class="hidden items-center justify-end gap-3 border-t border-border-organic pt-4 lg:flex">
                <a href="{{ $dashboardUrl }}"
                   class="inline-flex min-h-[48px] items-center justify-center rounded-[12px] border border-border-organic bg-surface px-5 py-3 text-[14px] font-semibold text-ink transition hover:bg-canvas">
                    Batal
                </a>
                <button type="submit"
                        class="inline-flex min-h-[48px] items-center justify-center rounded-[12px] bg-primary px-6 py-3 text-[15px] font-semibold text-surface transition hover:bg-primary-hover cursor-pointer">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Tayangkan di Lapak' }}
                </button>
            </div>
        </div>

        <div class="fixed inset-x-0 bottom-0 z-30 border-t border-border-organic bg-surface px-4 py-3 shadow-[0_-4px_8px_rgba(28,36,30,0.06)] lg:hidden">
            <div class="mx-auto max-w-[768px]">
                <button type="submit"
                        class="flex min-h-[48px] w-full items-center justify-center rounded-[12px] bg-primary px-4 py-3.5 text-[15px] leading-[20px] font-semibold text-surface transition hover:bg-primary-hover cursor-pointer">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Tayangkan di Lapak' }}
                </button>
            </div>
        </div>
    </form>
</x-seller.shell>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const MAX_SIZE_BYTES = 2 * 1024 * 1024;
        const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

        const form = document.getElementById('product-stock-form');
        const photoTrigger = document.getElementById('photo-upload-trigger');
        const photo1Input = document.getElementById('input-photo-1');
        const photo2Input = document.getElementById('input-photo-2');
        const photoErrorEl = document.getElementById('photo-validation-error');
        const removePhoto2Checkbox = document.getElementById('remove-photo-2-checkbox');
        const photo2RemovedBadge = document.getElementById('photo-2-removed-badge');

        const showPhotoError = (msg) => {
            if (!photoErrorEl) return;
            photoErrorEl.textContent = msg;
            photoErrorEl.classList.remove('hidden');
        };
        const clearPhotoError = () => {
            if (!photoErrorEl) return;
            photoErrorEl.textContent = '';
            photoErrorEl.classList.add('hidden');
        };

        const triggerTitle = document.getElementById('photo-trigger-title');
        const triggerSubtitle = document.getElementById('photo-trigger-subtitle');

        const syncPhotoTriggerLabel = () => {
            const has1 = (photo1Input?.files && photo1Input.files.length > 0) ||
                !document.getElementById('preview-img-1')?.classList.contains('hidden');
            const has2 = (photo2Input?.files && photo2Input.files.length > 0) ||
                (!document.getElementById('preview-img-2')?.classList.contains('hidden') && !(removePhoto2Checkbox?.checked));
            if (triggerTitle) {
                triggerTitle.textContent = !has1
                    ? '+ Pilih Foto Utama (Maks. 2 foto)'
                    : (has2 ? 'Ganti Foto Tambahan (2/2 terisi)' : '+ Tambah Foto Kedua (1/2 terisi)');
            }
            if (triggerSubtitle) {
                triggerSubtitle.textContent = !has1
                    ? 'Ketuk untuk memilih Foto 1 (Utama)'
                    : 'Ketuk untuk memilih Foto 2, atau gunakan tombol "Ganti Foto" pada slot di bawah';
            }
        };

        const bindPhotoPreview = (inputEl, imgId, placeholderId, metaId, isSecond = false) => {
            if (!inputEl) return;
            const img = document.getElementById(imgId);
            const placeholder = document.getElementById(placeholderId);
            const meta = document.getElementById(metaId);
            const initialSrc = img ? (img.getAttribute('src') || '') : '';
            const initialMeta = meta ? meta.textContent : '';

            const resetSlot = () => {
                inputEl.value = '';
                if (img) {
                    if (initialSrc !== '') {
                        img.src = initialSrc;
                        img.classList.remove('hidden');
                    } else {
                        img.removeAttribute('src');
                        img.classList.add('hidden');
                    }
                }
                if (placeholder) {
                    if (initialSrc !== '') {
                        placeholder.classList.add('hidden');
                        placeholder.classList.remove('flex');
                    } else {
                        placeholder.classList.remove('hidden');
                        placeholder.classList.add('flex');
                    }
                }
                if (meta) {
                    meta.textContent = initialMeta;
                }
                syncPhotoTriggerLabel();
            };

            inputEl.addEventListener('change', () => {
                clearPhotoError();
                const file = inputEl.files && inputEl.files[0];
                if (!file) {
                    resetSlot();
                    return;
                }

                if (!ALLOWED_TYPES.includes(file.type)) {
                    showPhotoError('Format foto harus JPG, JPEG, PNG, atau WebP.');
                    resetSlot();
                    return;
                }
                if (file.size > MAX_SIZE_BYTES) {
                    showPhotoError('Ukuran foto melebihi batas 2 MB. Pilih foto lain atau kompres terlebih dahulu.');
                    resetSlot();
                    return;
                }

                const reader = new FileReader();
                reader.onload = (ev) => {
                    if (img) {
                        img.src = ev.target.result;
                        img.classList.remove('hidden');
                    }
                    if (placeholder) {
                        placeholder.classList.add('hidden');
                        placeholder.classList.remove('flex');
                    }
                    if (meta) {
                        const kb = Math.round(file.size / 1024);
                        meta.textContent = `${file.name} (${kb >= 1024 ? (kb / 1024).toFixed(1) + ' MB' : kb + ' KB'})`;
                    }
                    if (isSecond && removePhoto2Checkbox) {
                        removePhoto2Checkbox.checked = false;
                        photo2RemovedBadge?.classList.add('hidden');
                        photo2RemovedBadge?.classList.remove('flex');
                    }
                    syncPhotoTriggerLabel();
                };
                reader.readAsDataURL(file);
            });
        };

        bindPhotoPreview(photo1Input, 'preview-img-1', 'preview-placeholder-1', 'photo-meta-1', false);
        bindPhotoPreview(photo2Input, 'preview-img-2', 'preview-placeholder-2', 'photo-meta-2', true);
        syncPhotoTriggerLabel();

        photoTrigger?.addEventListener('click', () => {
            const hasPhoto1 = (photo1Input?.files && photo1Input.files.length > 0) ||
                !document.getElementById('preview-img-1')?.classList.contains('hidden');
            if (!hasPhoto1) {
                photo1Input?.click();
            } else {
                photo2Input?.click();
            }
        });

        removePhoto2Checkbox?.addEventListener('change', () => {
            if (!photo2RemovedBadge) return;
            if (removePhoto2Checkbox.checked) {
                photo2RemovedBadge.classList.remove('hidden');
                photo2RemovedBadge.classList.add('flex');
            } else {
                photo2RemovedBadge.classList.add('hidden');
                photo2RemovedBadge.classList.remove('flex');
            }
        });

        const categoryCheckboxes = Array.from(document.querySelectorAll('.category-checkbox'));
        const categorySummaryEl = document.getElementById('selected-categories-summary');
        const categoryErrorEl = document.getElementById('category-error-msg');

        const syncCategoryUI = () => {
            const selectedNames = [];
            categoryCheckboxes.forEach((cb) => {
                const label = cb.closest('.category-pill');
                const dot = label?.querySelector('.category-check-dot');
                if (cb.checked) {
                    selectedNames.push(cb.dataset.categoryName);
                    label?.classList.add('border-primary', 'bg-primary', 'text-surface');
                    label?.classList.remove('border-border-organic', 'bg-surface', 'text-ink');
                    dot?.classList.add('border-surface', 'bg-surface', 'text-primary');
                    dot?.classList.remove('border-muted/40', 'bg-transparent', 'text-transparent');
                } else {
                    label?.classList.remove('border-primary', 'bg-primary', 'text-surface');
                    label?.classList.add('border-border-organic', 'bg-surface', 'text-ink');
                    dot?.classList.remove('border-surface', 'bg-surface', 'text-primary');
                    dot?.classList.add('border-muted/40', 'bg-transparent', 'text-transparent');
                }
            });

            if (categorySummaryEl) {
                categorySummaryEl.textContent = selectedNames.length > 0
                    ? `Kategori dipilih: ${selectedNames.join(', ')}`
                    : 'Belum ada kategori dipilih (pilih minimal 1)';
            }
            if (selectedNames.length > 0) {
                categoryErrorEl?.classList.add('hidden');
            }
        };

        categoryCheckboxes.forEach((cb) => cb.addEventListener('change', syncCategoryUI));
        syncCategoryUI();

        const nameInput = document.getElementById('input-product-name');
        document.querySelectorAll('[data-quick-name]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (nameInput) nameInput.value = btn.dataset.quickName || '';
                const targetIds = (btn.dataset.quickCats || '').split(',').filter(Boolean);
                if (targetIds.length > 0) {
                    categoryCheckboxes.forEach((cb) => {
                        cb.checked = targetIds.includes(String(cb.value));
                    });
                    syncCategoryUI();
                }
            });
        });

        const UNIT_META = {
            '250 gr': { label: 'pak', weight: 0.25 },
            '500 gr': { label: 'pak', weight: 0.5 },
            '1 kg': { label: 'kg', weight: 1.0 },
        };
        const unitRadios = Array.from(document.querySelectorAll('.unit-radio'));
        const unitHelperEl = document.getElementById('unit-weight-helper');
        const stockInput = document.getElementById('input-stock');
        const stockUnitLabelEl = document.getElementById('stock-unit-label');
        const stockTotalWeightEl = document.getElementById('stock-total-weight');

        const syncUnitAndStock = () => {
            const activeRadio = unitRadios.find((r) => r.checked) || unitRadios[2];
            const val = activeRadio ? activeRadio.value : '1 kg';
            const meta = UNIT_META[val] || UNIT_META['1 kg'];

            unitRadios.forEach((r) => {
                const pill = r.closest('.unit-pill');
                if (r.checked) {
                    pill?.classList.add('border-primary', 'bg-primary', 'text-surface');
                    pill?.classList.remove('border-border-organic', 'bg-surface', 'text-ink');
                } else {
                    pill?.classList.remove('border-primary', 'bg-primary', 'text-surface');
                    pill?.classList.add('border-border-organic', 'bg-surface', 'text-ink');
                }
            });

            if (unitHelperEl) {
                unitHelperEl.innerHTML = `Label stok: <strong class="font-semibold text-ink">${meta.label}</strong> · Bobot penyelamatan: <strong class="font-semibold text-primary">${meta.weight.toFixed(meta.weight === 0.25 ? 2 : 1)} kg</strong> per ${meta.label}`;
            }
            if (stockUnitLabelEl) {
                stockUnitLabelEl.textContent = meta.label;
            }
            if (stockTotalWeightEl && stockInput) {
                const qty = Math.max(0, parseInt(stockInput.value || '0', 10));
                const totalKg = (qty * meta.weight).toFixed(2).replace(/\.00$/, '.0').replace(/(\.\d)0$/, '$1');
                stockTotalWeightEl.textContent = `Potensi selamatkan ${totalKg} kg`;
            }
        };

        unitRadios.forEach((r) => r.addEventListener('change', syncUnitAndStock));

        const conditionRadios = Array.from(document.querySelectorAll('.condition-radio'));
        const syncConditionUI = () => {
            conditionRadios.forEach((r) => {
                const pill = r.closest('.condition-pill');
                if (r.checked) {
                    pill?.classList.add('border-primary', 'bg-primary', 'text-surface');
                    pill?.classList.remove('border-border-organic', 'bg-surface', 'text-ink');
                } else {
                    pill?.classList.remove('border-primary', 'bg-primary', 'text-surface');
                    pill?.classList.add('border-border-organic', 'bg-surface', 'text-ink');
                }
            });
        };
        conditionRadios.forEach((r) => r.addEventListener('change', syncConditionUI));
        syncConditionUI();

        const statusRadios = Array.from(document.querySelectorAll('.status-radio'));
        const syncStatusUI = () => {
            statusRadios.forEach((r) => {
                const pill = r.closest('.status-pill');
                if (!pill) return;
                pill.classList.remove('border-primary', 'bg-soft-sage', 'text-primary', 'border-discount', 'bg-warning-bg', 'text-warning-text', 'border-border-organic', 'bg-surface', 'text-muted');
                if (r.checked && r.value === 'available') {
                    pill.classList.add('border-primary', 'bg-soft-sage', 'text-primary');
                } else if (r.checked && r.value === 'sold_out') {
                    pill.classList.add('border-discount', 'bg-warning-bg', 'text-warning-text');
                } else {
                    pill.classList.add('border-border-organic', 'bg-surface', 'text-muted');
                }
            });
        };
        statusRadios.forEach((r) => r.addEventListener('change', syncStatusUI));

        const initialStockVal = @json($isEdit ? (int) ($productObj->stock ?? 0) : null);
        const initialStatusVal = @json($isEdit ? ($productObj->status ?? 'available') : 'available');
        const autoReactivateOnRestock = () => {
            if (!isEditMode || !stockInput) return;
            const qty = parseInt(stockInput.value || '0', 10);
            if (qty > 0 && (initialStatusVal === 'sold_out' || initialStatusVal === 'expired') && (initialStockVal === 0 || qty !== initialStockVal)) {
                const availRadio = statusRadios.find((r) => r.value === 'available');
                if (availRadio && !availRadio.checked) {
                    availRadio.checked = true;
                    syncStatusUI();
                }
            }
        };

        const minStockVal = @json($isEdit ? 0 : 1);
        document.getElementById('stock-decrement')?.addEventListener('click', () => {
            if (!stockInput) return;
            const current = parseInt(stockInput.value || String(minStockVal), 10);
            stockInput.value = String(Math.max(minStockVal, current - 1));
            syncUnitAndStock();
            autoReactivateOnRestock();
        });
        document.getElementById('stock-increment')?.addEventListener('click', () => {
            if (!stockInput) return;
            const current = parseInt(stockInput.value || '0', 10);
            stockInput.value = String(Math.min(999, current + 1));
            syncUnitAndStock();
            autoReactivateOnRestock();
        });
        stockInput?.addEventListener('input', () => {
            syncUnitAndStock();
            autoReactivateOnRestock();
        });
        syncUnitAndStock();

        const origInput = document.getElementById('input-original-price');
        const discInput = document.getElementById('input-discount-price');
        const discPill = document.getElementById('discount-helper-pill');
        const discText = document.getElementById('discount-helper-text');

        const formatIdr = (num) => new Intl.NumberFormat('id-ID').format(Math.round(num));

        const syncDiscount = () => {
            if (!origInput || !discInput || !discPill || !discText) return;
            const orig = parseFloat(origInput.value || '0');
            const disc = parseFloat(discInput.value || '0');

            discPill.classList.remove('bg-soft-sage', 'text-primary', 'bg-warning-bg', 'text-warning-text', 'bg-danger-bg', 'text-danger-text');

            if (orig <= 0 || disc <= 0) {
                discPill.classList.add('bg-soft-sage', 'text-primary');
                discText.textContent = 'Masukkan harga normal dan harga miring untuk menghitung diskon otomatis.';
                return;
            }

            if (disc >= orig) {
                discPill.classList.add('bg-danger-bg', 'text-danger-text');
                discText.textContent = 'Harga miring harus lebih rendah daripada harga normal.';
                return;
            }

            const savings = orig - disc;
            const pct = Math.round((savings / orig) * 100);

            if (pct < 15) {
                discPill.classList.add('bg-warning-bg', 'text-warning-text');
                discText.textContent = `Diskon ${pct}% (Hemat Rp ${formatIdr(savings)}) — Pertimbangkan potongan ≥ 20% agar cepat terjual.`;
            } else {
                discPill.classList.add('bg-soft-sage', 'text-primary');
                discText.textContent = `Diskon ${pct}% — Menarik untuk pembeli (Hemat Rp ${formatIdr(savings)})`;
            }
        };

        origInput?.addEventListener('input', syncDiscount);
        discInput?.addEventListener('input', syncDiscount);
        syncDiscount();

        const isEditMode = @json($isEdit);
        form?.addEventListener('submit', (e) => {
            if (!isEditMode && (!photo1Input?.files || photo1Input.files.length === 0)) {
                e.preventDefault();
                showPhotoError('Foto utama bahan baku wajib diunggah saat menambah stok baru.');
                photoTrigger?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            const anyCat = categoryCheckboxes.some((cb) => cb.checked);
            if (!anyCat) {
                e.preventDefault();
                categoryErrorEl?.classList.remove('hidden');
                document.getElementById('category-checkbox-group')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            const orig = parseFloat(origInput?.value || '0');
            const disc = parseFloat(discInput?.value || '0');
            if (orig > 0 && disc >= orig) {
                e.preventDefault();
                discInput?.focus();
            }
        });
    });
</script>
@endpush
