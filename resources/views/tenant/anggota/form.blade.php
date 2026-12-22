@extends('layouts.tenant')

@php
    $org = $currentOrganisasi;
    $isEdit = $anggota !== null;
@endphp

@section('title', $isEdit ? 'Ubah Anggota' : 'Tambah Anggota')
@section('page_title', $isEdit ? 'Ubah Akun: ' . $anggota->nama : 'Tambah Anggota Baru')

@section('content')
<div class="fk-panel" style="max-width: 700px;">
    <div class="fk-panel-body">
        <form method="POST" action="{{ $isEdit ? route('tenant.anggota.update', [$org, $anggota]) : route('tenant.anggota.store', $org) }}">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" class="form-control" value="{{ old('nama', $anggota?->nama) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="nomor_identitas">{{ $org->label_identitas }}</label>
                    <input type="text" id="nomor_identitas" name="nomor_identitas" class="form-control fk-mono" value="{{ old('nomor_identitas', $anggota?->nomor_identitas) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control" value="{{ old('email', $anggota?->email) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="no_hp">No. HP</label>
                    <input type="text" id="no_hp" name="no_hp" class="form-control" value="{{ old('no_hp', $anggota?->no_hp) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="role">Peran dalam Organisasi</label>
                    <select id="role" name="role" class="form-select" required>
                        @foreach($roleOptions as $r)
                            <option value="{{ $r->value }}" @selected(old('role', $anggota?->role?->value ?? 'peminjam') === $r->value)>{{ $r->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password">
                        Kata Sandi {{ $isEdit ? '(kosongkan jika tidak diubah)' : '' }}
                    </label>
                    <input type="password" id="password" name="password" class="form-control" minlength="8" @required(! $isEdit)>
                </div>
            </div>

            <div class="mt-4 pt-3 border-top d-flex justify-content-between">
                <a href="{{ route('tenant.anggota.index', $org) }}" class="btn btn-outline-secondary btn-sm">Kembali</a>
                <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Anggota' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
