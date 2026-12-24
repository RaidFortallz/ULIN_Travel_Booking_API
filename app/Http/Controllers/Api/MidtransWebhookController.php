<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MidtransNotification;
use App\Models\Payment;
use App\Services\Payment\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MidtransWebhookController extends Controller
{
    public function notification(Request $request, PaymentService $payments): JsonResponse
    {
        $serverKey = config('services.midtrans.server_key');

        if (! $serverKey) {
            abort(503, 'Payment notifications are not configured.');
        }

        $payload = $request->all();

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $gross = (string) ($payload['gross_amount'] ?? '');
        $signature = (string) ($payload['signature_key'] ?? '');

        $expected = hash('sha512', $orderId.$statusCode.$gross.$serverKey);
        $valid = $signature !== '' && hash_equals($expected, $signature);

        MidtransNotification::query()->create([
            'order_id' => $orderId !== '' ? $orderId : null,
            'transaction_status' => $payload['transaction_status'] ?? null,
            'signature_valid' => $valid,
            'payload' => $payload,
        ]);

        if (! $valid) {
            return response()->json(['message' => 'Invalid signature.'], 403);
        }

        $payment = Payment::query()->where('midtrans_order_id', $orderId)->first();

        if (! $payment) {
            return response()->json(['message' => 'Ignored.']);
        }

        $payments->apply($payment, $payload);

        return response()->json(['message' => 'OK']);
    }

    public function finish(): Response
    {
        return response(
            '<!doctype html><html><head><meta charset="utf-8">'
            .'<meta name="viewport" content="width=device-width,initial-scale=1"><title>Ulin</title></head>'
            .'<body style="font-family:sans-serif;text-align:center;padding:48px 24px">'
            .'<h3>Thank you</h3><p>You can return to the Ulin app.</p></body></html>'
        );
    }
}