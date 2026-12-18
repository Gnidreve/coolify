<?php

namespace App\Notifications\Dto;

class FcmMessage
{
    public function __construct(
        public string $title,
        public string $message,
        public array $buttons = [],
        public string $level = 'info',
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
     * Build the body of an FCM HTTP v1 "messages:send" request. FCM rejects messages over 4096 bytes,
     * so the title and the body are cut to a byte length that keeps the whole message below it.
     */
    public function toPayload(string $targetType, string $target): array
    {
        $body = $this->message;
        $clickUrl = null;

        foreach ($this->buttons as $button) {
            $buttonUrl = data_get($button, 'url');
            if (! $buttonUrl) {
                continue;
            }
            if (str_contains($buttonUrl, 'http://localhost')) {
                $buttonUrl = str_replace('http://localhost', config('app.url'), $buttonUrl);
            }
            $clickUrl ??= $buttonUrl;
            $body .= "\n\n".data_get($button, 'text', 'Open').': '.$buttonUrl;
        }

        $message = [
            $targetType === 'token' ? 'token' : 'topic' => $target,
            'notification' => [
                'title' => mb_strcut("{$this->getLevelIcon()} {$this->title}", 0, 256),
                'body' => mb_strcut($body, 0, 2048),
            ],
            'data' => array_filter([
                'level' => $this->level,
                'url' => $clickUrl,
            ]),
        ];

        if ($clickUrl && str_starts_with($clickUrl, 'https://')) {
            $message['webpush'] = ['fcm_options' => ['link' => $clickUrl]];
        }

        return ['message' => $message];
    }
}
