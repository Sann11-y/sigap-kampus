<div class="space-y-5">
    <div>
        <label for="name" class="block text-sm font-semibold text-sigap-navy">
            Nama Kategori <span class="text-sigap-error">*</span>
        </label>
        <input
            id="name"
            type="text"
            name="name"
            value="{{ old('name', $category->name) }}"
            required
            maxlength="100"
            placeholder="Contoh: Kelistrikan & Penerangan"
            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-sigap-text-muted focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
        >
        @error('name')
            <p class="mt-1 text-xs font-medium text-sigap-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="type" class="block text-sm font-semibold text-sigap-navy">
            Tipe Modul <span class="text-sigap-error">*</span>
        </label>
        <select
            id="type"
            name="type"
            required
            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
        >
            <option value="fasilitas" @selected(old('type', $category->type) === 'fasilitas')>Fasilitas (Laporan Kerusakan)</option>
            <option value="barang" @selected(old('type', $category->type) === 'barang')>Barang (Lost &amp; Found)</option>
        </select>
        @error('type')
            <p class="mt-1 text-xs font-medium text-sigap-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="description" class="block text-sm font-semibold text-sigap-navy">Deskripsi Singkat</label>
        <textarea
            id="description"
            name="description"
            rows="3"
            maxlength="500"
            placeholder="Keterangan singkat ruang lingkup kategori ini (opsional)..."
            class="mt-1.5 block w-full rounded-lg border border-sigap-border bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-sigap-text-muted focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
        >{{ old('description', $category->description) }}</textarea>
        @error('description')
            <p class="mt-1 text-xs font-medium text-sigap-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="rounded-lg border border-sigap-border bg-sigap-bg p-4">
        <input type="hidden" name="is_active" value="0">
        <label class="flex min-h-[40px] cursor-pointer items-center gap-3">
            <input
                type="checkbox"
                name="is_active"
                value="1"
                @checked((bool) old('is_active', $category->is_active ?? true))
                class="size-4 rounded border-sigap-border text-sigap-primary focus:ring-sigap-primary"
            >
            <span>
                <span class="block text-sm font-semibold text-sigap-navy">Status Aktif</span>
                <span class="block text-xs text-sigap-text-muted">Kategori nonaktif tidak dapat dipilih pada formulir baru namun integritas data historis tetap terjaga.</span>
            </span>
        </label>
    </div>
</div>
