<?php

declare(strict_types=1);

namespace KiraKyuukyoku\AltchaBundle\Service;

use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\CreateChallengeOptions;
use KiraKyuukyoku\AltchaBundle\Enum\Complexity;

final readonly class ChallengeService implements ChallengeServiceInterface
{
    private Complexity $complexity;

    public function __construct(
        #[\SensitiveParameter]
        private string $hmacKey,
        string $complexity,
        private int $expiration,
    ) {
        if (\strlen($hmacKey) < 64) {
            throw new \InvalidArgumentException('altcha.hmac_key must be >= 64 chars. Use: bin2hex(random_bytes(32))');
        }

        $this->complexity = Complexity::from($complexity);
    }

    /**
     * @return array<string, mixed>
     */
    public function createChallenge(): array
    {
        $altcha = new Altcha(hmacSignatureSecret: $this->hmacKey);

        $challenge = $altcha->createChallenge(new CreateChallengeOptions(
            algorithm: new Pbkdf2(),
            cost: $this->complexity->iterations(),
            expiresAt: time() + $this->expiration,
        ));

        return $challenge->toArray();
    }
}
