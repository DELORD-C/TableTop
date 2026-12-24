<?php

namespace App\Controller\MJ;

use App\Security\GameVoter;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use App\Entity\Player;
use App\Form\PlayerEditType;
use App\Form\PlayerType;
use App\Repository\PlayerRepository;
use App\Service\Progression;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/mj/player')]
class PlayerController extends AbstractController
{
    #[Route('/create')]
    #[IsGranted('ROLE_MJ')]
    function create (
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $playerPasswordHasher,
        Progression $progression,
    ) : Response
    {
        $player = new Player();
        $form = $this->createForm(PlayerType::class, $player);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $game = $this->getUser()->getGame();
            $player = $form->getData();
            $player->setPassword(
                $playerPasswordHasher->hashPassword(
                    $player,
                    $game->getPassword()
                )
            );
            $player->setGame($game);
            $em->persist($player);
            foreach ($game->getGroupEffects() as $effect) { // the group's effects apply to the newcomer too
                $em->persist($copy = $effect->copyFor($player));
                $progression->withEffects($player, fn () => $player->addEffect($copy));
            }
            $em->flush();
            return $this->redirectToRoute('app_mj_player_list');
        }

        return $this->render('mj/player/create.html.twig', [
            'form' => $form
        ]);
    }

    #[Route('/list')]
    #[IsGranted('ROLE_MJ')]
    function list (PlayerRepository $rep): Response
    {
        $players = $rep->findBy(['game' => $this->getUser()->getGame()]);
        return $this->render('mj/player/list.html.twig', [
            'players' => $players
        ]);
    }

    #[Route('/edit/{player}')]
    #[IsGranted(GameVoter::EDIT, 'player')]
    function edit (Player $player, EntityManagerInterface $em, Request $request, Progression $progression): Response
    {
        $form = $this->createForm(PlayerEditType::class, $player, ['mj' => true, 'attr' => [
            'class' => 'api-form character-form',
            'update' => 'player/' . $player->getId()
        ]]);
        $before = $progression->snapshot($player);

        $form->handleRequest($request);

        // autosave (assets/js/ajax.js): the MJ's changes apply directly, no request to validate
        if ($form->isSubmitted()) {
            if (!$form->isValid()) {
                return $this->json(['errors' => (string) $form->getErrors(true)], 422);
            }
            $progression->apply($player, $before);
            $em->flush();
            return $this->json(true);
        }

        return $this->render('mj/player/edit.html.twig', [
            'form' => $form,
            'player' => $player,
        ]);
    }

    /** Toggles the player's death: out of new fights and chat, greyed everywhere */
    #[Route('/dead/{player}', methods: ['POST'])]
    #[IsCsrfTokenValid('api')]
    #[IsGranted(GameVoter::EDIT, 'player')]
    #[IsGranted('ROLE_MJ')]
    function dead (Player $player, EntityManagerInterface $em): RedirectResponse
    {
        $player->setDead(!$player->isDead());
        $em->flush();

        return $this->redirectToRoute('app_mj_player_list');
    }

    #[Route('/delete/{player}', methods: ['POST'])]
    #[IsCsrfTokenValid('api')]
    #[IsGranted(GameVoter::EDIT, 'player')]
    #[IsGranted('ROLE_MJ')]
    function delete (Player $player, EntityManagerInterface $em): RedirectResponse
    {
        $em->remove($player);
        $em->flush();

        return $this->redirectToRoute('app_mj_player_list');
    }
}
