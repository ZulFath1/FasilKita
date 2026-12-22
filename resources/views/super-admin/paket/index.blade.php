@extends('layouts.super-admin')

@section('title', 'Kelola Paket')
@section('page_title', 'Pengaturan Paket Langganan')

@section('content')
<div class="row g-3">
    @foreach($paketList as $paket)
        <div class="col-lg-4">
            <div class="fk-panel h-100">
                <div class="fk-panel-header">
                    <h2 class="fk-panel-title">Paket {{ $paket->nama }}</h2>
                    <span class="fk-mono small text-muted">{{ $paket->langganan_count }} langganan</span>
                </div>
                <form method="POST" action="{{ route('super-admin.paket.update', $paket) }}" class="fk-panel-body">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label class="form-label">Harga Bulanan (Rp)</label>
                        <input type="number" name="harga_bulanan" class="form-control fk-mono" value="{{ $paket->harga_bulanan }}" min="0" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Maks. Ruangan <span class="text-muted fw-normal">(kosong = tanpa batas)</span></label>
                        <input type="number" name="maks_ruangan" class="form-control fk-mono" value="{{ $paket->maks_ruangan }}" min="1">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Maks. Jenis Alat</label>
                        <input type="number" name="maks_alat" class="form-control fk-mono" value="{{ $paket->maks_alat }}" min="1">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Maks. Pengguna Aktif</label>
                        <input type="number" name="maks_pengguna" class="form-control fk-mono" value="{{ $paket->maks_pengguna }}" min="1">
                    </div>

                    <div class="mb-3">
                        <label class="form-label d-block">Fitur Ekspor Laporan</label>
                        <div class="form-check">
                            <input type="checkbox" id="csv_{{ $paket->id }}" name="ekspor_csv" value="1" class="form-check-input" @checked($paket->bolehEksporCsv())>
                            <label class="form-check-label small" for="csv_{{ $paket->id }}">Ekspor CSV</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" id="pdf_{{ $paket->id }}" name="ekspor_pdf" value="1" class="form-check-input" @checked($paket->bolehEksporPdf())>
                            <label class="form-check-label small" for="pdf_{{ $paket->id }}">Ekspor PDF</label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm w-100">Simpan Paket {{ $paket->nama }}</button>
                </form>
            </div>
        </div>
    @endforeach
</div>
@endsection
