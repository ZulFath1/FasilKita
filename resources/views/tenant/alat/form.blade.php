@extends('layouts.tenant')

@php
    $org = $currentOrganisasi;
    $isEdit = $alat !== null;
@endphp

@section('title', $isEdit ? 'Ubah Alat' : 'Tambah Alat')
@section('page_title', $isEdit ? 'Ubah Alat: ' . $alat->nama_alat : 'Tambah Data Alat Baru')

@section('content')
<div class="fk-panel" style="max-width: 740px;">
    <div class="fk-panel-body">
        <form method="POST"
              action="{{ $isEdit ? route('tenant.alat.update', [$org, $alat]) : route('tenant.alat.store', $org) }}"
              enctype="multipart/form-data">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="kode_alat">Kode Alat</label>
                    <input type="text" id="kode_alat" name="kode_alat" class="form-control fk-mono" value="{{ old('kode_alat', $alat?->kode_alat) }}" placeholder="ALT-01" required>
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="nama_alat">Nama Alat</label>
                    <input type="text" id="nama_alat" name="nama_alat" class="form-control" value="{{ old('nama_alat', $alat?->nama_alat) }}" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="kategori">Kategori</label>
                    <input type="text" id="kategori" name="kategori" class="form-control" value="{{ old('kategori', $alat?->kategori) }}" placeholder="Audio Visual" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="jumlah_total">Jumlah Total</label>
                    <input type="number" id="jumlah_total" name="jumlah_total" class="form-control fk-mono" min="0" value="{{ old('jumlah_total', $alat?->jumlah_total ?? 1) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="kondisi">Kondisi</label>
                    <select id="kondisi" name="kondisi" class="form-select" required>
                        @foreach($kondisiOptions as $k)
                            <option value="{{ $k->value }}" @selected(old('kondisi', $alat?->kondisi?->value ?? 'baik') === $k->value)>{{ $k->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="lokasi_simpan">Lokasi Penyimpanan</label>
                    <input type="text" id="lokasi_simpan" name="lokasi_simpan" class="form-control" value="{{ old('lokasi_simpan', $alat?->lokasi_simpan) }}" placeholder="Ruang Sarpras Lt. 1" required>
                </div>
                <div class="col-12">
                    <label class="form-label" for="foto">Foto Alat (JPG/PNG, opsional, maks. 2 MB)</label>
                    <input type="file" id="foto" name="foto" class="form-control" accept="image/jpeg,image/png,image/webp">
                </div>
            </div>

            <div class="mt-4 pt-3 border-top d-flex justify-content-between">
                <a href="{{ route('tenant.alat.index', $org) }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
                <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Alat' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
