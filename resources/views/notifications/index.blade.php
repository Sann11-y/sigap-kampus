@extends('layouts.app')

@section('title', 'Pusat Notifikasi')
@section('page_title', 'Pusat Notifikasi')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="font-display text-2xl font-bold text-sigap-navy">Pusat Notifikasi</h1>
                <p class="mt-1 text-sm text-sigap-text-muted">
                    Menampilkan pemberitahuan aktivitas fasilitas, klaim barang, dan keamanan khusus untuk akun Anda.
                </p>
            </div>

            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    @method('PATCH')
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-4 py-2 text-sm font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                    >
                        Tandai Semua Dibaca ({{ $unreadCount }})
                    </button>
                </form>
            @endif
        </div>

        <!-- URL-as-State Filter Tabs -->
        <div class="flex flex-wrap items-center gap-2 border-b border-sigap-border pb-3">
            <a
                href="{{ route('notifications.index') }}"
                class="inline-flex min-h-[40px] items-center rounded-lg px-3.5 py-2 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ $statusFilter === 'all' ? 'bg-sigap-primary text-white' : 'border border-sigap-border bg-sigap-surface text-sigap-text-muted hover:bg-sigap-muted hover:text-sigap-navy' }}"
            >
                Semua
            </a>
            <a
                href="{{ route('notifications.index', ['status' => 'unread']) }}"
                class="inline-flex min-h-[40px] items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ $statusFilter === 'unread' ? 'bg-sigap-primary text-white' : 'border border-sigap-border bg-sigap-surface text-sigap-text-muted hover:bg-sigap-muted hover:text-sigap-navy' }}"
            >
                <span>Belum Dibaca</span>
                <span class="rounded-full px-2 py-0.5 text-xs font-semibold tabular-nums {{ $statusFilter === 'unread' ? 'bg-white/20 text-white' : 'bg-sigap-info-soft text-sigap-on-info-soft' }}">
                    {{ $unreadCount }}
                </span>
            </a>
            <a
                href="{{ route('notifications.index', ['status' => 'read']) }}"
                class="inline-flex min-h-[40px] items-center rounded-lg px-3.5 py-2 text-sm font-medium transition-colors duration-150 motion-reduce:transition-none {{ $statusFilter === 'read' ? 'bg-sigap-primary text-white' : 'border border-sigap-border bg-sigap-surface text-sigap-text-muted hover:bg-sigap-muted hover:text-sigap-navy' }}"
            >
                Sudah Dibaca
            </a>
        </div>

        @if ($notifications->isEmpty())
            <div class="rounded-xl border border-sigap-border bg-sigap-surface px-6 py-12 text-center">
                <p class="font-display text-base font-semibold text-sigap-navy">Tidak ada notifikasi</p>
                <p class="mt-1 text-sm text-sigap-text-muted">
                    @if ($statusFilter === 'unread')
                        Seluruh notifikasi akun Anda sudah dibaca.
                    @else
                        Pemberitahuan pembaruan tiket, klaim barang, atau keamanan akan muncul di halaman ini.
                    @endif
                </p>
            </div>
        @else
            <div class="space-y-3">
                @foreach ($notifications as $notification)
                    @php
                        $typeBadge = match ($notification->type) {
                            'keamanan' => ['label' => 'Keamanan', 'class' => 'bg-sigap-error-soft text-sigap-on-error-soft'],
                            'lost_found' => ['label' => 'Lost & Found', 'class' => 'bg-sigap-warning-soft text-sigap-on-warning-soft'],
                            default => ['label' => 'Fasilitas', 'class' => 'bg-sigap-info-soft text-sigap-on-info-soft'],
                        };
                    @endphp

                    <article class="rounded-xl border p-5 transition-colors duration-150 motion-reduce:transition-none {{ $notification->is_read ? 'border-sigap-border bg-sigap-surface' : 'border-sigap-primary/35 bg-sigap-info-soft/25' }}">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $typeBadge['class'] }}">
                                        {{ $typeBadge['label'] }}
                                    </span>

                                    @if ($notification->reference_code)
                                        <span class="font-mono text-xs font-medium text-sigap-text-muted tabular-nums">
                                            {{ $notification->reference_code }}
                                        </span>
                                    @endif

                                    @if (! $notification->is_read)
                                        <span class="inline-flex items-center rounded-full bg-sigap-primary px-2 py-0.5 text-[11px] font-semibold text-white">
                                            Baru
                                        </span>
                                    @endif
                                </div>

                                <h2 class="font-display text-base font-semibold text-sigap-navy break-words">
                                    {{ $notification->title }}
                                </h2>

                                <p class="text-sm leading-relaxed text-sigap-text-muted break-words">
                                    {{ $notification->message }}
                                </p>

                                <p class="text-xs text-sigap-text-muted tabular-nums">
                                    {{ $notification->created_at?->format('d/m/Y H:i') }} WIB
                                </p>
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                @if (! $notification->is_read)
                                    <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border-strong bg-sigap-surface px-3.5 py-2 text-xs font-medium text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                                        >
                                            Tandai Dibaca
                                        </button>
                                    </form>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-sigap-muted px-2.5 py-1 text-xs font-medium text-sigap-text-muted">
                                        Sudah Dibaca
                                    </span>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($notifications->hasPages())
                <div class="pt-2">
                    {{ $notifications->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
