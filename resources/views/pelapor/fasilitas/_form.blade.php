@php
    /** @var \App\Models\FacilityReport|null $report */
    $report = $report ?? null;
    $isEdit = $report !== null && $report->exists;
    $selectedLocationId = old('location_id', $report?->location_id);
    $selectedCategoryId = old('category_id', $report?->category_id);
@endphp

<div class="space-y-5">
    <div class="rounded-lg border border-sigap-info/25 bg-sigap-info-soft px-4 py-3 text-xs leading-relaxed text-sigap-on-info-soft">
        <strong class="font-semibold">Informasi Alur Verifikasi:</strong> Tingkat prioritas penanganan dan penugasan teknisi ditetapkan oleh Admin Sarpras setelah laporan diverifikasi. Selama berstatus <span class="font-semibold">Menunggu Verifikasi</span>, Anda masih dapat menyunting rincian laporan ini.
    </div>

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
        <div>
            <label for="location_id" class="mb-1.5 block text-sm font-medium text-sigap-navy">
                Lokasi Fasilitas <span class="text-sigap-error" aria-hidden="true">*</span>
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
                Kategori Kerusakan <span class="text-sigap-error" aria-hidden="true">*</span>
            </label>
            <select
                id="category_id"
                name="category_id"
                required
                class="block w-full rounded-lg border px-3.5 py-2.5 text-base text-sigap-navy transition-colors duration-150 motion-reduce:transition-none {{ $errors->has('category_id') ? 'border-sigap-error bg-sigap-error-soft/30' : 'border-sigap-border-strong bg-sigap-surface focus:border-sigap-accent' }}"
            >
                <option value="">-- Pilih kategori fasilitas --</option>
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

    <div>
        <label for="title" class="mb-1.5 block text-sm font-medium text-sigap-navy">
            Judul Laporan <span class="text-sigap-error" aria-hidden="true">*</span>
        </label>
        <input
            id="title"
            name="title"
            type="text"
            value="{{ old('title', $report?->title) }}"
            required
            maxlength="200"
            placeholder="Contoh: AC Ruang B101 tidak dingin dan meneteskan air"
            class="block w-full rounded-lg border px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-slate-400 transition-colors duration-150 motion-reduce:transition-none {{ $errors->has('title') ? 'border-sigap-error bg-sigap-error-soft/30' : 'border-sigap-border-strong bg-sigap-surface focus:border-sigap-accent' }}"
        >
        @error('title')
            <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="description" class="mb-1.5 block text-sm font-medium text-sigap-navy">
            Deskripsi Lengkap Kerusakan <span class="text-sigap-error" aria-hidden="true">*</span>
        </label>
        <textarea
            id="description"
            name="description"
            rows="5"
            required
            maxlength="3000"
            placeholder="Jelaskan lokasi titik kerusakan di dalam ruangan, kondisi terkini, serta dampaknya terhadap kegiatan perkuliahan/operasional..."
            class="block w-full rounded-lg border px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-slate-400 transition-colors duration-150 motion-reduce:transition-none {{ $errors->has('description') ? 'border-sigap-error bg-sigap-error-soft/30' : 'border-sigap-border-strong bg-sigap-surface focus:border-sigap-accent' }}"
        >{{ old('description', $report?->description) }}</textarea>
        <p class="mt-1 text-xs text-sigap-text-muted">Minimal 15 karakter agar teknisi dapat menyiapkan alat yang tepat.</p>
        @error('description')
            <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="damage_photo" class="mb-1.5 block text-sm font-medium text-sigap-navy">
            Foto Bukti Kerusakan (Before)
            @if ($isEdit)
                <span class="font-normal text-sigap-text-muted">— Opsional (unggah baru jika ingin mengganti foto)</span>
            @else
                <span class="text-sigap-error" aria-hidden="true">*</span>
            @endif
        </label>

        <input
            id="damage_photo"
            name="damage_photo"
            type="file"
            accept="image/*"
            @required(! $isEdit)
            class="block w-full rounded-lg border bg-sigap-surface text-base text-sigap-text-muted file:me-4 file:border-0 file:border-e file:border-sigap-border file:bg-sigap-muted file:px-4 file:py-2.5 file:text-sm file:font-medium file:text-sigap-navy hover:file:bg-sigap-border/60 {{ $errors->has('damage_photo') ? 'border-sigap-error' : 'border-sigap-border-strong' }}"
        >
        <p class="mt-1.5 text-xs text-sigap-text-muted">
            Format JPG, JPEG, PNG, atau WEBP dengan ukuran maksimal 2 MB. Nama berkas otomatis diacak demi keamanan.
        </p>
        @error('damage_photo')
            <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
        @enderror

        <div id="damage-photo-preview-wrapper" class="{{ $report?->damage_photo_path ? '' : 'hidden' }} mt-4 max-w-md">
            <p class="mb-1.5 text-xs font-medium text-sigap-text-muted" id="damage-photo-preview-label">
                {{ $report?->damage_photo_path ? 'Foto kerusakan saat ini:' : 'Pratinjau foto kerusakan:' }}
            </p>
            <div class="aspect-[16/10] overflow-hidden rounded-lg border border-sigap-border bg-sigap-muted">
                <img
                    id="damage-photo-preview-img"
                    src="{{ $report?->damage_photo_path ? asset('storage/'.$report->damage_photo_path) : '' }}"
                    alt="Pratinjau foto kerusakan"
                    width="640"
                    height="400"
                    class="h-full w-full object-cover"
                >
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const input = document.getElementById('damage_photo');
        const wrapper = document.getElementById('damage-photo-preview-wrapper');
        const img = document.getElementById('damage-photo-preview-img');
        const label = document.getElementById('damage-photo-preview-label');

        if (!input || !wrapper || !img) {
            return;
        }

        input.addEventListener('change', function (event) {
            const file = event.target.files && event.target.files[0];
            if (!file || !file.type.startsWith('image/')) {
                return;
            }

            const reader = new FileReader();
            reader.onload = function (loadEvent) {
                img.src = loadEvent.target.result;
                if (label) {
                    label.textContent = 'Pratinjau foto kerusakan baru:';
                }
                wrapper.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        });
    })();
</script>
