<?php

declare(strict_types=1);

namespace KiraKyuukyoku\AltchaBundle\Validator;

use KiraKyuukyoku\AltchaBundle\Service\VerificationServiceInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class AltchaValidator extends ConstraintValidator
{
    public function __construct(
        private readonly VerificationServiceInterface $verificationService,
    ) {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof Altcha) {
            throw new UnexpectedTypeException($constraint, Altcha::class);
        }

        if (null === $value || '' === $value) {
            $this->context->buildViolation($constraint->emptyMessage)->addViolation();

            return;
        }

        if (!\is_string($value) || !$this->verificationService->verify($value)) {
            $this->context->buildViolation($constraint->message)->addViolation();
        }
    }
}
