@extends('layouts.app')

@section('title', 'Ubah Lokasi Kampus')
@section('page_title', 'Ubah Lokasi Kampus')

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <div>
            <a href="{{ route('admin.locations.index') }}" class="text-xs font-semibold text-sigap-primary hover:underline">
                &larr; Kembali ke Master Lokasi
            </a>
            <h1 class="mt-2 font-display text-2xl font-bold text-sigap-navy">Ubah Lokasi Kampus</h1>
            <p class="mt-1 text-sm text-sigap-text-muted">Perbarui informasi lokasi atau status aktif (soft deactivation).</p>
        </div>

        <form method="POST" action="{{ route('admin.locations.update', $location) }}" class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
            @csrf
            @method('PATCH')
            @include('admin.locations._form')

            <div class="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-sigap-border pt-5">
                <a
                    href="{{ route('admin.locations.index') }}"
                    class="inline-flex min-h-[44px] items-center rounded-lg border border-sigap-border bg-sigap-surface px-4 py-2 text-sm font-semibold text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                >
                    Batal
                </a>
                <button
                    type="submit"
                    class="inline-flex min-h-[44px] items-center rounded-lg bg-sigap-primary px-5 py-2 text-sm font-semibold text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                >
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection
