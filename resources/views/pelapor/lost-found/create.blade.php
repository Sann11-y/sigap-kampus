@extends('layouts.app')

@section('title', 'Posting Barang Hilang / Temuan')
@section('page_title', 'Posting Barang Lost & Found')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <a
                href="{{ route('lost-found.index') }}"
                class="inline-flex min-h-[36px] items-center gap-1 text-sm font-medium text-sigap-text-muted transition-colors duration-150 motion-reduce:transition-none hover:text-sigap-navy"
            >
                &larr; Kembali ke Katalog Lost &amp; Found
            </a>
            <h1 class="mt-1 font-display text-2xl font-bold text-sigap-navy">Posting Barang Hilang / Temuan</h1>
            <p class="mt-1 text-sm text-sigap-text-muted">
                Identitas Anda sebagai pelapor tidak akan ditampilkan pada katalog publik.
            </p>
        </div>

        <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6 sm:p-8">
            <form method="POST" action="{{ route('pelapor.lost-found.store') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf

                @include('lost-found._form', [
                    'locations' => $locations,
                    'categories' => $categories,
                ])

                <div class="flex flex-col-reverse gap-3 border-t border-sigap-border pt-5 sm:flex-row sm:justify-end">
                    <a
                        href="{{ route('lost-found.index') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-5 py-2.5 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-6 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                    >
                        Publikasikan Barang
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
