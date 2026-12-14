@extends('layouts.app')

@section('title', 'Dashboard Superadmin')
@section('page_title', 'Dashboard Superadmin')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="font-display text-2xl font-bold text-sigap-navy">Dashboard Keamanan &amp; Akun</h1>
                <p class="mt-1 text-sm text-sigap-text-muted">
                    Manajemen akun 4 peran dan pemantauan jejak audit keamanan secara read-only sesuai prinsip Separation of Duties.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('superadmin.users.index') }}"
                    class="inline-flex min-h-[44px] items-center rounded-lg bg-sigap-primary px-4 py-2 text-sm font-semibold text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                >
                    Manajemen Pengguna
                </a>
                <a
                    href="{{ route('superadmin.audit-logs.index') }}"
                    class="inline-flex min-h-[44px] items-center rounded-lg border border-sigap-border bg-sigap-surface px-4 py-2 text-sm font-semibold text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                >
                    Buka Audit Log
                </a>
            </div>
        </div>

        @include('superadmin.audit-logs._anomaly-banners', ['anomalies' => $auditMetrics])

        <!-- Security & User KPIs -->
        <section aria-label="Ringkasan Akun dan Audit Keamanan" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Total Akun Terdaftar</p>
                <p class="mt-2 font-display text-3xl font-bold text-sigap-navy tabular-nums">
                    {{ $userMetrics['total'] }}
                </p>
                <p class="mt-1 text-xs text-sigap-text-muted tabular-nums">
                    Aktif: {{ $userMetrics['active'] }} &bull; Nonaktif: {{ $userMetrics['inactive'] }}
                </p>
            </div>

            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Gagal Login (24 Jam)</p>
                <p class="mt-2 font-display text-3xl font-bold tabular-nums {{ $auditMetrics['has_brute_force_anomaly'] ? 'text-sigap-error' : 'text-sigap-warning' }}">
                    {{ $auditMetrics['login_failed_24h'] }}
                </p>
                <p class="mt-1 text-xs text-sigap-text-muted tabular-nums">
                    IP terindikasi brute-force: {{ $auditMetrics['brute_force_ips']->count() }}
                </p>
            </div>

            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Akses Ditolak 403 (24 Jam)</p>
                <p class="mt-2 font-display text-3xl font-bold tabular-nums {{ $auditMetrics['has_access_denied_spike'] ? 'text-sigap-error' : 'text-sigap-navy' }}">
                    {{ $auditMetrics['access_denied_24h'] }}
                </p>
                <p class="mt-1 text-xs text-sigap-text-muted tabular-nums">
                    Ambang lonjakan: &ge; {{ \App\Services\AuditLogService::ACCESS_DENIED_SPIKE_THRESHOLD }} / 24 jam
                </p>
            </div>

            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <p class="text-xs font-medium text-sigap-text-muted">Trigger Non-sigap_app</p>
                <p class="mt-2 font-display text-3xl font-bold tabular-nums {{ $auditMetrics['suspicious_triggers'] > 0 ? 'text-sigap-error' : 'text-sigap-secondary' }}">
                    {{ $auditMetrics['suspicious_triggers'] }}
                </p>
                <p class="mt-1 text-xs text-sigap-text-muted">
                    {{ $auditMetrics['suspicious_triggers'] > 0 ? 'Indikasi akses bypass DB' : 'Semua trigger via sigap_app@localhost' }}
                </p>
            </div>
        </section>

        <!-- Role Distribution + Read-Only Audit Preview -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <section class="rounded-xl border border-sigap-border bg-sigap-surface lg:col-span-4">
                <div class="flex items-center justify-between border-b border-sigap-border px-6 py-4">
                    <h2 class="font-display text-base font-semibold text-sigap-navy">Distribusi Peran Akun</h2>
                    <a href="{{ route('superadmin.users.create') }}" class="text-xs font-semibold text-sigap-primary hover:underline">
                        + Akun Baru
                    </a>
                </div>
                <dl class="divide-y divide-sigap-border px-6 text-sm">
                    <div class="flex items-center justify-between py-3.5">
                        <dt class="text-sigap-text-muted">Pelapor (Mahasiswa &amp; Dosen)</dt>
                        <dd class="font-mono font-semibold text-sigap-navy tabular-nums">{{ $userMetrics['pelapor'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-3.5">
                        <dt class="text-sigap-text-muted">Petugas / Teknisi Sarpras</dt>
                        <dd class="font-mono font-semibold text-sigap-navy tabular-nums">{{ $userMetrics['petugas'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-3.5">
                        <dt class="text-sigap-text-muted">Admin Sarpras</dt>
                        <dd class="font-mono font-semibold text-sigap-navy tabular-nums">{{ $userMetrics['admin'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-3.5">
                        <dt class="text-sigap-text-muted">Superadmin</dt>
                        <dd class="font-mono font-semibold text-sigap-navy tabular-nums">{{ $userMetrics['superadmin'] }}</dd>
                    </div>
                    <div class="flex items-center justify-between py-3.5">
                        <dt class="text-sigap-text-muted">Total Entri Audit Log</dt>
                        <dd class="font-mono font-semibold text-sigap-primary tabular-nums">{{ $auditMetrics['total_logs'] }}</dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-xl border border-sigap-border bg-sigap-surface lg:col-span-8">
                <div class="flex items-center justify-between border-b border-sigap-border px-6 py-4">
                    <h2 class="font-display text-base font-semibold text-sigap-navy">Pratinjau Audit Log Terbaru (Read-Only)</h2>
                    <a href="{{ route('superadmin.audit-logs.index') }}" class="text-xs font-semibold text-sigap-primary hover:underline">
                        Lihat Semua &rarr;
                    </a>
                </div>

                @if ($recentAuditLogs->isEmpty())
                    <div class="px-6 py-10 text-center text-sm text-sigap-text-muted">
                        Belum ada aktivitas audit keamanan yang tercatat.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-sigap-border text-sm">
                            <thead class="bg-sigap-muted text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-start">Waktu</th>
                                    <th scope="col" class="px-4 py-3 text-start">Sumber</th>
                                    <th scope="col" class="px-4 py-3 text-start">Aksi</th>
                                    <th scope="col" class="px-4 py-3 text-start">DB User / IP</th>
                                    <th scope="col" class="px-4 py-3 text-end">Detail</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-sigap-border bg-sigap-surface">
                                @foreach ($recentAuditLogs as $log)
                                    <tr class="transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-bg/60">
                                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-sigap-text-muted tabular-nums">
                                            {{ $log->created_at?->format('d/m/Y H:i:s') }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            <span class="inline-flex items-center rounded-full px-2 py-0.5 font-mono text-[11px] font-semibold {{ $log->source === 'MYSQL_TRIGGER' ? 'bg-sigap-warning-soft text-sigap-on-warning-soft' : 'bg-sigap-info-soft text-sigap-on-info-soft' }}">
                                                {{ $log->source }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-medium text-sigap-navy">
                                            {{ $log->action }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-sigap-text-muted tabular-nums">
                                            {{ $log->db_user ?? $log->ip_address ?? '-' }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-end">
                                            <a
                                                href="{{ route('superadmin.audit-logs.show', $log) }}"
                                                class="text-xs font-semibold text-sigap-primary hover:underline"
                                            >
                                                Diff
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
