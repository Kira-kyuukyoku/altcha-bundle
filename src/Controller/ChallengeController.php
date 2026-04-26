<?php

declare(strict_types=1);

namespace KiraKyuukyoku\AltchaBundle\Controller;

use KiraKyuukyoku\AltchaBundle\Service\ChallengeServiceInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/altcha/challenge', name: 'altcha_challenge', methods: ['GET'])]
final readonly class ChallengeController
{
    public function __construct(
        private ChallengeServiceInterface $challengeService,
    ) {
    }

    public function __invoke(): JsonResponse
    {
        $response = new JsonResponse($this->challengeService->createChallenge());
        $response->headers->set('Cache-Control', 'no-store, no-cache');
        $response->headers->set('Pragma', 'no-cache');

        return $response;
    }
}
