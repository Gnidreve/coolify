<?php

namespace App\Notifications\Dto;

class FcmMessage
{
    public const MAX_BYTES = 4096;

    public function __construct(
        public string $title,
        public string $message,
        public array $buttons = [],
        public string $level = 'info',
        public array $data = [],
    ) {}

    public function getLevelIcon(): string
    {
        return match ($this->level) {
            'error' => '❌',
            'success' => '✅',
            'warning' => '⚠️',
            default => 'ℹ️',
        };
    }

    /**
     * Build the body of an FCM HTTP v1 "messages:send" request. The notification holds the title and the text;
     * the buttons and the webhook payload of the notification go into "data" as JSON, so an app can build its own
     * actions. FCM rejects messages over 4096 bytes: the payload, then the buttons, are left out when they do not fit.
     */
    public function toPayload(string $targetType, string $target): array
    {
        $buttons = [];
        foreach ($this->buttons as $button) {
            $buttonUrl = data_get($button, 'url');
            if (! $buttonUrl) {
                continue;
            }
            if (str_contains($buttonUrl, 'http://localhost')) {
                $buttonUrl = str_replace('http://localhost', config('app.url'), $buttonUrl);
            }
            $buttons[] = ['text' => data_get($button, 'text', 'Open'), 'url' => $buttonUrl];
        }
        $clickUrl = $buttons[0]['url'] ?? null;

        $message = [
            'notification' => [
                'title' => mb_strcut("{$this->getLevelIcon()} {$this->title}", 0, 256),
                'body' => mb_strcut($this->message, 0, 2048),
            ],
            'data' => array_filter([
                'level' => $this->level,
                'event' => isset($this->data['event']) ? (string) $this->data['event'] : null,
                'url' => $clickUrl,
                'buttons' => $buttons === [] ? null : self::json($buttons),
                'payload' => $this->data === [] ? null : self::json($this->data),
            ]),
        ];

        if ($clickUrl && str_starts_with($clickUrl, 'https://')) {
            $message['webpush'] = ['fcm_options' => ['link' => $clickUrl]];
        }

        foreach (['payload', 'buttons'] as $optional) {
            if (strlen(self::json($message)) <= self::MAX_BYTES) {
                break;
            }
            unset($message['data'][$optional]);
        }

        return ['message' => [$targetType === 'token' ? 'token' : 'topic' => $target, ...$message]];
    }

    private static function json(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
