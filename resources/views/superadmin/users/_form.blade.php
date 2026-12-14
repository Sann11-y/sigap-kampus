@php
    $selectedRole = old('role', $managedUser->role ?: 'pelapor');
    $selectedReporterType = old('reporter_type', $managedUser->reporter_type);
@endphp

<div class="space-y-5">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <label for="identity_number" class="block text-sm font-semibold text-sigap-navy">
                NIM / NIDN / NIP <span class="text-sigap-error">*</span>
            </label>
            <input
                id="identity_number"
                type="text"
                name="identity_number"
                value="{{ old('identity_number', $managedUser->identity_number) }}"
                required
                maxlength="50"
                placeholder="Contoh: 202401001 atau NIP-198801"
                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3.5 py-2.5 font-mono text-base text-sigap-navy placeholder:text-sigap-text-muted focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
            >
            @error('identity_number')
                <p class="mt-1 text-xs font-medium text-sigap-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="name" class="block text-sm font-semibold text-sigap-navy">
                Nama Lengkap <span class="text-sigap-error">*</span>
            </label>
            <input
                id="name"
                type="text"
                name="name"
                value="{{ old('name', $managedUser->name) }}"
                required
                maxlength="255"
                placeholder="Nama lengkap pengguna"
                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-sigap-text-muted focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
            >
            @error('name')
                <p class="mt-1 text-xs font-medium text-sigap-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <label for="email" class="block text-sm font-semibold text-sigap-navy">
                Alamat Email <span class="text-sigap-error">*</span>
            </label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email', $managedUser->email) }}"
                required
                maxlength="255"
                placeholder="nama@kampus.ac.id"
                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-sigap-text-muted focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
            >
            @error('email')
                <p class="mt-1 text-xs font-medium text-sigap-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="phone_number" class="block text-sm font-semibold text-sigap-navy">
                Nomor Telepon / WhatsApp
                <span class="ms-1 rounded bg-sigap-info-soft px-1.5 py-0.5 font-mono text-[10px] font-semibold text-sigap-on-info-soft">AES-256</span>
            </label>
            <input
                id="phone_number"
                type="text"
                name="phone_number"
                value="{{ old('phone_number', $managedUser->exists ? '' : '') }}"
                maxlength="30"
                placeholder="{{ $managedUser->exists ? 'Kosongkan jika tidak mengubah nomor HP tersimpan' : '0812xxxxxxxx (opsional)' }}"
                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3.5 py-2.5 font-mono text-base text-sigap-navy placeholder:font-sans placeholder:text-sigap-text-muted focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
            >
            @if ($managedUser->exists)
                <p class="mt-1 text-xs text-sigap-text-muted">Nomor telepon tersimpan terenkripsi AES-256-CBC. Isi kolom ini hanya jika ingin memperbarui.</p>
            @endif
            @error('phone_number')
                <p class="mt-1 text-xs font-medium text-sigap-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <label for="role" class="block text-sm font-semibold text-sigap-navy">
                Peran Aplikasi <span class="text-sigap-error">*</span>
            </label>
            @if ($isEditingSelf)
                <input type="hidden" name="role" value="superadmin">
                <input
                    id="role"
                    type="text"
                    value="Superadmin (Tidak dapat diturunkan sendiri)"
                    disabled
                    class="mt-1.5 block min-h-[44px] w-full cursor-not-allowed rounded-lg border border-sigap-border bg-sigap-muted px-3.5 py-2.5 text-base text-sigap-text-muted"
                >
            @else
                <select
                    id="role"
                    name="role"
                    required
                    data-role-select
                    class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                >
                    <option value="pelapor" @selected($selectedRole === 'pelapor')>Pelapor (Mahasiswa / Dosen)</option>
                    <option value="petugas" @selected($selectedRole === 'petugas')>Petugas / Teknisi Sarpras</option>
                    <option value="admin" @selected($selectedRole === 'admin')>Admin Sarpras</option>
                    <option value="superadmin" @selected($selectedRole === 'superadmin')>Superadmin</option>
                </select>
            @endif
            @error('role')
                <p class="mt-1 text-xs font-medium text-sigap-error">{{ $message }}</p>
            @enderror
        </div>

        <div id="reporter-type-wrapper" class="{{ $selectedRole === 'pelapor' && ! $isEditingSelf ? '' : 'hidden' }}">
            <label for="reporter_type" class="block text-sm font-semibold text-sigap-navy">
                Jenis Pelapor <span class="text-sigap-error">*</span>
            </label>
            <select
                id="reporter_type"
                name="reporter_type"
                class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
            >
                <option value="">-- Pilih Jenis Pelapor --</option>
                <option value="mahasiswa" @selected($selectedReporterType === 'mahasiswa')>Mahasiswa</option>
                <option value="dosen" @selected($selectedReporterType === 'dosen')>Dosen</option>
            </select>
            @error('reporter_type')
                <p class="mt-1 text-xs font-medium text-sigap-error">{{ $message }}</p>
            @enderror
        </div>
    </div>

    @if (! $managedUser->exists)
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="password" class="block text-sm font-semibold text-sigap-navy">
                    Kata Sandi Awal <span class="text-sigap-error">*</span>
                </label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="Minimal 8 karakter (huruf & angka)"
                    class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-sigap-text-muted focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                >
                @error('password')
                    <p class="mt-1 text-xs font-medium text-sigap-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-semibold text-sigap-navy">
                    Konfirmasi Kata Sandi <span class="text-sigap-error">*</span>
                </label>
                <input
                    id="password_confirmation"
                    type="password"
                    name="password_confirmation"
                    required
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="Ulangi kata sandi awal"
                    class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-sigap-text-muted focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                >
            </div>
        </div>
    @endif

    <div class="rounded-lg border border-sigap-border bg-sigap-bg p-4">
        @if ($isEditingSelf)
            <input type="hidden" name="is_active" value="1">
            <p class="text-sm font-semibold text-sigap-navy">Status Akun: Aktif (Dilindungi)</p>
            <p class="mt-0.5 text-xs text-sigap-text-muted">Superadmin tidak diperbolehkan menonaktifkan akunnya sendiri.</p>
        @else
            <input type="hidden" name="is_active" value="0">
            <label class="flex min-h-[40px] cursor-pointer items-center gap-3">
                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    @checked((bool) old('is_active', $managedUser->is_active ?? true))
                    class="size-4 rounded border-sigap-border text-sigap-primary focus:ring-sigap-primary"
                >
                <span>
                    <span class="block text-sm font-semibold text-sigap-navy">Akun Aktif</span>
                    <span class="block text-xs text-sigap-text-muted">Menonaktifkan akun (Soft Deactivation) akan langsung memblokir akses login pengguna tersebut tanpa menghapus histori data.</span>
                </span>
            </label>
        @endif
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const roleSelect = document.querySelector('[data-role-select]');
        const reporterWrapper = document.getElementById('reporter-type-wrapper');
        const reporterSelect = document.getElementById('reporter_type');

        if (!roleSelect || !reporterWrapper) {
            return;
        }

        const syncReporterType = () => {
            const isPelapor = roleSelect.value === 'pelapor';
            reporterWrapper.classList.toggle('hidden', !isPelapor);
            if (reporterSelect) {
                reporterSelect.required = isPelapor;
                if (!isPelapor) {
                    reporterSelect.value = '';
                }
            }
        };

        roleSelect.addEventListener('change', syncReporterType);
        syncReporterType();
    });
</script>
