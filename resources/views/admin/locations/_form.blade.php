<div class="space-y-5">
    <div>
        <label for="building_name" class="block text-sm font-semibold text-sigap-navy">
            Nama Gedung <span class="text-sigap-error">*</span>
        </label>
        <input
            id="building_name"
            type="text"
            name="building_name"
            value="{{ old('building_name', $location->building_name) }}"
            required
            maxlength="100"
            placeholder="Contoh: Gedung A (Rektorat)"
            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-sigap-text-muted focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
        >
        @error('building_name')
            <p class="mt-1 text-xs font-medium text-sigap-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="floor" class="block text-sm font-semibold text-sigap-navy">
            Lantai <span class="text-sigap-error">*</span>
        </label>
        <input
            id="floor"
            type="text"
            name="floor"
            value="{{ old('floor', $location->floor) }}"
            required
            maxlength="50"
            placeholder="Contoh: Lantai 2"
            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-sigap-text-muted focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
        >
        @error('floor')
            <p class="mt-1 text-xs font-medium text-sigap-error">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="room_name" class="block text-sm font-semibold text-sigap-navy">
            Nama Ruangan / Area <span class="text-sigap-error">*</span>
        </label>
        <input
            id="room_name"
            type="text"
            name="room_name"
            value="{{ old('room_name', $location->room_name) }}"
            required
            maxlength="150"
            placeholder="Contoh: Ruang Kuliah 201"
            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-sigap-text-muted focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
        >
        @error('room_name')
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
                @checked((bool) old('is_active', $location->is_active ?? true))
                class="size-4 rounded border-sigap-border text-sigap-primary focus:ring-sigap-primary"
            >
            <span>
                <span class="block text-sm font-semibold text-sigap-navy">Status Aktif</span>
                <span class="block text-xs text-sigap-text-muted">Lokasi nonaktif tidak akan muncul pada form pelaporan baru namun tetap menjaga riwayat tiket lama.</span>
            </span>
        </label>
    </div>
</div>
