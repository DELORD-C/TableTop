<?php

namespace App\Controller;

use App\Entity\ChangeRequest;
use App\Entity\Player;
use App\Form\PinType;
use App\Repository\ChangeRequestRepository;
use App\Service\PushNotifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use App\Form\PlayerEditType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class PlayerController extends AbstractController
{
    #[Route('/login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        $error = $authenticationUtils->getLastAuthenticationError();
        return $this->render('player/login.html.twig', [
            'error' => $error
        ]);
    }

    #[Route('/logout')]
    public function logout() {}

    /**
     * The player's own sheet, autosaved field by field (assets/js/ajax.js).
     * Maxima and level are not applied: they become ChangeRequests the MJ validates.
     */
    #[Route('/character')]
    #[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
    public function character(
        Request $request,
        EntityManagerInterface $em,
        ChangeRequestRepository $requests,
        PushNotifier $notifier,
    ): Response {
        /** @var Player $player */
        $player = $this->getUser();
        $before = [];
        foreach (array_keys(ChangeRequest::FIELDS) as $field) {
            $before[$field] = $player->{'get' . ucfirst($field)}();
        }
        $pending = $requests->findForPlayer($player);

        $form = $this->createForm(PlayerEditType::class, $player, ['attr' => [
            'class' => 'api-form character-form',
            'update' => 'player/' . $player->getId(),
        ]]);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if (!$form->isValid()) {
                return $this->json(['errors' => (string) $form->getErrors(true)], 422);
            }

            $asked = [];
            foreach ($before as $field => $previous) {
                $value = $player->{'get' . ucfirst($field)}();
                $player->{'set' . ucfirst($field)}($previous); // waits for the MJ
                if ($value === $previous) {
                    if (isset($pending[$field])) {
                        $em->remove($pending[$field]); // typed back the current value: request withdrawn
                    }
                } elseif (isset($pending[$field])) {
                    if ($pending[$field]->getValue() !== $value) {
                        $pending[$field]->setValue($value);
                    }
                } else {
                    $em->persist(new ChangeRequest($player, $field, (int) $value));
                    $asked[] = sprintf('%s %d → %d', ChangeRequest::FIELDS[$field], $previous, $value);
                }
            }
            $em->flush();

            if ($asked) {
                foreach ($player->getGame()->getPlayers() as $mj) {
                    if (\in_array('ROLE_MJ', $mj->getRoles(), true)) {
                        $notifier->notify($mj, 'Demande de ' . $player->getUsername(), implode(', ', $asked), '/mj/requests');
                    }
                }
            }

            return $this->json(true);
        }

        // Guarded fields show the value asked for, with the current one as a hint
        foreach ($pending as $field => $changeRequest) {
            $form->get($field)->setData($changeRequest->getValue());
        }

        return $this->render('player/character.html.twig', [
            'form' => $form,
            'pending' => $pending,
        ]);
    }

    #[Route('/player/map')]
    #[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
    function map (): Response
    {
        $pinForm = $this->createForm(PinType::class, null, ['attr' => ['class' => 'api-form']]);

        return $this->render('player/map.html.twig', [
            'pinForm' => $pinForm
        ]);
    }
}