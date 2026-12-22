<?php

namespace App\Controller\MJ;

use App\Entity\ChangeRequest;
use App\Repository\ChangeRequestRepository;
use App\Security\GameVoter;
use App\Service\PushNotifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Pending changes asked by players (App\Service\ChangeRequests): sheet fields, gold, items. */
#[Route('/mj/requests')]
#[IsGranted('ROLE_MJ')]
#[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', methods: ['POST'], tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
class RequestController extends AbstractController
{
    #[Route('', name: 'app_mj_requests')]
    public function list(ChangeRequestRepository $requests): Response
    {
        return $this->render('mj/requests.html.twig', [
            'requests' => $requests->findForGame($this->getUser()->getGame()),
        ]);
    }

    #[Route('/{changeRequest}/approve', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'changeRequest')]
    public function approve(ChangeRequest $changeRequest, EntityManagerInterface $em, PushNotifier $notifier): JsonResponse
    {
        $changeRequest->apply();
        return $this->resolve($changeRequest, 'acceptée', $em, $notifier);
    }

    #[Route('/{changeRequest}/reject', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'changeRequest')]
    public function reject(ChangeRequest $changeRequest, EntityManagerInterface $em, PushNotifier $notifier): JsonResponse
    {
        if ($changeRequest->getItem()?->isPending()) {
            $em->remove($changeRequest->getItem()); // new item refused
        }
        return $this->resolve($changeRequest, 'refusée', $em, $notifier);
    }

    private function resolve(ChangeRequest $changeRequest, string $outcome, EntityManagerInterface $em, PushNotifier $notifier): JsonResponse
    {
        $em->remove($changeRequest);
        $em->flush();
        $notifier->notify(
            $changeRequest->getPlayer(),
            'Demande ' . $outcome,
            sprintf('%s : %d', $changeRequest->getLabel(), $changeRequest->getValue()),
            $changeRequest->getLink()
        );
        return $this->json(true);
    }
}
