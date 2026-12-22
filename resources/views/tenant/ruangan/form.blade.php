@extends('layouts.tenant')

@php
    $org = $currentOrganisasi;
    $isEdit = $ruangan !== null;
@endphp

@section('title', $isEdit ? 'Ubah Ruangan' : 'Tambah Ruangan')
@section('page_title', $isEdit ? 'Ubah Ruangan: ' . $ruangan->nama_ruangan : 'Tambah Ruangan Baru')

@section('content')
<div class="fk-panel" style="max-width: 740px;">
    <div class="fk-panel-body">
        <form method="POST"
              action="{{ $isEdit ? route('tenant.ruangan.update', [$org, $ruangan]) : route('tenant.ruangan.store', $org) }}"
              enctype="multipart/form-data">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="kode_ruangan">Kode Ruangan</label>
                    <input type="text" id="kode_ruangan" name="kode_ruangan" class="form-control fk-mono" value="{{ old('kode_ruangan', $ruangan?->kode_ruangan) }}" placeholder="R-01" required>
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="nama_ruangan">Nama Ruangan</label>
                    <input type="text" id="nama_ruangan" name="nama_ruangan" class="form-control" value="{{ old('nama_ruangan', $ruangan?->nama_ruangan) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="lokasi">Lokasi / Gedung</label>
                    <input type="text" id="lokasi" name="lokasi" class="form-control" value="{{ old('lokasi', $ruangan?->lokasi) }}" placeholder="Lantai 2 Gedung Utama" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="kapasitas">Kapasitas (Orang)</label>
                    <input type="number" id="kapasitas" name="kapasitas" class="form-control fk-mono" min="1" value="{{ old('kapasitas', $ruangan?->kapasitas ?? 20) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="status">Status</label>
                    <select id="status" name="status" class="form-select" required>
                        @foreach($statusOptions as $st)
                            <option value="{{ $st->value }}" @selected(old('status', $ruangan?->status?->value ?? 'tersedia') === $st->value)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="fasilitas">Fasilitas Ruangan</label>
                    <textarea id="fasilitas" name="fasilitas" rows="3" class="form-control" placeholder="AC, proyektor, papan tulis, sound system...">{{ old('fasilitas', $ruangan?->fasilitas) }}</textarea>
                </div>
                <div class="col-12">
                    <label class="form-label" for="foto">Foto Ruangan (JPG/PNG, opsional, maks. 2 MB)</label>
                    <input type="file" id="foto" name="foto" class="form-control" accept="image/jpeg,image/png,image/webp">
                </div>
            </div>

            <div class="mt-4 pt-3 border-top d-flex justify-content-between">
                <a href="{{ route('tenant.ruangan.index', $org) }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
                <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Ruangan' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
