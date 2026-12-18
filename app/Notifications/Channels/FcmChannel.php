<?php

namespace App\Notifications\Channels;

use App\Jobs\SendMessageToFcmJob;
use Illuminate\Notifications\Notification;

class FcmChannel
{
    public function send(SendsFcm $notifiable, Notification $notification): void
    {
        $message = $notification->toFcm();
        if (method_exists($notification, 'toWebhook')) {
            $message->data = $notification->toWebhook();
        }
        $fcmSettings = $notifiable->fcmNotificationSettings;

        if (! $fcmSettings || ! $fcmSettings->isEnabled() || ! $fcmSettings->fcm_service_account || ! $fcmSettings->fcm_target) {
            return;
        }

        SendMessageToFcmJob::dispatch($message, $fcmSettings->fcm_service_account, $fcmSettings->fcm_target_type, $fcmSettings->fcm_target, data_get($notification, 'isTestNotification', false) ? null : $fcmSettings);
    }
}
