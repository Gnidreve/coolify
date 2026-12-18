<?php

namespace App\Jobs;

use App\Models\FcmNotificationSettings;
use App\Notifications\Dto\FcmMessage;
use App\Traits\HandlesNotificationResponse;
use Firebase\JWT\JWT;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

class SendMessageToFcmJob implements ShouldBeEncrypted, ShouldQueue
{
    use Dispatchable, HandlesNotificationResponse, InteractsWithQueue, Queueable, SerializesModels;

    public const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public const SEND_URL = 'https://fcm.googleapis.com/v1/projects/%s/messages:send';

    public $tries = 5;

    public $backoff = 10;

    public int $maxExceptions = 5;

    public function __construct(
        public FcmMessage $message,
        public string $serviceAccount,
        public string $targetType,
        public string $target,
        public ?FcmNotificationSettings $settings = null,
    ) {
        $this->onQueue('high');
    }

    public function handle(): void
    {
        $account = json_decode($this->serviceAccount, true);
        $now = time();
        // The token_uri of the key file is ignored, so that a changed file cannot send requests to another host.
        $assertion = JWT::encode([
            'iss' => $account['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => self::TOKEN_URL,
            'iat' => $now,
            'exp' => $now + 3600,
        ], $account['private_key'], 'RS256');

        $tokenResponse = $this->sendNotificationRequest('Firebase Cloud Messaging', self::TOKEN_URL, fn () => Http::asForm()->post(self::TOKEN_URL, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $assertion,
        ]));

        if (! $tokenResponse->successful()) {
            // invalid_grant and invalid_client: the key was revoked or the service account was deleted.
            $this->handleNotificationResponse($tokenResponse, 'Firebase Cloud Messaging', in_array($tokenResponse->json('error'), ['invalid_grant', 'invalid_client'], true));

            return;
        }

        $url = sprintf(self::SEND_URL, rawurlencode($account['project_id']));
        $response = $this->sendNotificationRequest('Firebase Cloud Messaging', $url, fn () => Http::withToken($tokenResponse->json('access_token'))
            ->post($url, $this->message->toPayload($this->targetType, $this->target)));

        // 401/403: the service account may not send, 404: the device token or the project does not exist.
        $this->handleNotificationResponse($response, 'Firebase Cloud Messaging', in_array($response->status(), [401, 403, 404], true));
    }
}
