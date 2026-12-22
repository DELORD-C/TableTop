<?php

namespace App\Controller;

use App\Entity\Game;
use App\Entity\Inventory;
use App\Entity\Player;
use App\Form\GameType;
use App\Repository\EncounterRepository;
use App\Repository\PNJRepository;
use App\Service\TokenCreator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Security\GameVoter;

class GameController extends AbstractController
{
    #[Route('/game/delete/{game}', methods: ['POST'])]
    #[IsGranted('ROLE_MJ')]
    #[IsGranted(GameVoter::EDIT, 'game')]
    #[IsCsrfTokenValid('api')]
    function delete (Game $game, EntityManagerInterface $em): RedirectResponse
    {
        $em->remove($game);
        $em->flush();

        return $this->redirectToRoute('app_player_login');
    }

    #[Route('/game/create')]
    public function create(
        Request $request,
        UserPasswordHasherInterface $playerPasswordHasher,
        EntityManagerInterface $entityManager,
        TokenCreator $tokenCreator,
        #[Autowire('%env(GAME_CREATE_PASSWORD)%')] string $accessPassword,
    ): Response
    {
        if ('' === $accessPassword) {
            throw $this->createNotFoundException('Game creation is disabled (GAME_CREATE_PASSWORD is empty)');
        }
        $player = new Player();
        $form = $this->createForm(GameType::class, $player);
        $form->handleRequest($request);

        if ($form->isSubmitted() && !hash_equals($accessPassword, (string) $form->get('access')->getData())) {
            $form->get('access')->addError(new FormError("Mot de passe d'accès incorrect."));
        }
        if ($form->isSubmitted() && $form->isValid()) {
            $player->setPassword(
                $playerPasswordHasher->hashPassword(
                    $player,
                    $form->get('plainPassword')->getData()
                )
            );
            $player->setRoles(['ROLE_MJ']);
            $game = new Game();
            $game->addPlayer($player);
            $game->setName($form->get('game')->getData());
            $game->setPassword($form->get('game_password')->getData());
            $player->setGame($game);
            $inventory = new Inventory();
            $inventory->setGame($game);
            $entityManager->persist($inventory);
            $entityManager->persist($player);
            $entityManager->persist($game);
            $tokenCreator->createBaseTokens();
            $entityManager->flush();

            return $this->redirectToRoute('app_player_login');
        }

        return $this->render('game/create.html.twig', [
            'registrationForm' => $form->createView(),
        ]);
    }

    #[Route('/')]
    #[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
    function fight (PNJRepository $PNJRepository, EncounterRepository $encounterRepository): Response
    {
        $game = $this->getUser()->getGame();
        return $this->render($this->isGranted('ROLE_MJ') ? 'mj/fight.html.twig' : 'player/fight.html.twig', [
            'encounter' => $encounterRepository->findRunning($game),
            'pnjs' => $PNJRepository->findBy(['game' => $game], ['name' => \SortDirection::Ascending]),
            'players' => $game->getPlayers(),
        ]);
    }

    /** Journal of every fight of the game, players read the public log only. */
    #[Route('/fights')]
    #[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
    function fights (EncounterRepository $encounterRepository): Response
    {
        return $this->render('fights.html.twig', [
            'encounters' => $encounterRepository->findHistory($this->getUser()->getGame()),
        ]);
    }

    #[Route('/ambiance/{ambiance}', requirements: ['ambiance' => 'chill|suspense|combat'])]
    #[IsGranted('ROLE_MJ')]
    function ambiance (string $ambiance, EntityManagerInterface $em, Request $request): Response
    {
        $game = $this->getUser()->getGame();
        $game->setAmbiance($ambiance);
        $em->flush();
        return $this->redirect($request->headers->get('referer'));
    }
}