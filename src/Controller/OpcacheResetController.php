<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Hit by Capistrano (capistrano/tasks/opcache.rb) right after each deploy: the
 * release is mv'd into `current` (OVH can't follow a symlink), so PHP-FPM may
 * keep serving bytecode from the previous one. opcache_reset() only clears the
 * pool of the process running it, hence an HTTP call rather than a CLI one.
 * Disabled while OPCACHE_RESET_SECRET is empty.
 */
class OpcacheResetController extends AbstractController
{
    #[Route('/internal/opcache-reset', name: 'internal_opcache_reset', methods: ['POST'])]
    public function reset(
        Request $request,
        #[Autowire('%env(default::OPCACHE_RESET_SECRET)%')] ?string $secret,
    ): JsonResponse {
        if (!$secret || !hash_equals($secret, (string) $request->headers->get('X-Opcache-Reset-Secret'))) {
            throw new AccessDeniedHttpException();
        }

        return new JsonResponse(['reset' => \function_exists('opcache_reset') && opcache_reset()]);
    }
}
