<?php

declare(strict_types=1);

namespace KiraKyuukyoku\AltchaBundle\Service;

interface ChallengeServiceInterface
{
    /**
     * @return array<string, mixed>
     */
    public function createChallenge(): array;
}
