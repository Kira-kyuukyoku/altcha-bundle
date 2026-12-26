<?php

declare(strict_types=1);

namespace KiraKyuukyoku\AltchaBundle\Tests\Unit\Service;

use KiraKyuukyoku\AltchaBundle\Service\VerificationService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class VerificationServiceTest extends TestCase
{
    private const string HMAC_KEY = '0000000000000000000000000000000000000000000000000000000000000000';

    private function makeService(): VerificationService
    {
        return new VerificationService(self::HMAC_KEY, 300, new ArrayAdapter());
    }

    public function testVerifyReturnsFalseForEmptyString(): void
    {
        $this->assertFalse($this->makeService()->verify(''));
    }

    public function testVerifyReturnsFalseForInvalidBase64(): void
    {
        $this->assertFalse($this->makeService()->verify('not-valid-base64!!!'));
    }

    public function testVerifyReturnsFalseForValidBase64ButInvalidJson(): void
    {
        $this->assertFalse($this->makeService()->verify(base64_encode('not json')));
    }

    public function testVerifyReturnsFalseForJsonMissingChallengeParameters(): void
    {
        $payload = base64_encode(json_encode(['challenge' => [], 'solution' => []]));
        $this->assertFalse($this->makeService()->verify($payload));
    }

    public function testVerifyReturnsFalseForJsonMissingSolution(): void
    {
        $payload = base64_encode(json_encode([
            'challenge' => ['parameters' => ['algorithm' => 'PBKDF2-SHA256']],
        ]));
        $this->assertFalse($this->makeService()->verify($payload));
    }

    public function testVerifyReturnsFalseForTamperedSignature(): void
    {
        $payload = base64_encode(json_encode([
            'challenge' => [
                'parameters' => [
                    'algorithm' => 'PBKDF2-SHA256',
                    'cost' => 1,
                    'keyLength' => 32,
                    'keyPrefix' => '',
                    'nonce' => 'deadbeef',
                    'salt' => 'cafebabe',
                    'expiresAt' => time() + 300,
                ],
                'signature' => 'invalid-signature',
            ],
            'solution' => [
                'counter' => 0,
                'derivedKey' => str_repeat('00', 32),
            ],
        ]));

        $this->assertFalse($this->makeService()->verify($payload));
    }

    public function testVerifyReturnsFalseForExpiredChallenge(): void
    {
        $payload = base64_encode(json_encode([
            'challenge' => [
                'parameters' => [
                    'algorithm' => 'PBKDF2-SHA256',
                    'cost' => 1,
                    'keyLength' => 32,
                    'keyPrefix' => '',
                    'nonce' => 'deadbeef',
                    'salt' => 'cafebabe',
                    'expiresAt' => time() - 1,
                ],
                'signature' => 'some-signature',
            ],
            'solution' => [
                'counter' => 0,
                'derivedKey' => str_repeat('00', 32),
            ],
        ]));

        $this->assertFalse($this->makeService()->verify($payload));
    }

    public function testVerifyReturnsFalseForNullSignature(): void
    {
        $payload = base64_encode(json_encode([
            'challenge' => [
                'parameters' => [
                    'algorithm' => 'PBKDF2-SHA256',
                    'cost' => 1,
                    'keyLength' => 32,
                    'keyPrefix' => '',
                    'nonce' => 'deadbeef',
                    'salt' => 'cafebabe',
                    'expiresAt' => time() + 300,
                ],
            ],
            'solution' => [
                'counter' => 0,
                'derivedKey' => str_repeat('00', 32),
            ],
        ]));

        $this->assertFalse($this->makeService()->verify($payload));
    }

    public function testVerifyReturnsFalseForReplayAttack(): void
    {
        $cache = new ArrayAdapter();
        $service = new VerificationService(self::HMAC_KEY, 300, $cache);

        $signature = 'some-signature-already-used';
        $cacheKey = 'altcha_used_' . hash('sha256', $signature);
        $item = $cache->getItem($cacheKey);
        $item->set(true);
        $cache->save($item);

        $payload = base64_encode(json_encode([
            'challenge' => [
                'parameters' => [
                    'algorithm' => 'PBKDF2-SHA256',
                    'cost' => 1,
                    'keyLength' => 32,
                    'keyPrefix' => '',
                    'nonce' => 'deadbeef',
                    'salt' => 'cafebabe',
                    'expiresAt' => time() + 300,
                ],
                'signature' => $signature,
            ],
            'solution' => [
                'counter' => 0,
                'derivedKey' => str_repeat('00', 32),
            ],
        ]));

        $this->assertFalse($service->verify($payload));
    }
}
