<?php

namespace App\Controller;

use App\Entity\Combatant;
use App\Entity\Encounter;
use App\Entity\PNJ;
use App\Entity\PushSubscription;
use App\Repository\EncounterRepository;
use App\Security\GameVoter;
use App\Service\EncounterManager;
use App\Service\Ptitar;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Fight actions. Pages re-render from the server after each call (assets/js/live.js),
 * so these only answer with a small JSON status.
 */
#[Route('/api')]
#[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
#[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', methods: ['POST'], tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
class EncounterController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly EncounterManager $manager,
        private readonly Ptitar $ptitar,
    ) {}

    #[Route('/encounter/start', methods: ['POST'])]
    #[IsGranted('ROLE_MJ')]
    public function start(Request $request, EncounterRepository $repository): JsonResponse
    {
        $game = $this->getUser()->getGame();
        if ($repository->findRunning($game)) {
            throw new BadRequestHttpException('Un combat est déjà en cours.');
        }
        $name = trim($request->getPayload()->getString('name')) ?: 'Combat du ' . date('d/m H:i');
        $this->em->persist($this->manager->start($game, mb_substr($name, 0, 255)));
        return $this->done();
    }

    #[Route('/encounter/{encounter}/end', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'encounter')]
    public function end(Encounter $encounter): JsonResponse
    {
        $encounter->addLog('Fin du combat');
        $this->clear($encounter);
        $encounter->end();
        return $this->done();
    }

    /** Removes a fight and its whole journal; a running one stops the combat music too. */
    #[Route('/encounter/{encounter}/delete', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'encounter')]
    public function delete(Encounter $encounter): JsonResponse
    {
        if (!$encounter->getEndedAt()) {
            $encounter->getGame()->setAmbiance('chill');
            $this->clear($encounter);
        }
        $encounter->setCurrent(null); // break the encounter <-> combatant FK cycle before the delete
        $this->em->remove($encounter);
        return $this->done();
    }

    #[Route('/encounter/{encounter}/players', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'encounter')]
    public function addPlayers(Encounter $encounter, Request $request): JsonResponse
    {
        $id = $request->getPayload()->getInt('player');
        foreach ($encounter->getGame()->getPlayers() as $player) {
            if (!\in_array('ROLE_MJ', $player->getRoles(), true) && (!$id || $player->getId() === $id)) {
                $this->manager->addPlayer($encounter, $player);
            }
        }
        return $this->done();
    }

    #[Route('/encounter/{encounter}/pnj/{pnj}', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'encounter')]
    #[IsGranted(GameVoter::EDIT, 'pnj')]
    public function addPnj(Encounter $encounter, PNJ $pnj, Request $request): JsonResponse
    {
        $this->manager->addPnj($encounter, $pnj, $request->getPayload()->getInt('count', 1));
        return $this->done();
    }

    #[Route('/encounter/{encounter}/sort', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'encounter')]
    public function sort(Encounter $encounter): JsonResponse
    {
        $this->manager->sort($encounter);
        return $this->done();
    }

    #[Route('/encounter/{encounter}/order', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'encounter')]
    public function order(Encounter $encounter, Request $request): JsonResponse
    {
        $this->manager->reorder($encounter, explode(',', $request->getPayload()->getString('ids')));
        return $this->done();
    }

    #[Route('/encounter/{encounter}/next', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'encounter')]
    public function next(Encounter $encounter, Request $request): JsonResponse
    {
        return $this->done($this->manager->next($encounter, $this->expected($request)));
    }

    #[Route('/encounter/{encounter}/previous', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'encounter')]
    public function previous(Encounter $encounter): JsonResponse
    {
        $this->manager->previous($encounter);
        return $this->done();
    }

    /** A player hands the turn over. Only works while it is their turn. */
    #[Route('/encounter/{encounter}/end-turn', methods: ['POST'])]
    #[IsGranted(GameVoter::VIEW, 'encounter')]
    public function endTurn(Encounter $encounter, Request $request): JsonResponse
    {
        $current = $encounter->getCurrent();
        if (!$current || $current->getPlayer() !== $this->getUser() || $encounter->getEndedAt()) {
            return $this->done(false);
        }
        $encounter->addLog($current->getName() . ' termine son tour');
        return $this->done($this->manager->next($encounter, $this->expected($request)));
    }

    /** MJ on anyone, a player on themself. */
    #[Route('/combatant/{combatant}/hp', methods: ['POST'])]
    #[IsGranted(GameVoter::VIEW, 'combatant')]
    public function hp(Combatant $combatant, Request $request): JsonResponse
    {
        if (!$this->isGranted('ROLE_MJ') && $combatant->getPlayer() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }
        // form: amount + sign (damage/heal buttons), or a raw delta
        $payload = $request->getPayload();
        $delta = $payload->has('amount')
            ? abs($payload->getInt('amount')) * ($payload->getInt('sign') < 0 ? -1 : 1)
            : $payload->getInt('delta');
        $before = $combatant->getHp();
        $hp = $combatant->changeHp($delta);
        $delta = $hp - $before; // clamped
        if ($delta && $this->isGranted('ROLE_MJ')) {
            $combatant->getEncounter()->logHp($combatant, $delta);
        }
        $this->react($combatant, $before, $hp);
        return $this->done($hp);
    }

    /** Ptitar speaks up on a character down (always), a big hit on a character, or the last visible enemy down. */
    private function react(Combatant $combatant, int $before, int $hp): void
    {
        $game = $combatant->getEncounter()->getGame();
        $name = $combatant->getName();
        if ($combatant->getPlayer()) {
            if ($hp <= 0 && $before > 0) {
                $this->ptitar->react($game, "$name vient de tomber à 0 PV, au sol, peut-être mort", true);
            } elseif ($before - $hp >= $combatant->getHpMax() / 2 && $combatant->getHpMax() > 0) {
                $this->ptitar->react($game, \sprintf('%s vient de perdre %d PV d\'un coup (il lui en reste %d sur %d)', $name, $before - $hp, $hp, $combatant->getHpMax()));
            }
        } elseif ($hp <= 0 && $before > 0 && !$combatant->isHidden()
            && !$combatant->getEncounter()->getCombatants()->exists(fn ($i, Combatant $c) => !$c->getPlayer() && !$c->isHidden() && !$c->isDefeated())) {
            $this->ptitar->react($game, "Le dernier ennemi, $name, vient d'être éliminé : le combat est gagné");
        }
    }

    #[Route('/combatant/{combatant}/initiative', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'combatant')]
    public function initiative(Combatant $combatant, Request $request): JsonResponse
    {
        $combatant->setInitiative($request->getPayload()->getInt('value'));
        if (0 === $combatant->getEncounter()->getRound()) {
            $this->manager->sort($combatant->getEncounter());
        }
        return $this->done();
    }

    #[Route('/combatant/{combatant}/hidden', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'combatant')]
    public function hidden(Combatant $combatant): JsonResponse
    {
        $combatant->setHidden(!$combatant->isHidden());
        return $this->done();
    }

    /**
     * Anyone on a combatant they see: "state" (a key of Game::getConditions) or "name" (a state written on the spot),
     * "rounds" (empty: the state's default, 0: until removed).
     */
    #[Route('/combatant/{combatant}/condition', methods: ['POST'])]
    #[IsGranted(GameVoter::VIEW, 'combatant')]
    public function addCondition(Combatant $combatant, Request $request): JsonResponse
    {
        $this->denyHidden($combatant);
        $payload = $request->getPayload();
        $state = $payload->getString('state');
        $state = '' !== $state
            ? $combatant->getGame()->getConditions()[$state] ?? throw new BadRequestHttpException('État inconnu')
            : ['name' => $payload->getString('name')];
        $state['name'] = mb_substr(trim($state['name']), 0, 40);
        if ('' === $state['name']) {
            throw new BadRequestHttpException('Nom manquant');
        }
        $rounds = '' === $payload->getString('rounds') ? null : $payload->getInt('rounds');
        $combatant->addCondition($state, $rounds);
        $rounds = $combatant->getConditions()[array_key_last($combatant->getConditions())]['rounds'];
        $combatant->getEncounter()->addLog(sprintf('%s : %s%s', $combatant->getName(), $state['name'], $rounds ? " ($rounds tours)" : ''), $combatant->isHidden() ? null : '');
        return $this->done();
    }

    #[Route('/combatant/{combatant}/condition/{index}/remove', requirements: ['index' => '\d+'], methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'combatant')]
    #[IsGranted('ROLE_MJ')]
    public function removeCondition(Combatant $combatant, int $index): JsonResponse
    {
        if ($name = $combatant->removeCondition($index)) {
            $combatant->getEncounter()->addLog(sprintf('%s : fin de « %s »', $combatant->getName(), $name), $combatant->isHidden() ? null : '');
        }
        return $this->done();
    }

    /** Players act on what they see only */
    private function denyHidden(Combatant $combatant): void
    {
        if (!$this->isGranted('ROLE_MJ') && ($combatant->isHidden() || $combatant->getEncounter()->getEndedAt())) {
            throw $this->createAccessDeniedException();
        }
    }

    /** States end with the fight: players get their stats back */
    private function clear(Encounter $encounter): void
    {
        foreach ($encounter->getCombatants() as $combatant) {
            $combatant->clearConditions();
        }
    }

    #[Route('/combatant/{combatant}/attack', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'combatant')]
    public function attack(Combatant $combatant): JsonResponse
    {
        return $this->done($this->manager->attack($combatant));
    }

    #[Route('/combatant/{combatant}/test', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'combatant')]
    public function test(Combatant $combatant, Request $request): JsonResponse
    {
        $stat = $request->getPayload()->getString('stat');
        if (!$combatant->getPnj() || !isset(\App\Entity\Player::TEST_STATS[$stat])) {
            throw new BadRequestHttpException('Test impossible');
        }
        return $this->done($this->manager->test($combatant, $stat));
    }

    #[Route('/combatant/{combatant}/remove', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'combatant')]
    public function remove(Combatant $combatant): JsonResponse
    {
        $combatant->clearConditions();
        $combatant->getEncounter()->removeCombatant($combatant);
        return $this->done();
    }

    /** Stores the browser's push subscription (assets/js/push.js) for the current player. */
    #[Route('/push/subscribe', methods: ['POST'])]
    public function subscribe(Request $request): JsonResponse
    {
        $payload = $request->getPayload();
        $endpoint = $payload->getString('endpoint');
        if (!str_starts_with($endpoint, 'https://')) {
            throw new BadRequestHttpException('Endpoint invalide');
        }

        $repository = $this->em->getRepository(PushSubscription::class);
        $subscription = $repository->findOneBy(['endpointHash' => hash('sha256', $endpoint)]);
        if ($subscription) {
            $subscription->setPlayer($this->getUser()); // same device, other account
        } else {
            $this->em->persist(new PushSubscription($this->getUser(), $endpoint, $payload->getString('p256dh'), $payload->getString('auth')));
        }
        return $this->done();
    }

    private function expected(Request $request): ?int
    {
        return $request->getPayload()->getInt('expected') ?: null;
    }

    private function done(mixed $result = true): JsonResponse
    {
        $this->em->flush();
        return $this->json($result);
    }
}
