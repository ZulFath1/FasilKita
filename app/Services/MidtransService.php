<?php

namespace App\Services;

use App\Enums\StatusLangganan;
use App\Enums\UserRole;
use App\Models\Langganan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MidtransService
{
    public function __construct(private readonly LanggananService $langgananService) {}

    public function aktif(): bool
    {
        return config('midtrans.server_key') !== '' && config('midtrans.client_key') !== '';
    }

    public function buatSnapToken(Langganan $langganan): string
    {
        if ($langganan->status !== StatusLangganan::Menunggu) {
            throw ValidationException::withMessages([
                'tagihan' => 'Hanya tagihan berstatus menunggu yang dapat dibayar.',
            ]);
        }

        if (! $this->aktif()) {
            throw ValidationException::withMessages([
                'tagihan' => 'Payment gateway belum dikonfigurasi. Isi MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY di file .env.',
            ]);
        }

        if ($langganan->snap_token) {
            return $langganan->snap_token;
        }

        // Order ID Midtrans harus unik selamanya di akun merchant, sedangkan nomor tagihan
        // bisa terulang setelah migrate:fresh. Karena itu diberi akhiran acak.
        $orderId = $langganan->nomor_tagihan . '-' . Str::upper(Str::random(6));
        $langganan->loadMissing(['organisasi', 'paket']);
        $admin = $langganan->organisasi->users()
            ->where('role', UserRole::Admin->value)
            ->orderBy('id')
            ->first();

        $response = Http::withBasicAuth(config('midtrans.server_key'), '')
            ->acceptJson()
            ->timeout(15)
            ->post(config('midtrans.snap_url'), [
                'transaction_details' => [
                    'order_id' => $orderId,
                    'gross_amount' => $langganan->jumlah_tagihan,
                ],
                'item_details' => [[
                    'id' => 'PAKET-' . $langganan->paket_id,
                    'price' => $langganan->jumlah_tagihan,
                    'quantity' => 1,
                    'name' => Str::limit("Paket {$langganan->paket->nama} FasilKita 30 hari", 50, ''),
                ]],
                'customer_details' => [
                    'first_name' => Str::limit($langganan->organisasi->nama, 50, ''),
                    'email' => $admin?->email,
                    'phone' => $admin?->no_hp,
                ],
            ]);

        if ($response->failed() || ! $response->json('token')) {
            Log::error('Gagal membuat transaksi Midtrans', [
                'nomor_tagihan' => $langganan->nomor_tagihan,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw ValidationException::withMessages([
                'tagihan' => 'Gagal menghubungi Midtrans. Periksa server key di .env lalu coba lagi.',
            ]);
        }

        $langganan->update([
            'midtrans_order_id' => $orderId,
            'snap_token' => $response->json('token'),
            'status_pembayaran' => 'pending',
        ]);

        return $langganan->snap_token;
    }

    public function signatureValid(array $payload): bool
    {
        $signature = (string) ($payload['signature_key'] ?? '');
        $secret = config('midtrans.signature_key') ?: config('midtrans.server_key');
        if ($signature === '' || $secret === '') {
            return false;
        }

        $expected = hash('sha512',
            ($payload['order_id'] ?? '') .
            ($payload['status_code'] ?? '') .
            ($payload['gross_amount'] ?? '') .
            $secret
        );

        return hash_equals($expected, $signature);
    }

    /**
     * Mencocokkan status transaksi dari Midtrans (webhook atau cek status) ke tagihan.
     */
    public function terapkanStatus(array $payload): ?Langganan
    {
        return DB::transaction(function () use ($payload): ?Langganan {
            $langganan = Langganan::where('midtrans_order_id', $payload['order_id'] ?? null)
                ->lockForUpdate()
                ->first();

            // Tagihan yang dibatalkan karena tenant membuat tagihan baru tetap boleh aktif
            // bila ternyata sudah dibayar, supaya uang pelanggan tidak hilang.
            if (! $langganan || ! in_array($langganan->status, [StatusLangganan::Menunggu, StatusLangganan::Dibatalkan], true)) {
                return $langganan;
            }

            if ((int) round((float) ($payload['gross_amount'] ?? 0)) !== $langganan->jumlah_tagihan) {
                Log::warning('Nominal notifikasi Midtrans tidak cocok', ['order_id' => $payload['order_id']]);

                return $langganan;
            }

            $status = (string) ($payload['transaction_status'] ?? '');
            $fraud = $payload['fraud_status'] ?? 'accept';

            if ($status === 'settlement' || ($status === 'capture' && $fraud === 'accept')) {
                return $this->langgananService->konfirmasiTagihan($langganan, [
                    'metode_pembayaran' => (string) ($payload['payment_type'] ?? 'midtrans'),
                    'status_pembayaran' => $status,
                    'dibayar_pada' => now(),
                ]);
            }

            if ($langganan->status === StatusLangganan::Dibatalkan) {
                return $langganan;
            }

            if (in_array($status, ['deny', 'cancel', 'expire', 'failure'], true)) {
                $langganan->update([
                    'status' => StatusLangganan::Dibatalkan,
                    'status_pembayaran' => $status,
                ]);

                return $langganan;
            }

            $langganan->update(['status_pembayaran' => $status ?: 'pending']);

            return $langganan;
        });
    }

    public function cekStatus(Langganan $langganan): Langganan
    {
        if (! $langganan->midtrans_order_id || ! $this->aktif()) {
            return $langganan;
        }

        $response = Http::withBasicAuth(config('midtrans.server_key'), '')
            ->acceptJson()
            ->timeout(15)
            ->get(config('midtrans.api_url') . '/' . $langganan->midtrans_order_id . '/status');

        // 404 berarti pembeli belum memilih metode bayar di popup Snap.
        if ($response->failed() || ! $response->json('transaction_status')) {
            return $langganan;
        }

        return $this->terapkanStatus($response->json()) ?? $langganan;
    }
}
