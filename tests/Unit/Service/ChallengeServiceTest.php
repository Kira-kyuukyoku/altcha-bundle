<?php

declare(strict_types=1);

namespace KiraKyuukyoku\AltchaBundle\Tests\Unit\Service;

use KiraKyuukyoku\AltchaBundle\Service\ChallengeService;
use PHPUnit\Framework\TestCase;

final class ChallengeServiceTest extends TestCase
{
    private const string HMAC_KEY = '0000000000000000000000000000000000000000000000000000000000000000';

    public function testCreateChallengeReturnsExpectedStructure(): void
    {
        $service = new ChallengeService(self::HMAC_KEY, 'low', 300);
        $challenge = $service->createChallenge();

        $this->assertArrayHasKey('parameters', $challenge);
        $this->assertArrayHasKey('signature', $challenge);
        $this->assertIsArray($challenge['parameters']);
        $this->assertIsString($challenge['signature']);
        $this->assertNotEmpty($challenge['signature']);
    }

    public function testCreateChallengeParametersHaveRequiredKeys(): void
    {
        $service = new ChallengeService(self::HMAC_KEY, 'low', 300);
        $params = $service->createChallenge()['parameters'];

        $this->assertArrayHasKey('algorithm', $params);
        $this->assertArrayHasKey('cost', $params);
        $this->assertArrayHasKey('nonce', $params);
        $this->assertArrayHasKey('salt', $params);
        $this->assertArrayHasKey('expiresAt', $params);
    }

    public function testComplexityLowUses5000Iterations(): void
    {
        $service = new ChallengeService(self::HMAC_KEY, 'low', 300);
        $params = $service->createChallenge()['parameters'];

        $this->assertSame(5_000, $params['cost']);
    }

    public function testComplexityMediumUses50000Iterations(): void
    {
        $service = new ChallengeService(self::HMAC_KEY, 'medium', 300);
        $params = $service->createChallenge()['parameters'];

        $this->assertSame(50_000, $params['cost']);
    }

    public function testComplexityHighUses200000Iterations(): void
    {
        $service = new ChallengeService(self::HMAC_KEY, 'high', 300);
        $params = $service->createChallenge()['parameters'];

        $this->assertSame(200_000, $params['cost']);
    }

    public function testChallengeExpiresAfterConfiguredDuration(): void
    {
        $expiration = 300;
        $before = time();
        $service = new ChallengeService(self::HMAC_KEY, 'low', $expiration);
        $params = $service->createChallenge()['parameters'];
        $after = time();

        $this->assertGreaterThanOrEqual($before + $expiration, $params['expiresAt']);
        $this->assertLessThanOrEqual($after + $expiration, $params['expiresAt']);
    }

    public function testTwoConsecutiveChallengesHaveDifferentNonces(): void
    {
        $service = new ChallengeService(self::HMAC_KEY, 'low', 300);

        $nonce1 = $service->createChallenge()['parameters']['nonce'];
        $nonce2 = $service->createChallenge()['parameters']['nonce'];

        $this->assertNotSame($nonce1, $nonce2);
    }
}
