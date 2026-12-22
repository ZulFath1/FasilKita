@extends('layouts.tenant')

@section('title', 'Kelola Anggota')
@section('page_title', 'Kelola Anggota & Peran')

@section('content')
@php
    $org = $currentOrganisasi;
    $q = $currentKuota['pengguna'];
    $pct = $q['maks'] ? min(100, (int) round(($q['terpakai'] / $q['maks']) * 100)) : 0;
@endphp

<div class="fk-quota-bar mb-3">
    <div class="d-flex align-items-center gap-3 flex-wrap">
        <div class="small">
            <strong>Paket {{ $currentKuota['paket']->nama }}:</strong>
            <span class="fk-mono">{{ $q['terpakai'] }}</span>
            dari
            <span class="fk-mono">{{ $q['maks'] ?? 'tanpa batas' }}</span>
            pengguna aktif
        </div>
        @if($q['maks'])
            <div class="fk-quota-track">
                <div class="fk-quota-fill {{ $q['penuh'] ? 'is-full' : '' }}" style="width: {{ $pct }}%;"></div>
            </div>
        @endif
    </div>
    <div class="small text-muted">
        Kode gabung: <span class="fk-mono fw-semibold text-white">{{ $org->kode_gabung }}</span>
    </div>
</div>

<div class="fk-panel">
    <div class="fk-panel-header flex-wrap">
        <form method="GET" class="d-flex flex-wrap gap-2">
            <input type="text" name="q" class="form-control form-control-sm" style="width: 220px;" placeholder="Cari nama, email, {{ $org->label_identitas }}..." value="{{ $cari }}">
            <select name="role" class="form-select form-select-sm" style="width: 150px;" onchange="this.form.submit()">
                <option value="">Semua Peran</option>
                <option value="admin" @selected($roleFilter === 'admin')>Admin Organisasi</option>
                <option value="petugas" @selected($roleFilter === 'petugas')>Petugas</option>
                <option value="peminjam" @selected($roleFilter === 'peminjam')>Peminjam</option>
            </select>
            <button type="submit" class="btn btn-outline-secondary btn-sm">Cari</button>
        </form>

        <a href="{{ route('tenant.anggota.create', $org) }}" class="btn btn-primary btn-sm {{ $q['penuh'] ? 'disabled' : '' }}">
            <i class="bi bi-plus-lg me-1"></i>Tambah Anggota
        </a>
    </div>

    <div class="table-responsive">
        <table class="table fk-table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>{{ $org->label_identitas }}</th>
                    <th>Email</th>
                    <th>Peran</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($anggotaList as $u)
                    <tr>
                        <td class="fw-medium">{{ $u->nama }}</td>
                        <td class="fk-mono text-muted">{{ $u->nomor_identitas ?: '—' }}</td>
                        <td class="text-muted">{{ $u->email }}</td>
                        <td><span class="small fw-semibold">{{ $u->role->label() }}</span></td>
                        <td>
                            <span class="fk-badge {{ $u->is_active ? 'fk-badge-aktif' : 'fk-badge-dibatalkan' }}">
                                {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('tenant.anggota.edit', [$org, $u]) }}" class="btn btn-outline-secondary btn-sm">Ubah</a>
                            @if((int) $u->id !== (int) auth()->id())
                                <form method="POST" action="{{ route('tenant.anggota.toggle-active', [$org, $u]) }}" class="d-inline" onsubmit="return confirm('Ubah status aktif akun {{ $u->nama }}?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn {{ $u->is_active ? 'btn-outline-danger' : 'btn-primary' }} btn-sm">
                                        {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="fk-empty">Belum ada anggota.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($anggotaList->hasPages())
        <div class="px-3 py-2 border-top">{{ $anggotaList->links() }}</div>
    @endif
</div>
@endsection
