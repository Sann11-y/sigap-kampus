@extends('layouts.app')

@section('title', 'Tambah Akun Pengguna')
@section('page_title', 'Tambah Akun Pengguna')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <a href="{{ route('superadmin.users.index') }}" class="text-xs font-semibold text-sigap-primary hover:underline">
                &larr; Kembali ke Manajemen Pengguna
            </a>
            <h1 class="mt-2 font-display text-2xl font-bold text-sigap-navy">Tambah Akun Pengguna Baru</h1>
            <p class="mt-1 text-sm text-sigap-text-muted">
                Registrasi mandiri dinonaktifkan. Seluruh akun baru dibuat oleh Superadmin dengan kata sandi Bcrypt dan nomor HP terenkripsi AES-256-CBC.
            </p>
        </div>

        <form method="POST" action="{{ route('superadmin.users.store') }}" class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
            @csrf
            @include('superadmin.users._form')

            <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-sigap-border pt-5">
                <a
                    href="{{ route('superadmin.users.index') }}"
                    class="inline-flex min-h-[44px] items-center rounded-lg border border-sigap-border bg-sigap-surface px-4 py-2 text-sm font-semibold text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="inline-flex min-h-[44px] items-center rounded-lg bg-sigap-primary px-5 py-2 text-sm font-semibold text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                >
                    Buat Akun Pengguna
                </button>
            </div>
        </form>
    </div>
@endsection
