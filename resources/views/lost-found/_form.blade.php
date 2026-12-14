@php
    /** @var \App\Models\LostFoundItem|null $item */
    $item = $item ?? null;
    $showStatusSelect = $showStatusSelect ?? false;
    $selectedType = old('type', $item?->type ?? \App\Models\LostFoundItem::TYPE_FOUND);
    $selectedLocationId = old('location_id', $item?->location_id);
    $selectedCategoryId = old('category_id', $item?->category_id);
    $selectedStatus = old('status', $item?->status);
    $isFoundType = $selectedType === \App\Models\LostFoundItem::TYPE_FOUND;
@endphp

<div class="space-y-5">
    <!-- Conditional Type Selector (found = Barang Temuan, lost = Barang Hilang) -->
    <fieldset>
        <legend class="mb-2 block text-sm font-medium text-sigap-navy">
            Tipe Laporan Barang <span class="text-sigap-error" aria-hidden="true">*</span>
        </legend>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <label
                for="type-found"
                class="flex min-h-[48px] cursor-pointer items-start gap-3 rounded-lg border p-3.5 transition-colors duration-150 motion-reduce:transition-none {{ $isFoundType ? 'border-sigap-primary bg-sigap-info-soft/40' : 'border-sigap-border-strong bg-sigap-surface hover:bg-sigap-muted/60' }}"
                data-type-card="found"
            >
                <input
                    id="type-found"
                    name="type"
                    type="radio"
                    value="found"
                    @checked($isFoundType)
                    required
                    class="mt-1 size-4 border-sigap-border-strong text-sigap-primary"
                >
                <span class="min-w-0">
                    <span class="block text-sm font-semibold text-sigap-navy">Barang Temuan</span>
                    <span class="block text-xs text-sigap-text-muted">Barang ditemukan &amp; wajib mencantumkan lokasi penyimpanan.</span>
                </span>
            </label>

            <label
                for="type-lost"
                class="flex min-h-[48px] cursor-pointer items-start gap-3 rounded-lg border p-3.5 transition-colors duration-150 motion-reduce:transition-none {{ ! $isFoundType ? 'border-sigap-primary bg-sigap-info-soft/40' : 'border-sigap-border-strong bg-sigap-surface hover:bg-sigap-muted/60' }}"
                data-type-card="lost"
            >
                <input
                    id="type-lost"
                    name="type"
                    type="radio"
                    value="lost"
                    @checked(! $isFoundType)
                    required
                    class="mt-1 size-4 border-sigap-border-strong text-sigap-primary"
                >
                <span class="min-w-0">
                    <span class="block text-sm font-semibold text-sigap-navy">Barang Hilang</span>
                    <span class="block text-xs text-sigap-text-muted">Mengumumkan barang yang hilang agar segera dilaporkan bila ditemukan.</span>
                </span>
            </label>
        </div>
        @error('type')
            <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
        @enderror
    </fieldset>

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
        <div>
            <label for="item_name" class="mb-1.5 block text-sm font-medium text-sigap-navy">
                Nama Barang <span class="text-sigap-error" aria-hidden="true">*</span>
            </label>
            <input
                id="item_name"
                name="item_name"
                type="text"
                value="{{ old('item_name', $item?->item_name) }}"
                required
                maxlength="150"
                placeholder="Contoh: Dompet Kulit Hitam / Tumbler Stainless Biru"
                class="block w-full rounded-lg border px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-slate-400 transition-colors duration-150 motion-reduce:transition-none {{ $errors->has('item_name') ? 'border-sigap-error bg-sigap-error-soft/30' : 'border-sigap-border-strong bg-sigap-surface focus:border-sigap-accent' }}"
            >
            @error('item_name')
                <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="incident_date" class="mb-1.5 block text-sm font-medium text-sigap-navy">
                Tanggal Kejadian <span class="text-sigap-error" aria-hidden="true">*</span>
            </label>
            <input
                id="incident_date"
                name="incident_date"
                type="date"
                max="{{ now()->toDateString() }}"
                value="{{ old('incident_date', $item?->incident_date?->toDateString() ?? now()->toDateString()) }}"
                required
                class="block w-full rounded-lg border px-3.5 py-2.5 font-mono text-base text-sigap-navy tabular-nums transition-colors duration-150 motion-reduce:transition-none {{ $errors->has('incident_date') ? 'border-sigap-error bg-sigap-error-soft/30' : 'border-sigap-border-strong bg-sigap-surface focus:border-sigap-accent' }}"
            >
            @error('incident_date')
                <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
        <div>
            <label for="location_id" class="mb-1.5 block text-sm font-medium text-sigap-navy">
                Lokasi Kejadian <span class="text-sigap-error" aria-hidden="true">*</span>
            </label>
            <select
                id="location_id"
                name="location_id"
                required
                class="block w-full rounded-lg border px-3.5 py-2.5 text-base text-sigap-navy transition-colors duration-150 motion-reduce:transition-none {{ $errors->has('location_id') ? 'border-sigap-error bg-sigap-error-soft/30' : 'border-sigap-border-strong bg-sigap-surface focus:border-sigap-accent' }}"
            >
                <option value="">-- Pilih gedung &amp; ruangan --</option>
                @foreach ($locations as $location)
                    <option value="{{ $location->id }}" @selected((string) $selectedLocationId === (string) $location->id)>
                        {{ $location->building_name }} — {{ $location->floor }} ({{ $location->room_name }})
                    </option>
                @endforeach
            </select>
            @error('location_id')
                <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="category_id" class="mb-1.5 block text-sm font-medium text-sigap-navy">
                Kategori Barang <span class="text-sigap-error" aria-hidden="true">*</span>
            </label>
            <select
                id="category_id"
                name="category_id"
                required
                class="block w-full rounded-lg border px-3.5 py-2.5 text-base text-sigap-navy transition-colors duration-150 motion-reduce:transition-none {{ $errors->has('category_id') ? 'border-sigap-error bg-sigap-error-soft/30' : 'border-sigap-border-strong bg-sigap-surface focus:border-sigap-accent' }}"
            >
                <option value="">-- Pilih kategori barang --</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) $selectedCategoryId === (string) $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            @error('category_id')
                <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <!-- Conditional Storage Location Field (Required ONLY when type = found) -->
    <div id="storage-location-wrapper" class="{{ $isFoundType ? '' : 'hidden' }}">
        <label for="storage_location" class="mb-1.5 block text-sm font-medium text-sigap-navy">
            Lokasi Penyimpanan / Penitipan Barang <span class="text-sigap-error" aria-hidden="true">*</span>
        </label>
        <input
            id="storage_location"
            name="storage_location"
            type="text"
            value="{{ old('storage_location', $item?->storage_location) }}"
            maxlength="200"
            @required($isFoundType)
            placeholder="Contoh: Pos Sarpras Gedung A Lantai 1 (Loker B2)"
            class="block w-full rounded-lg border px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-slate-400 transition-colors duration-150 motion-reduce:transition-none {{ $errors->has('storage_location') ? 'border-sigap-error bg-sigap-error-soft/30' : 'border-sigap-border-strong bg-sigap-surface focus:border-sigap-accent' }}"
        >
        <p class="mt-1 text-xs text-sigap-text-muted">Wajib diisi khusus untuk Barang Temuan agar pemilik mengetahui tempat pengambilan setelah verifikasi.</p>
        @error('storage_location')
            <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    @if ($showStatusSelect && $item !== null)
        <div>
            <label for="status" class="mb-1.5 block text-sm font-medium text-sigap-navy">
                Status Barang (Admin Sarpras)
            </label>
            <select
                id="status"
                name="status"
                class="block w-full rounded-lg border border-sigap-border-strong bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy transition-colors duration-150 motion-reduce:transition-none focus:border-sigap-accent"
            >
                <option value="dicari" @selected($selectedStatus === 'dicari')>Dicari</option>
                <option value="diamankan_di_sarpras" @selected($selectedStatus === 'diamankan_di_sarpras')>Diamankan di Sarpras</option>
                <option value="proses_klaim" @selected($selectedStatus === 'proses_klaim')>Proses Klaim</option>
                <option value="sudah_dikembalikan" @selected($selectedStatus === 'sudah_dikembalikan')>Sudah Dikembalikan</option>
            </select>
            @error('status')
                <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
            @enderror
        </div>
    @endif

    <div>
        <label for="public_description" class="mb-1.5 block text-sm font-medium text-sigap-navy">
            Deskripsi Umum (Publik) <span class="text-sigap-error" aria-hidden="true">*</span>
        </label>
        <textarea
            id="public_description"
            name="public_description"
            rows="4"
            required
            maxlength="2000"
            placeholder="Jelaskan ciri umum seperti warna dominan, perkiraan waktu, atau area penemuan. Jangan menuliskan ciri rahasia (seperti isi dompet/nomor seri) agar tetap valid untuk verifikasi klaim."
            class="block w-full rounded-lg border px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-slate-400 transition-colors duration-150 motion-reduce:transition-none {{ $errors->has('public_description') ? 'border-sigap-error bg-sigap-error-soft/30' : 'border-sigap-border-strong bg-sigap-surface focus:border-sigap-accent' }}"
        >{{ old('public_description', $item?->public_description) }}</textarea>
        @error('public_description')
            <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="item_photo" class="mb-1.5 block text-sm font-medium text-sigap-navy">
            Foto Barang <span class="font-normal text-sigap-text-muted">— Opsional</span>
        </label>
        <input
            id="item_photo"
            name="item_photo"
            type="file"
            accept="image/*"
            class="block w-full rounded-lg border bg-sigap-surface text-base text-sigap-text-muted file:me-4 file:border-0 file:border-e file:border-sigap-border file:bg-sigap-muted file:px-4 file:py-2.5 file:text-sm file:font-medium file:text-sigap-navy hover:file:bg-sigap-border/60 {{ $errors->has('item_photo') ? 'border-sigap-error' : 'border-sigap-border-strong' }}"
        >
        <p class="mt-1.5 text-xs text-sigap-text-muted">Format JPG, JPEG, PNG, atau WEBP maksimal 2 MB.</p>
        @error('item_photo')
            <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
        @enderror

        <div id="item-photo-preview-wrapper" class="{{ $item?->item_photo_path ? '' : 'hidden' }} mt-4 max-w-sm">
            <p class="mb-1.5 text-xs font-medium text-sigap-text-muted">Pratinjau foto barang:</p>
            <div class="aspect-[4/3] overflow-hidden rounded-lg border border-sigap-border bg-sigap-muted">
                <img
                    id="item-photo-preview-img"
                    src="{{ $item?->item_photo_path ? asset('storage/'.$item->item_photo_path) : '' }}"
                    alt="Pratinjau foto barang"
                    width="640"
                    height="480"
                    class="h-full w-full object-cover"
                >
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const typeRadios = document.querySelectorAll('input[name="type"]');
        const storageWrapper = document.getElementById('storage-location-wrapper');
        const storageInput = document.getElementById('storage_location');
        const typeCards = document.querySelectorAll('[data-type-card]');

        const syncStorageField = function (selectedValue) {
            const isFound = selectedValue === 'found';
            if (storageWrapper) {
                storageWrapper.classList.toggle('hidden', !isFound);
            }
            if (storageInput) {
                storageInput.required = isFound;
                if (!isFound) {
                    storageInput.value = '';
                }
            }
            typeCards.forEach(function (card) {
                const active = card.getAttribute('data-type-card') === selectedValue;
                card.classList.toggle('border-sigap-primary', active);
                card.classList.toggle('bg-sigap-info-soft/40', active);
                card.classList.toggle('border-sigap-border-strong', !active);
                card.classList.toggle('bg-sigap-surface', !active);
            });
        };

        typeRadios.forEach(function (radio) {
            radio.addEventListener('change', function () {
                syncStorageField(radio.value);
            });
        });

        const photoInput = document.getElementById('item_photo');
        const previewWrapper = document.getElementById('item-photo-preview-wrapper');
        const previewImg = document.getElementById('item-photo-preview-img');
        if (photoInput && previewWrapper && previewImg) {
            photoInput.addEventListener('change', function (event) {
                const file = event.target.files && event.target.files[0];
                if (!file || !file.type.startsWith('image/')) {
                    return;
                }
                const reader = new FileReader();
                reader.onload = function (loadEvent) {
                    previewImg.src = loadEvent.target.result;
                    previewWrapper.classList.remove('hidden');
                };
                reader.readAsDataURL(file);
            });
        }
    })();
</script>
