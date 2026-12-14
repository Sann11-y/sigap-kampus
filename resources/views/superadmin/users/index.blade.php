@extends('layouts.app')

@section('title', 'Manajemen Pengguna')
@section('page_title', 'Manajemen Pengguna')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="font-display text-2xl font-bold text-sigap-navy">Manajemen Akun Pengguna</h1>
                <p class="mt-1 text-sm text-sigap-text-muted">
                    Buat akun lintas peran, ubah peran, reset kata sandi (Bcrypt), atau nonaktifkan akun melalui <span class="font-medium text-sigap-navy">Soft Deactivation</span>.
                </p>
            </div>
            <a
                href="{{ route('superadmin.users.create') }}"
                class="inline-flex min-h-[44px] w-fit items-center gap-2 rounded-lg bg-sigap-primary px-4 py-2 text-sm font-semibold text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
            >
                + Tambah Akun Pengguna
            </a>
        </div>

        <!-- User Metrics -->
        <section class="grid grid-cols-2 gap-4 lg:grid-cols-6" aria-label="Ringkasan Akun">
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
                <p class="text-xs font-medium text-sigap-text-muted">Total Akun</p>
                <p class="mt-1.5 font-display text-2xl font-bold text-sigap-navy tabular-nums">{{ $metrics['total'] }}</p>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
                <p class="text-xs font-medium text-sigap-text-muted">Pelapor</p>
                <p class="mt-1.5 font-display text-2xl font-bold text-sigap-navy tabular-nums">{{ $metrics['pelapor'] }}</p>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
                <p class="text-xs font-medium text-sigap-text-muted">Petugas</p>
                <p class="mt-1.5 font-display text-2xl font-bold text-sigap-primary tabular-nums">{{ $metrics['petugas'] }}</p>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
                <p class="text-xs font-medium text-sigap-text-muted">Admin</p>
                <p class="mt-1.5 font-display text-2xl font-bold text-sigap-secondary tabular-nums">{{ $metrics['admin'] }}</p>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
                <p class="text-xs font-medium text-sigap-text-muted">Superadmin</p>
                <p class="mt-1.5 font-display text-2xl font-bold text-sigap-navy tabular-nums">{{ $metrics['superadmin'] }}</p>
            </div>
            <div class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
                <p class="text-xs font-medium text-sigap-text-muted">Nonaktif</p>
                <p class="mt-1.5 font-display text-2xl font-bold text-sigap-error tabular-nums">{{ $metrics['inactive'] }}</p>
            </div>
        </section>

        <!-- Filter Form -->
        <form method="GET" action="{{ route('superadmin.users.index') }}" class="rounded-xl border border-sigap-border bg-sigap-surface p-4">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-5">
                    <label for="user-q" class="block text-xs font-semibold text-sigap-text-muted">Cari Nama / Email / NIM-NIDN-NIP</label>
                    <input
                        id="user-q"
                        type="text"
                        name="q"
                        value="{{ $filters['q'] }}"
                        placeholder="Ketik nama, email, atau nomor identitas..."
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2 text-base text-sigap-navy placeholder:text-sigap-text-muted focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                    >
                </div>
                <div class="md:col-span-2">
                    <label for="user-role" class="block text-xs font-semibold text-sigap-text-muted">Peran</label>
                    <select
                        id="user-role"
                        name="role"
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2 text-base text-sigap-navy focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                    >
                        <option value="">Semua Peran</option>
                        <option value="pelapor" @selected($filters['role'] === 'pelapor')>Pelapor</option>
                        <option value="petugas" @selected($filters['role'] === 'petugas')>Petugas</option>
                        <option value="admin" @selected($filters['role'] === 'admin')>Admin Sarpras</option>
                        <option value="superadmin" @selected($filters['role'] === 'superadmin')>Superadmin</option>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label for="user-status" class="block text-xs font-semibold text-sigap-text-muted">Status Akun</label>
                    <select
                        id="user-status"
                        name="status"
                        class="mt-1 block min-h-[44px] w-full rounded-lg border border-sigap-border bg-sigap-surface px-3 py-2 text-base text-sigap-navy focus:border-sigap-primary focus:ring-2 focus:ring-sigap-primary/20"
                    >
                        <option value="">Semua Status</option>
                        <option value="active" @selected($filters['status'] === 'active')>Aktif</option>
                        <option value="inactive" @selected($filters['status'] === 'inactive')>Nonaktif</option>
                    </select>
                </div>
                <div class="flex items-end gap-2 md:col-span-3">
                    <button
                        type="submit"
                        class="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-lg bg-sigap-primary px-4 py-2 text-sm font-semibold text-white transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-primary-hover"
                    >
                        Filter
                    </button>
                    <a
                        href="{{ route('superadmin.users.index') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-sigap-border bg-sigap-surface px-3.5 py-2 text-sm font-medium text-sigap-text-muted transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted hover:text-sigap-navy"
                    >
                        Reset
                    </a>
                </div>
            </div>
        </form>

        @if ($users->isEmpty())
            <div class="rounded-xl border border-sigap-border bg-sigap-surface px-6 py-12 text-center">
                <p class="font-display text-base font-semibold text-sigap-navy">Tidak ada pengguna ditemukan</p>
                <p class="mt-1 text-sm text-sigap-text-muted">Ubah kata kunci pencarian atau tambahkan akun baru.</p>
            </div>
        @else
            <section class="overflow-hidden rounded-xl border border-sigap-border bg-sigap-surface">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-sigap-border text-sm">
                        <thead class="bg-sigap-muted text-xs font-semibold uppercase tracking-wider text-sigap-text-muted">
                            <tr>
                                <th scope="col" class="px-5 py-3.5 text-start">Pengguna</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Nomor Identitas</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Peran</th>
                                <th scope="col" class="px-5 py-3.5 text-start">Status</th>
                                <th scope="col" class="px-5 py-3.5 text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sigap-border bg-sigap-surface">
                            @foreach ($users as $managedUser)
                                @php
                                    $isSelf = $managedUser->id === $currentUser->id;
                                @endphp
                                <tr class="transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-bg/60">
                                    <td class="px-5 py-4">
                                        <p class="font-semibold text-sigap-navy">
                                            {{ $managedUser->name }}
                                            @if ($isSelf)
                                                <span class="ms-1.5 inline-flex items-center rounded-full bg-sigap-info-soft px-2 py-0.5 text-[10px] font-semibold text-sigap-on-info-soft">Akun Anda</span>
                                            @endif
                                        </p>
                                        <p class="text-xs text-sigap-text-muted">{{ $managedUser->email }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 font-mono text-xs text-sigap-navy tabular-nums">
                                        {{ $managedUser->identity_number }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="inline-flex items-center rounded-full bg-sigap-muted px-2.5 py-0.5 text-xs font-semibold text-sigap-navy">
                                            {{ $managedUser->roleLabel() }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $managedUser->is_active ? 'bg-sigap-success-soft text-sigap-on-success-soft' : 'bg-sigap-error-soft text-sigap-on-error-soft' }}">
                                            {{ $managedUser->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-end">
                                        <div class="inline-flex items-center gap-2">
                                            <a
                                                href="{{ route('superadmin.users.edit', $managedUser) }}"
                                                class="inline-flex min-h-[38px] items-center rounded-lg border border-sigap-border bg-sigap-surface px-3 py-1.5 text-xs font-semibold text-sigap-navy transition-colors duration-150 motion-reduce:transition-none hover:bg-sigap-muted"
                                            >
                                                Kelola / Reset Sandi
                                            </a>
                                            @if ($isSelf)
                                                <span class="inline-flex min-h-[38px] cursor-not-allowed items-center rounded-lg border border-sigap-border bg-sigap-muted/60 px-3 py-1.5 text-xs font-medium text-sigap-text-muted" title="Superadmin tidak dapat menonaktifkan akunnya sendiri">
                                                    Dilindungi
                                                </span>
                                            @else
                                                <form method="POST" action="{{ route('superadmin.users.toggle', $managedUser) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button
                                                        type="submit"
                                                        class="inline-flex min-h-[38px] items-center rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors duration-150 motion-reduce:transition-none {{ $managedUser->is_active ? 'border border-sigap-warning/30 bg-sigap-warning-soft text-sigap-on-warning-soft hover:bg-amber-200/70' : 'bg-sigap-secondary text-white hover:bg-teal-800' }}"
                                                    >
                                                        {{ $managedUser->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($users->hasPages())
                <div class="pt-2">
                    {{ $users->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
