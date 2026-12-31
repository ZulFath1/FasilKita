@extends('layouts.tenant')

@section('title', 'Paket Langganan')
@section('page_title', 'Paket Langganan & Riwayat Tagihan')

@section('content')
@php
    $org = $currentOrganisasi;
    $aktif = $currentKuota['paket'];
@endphp

<div class="fk-panel mb-4">
    <div class="fk-panel-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="text-muted small">Paket Aktif Saat Ini</div>
            <div class="h5 fw-bold mb-1">Paket {{ $aktif->nama }} <span class="fk-mono small fw-normal text-muted">({{ $aktif->formatHarga() }}/bulan)</span></div>
            <div class="small text-muted">
                Ruangan: <strong class="fk-mono text-white">{{ $currentKuota['ruangan']['terpakai'] }}/{{ $currentKuota['ruangan']['maks'] ?? '∞' }}</strong> ·
                Alat: <strong class="fk-mono text-white">{{ $currentKuota['alat']['terpakai'] }}/{{ $currentKuota['alat']['maks'] ?? '∞' }}</strong> ·
                Pengguna aktif: <strong class="fk-mono text-white">{{ $currentKuota['pengguna']['terpakai'] }}/{{ $currentKuota['pengguna']['maks'] ?? '∞' }}</strong>
            </div>
        </div>
        @if($currentKuota['langganan']?->berakhir_pada)
            <div class="text-md-end small">
                <div class="text-muted">Berakhir Pada</div>
                <div class="fk-mono fw-semibold">{{ $currentKuota['langganan']->berakhir_pada->format('d/m/Y H:i') }} WITA</div>
            </div>
        @endif
    </div>
</div>

<div class="row g-3 mb-4">
    @foreach($paketList as $p)
        @php $isCurrent = $p->id === $aktif->id; @endphp
        <div class="col-md-4">
            <div class="fk-panel h-100 d-flex flex-column {{ $isCurrent ? 'border-success' : '' }}">
                <div class="fk-panel-body flex-grow-1">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-semibold">{{ $p->nama }}</span>
                        @if($isCurrent)
                            <span class="fk-badge fk-badge-aktif">Aktif</span>
                        @endif
                    </div>
                    <div class="h4 fw-bold fk-num mb-3">{{ $p->formatHarga() }}<span class="small fw-normal text-muted">/bln</span></div>
                    <ul class="list-unstyled small text-muted d-flex flex-column gap-2 mb-0">
                        <li><i class="bi bi-check2 me-2 text-success"></i>{{ $p->maks_ruangan ? $p->maks_ruangan . ' ruangan' : 'Ruangan tanpa batas' }}</li>
                        <li><i class="bi bi-check2 me-2 text-success"></i>{{ $p->maks_alat ? $p->maks_alat . ' jenis alat' : 'Alat tanpa batas' }}</li>
                        <li><i class="bi bi-check2 me-2 text-success"></i>{{ $p->maks_pengguna ? $p->maks_pengguna . ' pengguna aktif' : 'Pengguna tanpa batas' }}</li>
                        <li>
                            <i class="bi bi-check2 me-2 text-success"></i>
                            @if($p->bolehEksporPdf())
                                Laporan layar, CSV &amp; PDF
                            @elseif($p->bolehEksporCsv())
                                Laporan layar &amp; CSV
                            @else
                                Laporan tampil di layar
                            @endif
                        </li>
                    </ul>
                </div>
                <div class="p-3 border-top">
                    @if($p->harga_bulanan === 0)
                        <button type="button" class="btn btn-outline-secondary btn-sm w-100" disabled>Paket Dasar Otomatis</button>
                    @else
                        <form method="POST" action="{{ route('tenant.langganan.pilih', $org) }}">
                            @csrf
                            <input type="hidden" name="paket_id" value="{{ $p->id }}">
                            <button type="submit" class="btn {{ $isCurrent ? 'btn-outline-secondary' : 'btn-primary' }} btn-sm w-100">
                                {{ $isCurrent ? 'Perpanjang 30 Hari' : 'Pilih Paket ' . $p->nama }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="fk-panel">
    <div class="fk-panel-header">
        <h2 class="fk-panel-title">Riwayat Tagihan</h2>
    </div>
    <div class="table-responsive">
        <table class="table fk-table">
            <thead>
                <tr>
                    <th>Nomor Tagihan</th>
                    <th>Paket</th>
                    <th>Jumlah</th>
                    <th>Masa Aktif</th>
                    <th>Status</th>
                    <th class="text-end">Pembayaran</th>
                </tr>
            </thead>
            <tbody>
                @forelse($riwayatTagihan as $t)
                    <tr>
                        <td class="fk-mono fw-semibold">{{ $t->nomor_tagihan }}</td>
                        <td>{{ $t->paket->nama }}</td>
                        <td class="fk-mono">{{ $t->formatJumlah() }}</td>
                        <td class="fk-mono small text-muted">
                            @if($t->mulai_pada && $t->berakhir_pada)
                                {{ $t->mulai_pada->format('d/m/Y') }} – {{ $t->berakhir_pada->format('d/m/Y') }}
                            @else
                                {{ $t->status->value === 'menunggu' ? 'Menunggu pembayaran' : '—' }}
                            @endif
                        </td>
                        <td><span class="fk-badge fk-badge-{{ $t->status->value }}">{{ $t->status->label() }}</span></td>
                        <td class="text-end text-nowrap">
                            @if($t->status->value === 'menunggu' && $gatewayAktif)
                                <button type="button" class="btn btn-primary btn-sm js-bayar" data-url="{{ route('tenant.langganan.bayar', [$org, $t]) }}">
                                    <i class="bi bi-credit-card me-1"></i>Bayar Sekarang
                                </button>
                                <form method="POST" action="{{ route('tenant.langganan.cek-status', [$org, $t]) }}" class="d-inline js-cek-status {{ $t->midtrans_order_id ? '' : 'd-none' }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-secondary btn-sm">Cek Status</button>
                                </form>
                            @elseif($t->status->value === 'menunggu')
                                <span class="small text-muted">Menunggu konfirmasi Tim Penyedia</span>
                            @elseif($t->dibayar_pada)
                                <span class="small text-muted">Lunas {{ $t->dibayar_pada->format('d/m/Y H:i') }}</span>
                            @elseif($t->metode_pembayaran === 'manual')
                                <span class="small text-muted">Dikonfirmasi manual</span>
                            @else
                                <span class="small text-muted">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="fk-empty py-4">Belum ada riwayat tagihan berbayar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@if($gatewayAktif)
@push('scripts')
<script src="{{ config('midtrans.snap_js_url') }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
<script>
document.querySelectorAll('.js-bayar').forEach(function (btn) {
    btn.addEventListener('click', async function () {
        btn.disabled = true;
        try {
            const res = await fetch(btn.dataset.url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
            });
            const data = await res.json();
            if (!res.ok) {
                alert((data.errors && data.errors.tagihan && data.errors.tagihan[0]) || data.message || 'Gagal memulai pembayaran.');
                btn.disabled = false;
                return;
            }
            const cekStatus = function () {
                const form = btn.closest('td').querySelector('.js-cek-status');
                if (form) { form.submit(); } else { window.location.reload(); }
            };
            window.snap.pay(data.snap_token, {
                onSuccess: cekStatus,
                onPending: cekStatus,
                onError: cekStatus,
                onClose: cekStatus,
            });
        } catch (e) {
            alert('Gagal menghubungi server pembayaran.');
            btn.disabled = false;
        }
    });
});
</script>
@endpush
@endif
