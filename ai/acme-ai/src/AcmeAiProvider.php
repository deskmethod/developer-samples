<?php

namespace Modules\Acme\Ai;

use App\Platform\Ai\AiChatMessage;
use App\Platform\Ai\AiChatResponse;
use App\Platform\Ai\AiConnection;
use App\Platform\Ai\AiConnectionTest;
use App\Platform\Ai\AiException;
use App\Platform\Ai\Support\AbstractAiProvider;
use App\Platform\Http\RemoteHttp;
use Illuminate\Http\Client\PendingRequest;

class AcmeAiProvider extends AbstractAiProvider
{
    public static function definition(): array
    {
        return ['models' => ['acme-large', 'acme-small']];
    }

    public function complete(AiConnection $connection, array $messages, string $system): AiChatResponse
    {
        $response = $this->api($connection)->post('chat', [
            'model' => $connection->model,
            'system' => $system,
            'messages' => array_map(fn (AiChatMessage $message) => ['role' => $message->role, 'content' => $message->content], $messages),
        ]);
        if ($response->failed()) {
            throw new AiException('Acme AI refused the request (HTTP '.$response->status().').');
        }

        return new AiChatResponse((string) $response->json('text'), $connection->model, (int) $response->json('usage.input'), (int) $response->json('usage.output'));
    }

    public function test(AiConnection $connection): AiConnectionTest
    {
        $ok = $this->api($connection)->get('models')->successful();

        return new AiConnectionTest($ok, $ok ? 'Acme AI accepted the API key.' : 'Acme AI refused the API key.');
    }

    /** Recorded in the module call log (scope `<driver>:<connection id>`). */
    private function api(AiConnection $connection): PendingRequest
    {
        return app(RemoteHttp::class)->logged('acme-ai:'.$connection->id)->baseUrl('https://api.acme-ai.test/v1')->withToken((string) $connection->credential('api_key'))->timeout(120);
    }
}
