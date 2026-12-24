@extends('layouts.tenant')

@section('title', 'Pengembalian')
@section('page_title', 'Pencatatan Pengembalian Fasilitas')

@section('content')
@php $org = $currentOrganisasi; @endphp

<div class="fk-panel mb-4">
    <div class="fk-panel-header">
        <h2 class="fk-panel-title">Sedang Dipinjam (Menunggu Pengembalian)</h2>
        <span class="fk-mono small text-muted">{{ $aktifList->count() }} peminjaman</span>
    </div>
    <div class="table-responsive">
        <table class="table fk-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Peminjam</th>
                    <th>Objek</th>
                    <th>Jadwal Selesai</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($aktifList as $p)
                    <tr>
                        <td class="fk-mono fw-semibold">{{ $p->kode_peminjaman }}</td>
                        <td>{{ $p->peminjam?->nama }}</td>
                        <td>{{ $p->ringkasanObjek() }}</td>
                        <td class="fk-mono small">
                            {{ $p->waktu_selesai->format('d/m/Y H:i') }}
                            @if($p->sudahDilaporkanKembali())
                                <div class="mt-1">
                                    <span class="fk-badge fk-badge-selesai">Dilaporkan Kembali · {{ $p->dilaporkan_kembali_pada->format('H:i') }}</span>
                                </div>
                                @if($p->catatan_peminjam_kembali)
                                    <div class="text-muted mt-1" style="font-family: inherit; font-size: 0.75rem;">
                                        "{{ $p->catatan_peminjam_kembali }}"
                                    </div>
                                @endif
                            @elseif($p->isTerlambat())
                                <span class="fk-badge fk-badge-ditolak ms-1">Terlambat</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-primary btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalKembali"
                                    data-url="{{ route('tenant.pengembalian.store', [$org, $p]) }}"
                                    data-kode="{{ $p->kode_peminjaman }}">
                                Catat Pengembalian
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="fk-empty py-4">Tidak ada peminjaman aktif yang menunggu pengembalian.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="fk-panel">
    <div class="fk-panel-header">
        <h2 class="fk-panel-title">Riwayat Pengembalian Selesai</h2>
    </div>
    <div class="table-responsive">
        <table class="table fk-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Peminjam</th>
                    <th>Objek</th>
                    <th>Waktu Kembali</th>
                    <th>Kondisi</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($riwayatList as $r)
                    <tr>
                        <td class="fk-mono fw-semibold">{{ $r->kode_peminjaman }}</td>
                        <td>{{ $r->peminjam?->nama }}</td>
                        <td>{{ $r->ringkasanObjek() }}</td>
                        <td class="fk-mono small text-muted">{{ $r->pengembalian?->waktu_kembali?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td>
                            @if($r->pengembalian)
                                <span class="fk-badge fk-badge-{{ $r->pengembalian->kondisi_kembali->value }}">
                                    {{ $r->pengembalian->kondisi_kembali->label() }}
                                </span>
                            @endif
                        </td>
                        <td class="small text-muted">{{ $r->pengembalian?->catatan ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="fk-empty py-4">Belum ada riwayat pengembalian.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($riwayatList->hasPages())
        <div class="px-3 py-2 border-top">{{ $riwayatList->links() }}</div>
    @endif
</div>

{{-- Modal Catat Pengembalian --}}
<div class="modal fade" id="modalKembali" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formKembali" class="modal-content">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title h6 fw-semibold">Catat Pengembalian <span id="kembaliKode" class="fk-mono"></span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="waktu_kembali">Waktu Kembali (WITA)</label>
                    <input type="datetime-local" id="waktu_kembali" name="waktu_kembali" class="form-control fk-mono" value="{{ now()->format('Y-m-d\TH:i') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="kondisi_kembali">Kondisi Fasilitas</label>
                    <select id="kondisi_kembali" name="kondisi_kembali" class="form-select" required>
                        @foreach($kondisiOptions as $k)
                            <option value="{{ $k->value }}">{{ $k->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="catatan_kembali">Catatan (Opsional)</label>
                    <textarea id="catatan_kembali" name="catatan" rows="2" class="form-control" placeholder="Contoh: semua alat lengkap dan bersih"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan &amp; Tandai Selesai</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('modalKembali').addEventListener('show.bs.modal', function (e) {
    const btn = e.relatedTarget;
    document.getElementById('formKembali').action = btn.getAttribute('data-url');
    document.getElementById('kembaliKode').textContent = btn.getAttribute('data-kode');
});
</script>
@endpush
