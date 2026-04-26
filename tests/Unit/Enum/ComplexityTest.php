<?php

declare(strict_types=1);

namespace KiraKyuukyoku\AltchaBundle\Tests\Unit\Enum;

use KiraKyuukyoku\AltchaBundle\Enum\Complexity;
use PHPUnit\Framework\TestCase;

final class ComplexityTest extends TestCase
{
    public function testLowIterations(): void
    {
        $this->assertSame(5_000, Complexity::Low->iterations());
    }

    public function testMediumIterations(): void
    {
        $this->assertSame(50_000, Complexity::Medium->iterations());
    }

    public function testHighIterations(): void
    {
        $this->assertSame(200_000, Complexity::High->iterations());
    }

    public function testFromStringValues(): void
    {
        $this->assertSame(Complexity::Low, Complexity::from('low'));
        $this->assertSame(Complexity::Medium, Complexity::from('medium'));
        $this->assertSame(Complexity::High, Complexity::from('high'));
    }

    public function testAllCasesHaveIterations(): void
    {
        foreach (Complexity::cases() as $case) {
            $this->assertGreaterThan(0, $case->iterations());
        }
    }
}
