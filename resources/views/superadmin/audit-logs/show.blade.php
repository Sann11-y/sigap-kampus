@extends('layouts.app')

@section('title', 'Detail Audit Log #'.$auditLog->id)
@section('page_title', 'Detail Security Audit Log (Read-Only)')

@section('content')
    @php
        $statusStyles = [
            'added' => ['label' => 'Ditambahkan', 'badge' => 'bg-sigap-success-soft text-sigap-on-success-soft', 'row' => 'bg-sigap-success-soft/35'],
            'removed' => ['label' => 'Dihapus', 'badge' => 'bg-sigap-error-soft text-sigap-on-error-soft', 'row' => 'bg-sigap-error-soft/35'],
            'modified' => ['label' => 'Berubah', 'badge' => 'bg-sigap-warning-soft text-sigap-on-warning-soft', 'row' => 'bg-sigap-warning-soft/35'],
            'unchanged' => ['label' => 'Tetap', 'badge' => 'bg-sigap-muted text-sigap-text-muted', 'row' => ''],
        ];
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('superadmin.audit-logs.index') }}" class="text-xs font-semibold text-sigap-primary hover:underline">
                    &larr; Kembali ke Dasbor Audit Log
                </a>
                <h1 class="mt-2 font-display text-2xl font-bold text-sigap-navy">
                    Audit Log #{{ $auditLog->id }} &mdash; <span class="font-mono text-xl">{{ $auditLog->action }}</span>
                </h1>
                <p class="mt-1 font-mono text-xs text-sigap-text-muted tabular-nums">
                    Tercatat pada {{ $diffPayload['created_at'] }} &bull; Read-Only &amp; Append-Only
                </p>
            </div>
        </div>

        @if ($diffPayload['is_suspicious_trigger'])
            <div role="alert" class="rounded-xl border border-sigap-error/45 bg-sigap-error-soft p-4 text-sm text-sigap-on-error-soft">
                <p class="font-display font-bold text-sigap-error">Peringatan Forensik: Trigger MySQL di Luar sigap_app@localhost</p>
                <p class="mt-1">
                    Entri <span class="font-mono text-xs">MYSQL_TRIGGER</span> ini dijalankan oleh akun basis data
                    <span class="font-mono font-bold text-sigap-error">{{ $diffPayload['db_user'] }}</span>, bukan <span class="font-mono">sigap_app@localhost</span>.
                </p>
            </div>
        @endif

        <!-- Metadata Card -->
        <section class="rounded-xl border border-sigap-border bg-sigap-surface p-6">
            <h2 class="font-display text-base font-semibold text-sigap-navy">Metadata Peristiwa</h2>
            <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-xs text-sigap-text-muted">Sumber</dt>
                    <dd class="mt-1 font-mono font-semibold text-sigap-navy">{{ $diffPayload['source'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-sigap-text-muted">Tabel &amp; Record ID</dt>
                    <dd class="mt-1 font-mono font-semibold text-sigap-navy tabular-nums">
                        {{ $diffPayload['table_name'] }}{{ $diffPayload['record_id'] !== '-' ? ' #'.$diffPayload['record_id'] : '' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-sigap-text-muted">Database User (USER())</dt>
                    <dd class="mt-1 font-mono font-semibold {{ $diffPayload['is_suspicious_trigger'] ? 'text-sigap-error' : 'text-sigap-navy' }}">
                        {{ $diffPayload['db_user'] }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-sigap-text-muted">IP Address</dt>
                    <dd class="mt-1 font-mono font-semibold text-sigap-navy tabular-nums">{{ $diffPayload['ip_address'] }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs text-sigap-text-muted">Aktor Aplikasi</dt>
                    <dd class="mt-1 font-medium text-sigap-navy">{{ $diffPayload['actor'] }}</dd>
                </div>
            </dl>
        </section>

        <!-- Key-by-Key Diff Table -->
        <section class="overflow-hidden rounded-xl border border-sigap-border bg-sigap-surface">
            <div class="border-b border-sigap-border px-6 py-4">
                <h2 class="font-display text-base font-semibold text-sigap-navy">JSON Diff Viewer (old_values vs new_values)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-sigap-border text-xs">
                    <thead class="bg-sigap-muted font-semibold uppercase tracking-wider text-sigap-text-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3 text-start">Field</th>
                            <th scope="col" class="px-5 py-3 text-start">old_values</th>
                            <th scope="col" class="px-5 py-3 text-start">new_values</th>
                            <th scope="col" class="px-5 py-3 text-end">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sigap-border bg-sigap-surface font-mono">
                        @forelse ($diffPayload['rows'] as $row)
                            @php
                                $style = $statusStyles[$row['status']] ?? $statusStyles['unchanged'];
                            @endphp
                            <tr class="{{ $style['row'] }}">
                                <td class="whitespace-nowrap px-5 py-3 font-semibold text-sigap-navy">{{ $row['key'] }}</td>
                                <td class="max-w-sm break-words px-5 py-3 text-sigap-text-muted">{{ $row['old'] }}</td>
                                <td class="max-w-sm break-words px-5 py-3 text-sigap-navy">{{ $row['new'] }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-end">
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 font-sans text-[11px] font-semibold {{ $style['badge'] }}">
                                        {{ $style['label'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center font-sans text-sm text-sigap-text-muted">
                                    Tidak ada snapshot kolom yang tercatat pada entri audit ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Side-by-Side Pretty JSON -->
        <section class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <h3 class="font-mono text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">old_values (JSON)</h3>
                <pre class="mt-3 max-h-80 overflow-auto rounded-lg border border-sigap-border bg-sigap-bg p-4 font-mono text-xs text-sigap-navy">{{ $diffPayload['old_json'] }}</pre>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-5">
                <h3 class="font-mono text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">new_values (JSON)</h3>
                <pre class="mt-3 max-h-80 overflow-auto rounded-lg border border-sigap-border bg-sigap-bg p-4 font-mono text-xs text-sigap-navy">{{ $diffPayload['new_json'] }}</pre>
            </div>
        </section>
    </div>
@endsection
