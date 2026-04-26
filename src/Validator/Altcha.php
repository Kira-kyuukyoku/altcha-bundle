<?php

declare(strict_types=1);

namespace KiraKyuukyoku\AltchaBundle\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD)]
final class Altcha extends Constraint
{
    public string $message = 'altcha.invalid';
    public string $emptyMessage = 'altcha.empty';
}
