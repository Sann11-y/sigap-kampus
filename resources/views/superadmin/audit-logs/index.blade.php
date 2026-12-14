@extends('layouts.app')

@section('title', 'Security Audit Log')
@section('page_title', 'Security Audit Log (Read-Only)')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="font-display text-2xl font-bold text-sigap-navy">Dasbor Security Audit Log</h1>
                <p class="mt-1 text-sm text-sigap-text-muted">
                    Pemantauan jejak audit dua lapis (<span class="font-mono text-xs">LARAVEL_APP</span> &amp; <span class="font-mono text-xs">MYSQL_TRIGGER</span>) secara murni <strong class="text-sigap-navy">read-only &amp; append-only</strong>.
                </p>
            </div>
            <span class="inline-flex w-fit items-center gap-1.5 rounded-full border border-sigap-border bg-sigap-surface px-3.5 py-1.5 text-xs font-semibold text-sigap-navy">
                <span class="size-2 rounded-full bg-sigap-secondary"></span>
                Mode Forensik Read-Only
            </span>
        </div>

        <!-- 3 Automatic Anomaly Detection Banners -->
        @include('superadmin.audit-logs._anomaly-banners', ['anomalies' => $anomalies])

        <!-- Security Overview Cards -->
        <section class="grid grid-cols-2 gap-4 lg:grid-cols-4" aria-label="Ringkasan Audit Keamanan">
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
                <p class="text-xs font-medium text-sigap-text-muted">Total Entri Audit</p>
                <p class="mt-1.5 font-display text-2xl font-bold text-sigap-navy tabular-nums">{{ $anomalies['total_logs'] }}</p>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
                <p class="text-xs font-medium text-sigap-text-muted">LOGIN_FAILED (24 Jam)</p>
                <p class="mt-1.5 font-display text-2xl font-bold tabular-nums {{ $anomalies['has_brute_force_anomaly'] ? 'text-sigap-error' : 'text-sigap-warning' }}">
                    {{ $anomalies['login_failed_24h'] }}
                </p>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
                <p class="text-xs font-medium text-sigap-text-muted">ACCESS_DENIED 403 (24 Jam)</p>
                <p class="mt-1.5 font-display text-2xl font-bold tabular-nums {{ $anomalies['has_access_denied_spike'] ? 'text-sigap-error' : 'text-sigap-navy' }}">
                    {{ $anomalies['access_denied_24h'] }}
                </p>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
                <p class="text-xs font-medium text-sigap-text-muted">Trigger Non-sigap_app</p>
                <p class="mt-1.5 font-display text-2xl font-bold tabular-nums {{ $anomalies['has_suspicious_trigger_anomaly'] ? 'text-sigap-error' : 'text-sigap-secondary' }}">
                    {{ $anomalies['suspicious_triggers'] }}
                </p>
            </div>
        </section>

        <!-- Filter Form -->
        <form method="GET" action="{{ route('superadmin.audit-logs.index') }}" class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-6">
                <div>
                    <label for="audit-source" class="block text-xs font-semibold text-sigap-text-muted">Sumber Log</label>
                    <select
                        id="audit-source"
                        name="source"
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2 text-base text-sigap-navy focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                    >
                        <option value="">Semua Sumber</option>
                        <option value="LARAVEL_APP" @selected($filters['source'] === 'LARAVEL_APP')>LARAVEL_APP</option>
                        <option value="MYSQL_TRIGGER" @selected($filters['source'] === 'MYSQL_TRIGGER')>MYSQL_TRIGGER</option>
                    </select>
                </div>

                <div>
                    <label for="audit-action" class="block text-xs font-semibold text-sigap-text-muted">Aksi</label>
                    <select
                        id="audit-action"
                        name="action"
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2 text-base text-sigap-navy focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                    >
                        <option value="">Semua Aksi</option>
                        @foreach ($availableActions as $actionOption)
                            <option value="{{ $actionOption }}" @selected($filters['action'] === $actionOption)>{{ $actionOption }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="audit-date-from" class="block text-xs font-semibold text-sigap-text-muted">Dari Tanggal</label>
                    <input
                        id="audit-date-from"
                        type="date"
                        name="date_from"
                        value="{{ $filters['date_from'] }}"
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2 text-base text-sigap-navy tabular-nums focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                    >
                </div>

                <div>
                    <label for="audit-date-to" class="block text-xs font-semibold text-sigap-text-muted">Sampai Tanggal</label>
                    <input
                        id="audit-date-to"
                        type="date"
                        name="date_to"
                        value="{{ $filters['date_to'] }}"
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2 text-base text-sigap-navy tabular-nums focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                    >
                </div>

                <div class="xl:col-span-2">
                    <label for="audit-q" class="block text-xs font-semibold text-sigap-text-muted">Cari DB User / IP / Tabel</label>
                    <input
                        id="audit-q"
                        type="text"
                        name="q"
                        value="{{ $filters['q'] }}"
                        placeholder="sigap_app@localhost, root, 127.0.0.1..."
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2 text-base text-sigap-navy placeholder:text-sigap-text-muted focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                    >
                </div>
            </div>

            <div class="mt-3 flex flex-wrap items-center justify-end gap-2">
                <a
                    href="{{ route('superadmin.audit-logs.index') }}"
                    class="inline-flex min-h-[40px] items-center rounded-lg border border-sigap-border bg-sigap-surface px-3.5 py-2 text-sm font-medium text-sigap-text-muted transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted hover:text-sigap-navy"
                >
                    Reset Filter
                </a>
                <button
                    type="submit"
                    class="inline-flex min-h-[40px] items-center rounded-lg bg-sigap-primary px-4 py-2 text-sm font-semibold text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                >
                    Terapkan Filter
                </button>
            </div>
        </form>

        <!-- Audit Log Table -->
        @if ($auditLogs->isEmpty())
            <div class="rounded-xl border border-sigap-border bg-sigap-surface px-6 py-12 text-center">
                <p class="font-display text-base font-semibold text-sigap-navy">Tidak ada entri audit log yang cocok</p>
                <p class="mt-1 text-sm text-sigap-text-muted">Ubah parameter filter sumber, aksi, atau rentang tanggal.</p>
            </div>
        @else
            <section class="overflow-hidden rounded-xl border border-sigap-border bg-sigap-surface">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-sigap-border text-sm">
                        <thead class="bg-sigap-muted text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">
                            <tr>
                                <th scope="col" class="px-4 py-3.5 text-start">Waktu</th>
                                <th scope="col" class="px-4 py-3.5 text-start">Sumber</th>
                                <th scope="col" class="px-4 py-3.5 text-start">Aksi</th>
                                <th scope="col" class="px-4 py-3.5 text-start">Tabel / ID</th>
                                <th scope="col" class="px-4 py-3.5 text-start">DB User</th>
                                <th scope="col" class="px-4 py-3.5 text-start">IP / Aktor</th>
                                <th scope="col" class="px-4 py-3.5 text-end">JSON Diff</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sigap-border bg-sigap-surface">
                            @foreach ($auditLogs as $log)
                                @php
                                    $isSuspicious = $log->source === 'MYSQL_TRIGGER'
                                        && ($log->db_user === null || $log->db_user !== 'sigap_app@localhost');
                                @endphp
                                <tr class="transition-colors duration-150 motion-reduce:transition-none {{ $isSuspicious ? 'bg-sigap-error-soft/45 hover:bg-sigap-error-soft/70' : 'hover:bg-sigap-bg/60' }}">
                                    <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs text-sigap-text-muted tabular-nums">
                                        {{ $log->created_at?->format('d/m/Y H:i:s') }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 font-mono text-[11px] font-semibold {{ $log->source === 'MYSQL_TRIGGER' ? 'bg-sigap-warning-soft text-sigap-on-warning-soft' : 'bg-sigap-info-soft text-sigap-on-info-soft' }}">
                                            {{ $log->source }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-semibold text-sigap-navy">
                                        {{ $log->action }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs text-sigap-text-muted tabular-nums">
                                        {{ $log->table_name ?? '-' }}{{ $log->record_id !== null ? ' #'.$log->record_id : '' }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs">
                                        @if ($log->db_user)
                                            <span class="{{ $isSuspicious ? 'rounded bg-sigap-error px-1.5 py-0.5 font-bold text-white' : 'text-sigap-navy' }}">
                                                {{ $log->db_user }}
                                            </span>
                                        @else
                                            <span class="text-sigap-text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-xs">
                                        <p class="font-mono text-sigap-navy tabular-nums">{{ $log->ip_address ?? '-' }}</p>
                                        @if ($log->user)
                                            <p class="text-sigap-text-muted">{{ $log->user->name }} ({{ $log->user->role }})</p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-end">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                data-hs-overlay="#sigap-audit-diff-modal"
                                                data-audit-diff-trigger="{{ $log->id }}"
                                                class="inline-flex min-h-[36px] items-center rounded-lg bg-sigap-primary px-3 py-1.5 text-xs font-semibold text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                                            >
                                                JSON Diff
                                            </button>
                                            <a
                                                href="{{ route('superadmin.audit-logs.show', $log) }}"
                                                class="inline-flex min-h-[36px] items-center rounded-lg border border-sigap-border bg-sigap-surface px-2.5 py-1.5 text-xs font-semibold text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                                            >
                                                Halaman
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($auditLogs->hasPages())
                <div class="pt-2">
                    {{ $auditLogs->links() }}
                </div>
            @endif
        @endif
    </div>

    <!-- Preline UI Free v5 Modal: JSON Diff Viewer (old_values vs new_values) -->
    <div
        id="sigap-audit-diff-modal"
        class="hs-overlay pointer-events-none fixed inset-0 z-[80] hidden size-full overflow-x-hidden overflow-y-auto"
        role="dialog"
        tabindex="-1"
        aria-labelledby="sigap-audit-diff-modal-title"
    >
        <div class="hs-overlay-open:mt-7 hs-overlay-open:opacity-100 hs-overlay-open:duration-200 m-3 mt-0 opacity-0 transition-opacity motion-reduce:transition-none sm:mx-auto sm:w-full sm:max-w-4xl">
            <div class="pointer-events-auto flex max-h-[85vh] flex-col overflow-hidden rounded-xl border border-sigap-border bg-sigap-surface shadow-xl">
                <!-- Modal Header -->
                <div class="flex items-start justify-between gap-4 border-b border-sigap-border px-6 py-4">
                    <div class="min-w-0">
                        <h3 id="sigap-audit-diff-modal-title" class="font-display text-lg font-bold text-sigap-navy">
                            JSON Diff Viewer
                        </h3>
                        <p id="diff-modal-subtitle" class="mt-0.5 font-mono text-xs text-sigap-text-muted tabular-nums">
                            Memuat snapshot perubahan...
                        </p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg border border-sigap-border bg-sigap-surface text-sigap-text-muted transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted hover:text-sigap-navy"
                        data-hs-overlay="#sigap-audit-diff-modal"
                        aria-label="Tutup modal JSON Diff"
                    >
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="overscroll-contain flex-1 space-y-5 overflow-y-auto p-6">
                    <div
                        id="diff-modal-suspicious-alert"
                        role="alert"
                        class="hidden rounded-lg border border-sigap-error/40 bg-sigap-error-soft p-3.5 text-xs font-semibold text-sigap-error"
                    >
                        Peringatan Forensik: Trigger MySQL ini dieksekusi di luar akun aplikasi sigap_app@localhost!
                    </div>

                    <dl class="grid grid-cols-2 gap-3 rounded-lg border border-sigap-border bg-sigap-bg p-4 text-xs sm:grid-cols-4">
                        <div>
                            <dt class="text-sigap-text-muted">Sumber</dt>
                            <dd id="diff-meta-source" class="mt-0.5 font-mono font-semibold text-sigap-navy">-</dd>
                        </div>
                        <div>
                            <dt class="text-sigap-text-muted">Tabel &amp; ID</dt>
                            <dd id="diff-meta-target" class="mt-0.5 font-mono font-semibold text-sigap-navy tabular-nums">-</dd>
                        </div>
                        <div>
                            <dt class="text-sigap-text-muted">DB User</dt>
                            <dd id="diff-meta-db-user" class="mt-0.5 font-mono font-semibold text-sigap-navy">-</dd>
                        </div>
                        <div>
                            <dt class="text-sigap-text-muted">IP / Aktor</dt>
                            <dd id="diff-meta-actor" class="mt-0.5 font-mono font-semibold text-sigap-navy">-</dd>
                        </div>
                    </dl>

                    <!-- Key-by-Key Comparison Table -->
                    <div>
                        <h4 class="mb-2 font-display text-sm font-semibold text-sigap-navy">Perbandingan Field (old_values vs new_values)</h4>
                        <div class="overflow-x-auto rounded-lg border border-sigap-border">
                            <table class="min-w-full divide-y divide-sigap-border text-xs">
                                <thead class="bg-sigap-muted font-semibold uppercase tracking-wider text-sigap-text-muted">
                                    <tr>
                                        <th scope="col" class="px-3.5 py-2.5 text-start">Field</th>
                                        <th scope="col" class="px-3.5 py-2.5 text-start">old_values</th>
                                        <th scope="col" class="px-3.5 py-2.5 text-start">new_values</th>
                                        <th scope="col" class="px-3.5 py-2.5 text-end">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="diff-table-body" class="divide-y divide-sigap-border bg-sigap-surface font-mono">
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Raw Side-by-Side Pretty JSON -->
                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div>
                            <p class="mb-1.5 font-mono text-xs font-semibold text-sigap-text-muted">old_values (JSON)</p>
                            <pre id="diff-raw-old" class="max-h-64 overflow-auto rounded-lg border border-sigap-border bg-sigap-bg p-3.5 font-mono text-xs text-sigap-navy"></pre>
                        </div>
                        <div>
                            <p class="mb-1.5 font-mono text-xs font-semibold text-sigap-text-muted">new_values (JSON)</p>
                            <pre id="diff-raw-new" class="max-h-64 overflow-auto rounded-lg border border-sigap-border bg-sigap-bg p-3.5 font-mono text-xs text-sigap-navy"></pre>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="flex items-center justify-end gap-2 border-t border-sigap-border px-6 py-3.5">
                    <button
                        type="button"
                        data-hs-overlay="#sigap-audit-diff-modal"
                        class="inline-flex min-h-[40px] items-center rounded-lg border border-sigap-border bg-sigap-surface px-4 py-2 text-sm font-semibold text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const payloads = @js($diffPayloads);
            const titleEl = document.getElementById('sigap-audit-diff-modal-title');
            const subtitleEl = document.getElementById('diff-modal-subtitle');
            const suspiciousEl = document.getElementById('diff-modal-suspicious-alert');
            const sourceEl = document.getElementById('diff-meta-source');
            const targetEl = document.getElementById('diff-meta-target');
            const dbUserEl = document.getElementById('diff-meta-db-user');
            const actorEl = document.getElementById('diff-meta-actor');
            const tableBody = document.getElementById('diff-table-body');
            const rawOldEl = document.getElementById('diff-raw-old');
            const rawNewEl = document.getElementById('diff-raw-new');

            const statusLabels = {
                added: { text: 'Ditambahkan', badge: 'bg-sigap-success-soft text-sigap-on-success-soft', row: 'bg-sigap-success-soft/35' },
                removed: { text: 'Dihapus', badge: 'bg-sigap-error-soft text-sigap-on-error-soft', row: 'bg-sigap-error-soft/35' },
                modified: { text: 'Berubah', badge: 'bg-sigap-warning-soft text-sigap-on-warning-soft', row: 'bg-sigap-warning-soft/35' },
                unchanged: { text: 'Tetap', badge: 'bg-sigap-muted text-sigap-text-muted', row: '' },
            };

            const renderDiffModal = (auditId) => {
                const payload = payloads[auditId];
                if (!payload || !tableBody) {
                    return;
                }

                titleEl.textContent = 'JSON Diff Viewer — ' + payload.action;
                subtitleEl.textContent = 'Audit #' + payload.id + ' • ' + payload.created_at;
                sourceEl.textContent = payload.source;
                targetEl.textContent = payload.table_name + (payload.record_id !== '-' ? ' #' + payload.record_id : '');
                dbUserEl.textContent = payload.db_user;
                actorEl.textContent = payload.ip_address !== '-' ? payload.ip_address + ' • ' + payload.actor : payload.actor;
                suspiciousEl.classList.toggle('hidden', !payload.is_suspicious_trigger);

                rawOldEl.textContent = payload.old_json;
                rawNewEl.textContent = payload.new_json;

                tableBody.textContent = '';

                if (!Array.isArray(payload.rows) || payload.rows.length === 0) {
                    const emptyRow = document.createElement('tr');
                    const emptyCell = document.createElement('td');
                    emptyCell.colSpan = 4;
                    emptyCell.className = 'px-4 py-6 text-center font-sans text-sigap-text-muted';
                    emptyCell.textContent = 'Tidak ada snapshot kolom yang tercatat pada entri ini.';
                    emptyRow.appendChild(emptyCell);
                    tableBody.appendChild(emptyRow);

                    return;
                }

                payload.rows.forEach((item) => {
                    const meta = statusLabels[item.status] || statusLabels.unchanged;
                    const tr = document.createElement('tr');
                    if (meta.row) {
                        tr.className = meta.row;
                    }

                    const tdKey = document.createElement('td');
                    tdKey.className = 'whitespace-nowrap px-3.5 py-2.5 font-semibold text-sigap-navy';
                    tdKey.textContent = item.key;

                    const tdOld = document.createElement('td');
                    tdOld.className = 'max-w-xs break-words px-3.5 py-2.5 text-sigap-text-muted';
                    tdOld.textContent = item.old;

                    const tdNew = document.createElement('td');
                    tdNew.className = 'max-w-xs break-words px-3.5 py-2.5 text-sigap-navy';
                    tdNew.textContent = item.new;

                    const tdStatus = document.createElement('td');
                    tdStatus.className = 'whitespace-nowrap px-3.5 py-2.5 text-end';
                    const badge = document.createElement('span');
                    badge.className = 'inline-flex items-center rounded-full px-2 py-0.5 font-sans text-[11px] font-semibold ' + meta.badge;
                    badge.textContent = meta.text;
                    tdStatus.appendChild(badge);

                    tr.append(tdKey, tdOld, tdNew, tdStatus);
                    tableBody.appendChild(tr);
                });
            };

            document.querySelectorAll('[data-audit-diff-trigger]').forEach((button) => {
                button.addEventListener('click', () => {
                    renderDiffModal(button.getAttribute('data-audit-diff-trigger'));
                });
            });
        });
    </script>
@endsection
