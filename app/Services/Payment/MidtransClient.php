<?php

namespace App\Services\Payment;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class MidtransClient
{
    private function serverKey(): string
    {
        $key = config('services.midtrans.server_key');

        if (! $key) {
            throw new RuntimeException('MIDTRANS_SERVER_KEY is not set.');
        }

        return $key;
    }

    private function production(): bool
    {
        return (bool) config('services.midtrans.is_production');
    }

    private function snapUrl(): string
    {
        return $this->production()
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    private function apiUrl(): string
    {
        return $this->production()
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    private function http(): PendingRequest
    {
        return Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }

    public function createSnap(array $body): array
    {
        $response = $this->http()->post($this->snapUrl(), $body);

        if (! $response->successful()) {
            Log::warning('Midtrans Snap request failed', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Midtrans rejected the payment request.');
        }

        $data = $response->json();

        if (empty($data['token']) || empty($data['redirect_url'])) {
            throw new RuntimeException('Midtrans returned an unexpected response.');
        }

        return $data;
    }

    public function status(string $orderId): ?array
    {
        $response = $this->http()->get($this->apiUrl().'/v2/'.rawurlencode($orderId).'/status');
        $data = $response->json();

        if ($response->status() === 404 || (is_array($data) && ($data['status_code'] ?? null) === '404')) {
            return null;
        }

        if (! $response->successful() || ! is_array($data)) {
            throw new RuntimeException('Could not read the payment status from Midtrans.');
        }

        return $data;
    }

    public function cancel(string $orderId): void
    {
        $response = $this->http()->post($this->apiUrl().'/v2/'.rawurlencode($orderId).'/cancel');

        if (! $response->successful()) {
            Log::warning('Midtrans cancel request failed', [
                'order_id' => $orderId,
                'status' => $response->status(),
            ]);
        }
    }
}