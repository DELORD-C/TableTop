<?php

namespace App\Service;

use App\Entity\Player;
use App\Entity\PushSubscription;
use Doctrine\ORM\EntityManagerInterface;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Web Push to a player's devices (public/sw.js shows the notification, even when the app is closed).
 * Disabled while VAPID keys are not configured.
 */
class PushNotifier
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
        private readonly RequestStack $requestStack,
        #[Autowire('%env(VAPID_PUBLIC_KEY)%')] private readonly string $publicKey,
        #[Autowire('%env(VAPID_PRIVATE_KEY)%')] private readonly string $privateKey,
    ) {}

    public function getPublicKey(): string
    {
        return $this->publicKey;
    }

    /** ponytail: sent inline (a few hundred ms per device), move to Messenger if games get many devices. */
    public function notify(Player $player, string $title, string $body, string $url = '/', string $tag = 'tabletop-turn'): void
    {
        if (!$this->publicKey || !$this->privateKey) {
            return;
        }

        $subscriptions = $this->em->getRepository(PushSubscription::class)->findBy(['player' => $player]);
        if (!$subscriptions) {
            return;
        }

        $webPush = new WebPush(['VAPID' => [
            'subject' => $this->requestStack->getMainRequest()?->getSchemeAndHttpHost() ?? 'https://localhost',
            'publicKey' => $this->publicKey,
            'privateKey' => $this->privateKey,
        ]], ['TTL' => 300, 'urgency' => 'high']);

        $payload = json_encode(['title' => $title, 'body' => $body, 'url' => $url, 'tag' => $tag]);
        foreach ($subscriptions as $subscription) {
            $webPush->queueNotification(Subscription::create([
                'endpoint' => $subscription->getEndpoint(),
                'keys' => ['p256dh' => $subscription->getP256dh(), 'auth' => $subscription->getAuth()],
            ]), $payload);
        }

        try {
            foreach ($webPush->flush() as $report) {
                if ($report->isSubscriptionExpired()) {
                    foreach ($subscriptions as $subscription) {
                        if ($subscription->getEndpoint() === $report->getEndpoint()) {
                            $this->em->remove($subscription);
                        }
                    }
                } elseif (!$report->isSuccess()) {
                    $this->logger->warning('Web push failed: ' . $report->getReason());
                }
            }
            $this->em->flush();
        } catch (\Throwable $e) {
            // A push failure must never break the turn change that triggered it.
            $this->logger->error('Web push error: ' . $e->getMessage());
        }
    }
}
