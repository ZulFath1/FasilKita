@extends('layouts.tenant')

@section('title', 'Riwayat Peminjaman')
@section('page_title', 'Riwayat Pengajuan Saya')

@section('content')
@php $org = $currentOrganisasi; @endphp

<div class="fk-panel">
    <div class="fk-panel-header flex-wrap">
        <form method="GET" class="d-flex flex-wrap gap-2">
            <input type="text" name="q" class="form-control form-control-sm" style="width: 210px;" placeholder="Cari kode / keperluan..." value="{{ $cari }}">
            <select name="status" class="form-select form-select-sm" style="width: 150px;" onchange="this.form.submit()">
                <option value="semua" @selected($statusFilter === '' || $statusFilter === 'semua')>Semua Status</option>
                @foreach(['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan', 'selesai' => 'Selesai'] as $val => $lbl)
                    <option value="{{ $val }}" @selected($statusFilter === $val)>{{ $lbl }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-outline-secondary btn-sm">Saring</button>
        </form>
        <a href="{{ route('tenant.peminjaman.create', $org) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>Ajukan Baru
        </a>
    </div>

    <div class="table-responsive">
        <table class="table fk-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Objek</th>
                    <th>Waktu</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($peminjamanList as $p)
                    <tr>
                        <td class="fk-mono fw-semibold">{{ $p->kode_peminjaman }}</td>
                        <td>
                            <div class="fw-medium">{{ $p->ringkasanObjek() }}</div>
                            <div class="text-muted small">{{ Str::limit($p->keperluan, 55) }}</div>
                        </td>
                        <td class="fk-mono small text-muted">
                            {{ $p->waktu_mulai->format('d/m/Y H:i') }}<br>
                            s.d. {{ $p->waktu_selesai->format('d/m/Y H:i') }}
                        </td>
                        <td>
                            <span class="{{ $p->status->badgeClass() }}">{{ $p->status->label() }}</span>
                            @if($p->sudahDilaporkanKembali())
                                <div class="mt-1"><span class="fk-badge fk-badge-selesai">Menunggu Cek Petugas</span></div>
                            @elseif($p->isTerlambat())
                                <div class="mt-1"><span class="fk-badge fk-badge-ditolak">Terlambat</span></div>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('tenant.peminjaman.show', [$org, $p]) }}" class="btn btn-outline-secondary btn-sm">Detail</a>
                            @if($p->bisaDiubahPeminjam())
                                <a href="{{ route('tenant.peminjaman.edit', [$org, $p]) }}" class="btn btn-outline-secondary btn-sm">Ubah</a>
                            @endif
                            @if($p->bisaDibatalkanPeminjam())
                                <form method="POST" action="{{ route('tenant.peminjaman.cancel', [$org, $p]) }}" class="d-inline" onsubmit="return confirm('Batalkan pengajuan {{ $p->kode_peminjaman }}?')">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Batal</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="fk-empty">Belum ada data pengajuan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($peminjamanList->hasPages())
        <div class="px-3 py-2 border-top">{{ $peminjamanList->links() }}</div>
    @endif
</div>
@endsection
