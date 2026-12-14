@extends('layouts.app')

@section('title', 'Edit Barang '.$item->item_code)
@section('page_title', 'Edit Data Barang')

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <a
                href="{{ route('pelapor.lost-found.index') }}"
                class="inline-flex min-h-[36px] items-center gap-1 text-sm font-medium text-sigap-text-muted transition-colors duration-150 motion-reduce:transition-none hover:text-sigap-navy"
            >
                &larr; Kembali ke Postingan Saya
            </a>
            <div class="mt-2 flex flex-wrap items-center gap-2.5">
                <h1 class="font-display text-2xl font-bold text-sigap-navy">Edit Postingan Barang</h1>
                <span class="rounded-full bg-sigap-muted px-3 py-1 font-mono text-xs font-semibold text-sigap-navy tabular-nums">
                    {{ $item->item_code }}
                </span>
            </div>
        </div>

        <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6 sm:p-8">
            <form method="POST" action="{{ route('pelapor.lost-found.update', $item) }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PATCH')

                @include('lost-found._form', [
                    'item' => $item,
                    'locations' => $locations,
                    'categories' => $categories,
                ])

                <div class="flex flex-col-reverse gap-3 border-t border-sigap-border pt-5 sm:flex-row sm:justify-end">
                    <a
                        href="{{ route('lost-found.show', $item) }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-5 py-2.5 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-sigap-primary px-6 py-2.5 text-sm font-medium text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                    >
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
