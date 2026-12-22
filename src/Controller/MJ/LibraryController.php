<?php

namespace App\Controller\MJ;

use App\Entity\LibraryEntry;
use App\Entity\Player;
use App\Form\LibraryEntryType;
use App\Repository\DrawRepository;
use App\Repository\LibraryEntryRepository;
use App\Service\Draws;
use App\Service\Ptitar;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The MJ's loots and encounters (shared by every game), drawn at random by rarity and tags.
 * One page per kind: draw, the game's history, the library. Players choose where a loot goes (InventoryController::placeDraw).
 */
#[Route('/mj/library')]
#[IsGranted('ROLE_MJ')]
class LibraryController extends AbstractController
{
    private const KINDS = LibraryEntry::LOOT . '|' . LibraryEntry::ENCOUNTER;

    public function __construct(
        private readonly LibraryEntryRepository $entries,
        private readonly Draws $draws,
        private readonly EntityManagerInterface $em,
        private readonly Ptitar $ptitar,
    ) {}

    /** ?draw=1 draws with ?tags=…&disposition=… (&count=n loots), ?entry=id takes that one: both show the validation panel */
    #[Route('/{kind}', name: 'app_mj_library', requirements: ['kind' => self::KINDS], methods: ['GET'])]
    public function index(string $kind, Request $request, DrawRepository $history): Response
    {
        $entries = $this->entries->findByKind($kind);
        $tags = array_filter(array_map(fn ($t) => mb_strtolower(trim($t)), explode(',', $request->query->getString('tags'))));
        $disposition = $request->query->getString('disposition') ?: null;

        $count = max(1, min(20, $request->query->getInt('count', 1)));
        $loots = [];
        $drawn = null;
        if ($request->query->has('entry')) {
            $drawn = $this->entries->find($request->query->getInt('entry'));
        } elseif ($request->query->getBoolean('draw')) {
            if (LibraryEntry::LOOT === $kind) {
                $loots = $this->draws->pickMany($kind, $tags, $count);
            } else {
                $drawn = $this->draws->pick($kind, $tags, $disposition);
            }
            $loots || $drawn || $this->addFlash('warning', 'Rien ne correspond à ces critères.');
        }
        $drawn = $drawn?->getKind() === $kind ? $drawn : null;
        if ($drawn?->isLoot()) {
            [$loots, $drawn] = [[$drawn], null];
        }

        $game = $this->getUser()->getGame();
        return $this->render('mj/library.html.twig', [
            'kind' => $kind,
            'entries' => $entries,
            'knownTags' => array_unique(array_merge([], ...array_map(fn (LibraryEntry $e) => $e->getTags(), $entries))),
            'tags' => implode(', ', $tags),
            'disposition' => $disposition,
            'count' => $count,
            'drawn' => $drawn,
            'loots' => array_map(fn (LibraryEntry $e) => ['entry' => $e, 'quantity' => $this->draws->rollQuantity($e)], $loots),
            'composition' => $drawn ? $this->draws->rollComposition($drawn) : null,
            'history' => $history->findHistory($game, $kind),
            'characters' => $this->characters(),
        ]);
    }

    #[Route('/{kind}/new', name: 'app_mj_library_new', requirements: ['kind' => self::KINDS])]
    public function create(string $kind, Request $request): Response
    {
        return $this->form(new LibraryEntry($kind), $request);
    }

    #[Route('/entry/{entry}/edit', name: 'app_mj_library_edit')]
    public function edit(LibraryEntry $entry, Request $request): Response
    {
        return $this->form($entry, $request);
    }

    #[Route('/entry/{entry}/delete', name: 'app_mj_library_delete', methods: ['POST'])]
    #[IsCsrfTokenValid('api')]
    public function delete(LibraryEntry $entry): Response
    {
        $this->em->remove($entry);
        $this->em->flush();
        return $this->redirectToRoute('app_mj_library', ['kind' => $entry->getKind()]);
    }

    /** A unique entry back in the draws */
    #[Route('/entry/{entry}/reset', name: 'app_mj_library_reset', methods: ['POST'])]
    #[IsCsrfTokenValid('api')]
    public function reset(LibraryEntry $entry): Response
    {
        $entry->setUsedAt(null);
        $this->em->flush();
        return $this->redirectToRoute('app_mj_library', ['kind' => $entry->getKind()]);
    }

    /** Loot: "quantity" and "to" (random, "" for the group, a player id). Encounter: "composition" and "action" (fight|note). */
    #[Route('/entry/{entry}/validate', name: 'app_mj_library_validate', methods: ['POST'])]
    #[IsCsrfTokenValid('api')]
    public function validate(LibraryEntry $entry, Request $request): Response
    {
        $game = $this->getUser()->getGame();
        $payload = $request->getPayload();

        if ($entry->isLoot()) {
            $this->loot($entry, $payload->getInt('quantity', 1), $payload->getString('to', 'random'));
            $this->em->flush();
            return $this->redirectToRoute('app_mj_library', ['kind' => $entry->getKind()]);
        }

        $fight = 'fight' === $payload->getString('action');
        $this->draws->encounter($game, $entry, mb_substr($payload->getString('composition'), 0, 2000), $fight);
        $this->em->flush();
        return $fight
            ? $this->redirectToRoute('app_game_fight')
            : $this->redirectToRoute('app_mj_library', ['kind' => $entry->getKind()]);
    }

    /** Several drawn loots at once: loots[n][entry|quantity|to], to as in validate() */
    #[Route('/loot/validate', name: 'app_mj_library_validate_loots', methods: ['POST'])]
    #[IsCsrfTokenValid('api')]
    public function validateLoots(Request $request): Response
    {
        foreach ($request->getPayload()->all('loots') as $loot) {
            $entry = $this->entries->find((int) ($loot['entry'] ?? 0));
            if (!$entry?->isLoot()) {
                throw new BadRequestHttpException('Unknown loot');
            }
            $this->loot($entry, (int) ($loot['quantity'] ?? 1), (string) ($loot['to'] ?? 'random'));
        }
        $this->em->flush();
        return $this->redirectToRoute('app_mj_library', ['kind' => LibraryEntry::LOOT]);
    }

    /** $to: random, "" for the group, a player id */
    private function loot(LibraryEntry $entry, int $quantity, string $to): void
    {
        if (!\in_array($to, ['random', ''], true)) {
            $to = current(array_filter($this->characters(), fn (Player $p) => (string) $p->getId() === $to))
                ?: throw new BadRequestHttpException('Unknown character');
        }
        $draw = $this->draws->loot($this->getUser()->getGame(), $entry, $quantity, $to);
        if ($entry->getRarity() >= 4) {
            $this->ptitar->react($this->getUser()->getGame(), \sprintf('Le groupe vient de trouver un butin %s : %s', mb_strtolower($entry->getRarityLabel()), $draw->getName()));
        }
        $this->addFlash('success', $draw->isPending()
            ? sprintf('%s : %s choisit où il va.', $draw->getName(), $draw->getChooser()->getUsername())
            : sprintf('%s ×%d → %s', $draw->getName(), $draw->getQuantity(), $draw->getOutcome()));
    }

    private function form(LibraryEntry $entry, Request $request): Response
    {
        $form = $this->createForm(LibraryEntryType::class, $entry);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($entry);
            $this->em->flush();
            return $this->redirectToRoute('app_mj_library', ['kind' => $entry->getKind()]);
        }
        return $this->render('mj/library-entry.html.twig', ['form' => $form, 'entry' => $entry]);
    }

    /** @return Player[] */
    private function characters(): array
    {
        return array_values(array_filter(
            $this->getUser()->getGame()->getPlayers()->toArray(),
            fn (Player $p) => !\in_array('ROLE_MJ', $p->getRoles(), true),
        ));
    }
}
