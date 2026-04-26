<?php

declare(strict_types=1);

namespace KiraKyuukyoku\AltchaBundle\Service;

interface VerificationServiceInterface
{
    public function verify(string $payload): bool;
}
