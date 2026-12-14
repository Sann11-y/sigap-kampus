@if ($anomalies['has_any_anomaly'])
    <section aria-label="Peringatan Deteksi Anomali Keamanan" class="space-y-3">
        {{-- Banner 1: >= 5 LOGIN_FAILED dari 1 IP dalam 24 jam --}}
        @if ($anomalies['has_brute_force_anomaly'])
            <div
                role="alert"
                data-anomaly-banner="brute-force"
                class="rounded-xl border border-sigap-error/35 bg-sigap-error-soft p-4 text-sm text-sigap-on-error-soft"
            >
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="font-display text-sm font-bold text-sigap-error">
                            Anomali Brute-Force Login Terdeteksi (&ge; {{ \App\Services\AuditLogService::BRUTE_FORCE_THRESHOLD }} LOGIN_FAILED / IP dalam 24 Jam)
                        </p>
                        <ul class="mt-2 list-disc space-y-1 ps-5">
                            @foreach ($anomalies['brute_force_ips'] as $ipRow)
                                <li>
                                    IP <span class="font-mono font-semibold tabular-nums">{{ $ipRow->ip_address }}</span>
                                    mencatat <span class="font-mono font-semibold tabular-nums">{{ $ipRow->attempts }}</span> kegagalan login dalam 24 jam terakhir.
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <a
                        href="{{ route('superadmin.audit-logs.index', ['source' => 'LARAVEL_APP', 'action' => 'LOGIN_FAILED']) }}"
                        class="inline-flex min-h-[36px] shrink-0 items-center rounded-lg border border-sigap-error/30 bg-white px-3 py-1.5 text-xs font-semibold text-sigap-error transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-error-soft"
                    >
                        Filter LOGIN_FAILED
                    </a>
                </div>
            </div>
        @endif

        {{-- Banner 2: Lonjakan 403 Forbidden (ACCESS_DENIED) dalam 24 jam --}}
        @if ($anomalies['has_access_denied_spike'])
            <div
                role="alert"
                data-anomaly-banner="access-denied-spike"
                class="rounded-xl border border-sigap-warning/40 bg-sigap-warning-soft p-4 text-sm text-sigap-on-warning-soft"
            >
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="font-display text-sm font-bold text-sigap-on-warning-soft">
                            Anomali Lonjakan Akses Ditolak 403 Forbidden (ACCESS_DENIED dalam 24 Jam)
                        </p>
                        <p class="mt-1">
                            Tercatat <span class="font-mono font-semibold tabular-nums">{{ $anomalies['access_denied_24h'] }}</span> percobaan akses tidak sah (<span class="font-mono text-xs">403 ACCESS_DENIED</span>) dalam 24 jam terakhir
                            (ambang batas &ge; <span class="font-mono tabular-nums">{{ \App\Services\AuditLogService::ACCESS_DENIED_SPIKE_THRESHOLD }}</span>).
                        </p>
                        @if ($anomalies['access_denied_top_ips']->isNotEmpty())
                            <p class="mt-1 text-xs">
                                Sumber IP terbanyak:
                                @foreach ($anomalies['access_denied_top_ips'] as $ipRow)
                                    <span class="inline-flex items-center rounded bg-white/80 px-1.5 py-0.5 font-mono font-semibold tabular-nums">
                                        {{ $ipRow->ip_address }} ({{ $ipRow->attempts }}x)
                                    </span>{{ ! $loop->last ? ' ' : '' }}
                                @endforeach
                            </p>
                        @endif
                    </div>
                    <a
                        href="{{ route('superadmin.audit-logs.index', ['source' => 'LARAVEL_APP', 'action' => 'ACCESS_DENIED']) }}"
                        class="inline-flex min-h-[36px] shrink-0 items-center rounded-lg border border-sigap-warning/40 bg-white px-3 py-1.5 text-xs font-semibold text-sigap-on-warning-soft transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-warning-soft"
                    >
                        Filter ACCESS_DENIED
                    </a>
                </div>
            </div>
        @endif

        {{-- Banner 3: MYSQL_TRIGGER dengan db_user != 'sigap_app@localhost' --}}
        @if ($anomalies['has_suspicious_trigger_anomaly'])
            <div
                role="alert"
                data-anomaly-banner="suspicious-db-user"
                class="rounded-xl border border-sigap-error/45 bg-sigap-error-soft p-4 text-sm text-sigap-on-error-soft"
            >
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="font-display text-sm font-bold text-sigap-error">
                            Anomali Bypass Basis Data: MYSQL_TRIGGER dari db_user Non-sigap_app@localhost
                        </p>
                        <p class="mt-1">
                            Terdeteksi <span class="font-mono font-semibold tabular-nums">{{ $anomalies['suspicious_triggers'] }}</span> entri <span class="font-mono text-xs">MYSQL_TRIGGER</span> dengan akun basis data di luar <span class="font-mono text-xs font-semibold">sigap_app@localhost</span>:
                            @foreach ($anomalies['suspicious_db_users'] as $dbUser)
                                <span class="inline-flex items-center rounded bg-white px-1.5 py-0.5 font-mono text-xs font-bold text-sigap-error">
                                    {{ $dbUser }}
                                </span>{{ ! $loop->last ? ' ' : '' }}
                            @endforeach
                        </p>
                    </div>
                    <a
                        href="{{ route('superadmin.audit-logs.index', ['source' => 'MYSQL_TRIGGER']) }}"
                        class="inline-flex min-h-[36px] shrink-0 items-center rounded-lg border border-sigap-error/30 bg-white px-3 py-1.5 text-xs font-semibold text-sigap-error transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-error-soft"
                    >
                        Tinjau Trigger MySQL
                    </a>
                </div>
            </div>
        @endif
    </section>
@endif
