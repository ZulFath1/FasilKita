@extends('layouts.super-admin')

@section('title', 'Tagihan Simulasi')
@section('page_title', 'Riwayat Tagihan Simulasi')

@section('content')
<div class="fk-panel">
    <div class="fk-panel-header flex-wrap">
        <div class="d-flex align-items-center gap-2">
            <h2 class="fk-panel-title">Daftar Tagihan</h2>
            <form method="GET" class="d-flex gap-2">
                <select name="status" class="form-select form-select-sm" style="width: 160px;" onchange="this.form.submit()">
                    <option value="semua" @selected($statusFilter === '' || $statusFilter === 'semua')>Semua Status</option>
                    <option value="menunggu" @selected($statusFilter === 'menunggu')>Menunggu</option>
                    <option value="aktif" @selected($statusFilter === 'aktif')>Aktif</option>
                    <option value="berakhir" @selected($statusFilter === 'berakhir')>Berakhir</option>
                    <option value="dibatalkan" @selected($statusFilter === 'dibatalkan')>Dibatalkan</option>
                </select>
            </form>
        </div>

        <form method="POST" action="{{ route('super-admin.tagihan.cek-masa-aktif') }}">
            @csrf
            <button type="submit" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-clockwise me-1"></i>Jalankan Cek Masa Aktif
            </button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table fk-table">
            <thead>
                <tr>
                    <th>Nomor</th>
                    <th>Organisasi</th>
                    <th>Paket</th>
                    <th>Jumlah</th>
                    <th>Masa Aktif</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tagihanList as $t)
                    <tr>
                        <td class="fk-mono fw-semibold">{{ $t->nomor_tagihan }}</td>
                        <td>{{ $t->organisasi->nama }}</td>
                        <td>{{ $t->paket->nama }}</td>
                        <td class="fk-mono">{{ $t->formatJumlah() }}</td>
                        <td class="fk-mono small text-muted">
                            @if($t->mulai_pada && $t->berakhir_pada)
                                {{ $t->mulai_pada->format('d/m/Y') }} – {{ $t->berakhir_pada->format('d/m/Y') }}
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            <span class="fk-badge fk-badge-{{ $t->status->value }}">{{ $t->status->label() }}</span>
                            @if($t->metode_pembayaran)
                                <div class="small text-muted mt-1">{{ $t->metode_pembayaran === 'manual' ? 'Konfirmasi manual' : 'Midtrans · ' . str_replace('_', ' ', $t->metode_pembayaran) }}</div>
                            @elseif($t->status_pembayaran)
                                <div class="small text-muted mt-1">Midtrans · {{ $t->status_pembayaran }}</div>
                            @endif
                        </td>
                        <td class="text-end">
                            @if($t->status->value === 'menunggu')
                                <form method="POST" action="{{ route('super-admin.tagihan.konfirmasi', $t) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-primary btn-sm">Konfirmasi</button>
                                </form>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="fk-empty">Belum ada data tagihan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($tagihanList->hasPages())
        <div class="px-3 py-2 border-top">{{ $tagihanList->links() }}</div>
    @endif
</div>
@endsection
