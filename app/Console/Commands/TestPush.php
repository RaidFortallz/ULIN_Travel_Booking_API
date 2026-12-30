<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\UserNotification;
use App\Services\Notification\FcmService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class TestPush extends Command
{
    protected $signature = 'fcm:test {email : Email of the user to notify}';

    protected $description = 'Send a test push notification to a user\'s registered devices';

    public function handle(FcmService $fcm): int
    {
        if (! $fcm->configured()) {
            $this->error('FCM is not configured. Check FIREBASE_CREDENTIALS in .env and the key file path.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', Str::lower(trim($this->argument('email'))))->first();

        if (! $user) {
            $this->error('User not found.');

            return self::FAILURE;
        }

        $notification = UserNotification::query()->create([
            'user_id' => $user->id,
            'type' => 'test',
            'title' => 'Ulin test',
            'body' => 'Push notifications are working.',
            'data' => [],
        ]);

        $devices = $user->deviceTokens()->count();
        $sent = $fcm->sendToUser($user, 'Ulin test', 'Push notifications are working.', [
            'type' => 'test',
            'notification_id' => $notification->id,
        ]);

        $this->info("Sent to {$sent} of {$devices} device(s).");

        return self::SUCCESS;
        }
}