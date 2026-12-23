<?php

namespace App\Controller;

use App\Entity\ChangeRequest;
use App\Entity\Player;
use App\Repository\ChangeRequestRepository;
use App\Service\ChangeRequests;
use App\Service\Progression;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use App\Form\PlayerEditType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class PlayerController extends AbstractController
{
    #[Route('/login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_game_fight');
        }
        $error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('player/login.html.twig', [
            'error' => $error
        ]);
    }

    #[Route('/logout')]
    public function logout() {}

    /**
     * The player's own sheet, autosaved field by field (assets/js/ajax.js).
     * Guarded fields (ChangeRequest::FIELDS: maxima, stats, bonus / malus) are not applied: they become requests the MJ validates.
     */
    #[Route('/character')]
    #[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
    public function character(Request $request, EntityManagerInterface $em, ChangeRequestRepository $requests, ChangeRequests $changes, Progression $progression): Response
    {
        /** @var Player $player */
        $player = $this->getUser();
        $form = $this->createForm(PlayerEditType::class, $player, ['attr' => [
            'class' => 'api-form character-form',
            'update' => 'player/' . $player->getId(),
        ]]);
        $guarded = array_filter(array_keys(ChangeRequest::FIELDS), fn (string $field) => $form->has($field));
        $before = [];
        foreach ($guarded as $field) {
            $before[$field] = $player->{'get' . ucfirst($field)}();
        }
        $snapshot = $progression->snapshot($player);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if (!$form->isValid()) {
                return $this->json(['errors' => (string) $form->getErrors(true)], 422);
            }
            foreach ($before as $field => $previous) {
                $value = $player->{'get' . ucfirst($field)}();
                $player->{'set' . ucfirst($field)}($previous); // waits for the MJ
                $changes->change($player, $field, (int) $value);
            }
            $progression->apply($player, $snapshot); // level choices made meanwhile; race, class and spec are the MJ's
            $em->flush();
            return $this->json(true);
        }

        // Guarded fields show the value asked for, with the current one as a hint
        $pending = $requests->findForPlayer($player);
        foreach ($pending as $field => $changeRequest) {
            if ($form->has($field)) {
                $form->get($field)->setData($changeRequest->getValue());
            }
        }

        return $this->render('player/character.html.twig', [
            'form' => $form,
            'pending' => $pending,
        ]);
    }
}
