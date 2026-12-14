@extends('layouts.app')

@section('title', 'Tambah Barang Lost & Found')
@section('page_title', 'Tambah Barang Lost & Found')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <a
                href="{{ route('admin.lost-found.index') }}"
                class="inline-flex min-h-[36px] items-center gap-1 text-sm font-medium text-sigap-text-muted transition-colors duration-150 motion-reduce:transition-none hover:text-sigap-navy"
            >
                &larr; Kembali ke Katalog Admin
            </a>
            <h1 class="mt-1 font-display text-2xl font-bold text-sigap-navy">Tambah Data Barang Lost &amp; Found</h1>
        </div>

        <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6 sm:p-8">
            <form method="POST" action="{{ route('admin.lost-found.store') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf

                @include('lost-found._form', [
                    'locations' => $locations,
                    'categories' => $categories,
                ])

                <div class="flex flex-col-reverse gap-3 border-t border-sigap-border pt-5 sm:flex-row sm:justify-end">
                    <a
                        href="{{ route('admin.lost-found.index') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-5 py-2.5 text-sm font-medium text-sigap-navy hover:bg-sigap-muted"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-6 py-2.5 text-sm font-medium text-white hover:bg-sigap-primary-hover"
                    >
                        Simpan ke Katalog
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
