@extends('layouts.app')

@section('title', 'Buat Laporan Fasilitas')
@section('page_title', 'Buat Laporan Fasilitas')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a
                    href="{{ route('pelapor.fasilitas.index') }}"
                    class="inline-flex min-h-[36px] items-center gap-1 text-sm font-medium text-sigap-text-muted transition-colors duration-150 motion-reduce:transition-none hover:text-sigap-navy"
                >
                    &larr; Kembali ke Riwayat Laporan
                </a>
                <h1 class="mt-1 font-display text-2xl font-bold text-sigap-navy">Buat Laporan Fasilitas</h1>
                <p class="mt-1 text-sm text-sigap-text-muted">
                    Laporkan kerusakan sarana dan prasarana kampus agar segera ditindaklanjuti oleh tim Sarpras.
                </p>
            </div>
        </div>

        <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6 sm:p-8">
            <form method="POST" action="{{ route('pelapor.fasilitas.store') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf

                @include('pelapor.fasilitas._form', [
                    'locations' => $locations,
                    'categories' => $categories,
                ])

                <div class="flex flex-col-reverse gap-3 border-t border-sigap-border pt-5 sm:flex-row sm:justify-end">
                    <a
                        href="{{ route('pelapor.fasilitas.index') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-5 py-2.5 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-6 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                    >
                        Kirim Laporan Fasilitas
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
