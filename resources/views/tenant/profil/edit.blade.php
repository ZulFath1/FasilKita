@extends('layouts.tenant')

@section('title', 'Profil Saya')
@section('page_title', 'Profil Akun')

@section('content')
@php $org = $currentOrganisasi; @endphp

<div class="fk-panel" style="max-width: 640px;">
    <div class="fk-panel-body">
        <form method="POST" action="{{ route('tenant.profil.update', $org) }}">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label" for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" class="form-control" value="{{ old('nama', $user->nama) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="nomor_identitas">{{ $org->label_identitas }}</label>
                    <input type="text" id="nomor_identitas" name="nomor_identitas" class="form-control fk-mono" value="{{ old('nomor_identitas', $user->nomor_identitas) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="no_hp">No. HP / WhatsApp</label>
                    <input type="text" id="no_hp" name="no_hp" class="form-control" value="{{ old('no_hp', $user->no_hp) }}">
                </div>
                <div class="col-12">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                </div>

                <div class="col-12"><hr class="my-1"></div>

                <div class="col-md-6">
                    <label class="form-label" for="password">Kata Sandi Baru (opsional)</label>
                    <input type="password" id="password" name="password" class="form-control" minlength="8">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password_confirmation">Ulangi Kata Sandi Baru</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" minlength="8">
                </div>
            </div>

            <div class="mt-4 pt-3 border-top text-end">
                <button type="submit" class="btn btn-primary">Simpan Profil</button>
            </div>
        </form>
    </div>
</div>
@endsection
