<?php

declare(strict_types=1);

namespace KiraKyuukyoku\AltchaBundle\Service;

use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\Challenge;
use AltchaOrg\Altcha\ChallengeParameters;
use AltchaOrg\Altcha\Payload;
use AltchaOrg\Altcha\Solution;
use AltchaOrg\Altcha\VerifySolutionOptions;
use Psr\Cache\CacheItemPoolInterface;

final readonly class VerificationService implements VerificationServiceInterface
{
    public function __construct(
        #[\SensitiveParameter]
        private string $hmacKey,
        private int $expiration,
        private CacheItemPoolInterface $cache,
    ) {
    }

    public function verify(string $payload): bool
    {
        $altchaPayload = $this->parsePayload($payload);
        if (!$altchaPayload instanceof Payload) {
            return false;
        }

        $signature = $altchaPayload->challenge->signature ?? '';
        if ('' === $signature) {
            return false;
        }

        $expiresAt = $altchaPayload->challenge->parameters->expiresAt;
        if (null !== $expiresAt && time() > $expiresAt) {
            return false;
        }

        $cacheKey = 'altcha_used_' . hash('sha256', $signature);
        $cacheItem = $this->cache->getItem($cacheKey);

        if ($cacheItem->isHit()) {
            return false;
        }

        $altcha = new Altcha(hmacSignatureSecret: $this->hmacKey);
        $result = $altcha->verifySolution(new VerifySolutionOptions(
            payload: $altchaPayload,
            algorithm: new Pbkdf2(),
        ));

        if ($result->verified) {
            $cacheItem->set(true);
            $cacheItem->expiresAfter($this->expiration + 60);
            $this->cache->save($cacheItem);
        }

        return $result->verified;
    }

    private function parsePayload(string $raw): ?Payload
    {
        if ('' === $raw) {
            return null;
        }

        $decoded = base64_decode($raw, true);
        if (false === $decoded) {
            return null;
        }

        $data = json_decode($decoded, true);
        if (!\is_array($data)) {
            return null;
        }

        if (!isset($data['challenge']) || !\is_array($data['challenge'])) {
            return null;
        }
        $challenge = $data['challenge'];

        if (!isset($challenge['parameters']) || !\is_array($challenge['parameters'])) {
            return null;
        }

        if (!isset($data['solution']) || !\is_array($data['solution'])) {
            return null;
        }
        $solution = $data['solution'];

        if (
            !isset($solution['counter']) || !\is_int($solution['counter'])
            || !isset($solution['derivedKey']) || !\is_string($solution['derivedKey'])
        ) {
            return null;
        }

        /** @var array<string, mixed> $parameters */
        $parameters = $challenge['parameters'];
        $signature = isset($challenge['signature']) && \is_string($challenge['signature'])
            ? $challenge['signature']
            : null;

        return new Payload(
            challenge: new Challenge(ChallengeParameters::fromArray($parameters), $signature),
            solution: new Solution(
                counter: $solution['counter'],
                derivedKey: $solution['derivedKey'],
            ),
        );
    }
}
