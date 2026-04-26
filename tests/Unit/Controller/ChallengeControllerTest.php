<?php

declare(strict_types=1);

namespace KiraKyuukyoku\AltchaBundle\Tests\Unit\Controller;

use KiraKyuukyoku\AltchaBundle\Controller\ChallengeController;
use KiraKyuukyoku\AltchaBundle\Service\ChallengeServiceInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class ChallengeControllerTest extends TestCase
{
    private ChallengeServiceInterface&MockObject $challengeService;
    private ChallengeController $controller;

    protected function setUp(): void
    {
        $this->challengeService = $this->createMock(ChallengeServiceInterface::class);
        $this->controller = new ChallengeController($this->challengeService);
    }

    public function testResponseIsJson(): void
    {
        $this->challengeService->method('createChallenge')->willReturn([]);

        $response = ($this->controller)();

        $this->assertSame('application/json', $response->headers->get('Content-Type'));
    }

    public function testResponseHasNoCacheHeaders(): void
    {
        $this->challengeService->method('createChallenge')->willReturn([]);

        $response = ($this->controller)();

        $cacheControl = $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertSame('no-cache', $response->headers->get('Pragma'));
    }

    public function testResponseContainsChallengeData(): void
    {
        $challenge = ['algorithm' => 'PBKDF2-SHA256', 'challenge' => 'abc123'];
        $this->challengeService->method('createChallenge')->willReturn($challenge);

        $response = ($this->controller)();

        $data = json_decode($response->getContent(), true);
        $this->assertSame($challenge, $data);
    }
}
