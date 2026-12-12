@extends('layouts.app')

@section('title', 'Profil Akun')
@section('page_title', 'Profil Akun')

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="font-display text-2xl font-bold text-sigap-navy">Profil Akun</h1>
            <p class="mt-1 text-sm text-sigap-text-muted">
                Identitas akademik dan peran akun bersifat paten. Anda dapat memperbarui nomor telepon (dienkripsi AES-256-CBC), foto avatar, dan kata sandi.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Read-Only Identity Card -->
            <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6 lg:col-span-5">
                <div class="flex items-center gap-4 border-b border-sigap-border pb-5">
                    @if ($user->avatar_path)
                        <img
                            src="{{ asset('storage/'.$user->avatar_path) }}"
                            alt="{{ $user->name }}"
                            width="64"
                            height="64"
                            class="size-16 shrink-0 rounded-full border border-sigap-border object-cover"
                        >
                    @else
                        <span class="inline-flex size-16 shrink-0 items-center justify-center rounded-full bg-sigap-navy font-display text-lg font-bold text-white">
                            {{ $user->initials() }}
                        </span>
                    @endif
                    <div class="min-w-0">
                        <h2 class="truncate font-display text-lg font-semibold text-sigap-navy">{{ $user->name }}</h2>
                        <span class="mt-1 inline-flex items-center rounded-full bg-sigap-info-soft px-2.5 py-0.5 text-xs font-semibold text-sigap-on-info-soft">
                            {{ $user->roleLabel() }}
                        </span>
                    </div>
                </div>

                <div class="mt-5 space-y-4">
                    <div>
                        <p class="text-xs font-medium text-sigap-text-muted">Nama Lengkap (Paten)</p>
                        <div class="mt-1 rounded-lg border border-sigap-border bg-sigap-muted px-3.5 py-2.5 text-sm font-medium text-sigap-navy">
                            {{ $user->name }}
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-sigap-text-muted">NIM / NIDN / NIP (Paten)</p>
                        <div class="mt-1 rounded-lg border border-sigap-border bg-sigap-muted px-3.5 py-2.5 font-mono text-sm font-medium text-sigap-navy tabular-nums">
                            {{ $user->identity_number }}
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-medium text-sigap-text-muted">Email Kampus (Paten)</p>
                        <div class="mt-1 rounded-lg border border-sigap-border bg-sigap-muted px-3.5 py-2.5 text-sm font-medium text-sigap-navy break-all">
                            {{ $user->email }}
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-xs font-medium text-sigap-text-muted">Peran Sistem</p>
                            <div class="mt-1 rounded-lg border border-sigap-border bg-sigap-muted px-3.5 py-2.5 font-mono text-sm text-sigap-navy">
                                {{ $user->role }}
                            </div>
                        </div>

                        <div>
                            <p class="text-xs font-medium text-sigap-text-muted">Kategori Pelapor</p>
                            <div class="mt-1 rounded-lg border border-sigap-border bg-sigap-muted px-3.5 py-2.5 text-sm text-sigap-navy">
                                {{ $user->reporter_type ? ucfirst($user->reporter_type) : '—' }}
                            </div>
                        </div>
                    </div>

                    <p class="text-xs text-sigap-text-muted">
                        Hubungi Superadmin apabila terdapat kekeliruan data identitas atau perubahan peran.
                    </p>
                </div>
            </section>

            <!-- Editable Contact, Avatar & Password Forms -->
            <div class="space-y-6 lg:col-span-7">
                <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
                    <h2 class="font-display text-lg font-semibold text-sigap-navy">
                        Kontak Terenkripsi &amp; Foto Profil
                    </h2>
                    <p class="mt-1 text-sm text-sigap-text-muted">
                        Nomor telepon dienkripsi menggunakan AES-256-CBC sebelum disimpan ke basis data.
                    </p>

                    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-5 space-y-5">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label for="phone_number" class="mb-1.5 block text-sm font-medium text-sigap-navy">
                                Nomor Telepon / WhatsApp
                            </label>
                            <input
                                id="phone_number"
                                name="phone_number"
                                type="tel"
                                value="{{ old('phone_number', $user->phone_number) }}"
                                autocomplete="tel"
                                placeholder="contoh: 081234567890"
                                class="block w-full rounded-lg border px-3.5 py-2.5 font-mono text-base text-sigap-navy tabular-nums placeholder:font-sans placeholder:text-slate-400 transition-colors duration-150 motion-reduce:transition-none {{ $errors->has('phone_number') ? 'border-sigap-error bg-sigap-error-soft/30' : 'border-sigap-border-strong bg-sigap-surface focus:border-sigap-accent' }}"
                            >
                            @error('phone_number')
                                <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="avatar" class="mb-1.5 block text-sm font-medium text-sigap-navy">
                                Foto Profil (Avatar)
                            </label>
                            <input
                                id="avatar"
                                name="avatar"
                                type="file"
                                accept="image/*"
                                class="block w-full rounded-lg border border-sigap-border-strong bg-sigap-surface text-base text-sigap-text-muted file:me-4 file:border-0 file:border-e file:border-sigap-border file:bg-sigap-muted file:px-4 file:py-2.5 file:text-sm file:font-medium file:text-sigap-navy hover:file:bg-sigap-border/60"
                            >
                            <p class="mt-1.5 text-xs text-sigap-text-muted">
                                Format JPG, JPEG, PNG, atau WEBP dengan ukuran maksimal 2 MB.
                            </p>
                            @error('avatar')
                                <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex justify-end">
                            <button
                                type="submit"
                                class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-5 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                            >
                                Simpan Perubahan Profil
                            </button>
                        </div>
                    </form>
                </section>

                <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
                    <h2 class="font-display text-lg font-semibold text-sigap-navy">
                        Ubah Kata Sandi
                    </h2>
                    <p class="mt-1 text-sm text-sigap-text-muted">
                        Kata sandi baru minimal 8 karakter dan wajib mengandung kombinasi huruf dan angka.
                    </p>

                    <form method="POST" action="{{ route('profile.password.update') }}" class="mt-5 space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="current_password" class="mb-1.5 block text-sm font-medium text-sigap-navy">
                                Kata Sandi Saat Ini
                            </label>
                            <input
                                id="current_password"
                                name="current_password"
                                type="password"
                                required
                                autocomplete="current-password"
                                class="block w-full rounded-lg border px-3.5 py-2.5 text-base text-sigap-navy transition-colors duration-150 motion-reduce:transition-none {{ $errors->has('current_password') ? 'border-sigap-error bg-sigap-error-soft/30' : 'border-sigap-border-strong bg-sigap-surface focus:border-sigap-accent' }}"
                            >
                            @error('current_password')
                                <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="new_password" class="mb-1.5 block text-sm font-medium text-sigap-navy">
                                    Kata Sandi Baru
                                </label>
                                <input
                                    id="new_password"
                                    name="password"
                                    type="password"
                                    required
                                    autocomplete="new-password"
                                    class="block w-full rounded-lg border px-3.5 py-2.5 text-base text-sigap-navy transition-colors duration-150 motion-reduce:transition-none {{ $errors->has('password') ? 'border-sigap-error bg-sigap-error-soft/30' : 'border-sigap-border-strong bg-sigap-surface focus:border-sigap-accent' }}"
                                >
                                @error('password')
                                    <p class="mt-1.5 text-sm font-medium text-sigap-error" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-sigap-navy">
                                    Konfirmasi Kata Sandi Baru
                                </label>
                                <input
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    required
                                    autocomplete="new-password"
                                    class="block w-full rounded-lg border border-sigap-border-strong bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy transition-colors duration-150 motion-reduce:transition-none focus:border-sigap-accent"
                                >
                            </div>
                        </div>

                        <div class="flex justify-end pt-1">
                            <button
                                type="submit"
                                class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-5 py-2.5 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                            >
                                Perbarui Kata Sandi
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </div>
@endsection
