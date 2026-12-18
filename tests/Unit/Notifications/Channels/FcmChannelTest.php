<?php

use App\Jobs\SendMessageToFcmJob;
use App\Models\InstanceSettings;
use App\Models\Team;
use App\Notifications\Channels\FcmChannel;
use App\Notifications\Dto\FcmMessage;
use App\Notifications\Test;
use App\Rules\ValidFcmServiceAccount;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function fakeFcm(int $sendStatus = 200, array $sendBody = ['name' => 'projects/coolify-alerts/messages/1'], int $tokenStatus = 200, array $tokenBody = ['access_token' => 'ya29.test-token', 'expires_in' => 3599]): void
{
    Http::fake([
        'oauth2.googleapis.com/*' => Http::response($tokenBody, $tokenStatus),
        'fcm.googleapis.com/*' => Http::response($sendBody, $sendStatus),
    ]);
}

beforeEach(function () {
    InstanceSettings::unguarded(fn () => InstanceSettings::query()->updateOrCreate(['id' => 0], [
        'fqdn' => 'https://coolify.example.com',
    ]));
    Queue::fake();

    $this->team = Team::create([
        'name' => 'FCM Channel Team',
        'personal_team' => false,
        'show_boarding' => false,
    ]);
    $this->settings = $this->team->fcmNotificationSettings;
    $this->settings->fcm_enabled = true;
    $this->settings->fcm_service_account = fcmServiceAccount();
    $this->settings->fcm_target_type = 'topic';
    $this->settings->fcm_target = 'coolify-alerts';
    $this->settings->save();
    $this->team->refresh();
});

it('has an fcm message for every notification that has a pushover message', function () {
    $missing = collect(Finder::create()->files()->in(app_path('Notifications'))->name('*.php'))
        ->map(fn ($file) => 'App\\Notifications\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname()))
        ->filter(fn (string $class) => class_exists($class) && method_exists($class, 'toPushover'))
        ->reject(fn (string $class) => method_exists($class, 'toFcm'))
        ->values()
        ->all();

    expect($missing)->toBe([]);
});

it('has an fcm setting for every per-event pushover setting', function () {
    $eventColumns = fn (string $channel) => collect(Schema::getColumnListing("{$channel}_notification_settings"))
        ->filter(fn (string $column) => str_ends_with($column, "_{$channel}_notifications"))
        ->map(fn (string $column) => str_replace("_{$channel}_notifications", '', $column))
        ->values()
        ->all();

    expect(array_diff($eventColumns('pushover'), $eventColumns('fcm')))->toBe([]);
});

it('queues a test message with the stored key and target that never counts as a delivery', function () {
    (new FcmChannel)->send($this->team, new Test);

    Queue::assertPushed(SendMessageToFcmJob::class, fn (SendMessageToFcmJob $job) => $job->serviceAccount === fcmServiceAccount()
        && $job->targetType === 'topic'
        && $job->target === 'coolify-alerts'
        && $job->message->title === 'Test Firebase Cloud Messaging Notification'
        && $job->settings === null);
});

it('does not send when fcm is disabled', function () {
    $this->settings->update(['fcm_enabled' => false]);

    (new FcmChannel)->send($this->team->refresh(), new Test);

    Queue::assertNotPushed(SendMessageToFcmJob::class);
});

it('exchanges a signed assertion for an access token and sends the message to the topic', function () {
    fakeFcm();

    (new SendMessageToFcmJob(new FcmMessage('Title', 'Body', level: 'error'), fcmServiceAccount(), 'topic', 'coolify-alerts'))->handle();

    Http::assertSent(function (Request $request) {
        if ($request->url() !== 'https://oauth2.googleapis.com/token') {
            return false;
        }
        $claims = JWT::decode($request['assertion'], new Key(fcmTestKeyPair()['public'], 'RS256'));

        return $request['grant_type'] === 'urn:ietf:params:oauth:grant-type:jwt-bearer'
            && $claims->iss === 'coolify@coolify-alerts.iam.gserviceaccount.com'
            && $claims->scope === 'https://www.googleapis.com/auth/firebase.messaging'
            && $claims->aud === 'https://oauth2.googleapis.com/token';
    });
    Http::assertSent(fn (Request $request) => $request->url() === 'https://fcm.googleapis.com/v1/projects/coolify-alerts/messages:send'
        && $request->header('Authorization') === ['Bearer ya29.test-token']
        && $request->data() === ['message' => [
            'topic' => 'coolify-alerts',
            'notification' => ['title' => '❌ Title', 'body' => 'Body'],
            'data' => ['level' => 'error'],
        ]]);
});

it('sends the message to a device token', function () {
    fakeFcm();

    (new SendMessageToFcmJob(new FcmMessage('Title', 'Body'), fcmServiceAccount(), 'token', 'device:token-1'))->handle();

    Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://fcm.googleapis.com/')
        && $request['message']['token'] === 'device:token-1'
        && ! isset($request['message']['topic']));
});

it('always requests the access token from google, whatever token_uri the key file names', function () {
    fakeFcm();
    Http::preventStrayRequests();

    (new SendMessageToFcmJob(new FcmMessage('Title', 'Body'), fcmServiceAccount(['token_uri' => 'https://attacker.example/token']), 'topic', 'coolify-alerts'))->handle();

    Http::assertSent(fn (Request $request) => $request->url() === 'https://oauth2.googleapis.com/token');
    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'attacker.example'));
});

it('counts a rejected key or target as a delivery failure', function (int $sendStatus, int $tokenStatus, array $tokenBody) {
    fakeFcm(sendStatus: $sendStatus, sendBody: ['error' => ['status' => 'X']], tokenStatus: $tokenStatus, tokenBody: $tokenBody);

    (new SendMessageToFcmJob(new FcmMessage('Title', 'Body'), fcmServiceAccount(), 'topic', 'coolify-alerts', $this->settings))->handle();

    expect($this->settings->refresh()->failure_count)->toBe(1);
})->with([
    'revoked key' => [200, 400, ['error' => 'invalid_grant']],
    'deleted service account' => [200, 401, ['error' => 'invalid_client']],
    'not allowed to send' => [403, 200, ['access_token' => 'ya29.test-token']],
    'unauthenticated' => [401, 200, ['access_token' => 'ya29.test-token']],
    'unregistered device token' => [404, 200, ['access_token' => 'ya29.test-token']],
]);

it('only logs a message that fcm rejects as invalid', function () {
    fakeFcm(sendStatus: 400, sendBody: ['error' => ['status' => 'INVALID_ARGUMENT']]);

    (new SendMessageToFcmJob(new FcmMessage('Title', 'Body'), fcmServiceAccount(), 'topic', 'coolify-alerts', $this->settings))->handle();

    expect($this->settings->refresh()->failure_count)->toBe(0);
});

it('lets the queue retry rate limits and server errors', function (int $sendStatus, int $tokenStatus) {
    fakeFcm(sendStatus: $sendStatus, tokenStatus: $tokenStatus);

    expect(fn () => (new SendMessageToFcmJob(new FcmMessage('Title', 'Body'), fcmServiceAccount(), 'topic', 'coolify-alerts', $this->settings))->handle())
        ->toThrow(RuntimeException::class);
    expect($this->settings->refresh()->failure_count)->toBe(0);
})->with([
    'fcm unavailable' => [503, 200],
    'fcm quota exceeded' => [429, 200],
    'token endpoint unavailable' => [200, 503],
]);

it('opens the first button on click and sends the buttons as data, not as text', function () {
    config(['app.url' => 'https://coolify.example.com']);

    $message = (new FcmMessage('Title', 'Body', buttons: [
        ['text' => 'Logs', 'url' => 'http://localhost/project/1'],
        ['text' => 'No url'],
        ['text' => 'Docs', 'url' => 'https://coolify.io/docs'],
    ], level: 'warning'))->toPayload('topic', 'alerts')['message'];

    expect($message['notification']['body'])->toBe('Body')
        ->and($message['data'])->toBe([
            'level' => 'warning',
            'url' => 'https://coolify.example.com/project/1',
            'buttons' => '[{"text":"Logs","url":"https://coolify.example.com/project/1"},{"text":"Docs","url":"https://coolify.io/docs"}]',
        ])
        ->and($message['webpush'])->toBe(['fcm_options' => ['link' => 'https://coolify.example.com/project/1']]);
});

it('sends the webhook payload of the notification as data', function () {
    (new FcmChannel)->send($this->team, new Test);

    Queue::assertPushed(SendMessageToFcmJob::class, function (SendMessageToFcmJob $job) {
        $data = $job->message->toPayload('topic', 'alerts')['message']['data'];

        return $data['event'] === 'test'
            && json_decode($data['payload'], true) === (new Test)->toWebhook();
    });
});

it('leaves out the payload, then the buttons, when the message would pass the fcm size limit', function (int $payloadBytes, array $expectedKeys) {
    $message = (new FcmMessage('Title', str_repeat('b', 1000), buttons: [
        ['text' => 'Logs', 'url' => 'https://coolify.example.com/'.str_repeat('a', 200)],
    ], data: ['event' => 'deployment_success', 'output' => str_repeat('p', $payloadBytes)]))->toPayload('token', 'device:token-1')['message'];

    expect(array_keys($message['data']))->toBe($expectedKeys)
        ->and(strlen(json_encode(array_diff_key($message, ['token' => true]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)))->toBeLessThanOrEqual(4096);
})->with([
    'everything fits' => [100, ['level', 'event', 'url', 'buttons', 'payload']],
    'payload too large' => [2500, ['level', 'event', 'url', 'buttons']],
]);

it('leaves out the buttons too when the payload alone does not make the message fit', function () {
    $message = (new FcmMessage('Title', str_repeat('b', 2048), buttons: array_fill(0, 3, ['text' => 'Logs', 'url' => 'https://coolify.example.com/'.str_repeat('a', 500)])))->toPayload('topic', 'alerts')['message'];

    expect(array_keys($message['data']))->toBe(['level', 'url'])
        ->and(strlen(json_encode(array_diff_key($message, ['topic' => true]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)))->toBeLessThanOrEqual(4096);
});

it('sets no web push link when the instance is not served over https', function () {
    config(['app.url' => 'http://192.168.1.10:8000']);

    $message = (new FcmMessage('Title', 'Body', buttons: [
        ['text' => 'Logs', 'url' => 'http://localhost/project/1'],
    ]))->toPayload('topic', 'alerts')['message'];

    expect($message['data']['url'])->toBe('http://192.168.1.10:8000/project/1')
        ->and($message)->not->toHaveKey('webpush');
});

it('keeps a message with long output below the fcm size limit', function () {
    $payload = (new FcmMessage(str_repeat('Title ', 200), str_repeat('Ünïcödé output ', 1000), buttons: [
        ['text' => 'Logs', 'url' => 'https://coolify.example.com/'.str_repeat('a', 200)],
    ]))->toPayload('topic', 'alerts');

    expect(strlen(json_encode(array_diff_key($payload['message'], ['topic' => true]), JSON_UNESCAPED_UNICODE)))->toBeLessThan(4096)
        ->and(mb_check_encoding($payload['message']['notification']['body'], 'UTF-8'))->toBeTrue();
});

it('accepts only a complete service account key file', function (string $value, bool $passes) {
    expect(Validator::make(['key' => $value], ['key' => new ValidFcmServiceAccount])->passes())->toBe($passes);
})->with([
    'valid key file' => [fn () => fcmServiceAccount(), true],
    'not json' => ['not json', false],
    'other credential type' => [fn () => fcmServiceAccount(['type' => 'authorized_user']), false],
    'invalid project id' => [fn () => fcmServiceAccount(['project_id' => '../other']), false],
    'invalid client email' => [fn () => fcmServiceAccount(['client_email' => 'nobody']), false],
    'broken private key' => [fn () => fcmServiceAccount(['private_key' => "-----BEGIN PRIVATE KEY-----\nbroken\n-----END PRIVATE KEY-----\n"]), false],
]);
