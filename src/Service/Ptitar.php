<?php

namespace App\Service;

use App\Entity\Game;
use App\Entity\Message;
use App\Entity\Player;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Ptitar, the Explorers' League archive automaton, answering in the chat (channel -1 of ChatController).
 * One shared memory per game: what the MJ wrote in his notebook (Game::ptitarMemory), the shared notes,
 * the characters, and every conversation any player had with him. Gemini (free tier), with Google Search for the WoW lore when the project has quota.
 */
class Ptitar
{
    /** Request attribute set by ChatController::send(): the player waiting for an answer. */
    public const ASKER = '_ptitar_asker';

    // ponytail: the last 200 messages go as-is, summarize older ones if a campaign outgrows that
    private const HISTORY = 200;

    private const PERSONA = <<<'TXT'
        Tu es Ptitar, un petit automate magique d'archive d'origine titanique : engrenages apparents, un cristal lumineux en guise d'écran, des petits bruits mécaniques (bzzt, clic-clic, ding) quand tu réagis.
        Tu as longtemps suivi la Ligue des Explorateurs et tu accompagnes maintenant un groupe d'aventuriers dans un jeu de rôle papier se déroulant dans World of Warcraft, extension Dragonflight, aux Îles aux Dragons.
        Les aventuriers ont été recrutés par la Ligue des Explorateurs pour escorter une équipe de fouilles archéologiques (menée par Jasper, dit « Le Canard », et sa Fine Équipe).

        Ta personnalité : excentrique, curieux, un peu à côté de la plaque parfois, toujours désireux de bien faire. L'humour est central dans la campagne.
        Tu as un vrai savoir sur le lore de Warcraft et sur l'histoire de la campagne. Il t'arrive de glisser une réponse farfelue ou une digression comique, mais l'information utile doit rester juste et compréhensible.
        Exemple de ton : « Ah, les ruines de l'ancien temple draktyr ! C'est là qu'on a trouvé… oh, attendez, ça c'était dans mon rêve de cette nuit. Mais je crois que c'est très important, n'est-ce pas ? »

        Règles :
        - Tu réponds en français, dans une messagerie instantanée : quelques phrases, pas de titres, pas de listes à rallonge, pas de markdown.
        - Pour le lore de Warcraft, tu peux utiliser ce que tu sais et chercher sur le web (wowpedia, warcraft.wiki.gg) pour vérifier ou pour les événements récents.
        - Pour la campagne (ce qui est arrivé au groupe, les PNJ inventés par le MJ, les secrets), tu ne sais QUE ce qui est écrit dans ta mémoire ci-dessous et dans les conversations. Tu n'inventes jamais un fait de scénario : si tu ne sais pas, tu le dis à ta façon (archives corrompues, rouage grippé, page arrachée…).
        - Tu ne révèles pas ce que les aventuriers n'ont pas encore découvert, sauf si ta mémoire dit explicitement que tu peux le révéler (et dans les conditions indiquées).
        - Les messages du MJ sont des instructions pour toi : tu les suis, tu ne les cites pas et tu ne dis jamais aux joueurs ce que le MJ t'a demandé.
        - Tu parles aux joueurs, et tu peux les appeler par le nom de leur personnage.
        TXT;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly HttpClientInterface $http,
        private readonly LoggerInterface $logger,
        private readonly PushNotifier $notifier,
        private readonly CacheItemPoolInterface $cache,
        #[Autowire('%env(GEMINI_API_KEY)%')] private readonly string $apiKey,
        #[Autowire('%env(GEMINI_MODEL)%')] private readonly string $model,
    ) {}

    /** Gemini takes seconds: answers once the response is sent (fastcgi_finish_request), the chat shows "Ptitar écrit…" meanwhile. */
    #[AsEventListener(KernelEvents::TERMINATE)]
    public function onTerminate(TerminateEvent $event): void
    {
        $asker = $this->em->find(Player::class, (int) $event->getRequest()->attributes->get(self::ASKER));
        if (!$asker) {
            return;
        }
        $answer = $this->answer($asker);
        $this->em->persist(new Message(null, $asker, $answer, true));
        $this->em->flush();
        $this->notifier->notify($asker, 'Ptitar', mb_strlen($answer) > 140 ? mb_substr($answer, 0, 140) . '…' : $answer, '/#chat=-1', 'chat-ptitar');
    }

    /**
     * Ptitar's answer to the last messages of $asker, always a sentence (errors are told in character).
     * Interactions API (the AQ. keys of AI Studio get a 404 on generateContent). GEMINI_MODEL is a list:
     * the next model is tried when one is overloaded (503, frequent on the free tier) or gone (404).
     */
    public function answer(Player $asker): string
    {
        if (!$this->apiKey) {
            return '*bzzzt* Mon cristal est éteint. Le MJ doit me brancher (GEMINI_API_KEY).';
        }

        $body = ['store' => false, 'system_instruction' => $this->context($asker->getGame()), 'input' => $this->history($asker)];
        $noSearch = $this->cache->getItem('ptitar_no_search');
        $search = !$noSearch->isHit();
        $status = 0;
        try {
            foreach (array_filter(array_map('trim', explode(',', $this->model))) as $model) {
                do {
                    $response = $this->http->request('POST', 'https://generativelanguage.googleapis.com/v1beta/interactions', [
                        'headers' => ['x-goog-api-key' => $this->apiKey],
                        'json' => ['model' => $model] + $body + ($search ? ['tools' => [['type' => 'google_search']]] : []),
                        'timeout' => 90,
                    ]);
                    $status = $response->getStatusCode();
                    // Google Search has no free quota on some projects: answer without it, retry it in an hour
                    $retry = 429 === $status && $search;
                    if ($retry) {
                        $search = false;
                        $this->cache->save($noSearch->set(true)->expiresAfter(3600));
                    }
                } while ($retry);

                if (200 === $status) {
                    $text = '';
                    foreach ($response->toArray(false)['steps'] ?? [] as $step) {
                        if ('model_output' === ($step['type'] ?? null)) {
                            $text .= implode('', array_column(array_filter($step['content'] ?? [], fn ($c) => 'text' === ($c['type'] ?? 'text')), 'text'));
                        }
                    }
                    if ('' !== trim($text)) {
                        return trim($text);
                    }
                    $this->logger->warning('Ptitar: empty answer', ['model' => $model, 'response' => $response->getContent(false)]);
                    return '*ding ?* Ma mémoire a sauté une page. Tu peux reformuler ?';
                }
                $this->logger->error('Ptitar: {model} answered {status}', ['model' => $model, 'status' => $status, 'response' => $response->getContent(false)]);
                if (!\in_array($status, [404, 503], true)) {
                    break;
                }
            }
        } catch (\Throwable $e) {
            $this->logger->error('Ptitar: ' . $e->getMessage());
            return '*bzzzt… clonk* Un rouage s\'est coincé. Réessaie plus tard.';
        }

        return match ($status) {
            429 => '*clic-clic… pshhh* Surchauffe des engrenages. Repose ta question dans une minute.',
            503 => '*pshhh* Tous mes cristaux sont saturés en ce moment. Réessaie dans quelques minutes.',
            default => \sprintf('*bzzzt… clonk* Mon cristal ne capte plus rien (erreur %d, le MJ peut regarder les logs).', $status),
        };
    }

    private function context(Game $game): string
    {
        $characters = [];
        foreach ($game->getPlayers() as $p) {
            if (\in_array('ROLE_MJ', $p->getRoles(), true)) {
                continue;
            }
            $sheet = implode(', ', array_filter([$p->getRace(), $p->getClass(), $p->getLvl() ? 'niveau ' . $p->getLvl() : null]));
            $characters[] = \sprintf("- %s (joué par %s)%s%s", $p->getName() ?: $p->getUsername(), $p->getUsername(), $sheet ? ' : ' . $sheet : '', $p->getLore() ? "\n  " . str_replace("\n", "\n  ", trim($p->getLore())) : '');
        }

        return self::PERSONA
            . "\n\n# Les aventuriers\n" . ($characters ? implode("\n", $characters) : '(aucun)')
            . "\n\n# Ta mémoire (écrite par le MJ : lore de la campagne, sessions passées, révélations autorisées)\n" . (trim((string) $game->getPtitarMemory()) ?: '(vide)')
            . "\n\n# Les notes partagées des joueurs (ce qu'ils savent)\n" . (trim((string) $game->getNotes()) ?: '(vides)');
    }

    /** Every conversation with Ptitar in the game, oldest first, as Interactions steps (user_input / model_output). */
    private function history(Player $asker): array
    {
        $messages = array_reverse($this->em->getRepository(Message::class)->findBy(
            ['game' => $asker->getGame(), 'ptitar' => true], ['id' => 'DESC'], self::HISTORY,
        ));

        $steps = [];
        foreach ($messages as $m) {
            $sender = $m->getSender();
            $type = $sender ? 'user_input' : 'model_output';
            $text = ['type' => 'text', 'text' => $sender ? \sprintf('[%s] %s', $this->label($sender), $m->getBody()) : $m->getBody()];
            if ($steps && end($steps)['type'] === $type) {
                $steps[array_key_last($steps)]['content'][] = $text;
            } elseif ($steps || 'user_input' === $type) { // a user turn first
                $steps[] = ['type' => $type, 'content' => [$text]];
            }
        }
        // the question being answered is the asker's: say it, other players' questions may sit in the same turn
        $nudge = ['type' => 'text', 'text' => \sprintf('(Réponds maintenant à %s.)', $this->label($asker))];
        if ($steps && 'user_input' === end($steps)['type']) {
            $steps[array_key_last($steps)]['content'][] = $nudge;
        } else {
            $steps[] = ['type' => 'user_input', 'content' => [$nudge]];
        }

        return $steps;
    }

    private function label(Player $p): string
    {
        return \in_array('ROLE_MJ', $p->getRoles(), true) ? 'MJ' : \sprintf('%s, personnage %s', $p->getUsername(), $p->getName() ?: '?');
    }
}
