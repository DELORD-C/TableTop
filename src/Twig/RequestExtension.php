<?php

namespace App\Twig;

use App\Repository\ChangeRequestRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** pending_requests(): pending change requests of the current game, for the MJ menu badge. */
class RequestExtension extends AbstractExtension
{
    public function __construct(private readonly ChangeRequestRepository $requests, private readonly Security $security) {}

    public function getFunctions(): array
    {
        return [new TwigFunction('pending_requests', fn () => $this->requests->findForGame($this->security->getUser()->getGame()))];
    }
}
