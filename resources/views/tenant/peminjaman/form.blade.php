@extends('layouts.tenant')

@php
    $org = $currentOrganisasi;
    $isEdit = $peminjaman !== null;
    $defaultJenis = old('jenis', $isEdit
        ? ($peminjaman->ruangan_id && $peminjaman->detailAlat->isNotEmpty() ? 'keduanya' : ($peminjaman->ruangan_id ? 'ruangan' : 'alat'))
        : 'ruangan');
    $defaultMulai = old('waktu_mulai', $isEdit
        ? $peminjaman->waktu_mulai->format('Y-m-d\TH:i')
        : (($preselectTanggal ?: now()->addDay()->format('Y-m-d')) . 'T09:00'));
    $defaultSelesai = old('waktu_selesai', $isEdit
        ? $peminjaman->waktu_selesai->format('Y-m-d\TH:i')
        : (($preselectTanggal ?: now()->addDay()->format('Y-m-d')) . 'T11:00'));
    $existingAlat = old('alat', $isEdit
        ? $peminjaman->detailAlat->map(fn ($d) => ['alat_id' => $d->alat_id, 'jumlah' => $d->jumlah])->toArray()
        : [['alat_id' => '', 'jumlah' => 1]]);
@endphp

@section('title', $isEdit ? 'Ubah Pengajuan' : 'Ajukan Peminjaman')
@section('page_title', $isEdit ? 'Ubah Pengajuan ' . $peminjaman->kode_peminjaman : 'Formulir Pengajuan Peminjaman')

@section('content')
<form method="POST"
      action="{{ $isEdit ? route('tenant.peminjaman.update', [$org, $peminjaman]) : route('tenant.peminjaman.store', $org) }}"
      enctype="multipart/form-data"
      id="formPeminjaman"
      class="row g-4">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <div class="col-lg-8">
        <div class="fk-panel">
            <div class="fk-panel-header">
                <h2 class="fk-panel-title">Detail Pengajuan</h2>
                <span class="small text-muted">
                    Persetujuan: <strong>{{ $org->isOtomatis() ? 'Otomatis' : 'Manual petugas' }}</strong>
                </span>
            </div>
            <div class="fk-panel-body">
                {{-- 1. Jenis Peminjaman --}}
                <div class="mb-3">
                    <label class="form-label">Jenis Peminjaman</label>
                    <div class="row g-2">
                        @foreach(['ruangan' => 'Ruangan saja', 'alat' => 'Alat saja', 'keduanya' => 'Ruangan + Alat'] as $val => $lbl)
                            <div class="col-sm-4">
                                <label class="fk-plan-card h-100 py-2 px-2 px-xl-3 d-flex align-items-center gap-2 mb-0">
                                    <input type="radio" name="jenis" value="{{ $val }}" class="form-check-input mt-0 flex-shrink-0" @checked($defaultJenis === $val)>
                                    <span class="small fw-semibold">{{ $lbl }}</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- 2. Pilihan Ruangan --}}
                <div class="mb-3" id="blokRuangan">
                    <label class="form-label" for="ruangan_id">Pilih Ruangan</label>
                    <select name="ruangan_id" id="ruangan_id" class="form-select">
                        <option value="">-- Pilih ruangan tersedia --</option>
                        @foreach($ruanganList as $r)
                            <option value="{{ $r->id }}" @selected((int) old('ruangan_id', $peminjaman?->ruangan_id ?? $preselectRuanganId) === (int) $r->id)>
                                [{{ $r->kode_ruangan }}] {{ $r->nama_ruangan }} — {{ $r->lokasi }} (Kapasitas {{ $r->kapasitas }})
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- 3. Waktu Mulai & Selesai (DATETIME WITA) --}}
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label" for="waktu_mulai">Waktu Mulai (WITA)</label>
                        <input type="datetime-local" name="waktu_mulai" id="waktu_mulai" class="form-control fk-mono" value="{{ $defaultMulai }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="waktu_selesai">Waktu Selesai (WITA)</label>
                        <input type="datetime-local" name="waktu_selesai" id="waktu_selesai" class="form-control fk-mono" value="{{ $defaultSelesai }}" required>
                    </div>
                </div>

                {{-- 4. Daftar Alat Dinamis --}}
                <div class="mb-3" id="blokAlat">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label mb-0">Alat yang Dipinjam</label>
                        <button type="button" id="btnTambahAlat" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-plus-lg me-1"></i>Tambah Baris
                        </button>
                    </div>
                    <div id="daftarAlatContainer" class="d-flex flex-column gap-2">
                        @foreach($existingAlat as $idx => $row)
                            <div class="row g-2 align-items-center alat-row">
                                <div class="col-8">
                                    <select name="alat[{{ $idx }}][alat_id]" class="form-select form-select-sm alat-select">
                                        <option value="">-- Pilih alat --</option>
                                        @foreach($alatList as $a)
                                            <option value="{{ $a->id }}" @selected((int) ($row['alat_id'] ?? 0) === (int) $a->id)>
                                                [{{ $a->kode_alat }}] {{ $a->nama_alat }} (Total: {{ $a->jumlah_total }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-2">
                                    <input type="number" name="alat[{{ $idx }}][jumlah]" class="form-control form-control-sm fk-mono" min="1" value="{{ $row['jumlah'] ?? 1 }}" placeholder="Jml">
                                </div>
                                <div class="col-2 text-end">
                                    <button type="button" class="btn btn-outline-danger btn-sm btn-hapus-alat w-100">Hapus</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- 5. Keperluan --}}
                <div class="mb-3">
                    <label class="form-label" for="keperluan">Keperluan Kegiatan</label>
                    <textarea name="keperluan" id="keperluan" rows="3" class="form-control" placeholder="Tuliskan nama dan tujuan kegiatan..." required>{{ old('keperluan', $peminjaman?->keperluan) }}</textarea>
                </div>

                {{-- 6. Dokumen PDF (Kondisional sesuai aturan organisasi) --}}
                <div class="mb-4">
                    <label class="form-label" for="dokumen">
                        Dokumen Pendukung (PDF, maks. 2 MB)
                        @if($org->wajib_dokumen)
                            <span class="text-danger">* Wajib</span>
                        @else
                            <span class="text-muted fw-normal">(Opsional)</span>
                        @endif
                    </label>
                    <input type="file" name="dokumen" id="dokumen" class="form-control" accept="application/pdf,.pdf" @required($org->wajib_dokumen && ! ($isEdit && $peminjaman->dokumen))>
                    @if($isEdit && $peminjaman->dokumen)
                        <div class="form-text">Dokumen sebelumnya sudah tersimpan. Unggah berkas baru hanya jika ingin menggantinya.</div>
                    @endif
                </div>

                <div class="pt-3 border-top d-flex justify-content-between align-items-center">
                    <a href="{{ route('tenant.peminjaman.index', $org) }}" class="btn btn-outline-secondary btn-sm">Batal</a>
                    <button type="submit" class="btn btn-primary">
                        {{ $isEdit ? 'Simpan Perubahan' : 'Kirim Pengajuan' }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Panel Ketersediaan Live (Kanan — Sticky) --}}
    <div class="col-lg-4">
        <div class="fk-panel fk-sticky-panel">
            <div class="fk-panel-header">
                <h2 class="fk-panel-title">Ketersediaan Live</h2>
                <span id="availSpinner" class="spinner-border spinner-border-sm text-secondary d-none" role="status"></span>
            </div>
            <div class="fk-panel-body small" id="panelKetersediaan">
                <p class="text-muted mb-0">Pilih ruangan/alat serta waktu mulai dan selesai untuk memeriksa bentrok jadwal dan sisa stok secara otomatis.</p>
            </div>
            <div class="px-3 py-2 border-top fk-subbar fk-panel-footer text-muted" style="font-size: 0.76rem;">
                Diperiksa ulang secara terkunci oleh sistem saat pengajuan dikirim.
            </div>
        </div>
    </div>
</form>

<template id="tplAlatRow">
    <div class="row g-2 align-items-center alat-row">
        <div class="col-8">
            <select name="alat[__IDX__][alat_id]" class="form-select form-select-sm alat-select">
                <option value="">-- Pilih alat --</option>
                @foreach($alatList as $a)
                    <option value="{{ $a->id }}">[{{ $a->kode_alat }}] {{ $a->nama_alat }} (Total: {{ $a->jumlah_total }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-2">
            <input type="number" name="alat[__IDX__][jumlah]" class="form-control form-control-sm fk-mono" min="1" value="1">
        </div>
        <div class="col-2 text-end">
            <button type="button" class="btn btn-outline-danger btn-sm btn-hapus-alat w-100">Hapus</button>
        </div>
    </div>
</template>
@endsection

@push('scripts')
<script>
(function () {
    const endpoint = @json(route('tenant.api.availability', $org));
    const ignoreId = @json($peminjaman?->id);
    const blokRuangan = document.getElementById('blokRuangan');
    const blokAlat = document.getElementById('blokAlat');
    const container = document.getElementById('daftarAlatContainer');
    const tpl = document.getElementById('tplAlatRow');
    const panel = document.getElementById('panelKetersediaan');
    const spinner = document.getElementById('availSpinner');
    let rowIdx = container.querySelectorAll('.alat-row').length;
    let timer = null;

    function getJenis() {
        const checked = document.querySelector('input[name="jenis"]:checked');
        return checked ? checked.value : 'ruangan';
    }

    function syncVisibility() {
        const j = getJenis();
        blokRuangan.classList.toggle('d-none', j === 'alat');
        blokAlat.classList.toggle('d-none', j === 'ruangan');
        scheduleCheck();
    }

    document.querySelectorAll('input[name="jenis"]').forEach(r => r.addEventListener('change', syncVisibility));

    document.getElementById('btnTambahAlat').addEventListener('click', () => {
        const html = tpl.innerHTML.replace(/__IDX__/g, String(rowIdx++));
        container.insertAdjacentHTML('beforeend', html);
        scheduleCheck();
    });

    container.addEventListener('click', (e) => {
        if (e.target.classList.contains('btn-hapus-alat')) {
            const rows = container.querySelectorAll('.alat-row');
            if (rows.length > 1) {
                e.target.closest('.alat-row').remove();
                scheduleCheck();
            }
        }
    });

    ['ruangan_id', 'waktu_mulai', 'waktu_selesai'].forEach(id => {
        document.getElementById(id).addEventListener('change', scheduleCheck);
    });
    container.addEventListener('change', scheduleCheck);

    function scheduleCheck() {
        clearTimeout(timer);
        timer = setTimeout(checkAvailability, 250);
    }

    async function checkAvailability() {
        const mulai = document.getElementById('waktu_mulai').value;
        const selesai = document.getElementById('waktu_selesai').value;
        if (!mulai || !selesai) return;

        const params = new URLSearchParams({ waktu_mulai: mulai, waktu_selesai: selesai });
        if (ignoreId) params.set('ignore_id', String(ignoreId));

        const j = getJenis();
        if (j !== 'alat') {
            const rId = document.getElementById('ruangan_id').value;
            if (rId) params.set('ruangan_id', rId);
        }
        if (j !== 'ruangan') {
            container.querySelectorAll('.alat-select').forEach(sel => {
                if (sel.value) params.append('alat_ids[]', sel.value);
            });
        }

        spinner.classList.remove('d-none');
        try {
            const res = await fetch(endpoint + '?' + params.toString(), { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            renderPanel(data);
        } catch (err) {
            panel.innerHTML = '<div class="text-danger">Gagal memuat status ketersediaan.</div>';
        } finally {
            spinner.classList.add('d-none');
        }
    }

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
    }

    function renderPanel(data) {
        if (!data.valid_waktu) {
            panel.innerHTML = '<div class="alert alert-warning py-2 px-2 mb-0">' + escapeHtml(data.pesan) + '</div>';
            return;
        }
        let html = '';
        if (data.ruangan) {
            const cls = data.ruangan.tersedia ? 'fk-badge-disetujui' : 'fk-badge-ditolak';
            html += '<div class="mb-3">';
            html += '<div class="fw-semibold mb-1">' + escapeHtml(data.ruangan.nama) + '</div>';
            html += '<span class="fk-badge ' + cls + '">' + escapeHtml(data.ruangan.pesan) + '</span>';
            if (data.ruangan.slots && data.ruangan.slots.length) {
                html += '<div class="mt-2 pt-2 border-top"><div class="text-muted mb-1" style="font-size:0.75rem;">Jadwal terpakai pada tanggal tersebut:</div>';
                data.ruangan.slots.forEach(s => {
                    html += '<div class="d-flex justify-content-between fk-mono mb-1" style="font-size:0.76rem;"><span>' + escapeHtml(s.waktu) + '</span><span class="text-muted">' + escapeHtml(s.status) + '</span></div>';
                });
                html += '</div>';
            }
            html += '</div>';
        }
        if (data.alat && data.alat.length) {
            html += '<div class="fw-semibold mb-2">Sisa Stok Alat Terpilih</div>';
            data.alat.forEach(a => {
                const color = a.sisa > 0 ? 'text-success' : 'text-danger';
                html += '<div class="d-flex justify-content-between align-items-center py-1 border-bottom">';
                html += '<span>' + escapeHtml(a.nama) + '</span>';
                html += '<span class="fk-mono fw-semibold ' + color + '">' + a.sisa + ' / ' + a.total + '</span>';
                html += '</div>';
                if (a.terlambat > 0) {
                    html += '<div class="text-danger mb-1" style="font-size:0.74rem;">' + a.terlambat + ' unit belum dikembalikan</div>';
                }
            });
        }
        if (!html) {
            html = '<div class="text-muted">Pilih ruangan atau alat untuk melihat ketersediaan.</div>';
        }
        panel.innerHTML = html;
    }

    syncVisibility();
})();
</script>
@endpush
