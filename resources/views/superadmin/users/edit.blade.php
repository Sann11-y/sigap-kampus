@extends('layouts.app')

@section('title', 'Kelola Akun '.$managedUser->name)
@section('page_title', 'Kelola Akun Pengguna')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <a href="{{ route('superadmin.users.index') }}" class="text-xs font-semibold text-sigap-primary hover:underline">
                &larr; Kembali ke Manajemen Pengguna
            </a>
            <h1 class="mt-2 font-display text-2xl font-bold text-sigap-navy">Kelola Akun: {{ $managedUser->name }}</h1>
            <p class="mt-1 text-sm text-sigap-text-muted">
                Perubahan peran (<span class="font-mono text-xs">role</span>) atau status aktif (<span class="font-mono text-xs">is_active</span>) otomatis terekam oleh trigger MySQL <span class="font-mono text-xs">trg_users_after_update</span>.
            </p>
        </div>

        <!-- Update Account Form -->
        <form method="POST" action="{{ route('superadmin.users.update', $managedUser) }}" class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
            @csrf
            @method('PATCH')
            @include('superadmin.users._form')

            <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-sigap-border pt-5">
                <a
                    href="{{ route('superadmin.users.index') }}"
                    class="inline-flex min-h-[44px] items-center rounded-lg border border-sigap-border bg-sigap-surface px-4 py-2 text-sm font-semibold text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                >
                    Kembali
                </a>
                <button
                    type="submit"
                    class="inline-flex min-h-[44px] items-center rounded-lg bg-sigap-primary px-5 py-2 text-sm font-semibold text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                >
                    Simpan Perubahan Akun
                </button>
            </div>
        </form>

        <!-- Reset Password Form -->
        <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
            <h2 class="font-display text-base font-semibold text-sigap-navy">Reset Kata Sandi Pengguna</h2>
            <p class="mt-1 text-xs text-sigap-text-muted">
                Kata sandi baru akan di-hash satu arah dengan Bcrypt (<span class="font-mono">$2y$</span>) dan tidak pernah tercatat pada audit log.
            </p>

            <form method="POST" action="{{ route('superadmin.users.password.reset', $managedUser) }}" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="reset_password" class="block text-sm font-semibold text-sigap-navy">
                            Kata Sandi Baru <span class="text-sigap-error">*</span>
                        </label>
                        <input
                            id="reset_password"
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
                        <label for="reset_password_confirmation" class="block text-sm font-semibold text-sigap-navy">
                            Konfirmasi Kata Sandi Baru <span class="text-sigap-error">*</span>
                        </label>
                        <input
                            id="reset_password_confirmation"
                            type="password"
                            name="password_confirmation"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Ulangi kata sandi baru"
                            class="mt-1.5 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3.5 py-2.5 text-base text-sigap-navy placeholder:text-sigap-text-muted focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                        >
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center rounded-lg bg-sigap-navy px-5 py-2 text-sm font-semibold text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-slate"
                    >
                        Reset Kata Sandi
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
