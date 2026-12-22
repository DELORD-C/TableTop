<?php

namespace App\Controller;

use App\Entity\Player;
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
 * Notebooks: "shared" (the table), "mj" (MJ only), "ptitar" (MJ only: what Ptitar knows), "mine" (each player's own, private).
 * Autosaved while typing (templates/notes.html.twig, data-action-input in assets/js/actions.js).
 */
#[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
class NotesController extends AbstractController
{
    #[Route('/notes', name: 'app_game_notes', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $books = ['shared' => 'Partagées'] + ($this->isGranted('ROLE_MJ') ? ['mj' => 'Privées MJ', 'ptitar' => 'Mémoire de Ptitar'] : ['mine' => 'Mes notes']);
        $book = $request->query->get('book', 'shared');

        return $this->render('notes.html.twig', [
            'books' => $books,
            'book' => isset($books[$book]) ? $book : 'shared',
        ]);
    }

    #[Route('/api/notes/{book}', requirements: ['book' => 'shared|mj|ptitar|mine'], methods: ['POST'])]
    #[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
    public function save(string $book, Request $request, EntityManagerInterface $em): JsonResponse
    {
        /** @var Player $user */
        $user = $this->getUser();
        $text = mb_substr($request->getPayload()->getString('text'), 0, 100000) ?: null;
        match ($book) {
            'shared' => $user->getGame()->setNotes($text),
            'mj' => $this->isGranted('ROLE_MJ') ? $user->getGame()->setMjNotes($text) : throw new NotFoundHttpException(),
            'ptitar' => $this->isGranted('ROLE_MJ') ? $user->getGame()->setPtitarMemory($text) : throw new NotFoundHttpException(),
            'mine' => $user->setNotes($text),
        };
        $em->flush();
        return $this->json(true);
    }
}
