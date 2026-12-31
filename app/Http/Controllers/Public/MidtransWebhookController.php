<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    public function __construct(private readonly MidtransService $midtransService) {}

    public function __invoke(Request $request): JsonResponse
    {
        $payload = $request->all();

        if (! $this->midtransService->signatureValid($payload)) {
            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        $langganan = $this->midtransService->terapkanStatus($payload);

        // Order ID tak dikenal tetap dijawab 200 agar Midtrans tidak mengirim ulang terus,
        // misalnya notifikasi uji dari dashboard Midtrans.
        return response()->json([
            'message' => $langganan ? 'Notifikasi diproses.' : 'Tagihan tidak ditemukan.',
            'status' => $langganan?->status?->value,
        ]);
    }
}
