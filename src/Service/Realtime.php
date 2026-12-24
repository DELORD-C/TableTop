<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Instant "this game changed" signal through Pusher Channels (no long-running process on the shared hosting).
 * Only the kinds of what changed travel (Combatant, Message...), never game data: the pages fetch it from us
 * (assets/js/realtime.js, live.js, chat.js). Without PUSHER_KEY the pages just keep polling.
 */
class Realtime
{
    /** @var array<int, array<string, true>> game id => kinds changed during this request */
    private array $changes = [];

    public function __construct(
        private readonly HttpClientInterface $http,
        private readonly LoggerInterface $logger,
        #[Autowire('%env(PUSHER_APP_ID)%')] private readonly string $appId,
        #[Autowire('%env(PUSHER_KEY)%')] public readonly string $key,
        #[Autowire('%env(PUSHER_SECRET)%')] private readonly string $secret,
        #[Autowire('%env(PUSHER_CLUSTER)%')] public readonly string $cluster,
        #[Autowire('%kernel.secret%')] private readonly string $appSecret,
    ) {}

    /** Public channel of a game: unguessable name, since it carries only "something changed". */
    public function channel(int $gameId): string
    {
        return 'game-' . substr(hash_hmac('sha256', (string) $gameId, $this->appSecret), 0, 24);
    }

    public function changed(int $gameId, string $kind): void
    {
        $this->changes[$gameId][$kind] = true;
    }

    /** After the response is sent: the players don't wait for Pusher. */
    #[AsEventListener(KernelEvents::TERMINATE)]
    #[AsEventListener(ConsoleEvents::TERMINATE)]
    public function flush(): void
    {
        $changes = $this->changes;
        $this->changes = [];
        if (!$changes || !$this->key) {
            return;
        }
        $batch = [];
        foreach ($changes as $gameId => $kinds) {
            $batch[] = [
                'name' => 'changed',
                'channel' => $this->channel($gameId),
                'data' => json_encode(['kinds' => array_keys($kinds)]),
            ];
        }
        try {
            $this->post('/apps/' . $this->appId . '/batch_events', json_encode(['batch' => $batch]))->getStatusCode();
        } catch (\Throwable $e) {
            $this->logger->warning('Pusher: ' . $e->getMessage()); // the pages' fallback polling still catches it
        }
    }

    /** Pusher REST API signature: https://pusher.com/docs/channels/library_auth_reference/rest-api/ */
    private function post(string $path, string $body): \Symfony\Contracts\HttpClient\ResponseInterface
    {
        $query = http_build_query([
            'auth_key' => $this->key,
            'auth_timestamp' => time(),
            'auth_version' => '1.0',
            'body_md5' => md5($body),
        ]);
        $query .= '&auth_signature=' . hash_hmac('sha256', "POST\n$path\n$query", $this->secret);

        return $this->http->request('POST', 'https://api-' . $this->cluster . '.pusher.com' . $path . '?' . $query, [
            'headers' => ['Content-Type' => 'application/json'],
            'body' => $body,
            'timeout' => 3,
        ]);
    }
}
