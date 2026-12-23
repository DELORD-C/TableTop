<?php

namespace App\Controller;

use App\Entity\Player;
use App\Security\GameVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Notebooks: "shared" (the table), "mj" (MJ only), "ptitar" (MJ only: what Ptitar knows), "mine" (each player's own, private),
 * "lore" (a character's story, Player::lore: its player and the MJ; Ptitar reads it).
 * Autosaved while typing (templates/notes.html.twig, data-action-input in assets/js/actions.js).
 */
#[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
class NotesController extends AbstractController
{
    #[Route('/notes', name: 'app_game_notes', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $books = ['shared' => 'Partagées'] + ($this->isGranted('ROLE_MJ') ? ['mj' => 'Privées MJ', 'ptitar' => 'Mémoire de Ptitar', 'lore' => 'Lore des personnages'] : ['mine' => 'Mes notes', 'lore' => 'Lore du personnage']);
        $book = $request->query->get('book', 'shared');

        // the MJ reads and writes every character's, a player their own
        $characters = $this->isGranted('ROLE_MJ')
            ? $this->getUser()->getGame()->getPlayers()->filter(fn (Player $p) => !\in_array('ROLE_MJ', $p->getRoles(), true))
            : [$this->getUser()];

        return $this->render('notes.html.twig', [
            'characters' => $characters,
            'books' => $books,
            'book' => isset($books[$book]) ? $book : 'shared',
        ]);
    }

    #[Route('/api/notes/lore/{player}', methods: ['POST'])]
    #[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    #[IsGranted(GameVoter::EDIT, 'player')]
    public function lore(Player $player, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $player->setLore($this->text($request));
        $em->flush();
        return $this->json(true);
    }

    #[Route('/api/notes/{book}', requirements: ['book' => 'shared|mj|ptitar|mine'], methods: ['POST'])]
    #[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function save(string $book, Request $request, EntityManagerInterface $em): JsonResponse
    {
        /** @var Player $user */
        $user = $this->getUser();
        $text = $this->text($request);
        match ($book) {
            'shared' => $user->getGame()->setNotes($text),
            'mj' => $this->isGranted('ROLE_MJ') ? $user->getGame()->setMjNotes($text) : throw new NotFoundHttpException(),
            'ptitar' => $this->isGranted('ROLE_MJ') ? $user->getGame()->setPtitarMemory($text) : throw new NotFoundHttpException(),
            'mine' => $user->setNotes($text),
        };
        $em->flush();
        return $this->json(true);
    }

    private function text(Request $request): ?string
    {
        return mb_substr($request->getPayload()->getString('text'), 0, 100000) ?: null;
    }
}
