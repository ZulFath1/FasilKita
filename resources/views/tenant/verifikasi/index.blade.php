@extends('layouts.tenant')

@section('title', 'Verifikasi Pengajuan')
@section('page_title', 'Verifikasi Pengajuan Peminjaman')

@section('content')
@php $org = $currentOrganisasi; @endphp

<div class="fk-panel">
    <div class="fk-panel-header flex-wrap">
        <form method="GET" class="d-flex flex-wrap gap-2">
            <input type="text" name="q" class="form-control form-control-sm" style="width: 210px;" placeholder="Cari kode atau peminjam..." value="{{ $cari }}">
            <select name="status" class="form-select form-select-sm" style="width: 155px;" onchange="this.form.submit()">
                @foreach(['menunggu' => 'Status: Menunggu', 'semua' => 'Semua Status', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $val => $lbl)
                    <option value="{{ $val }}" @selected($statusFilter === $val)>{{ $lbl }}</option>
                @endforeach
            </select>
            <input type="date" name="tanggal" class="form-control form-control-sm fk-mono" style="width: 155px;" value="{{ $tanggalFilter }}">
            <button type="submit" class="btn btn-outline-secondary btn-sm">Saring</button>
            <a href="{{ route('tenant.verifikasi.index', $org) }}" class="btn btn-link btn-sm text-muted text-decoration-none">Reset</a>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table fk-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Peminjam</th>
                    <th>Objek &amp; Keperluan</th>
                    <th>Waktu</th>
                    <th>Dokumen</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($peminjamanList as $p)
                    <tr>
                        <td class="fk-mono fw-semibold">
                            <a href="{{ route('tenant.peminjaman.show', [$org, $p]) }}" class="text-decoration-none text-white">{{ $p->kode_peminjaman }}</a>
                        </td>
                        <td>
                            <div class="fw-medium">{{ $p->peminjam?->nama }}</div>
                            <div class="text-muted fk-mono small">{{ $p->peminjam?->nomor_identitas }}</div>
                        </td>
                        <td>
                            <div class="fw-medium">{{ $p->ringkasanObjek() }}</div>
                            <div class="text-muted small">{{ Str::limit($p->keperluan, 45) }}</div>
                        </td>
                        <td class="fk-mono small text-muted">
                            {{ $p->waktu_mulai->format('d/m H:i') }} – {{ $p->waktu_selesai->format('H:i') }}
                        </td>
                        <td>
                            @if($p->dokumen)
                                <button type="button" class="btn btn-outline-secondary btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalPdf"
                                        data-pdf-url="{{ route('tenant.peminjaman.dokumen', [$org, $p]) }}"
                                        data-pdf-title="Dokumen {{ $p->kode_peminjaman }}">
                                    <i class="bi bi-file-earmark-pdf text-danger me-1"></i>PDF
                                </button>
                            @else
                                <span class="text-muted small">—</span>
                            @endif
                        </td>
                        <td><span class="{{ $p->status->badgeClass() }}">{{ $p->status->label() }}</span></td>
                        <td class="text-end text-nowrap">
                            @if($p->status->value === 'menunggu')
                                <form method="POST" action="{{ route('tenant.verifikasi.setujui', [$org, $p]) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-primary btn-sm">Setujui</button>
                                </form>
                                <button type="button" class="btn btn-outline-danger btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalTolak"
                                        data-tolak-url="{{ route('tenant.verifikasi.tolak', [$org, $p]) }}"
                                        data-tolak-kode="{{ $p->kode_peminjaman }}">
                                    Tolak
                                </button>
                            @else
                                <a href="{{ route('tenant.peminjaman.show', [$org, $p]) }}" class="btn btn-outline-secondary btn-sm">Detail</a>
                            @endif
                            @if(auth()->user()->isAdmin())
                                <form method="POST" action="{{ route('tenant.peminjaman.destroy', [$org, $p]) }}" class="d-inline" onsubmit="return confirm('Hapus pengajuan {{ $p->kode_peminjaman }} dari daftar?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-secondary btn-sm" title="Hapus data salah input">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="fk-empty">Tidak ada pengajuan pada filter ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($peminjamanList->hasPages())
        <div class="px-3 py-2 border-top">{{ $peminjamanList->links() }}</div>
    @endif
</div>

{{-- Modal Konfirmasi Penolakan (wajib alasan) --}}
<div class="modal fade" id="modalTolak" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formTolak" class="modal-content">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title h6 fw-semibold">Tolak Pengajuan <span id="tolakKode" class="fk-mono"></span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label" for="alasanTolak">Alasan Penolakan <span class="text-danger">*</span></label>
                <textarea id="alasanTolak" name="catatan_petugas" rows="3" class="form-control" placeholder="Tuliskan alasan penolakan yang jelas untuk peminjam..." minlength="5" required></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm">Tolak Pengajuan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Pratinjau PDF Privat --}}
<div class="modal fade" id="modalPdf" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h6 fw-semibold" id="pdfModalTitle">Pratinjau Dokumen</h2>
                <div class="d-flex gap-2 align-items-center">
                    <a href="#" id="pdfOpenTab" target="_blank" class="btn btn-outline-secondary btn-sm">Buka di Tab Baru</a>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body p-0" style="height: 72vh;">
                <iframe id="pdfFrame" src="" class="w-100 h-100 border-0"></iframe>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('modalTolak').addEventListener('show.bs.modal', function (e) {
    const btn = e.relatedTarget;
    document.getElementById('formTolak').action = btn.getAttribute('data-tolak-url');
    document.getElementById('tolakKode').textContent = btn.getAttribute('data-tolak-kode');
    document.getElementById('alasanTolak').value = '';
});

document.getElementById('modalPdf').addEventListener('show.bs.modal', function (e) {
    const btn = e.relatedTarget;
    const url = btn.getAttribute('data-pdf-url');
    document.getElementById('pdfModalTitle').textContent = btn.getAttribute('data-pdf-title');
    document.getElementById('pdfFrame').src = url;
    document.getElementById('pdfOpenTab').href = url;
});
document.getElementById('modalPdf').addEventListener('hidden.bs.modal', function () {
    document.getElementById('pdfFrame').src = '';
});
</script>
@endpush
