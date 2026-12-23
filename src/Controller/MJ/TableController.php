<?php

namespace App\Controller\MJ;

use App\Entity\Game;
use App\Entity\Player;
use App\Entity\PNJ;
use App\Repository\ChangeRequestRepository;
use App\Repository\EncounterRepository;
use App\Repository\PNJRepository;
use App\DataClass\WowIcons;
use App\Service\PushNotifier;
use App\Service\Progression;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** MJ tools: table dashboard, bestiary import / export, full game export. */
#[Route('/mj')]
#[IsGranted('ROLE_MJ')]
class TableController extends AbstractController
{
    #[Route('/dashboard', name: 'app_mj_dashboard')]
    public function dashboard(EncounterRepository $encounters, ChangeRequestRepository $requests): Response
    {
        $game = $this->game();
        $conditions = [];
        foreach ($encounters->findRunning($game)?->getCombatants() ?? [] as $combatant) {
            if ($combatant->getPlayer()) {
                $conditions[$combatant->getPlayer()->getId()] = $combatant->getConditions();
            }
        }
        $pending = [];
        foreach ($requests->findForGame($game) as $request) {
            $pending[$request->getPlayer()->getId()][] = $request;
        }

        return $this->render('mj/dashboard.html.twig', [
            'players' => $game->getPlayers()->filter(fn (Player $p) => !\in_array('ROLE_MJ', $p->getRoles(), true)),
            'conditions' => $conditions,
            'pending' => $pending,
        ]);
    }

    #[Route('/pnj/export', name: 'app_mj_pnj_export')]
    public function exportBestiary(PNJRepository $pnjs): JsonResponse
    {
        return $this->download(array_map($this->pnjToArray(...), $pnjs->findBy(['game' => $this->game()], ['name' => \SortDirection::Ascending])), 'bestiaire');
    }

    /** JSON from exportBestiary (or a hand-written list of {name, PVM, speed, hit, dmgDice, dmgFixed, strength, intel, social, perception, note, icon}) */
    #[Route('/pnj/import', name: 'app_mj_pnj_import', methods: ['POST'])]
    #[IsCsrfTokenValid('bestiary-import')]
    public function importBestiary(Request $request, EntityManagerInterface $em): Response
    {
        $file = $request->files->get('file');
        $data = $file && $file->getSize() < 1_000_000 ? json_decode((string) file_get_contents($file->getPathname()), true) : null;
        if (!\is_array($data) || !array_is_list($data)) {
            $this->addFlash('danger', 'Fichier invalide : il faut une liste JSON de PNJ.');
            return $this->redirectToRoute('app_mj_pnj_list');
        }

        $imported = 0;
        foreach (\array_slice($data, 0, 500) as $row) {
            $name = \is_array($row) ? trim((string) ($row['name'] ?? '')) : '';
            if ('' === $name) {
                continue;
            }
            $pvm = max(1, (int) ($row['PVM'] ?? $row['PV'] ?? 10));
            $pnj = (new PNJ())
                ->setName(mb_substr($name, 0, 255))
                ->setPVM($pvm)
                ->setPV($pvm)
                ->setSpeed((int) ($row['speed'] ?? 0))
                ->setNote(isset($row['note']) ? mb_substr((string) $row['note'], 0, 10000) : null)
                ->setDmgDice(isset($row['dmgDice']) ? (string) $row['dmgDice'] : null)
                ->setDmgFixed(isset($row['dmgFixed']) ? (int) $row['dmgFixed'] : null)
                ->setHit(isset($row['hit']) ? (int) $row['hit'] : null)
                ->setStrength((int) ($row['strength'] ?? 50))
                ->setIntel((int) ($row['intel'] ?? 50))
                ->setSocial((int) ($row['social'] ?? 50))
                ->setPerception((int) ($row['perception'] ?? 50))
                ->setIcon(\in_array($row['icon'] ?? null, array_merge(...array_values(WowIcons::PNJS)), true) ? $row['icon'] : WowIcons::guessPnj($name))
                ->setGame($this->game());
            $em->persist($pnj);
            ++$imported;
        }
        $em->flush();
        $this->addFlash('success', $imported . ' PNJ importés.');
        return $this->redirectToRoute('app_mj_pnj_list');
    }

    /** The whole group gains a level: players get a push, open pages play the animation (assets/js/levelup.js) */
    #[Route('/level-up', name: 'app_mj_level_up', methods: ['POST'])]
    #[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function levelUp(EntityManagerInterface $em, PushNotifier $push, Progression $progression): JsonResponse
    {
        $before = array_map($progression->snapshot(...), $this->game()->getPlayers()->toArray());
        $game = $this->game()->levelUp();
        foreach ($game->getPlayers() as $i => $player) {
            $progression->apply($player, $before[$i]);
        }
        $em->flush();
        foreach ($game->getPlayers() as $player) {
            if (!\in_array('ROLE_MJ', $player->getRoles(), true)) {
                $push->notify($player, 'Niveau ' . $game->getLevel() . ' !', 'Le groupe gagne un niveau.' . ($player->getWaitingChoices() ? ' Choix en attente sur ta fiche.' : ''), '/character', 'tabletop-level');
            }
        }

        return $this->json($game->getLevel());
    }

    /** Long rest: effects that last a number of rests count down (and end), then every character back to full PV, PC and PM, players get a push, open pages play the animation (assets/js/levelup.js) */
    #[Route('/rest', name: 'app_mj_rest', methods: ['POST'])]
    #[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function rest(EntityManagerInterface $em, PushNotifier $push, Progression $progression): JsonResponse
    {
        $game = $this->game()->rest();
        foreach ($game->getPlayers() as $player) {
            $progression->withEffects($player, function () use ($player, $em) {
                foreach ($player->getEffects() as $effect) {
                    if ($effect->rest()) {
                        $player->removeEffect($effect);
                        $em->remove($effect);
                    }
                }
            });
            $player->setPV($player->getPVM() ?? 0)->setPC($player->getPCM())->setPM($player->getPMM());
        }
        $em->flush();
        foreach ($game->getPlayers() as $player) {
            if (!\in_array('ROLE_MJ', $player->getRoles(), true)) {
                $push->notify($player, 'Repos', 'Le groupe se repose : PV, PC et PM au max.', '/character', 'tabletop-rest');
            }
        }

        return $this->json($game->getRests());
    }

    /** Everything of the game except passwords, as one JSON file (backup / archive). */
    #[Route('/export', name: 'app_mj_export')]
    public function exportGame(PNJRepository $pnjs): JsonResponse
    {
        $game = $this->game();
        $inventory = $game->getInventory();

        return $this->download([
            'exportedAt' => (new \DateTimeImmutable())->format(DATE_ATOM),
            'game' => ['name' => $game->getName(), 'level' => $game->getLevel(), 'notes' => $game->getNotes(), 'mjNotes' => $game->getMjNotes(), 'gold' => $inventory?->getMoney()],
            'players' => array_map(fn (Player $p) => [
                'username' => $p->getUsername(),
                'mj' => \in_array('ROLE_MJ', $p->getRoles(), true),
                'name' => $p->getName(), 'race' => $p->getRace(), 'class' => $p->getClass(), 'spec' => $p->getSpec(), 'job' => $p->getJob(),
                'PV' => $p->getPV(), 'PVM' => $p->getPVM(), 'PC' => $p->getPC(), 'PCM' => $p->getPCM(), 'PM' => $p->getPM(), 'PMM' => $p->getPMM(), 'PD' => $p->getPD(),
                'strength' => $p->getStrength(), 'intel' => $p->getIntel(), 'social' => $p->getSocial(), 'perception' => $p->getPerception(), 'speed' => $p->getSpeed(),
                'dmgDice' => $p->getDmgDice(), 'dmgFixed' => $p->getDmgFixed(), 'gold' => $p->getGold(),
                'lore' => $p->getLore(), 'abilities' => array_map(fn ($a) => ['type' => $a->getType(), 'title' => $a->getTitle(), 'description' => $a->getDescription()], [...$p->getAbilities('active'), ...$p->getAbilities('passive')]), 'temp' => $p->getTemp(),
            ], $game->getPlayers()->toArray()),
            'bestiary' => array_map($this->pnjToArray(...), $pnjs->findBy(['game' => $game], ['name' => \SortDirection::Ascending])),
            'inventory' => array_map(fn ($category) => [
                'name' => $category->getName(),
                'items' => array_map(fn ($item) => [
                    'name' => $item->getName(), 'count' => $item->getCount(), 'description' => $item->getDescription(), 'owner' => $item->getOwner()?->getUsername(),
                ], $category->getItems()->toArray()),
            ], $inventory?->getCategories()->toArray() ?? []),
            'maps' => array_map(fn ($map) => [
                'name' => $map->getName(), 'image' => $map->getImage(), 'active' => $map === $game->getActiveMap(),
                'pins' => array_map(fn ($pin) => ['name' => $pin->getName(), 'note' => $pin->getNote(), 'x' => $pin->getX(), 'y' => $pin->getY(), 'color' => $pin->getColor(), 'hidden' => $pin->isHidden()], $map->getPins()->toArray()),
                'tokens' => array_map(fn ($token) => ['name' => $token->getName(), 'x' => $token->getX(), 'y' => $token->getY(), 'hidden' => $token->isHidden()], $map->getTokens()->toArray()),
            ], $game->getMaps()->toArray()),
        ], 'partie-' . $game->getName());
    }

    private function pnjToArray(PNJ $pnj): array
    {
        return [
            'name' => $pnj->getName(), 'PVM' => $pnj->getPVM(), 'speed' => $pnj->getSpeed(), 'hit' => $pnj->getHit(), 'strength' => $pnj->getStrength(), 'intel' => $pnj->getIntel(), 'social' => $pnj->getSocial(), 'perception' => $pnj->getPerception(),
            'dmgDice' => $pnj->getDmgDice(), 'dmgFixed' => $pnj->getDmgFixed(), 'note' => $pnj->getNote(), 'icon' => $pnj->getIcon(),
        ];
    }

    private function download(array $data, string $name): JsonResponse
    {
        $response = new JsonResponse($data, 200, [], false);
        $response->setEncodingOptions(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $filename = preg_replace('/[^a-z0-9-]+/i', '-', $name) . '-' . date('Y-m-d') . '.json';
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $filename));
        return $response;
    }

    private function game(): Game
    {
        return $this->getUser()->getGame();
    }
}
