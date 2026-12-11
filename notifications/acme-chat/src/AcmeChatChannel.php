<?php

namespace Modules\Acme\Chat;

use App\Platform\Contracts\DeliversNotificationRules;
use App\Platform\Contracts\NotificationChannel;
use App\Platform\Modules\Settings\ModuleSettingField;
use App\Platform\Notifications\NotificationDeliveryException;
use App\Platform\Notifications\NotificationMessage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class AcmeChatChannel implements NotificationChannel, DeliversNotificationRules
{
    public function identifier(): string
    {
        return 'acme/chat';
    }

    public function ruleFields(): array
    {
        return [
            new ModuleSettingField(key: 'webhook_url', type: 'password', label: 'Webhook URL', required: true, max: 500),
            new ModuleSettingField(key: 'recipient', type: 'text', label: 'Channel', description: 'Optional, for example #ops.'),
        ];
    }

    public function send(string $recipient, string $template, array $payload = []): void
    {
        $message = NotificationMessage::fromPayload($payload);
        $url = (string) $message->setting('webhook_url', '');
        if (! str_starts_with($url, 'https://hooks.acme-chat.test/')) {
            throw NotificationDeliveryException::permanent('The webhook URL is not an Acme Chat address.');
        }

        try {
            $response = Http::timeout(10)->withoutRedirecting()->post($url, array_filter([
                'channel' => $recipient,
                'title' => $message->title,
                'text' => $message->body,
                'link' => $message->url,
                'color' => ['info' => 'blue', 'warning' => 'orange', 'critical' => 'red'][$message->level],
            ]));
        } catch (ConnectionException $e) {
            throw NotificationDeliveryException::retryable('Acme Chat did not answer.', $e);
        }
        if ($response->status() === 429 || $response->serverError()) {
            throw NotificationDeliveryException::retryable('Acme Chat is unavailable (HTTP '.$response->status().').');
        }
        if ($response->failed()) {
            throw NotificationDeliveryException::permanent('Acme Chat refused the message (HTTP '.$response->status().'): check the webhook URL.');
        }
    }
}
