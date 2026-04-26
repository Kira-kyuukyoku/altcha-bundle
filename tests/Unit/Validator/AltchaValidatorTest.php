<?php

declare(strict_types=1);

namespace KiraKyuukyoku\AltchaBundle\Tests\Unit\Validator;

use KiraKyuukyoku\AltchaBundle\Service\VerificationServiceInterface;
use KiraKyuukyoku\AltchaBundle\Validator\Altcha;
use KiraKyuukyoku\AltchaBundle\Validator\AltchaValidator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Context\ExecutionContext;
use Symfony\Component\Validator\Violation\ConstraintViolationBuilder;

final class AltchaValidatorTest extends TestCase
{
    private VerificationServiceInterface&MockObject $verificationService;
    private AltchaValidator $validator;
    private ExecutionContext&MockObject $context;
    private Altcha $constraint;

    protected function setUp(): void
    {
        $this->verificationService = $this->createMock(VerificationServiceInterface::class);
        $this->validator = new AltchaValidator($this->verificationService);
        $this->context = $this->createMock(ExecutionContext::class);
        $this->constraint = new Altcha();

        $this->validator->initialize($this->context);
    }

    public function testValidateAddsViolationForNullValue(): void
    {
        $builder = $this->createMock(ConstraintViolationBuilder::class);
        $builder->expects($this->once())->method('addViolation');

        $this->context->expects($this->once())
            ->method('buildViolation')
            ->with($this->constraint->emptyMessage)
            ->willReturn($builder);

        $this->verificationService->expects($this->never())->method('verify');

        $this->validator->validate(null, $this->constraint);
    }

    public function testValidateAddsViolationForEmptyString(): void
    {
        $builder = $this->createMock(ConstraintViolationBuilder::class);
        $builder->expects($this->once())->method('addViolation');

        $this->context->expects($this->once())
            ->method('buildViolation')
            ->with($this->constraint->emptyMessage)
            ->willReturn($builder);

        $this->verificationService->expects($this->never())->method('verify');

        $this->validator->validate('', $this->constraint);
    }

    public function testValidateAddsViolationWhenVerificationFails(): void
    {
        $this->verificationService
            ->expects($this->once())
            ->method('verify')
            ->with('invalid-payload')
            ->willReturn(false);

        $builder = $this->createMock(ConstraintViolationBuilder::class);
        $builder->expects($this->once())->method('addViolation');

        $this->context->expects($this->once())
            ->method('buildViolation')
            ->with($this->constraint->message)
            ->willReturn($builder);

        $this->validator->validate('invalid-payload', $this->constraint);
    }

    public function testValidateAddsNoViolationWhenVerificationSucceeds(): void
    {
        $this->verificationService
            ->expects($this->once())
            ->method('verify')
            ->with('valid-payload')
            ->willReturn(true);

        $this->context->expects($this->never())->method('buildViolation');

        $this->validator->validate('valid-payload', $this->constraint);
    }
}
