<?php

namespace App\Services\Notification;

use App\Models\DeviceToken;
use App\Models\User;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class FcmService
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    private const CACHE_KEY = 'fcm:access-token';

    private function credentialsPath(): ?string
    {
        $path = config('services.firebase.credentials');

        if (! $path) {
            return null;
        }

        $absolute = str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path);

        return $absolute ? $path : base_path($path);
    }

    private function credentials(): ?array
    {
        $path = $this->credentialsPath();

        if (! $path || ! is_file($path)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($path), true);

        return is_array($data) ? $data : null;
    }

    private function projectId(): ?string
    {
        return config('services.firebase.project_id')
            ?: data_get($this->credentials(), 'project_id');
    }

    public function configured(): bool
    {
        return $this->credentials() !== null && $this->projectId() !== null;
    }

    private function accessToken(bool $fresh = false): string
    {
        if ($fresh) {
            Cache::forget(self::CACHE_KEY);
        }

        return Cache::remember(self::CACHE_KEY, 3000, function () {
            $credentials = new ServiceAccountCredentials(self::SCOPE, $this->credentials());
            $token = $credentials->fetchAuthToken();

            if (empty($token['access_token'])) {
                throw new RuntimeException('Could not get a Google access token.');
            }

            return $token['access_token'];
        });
    }

    public function sendToUser(User $user, string $title, string $body, array $data = []): int
    {
        if (! $this->configured()) {
            Log::notice('FCM is not configured, skipping push notification.');

            return 0;
        }

        $sent = 0;

        foreach ($user->deviceTokens()->pluck('token') as $token) {
            if ($this->sendToToken($token, $title, $body, $data)) {
                $sent++;
            }
        }

        return $sent;
    }

    private function sendToToken(string $token, string $title, string $body, array $data): bool
    {
        $url = 'https://fcm.googleapis.com/v1/projects/'.$this->projectId().'/messages:send';

        $payload = [
            'message' => [
                'token' => $token,
                'notification' => ['title' => $title, 'body' => $body],
                'data' => array_map('strval', $data),
                'android' => ['priority' => 'HIGH'],
            ],
        ];

        $response = null;

        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $response = Http::withToken($this->accessToken($attempt > 0))
                    ->acceptJson()
                    ->asJson()
                    ->timeout(10)
                    ->post($url, $payload);
            } catch (Throwable $e) {
                report($e);

                return false;
            }

            if ($response->status() !== 401) {
                break;
            }
        }

        if ($response->successful()) {
            return true;
        }

        $status = (string) data_get($response->json(), 'error.status');

        if ($response->status() === 404 || $status === 'NOT_FOUND') {
            DeviceToken::query()->where('token', $token)->delete();

            return false;
        }

        Log::warning('FCM send failed', [
            'http' => $response->status(),
            'status' => $status,
            'message' => data_get($response->json(), 'error.message'),
        ]);

        return false;
    }
}