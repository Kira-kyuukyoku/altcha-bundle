<?php

declare(strict_types=1);

use KiraKyuukyoku\AltchaBundle\Controller\ChallengeController;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->add('altcha_challenge', '/altcha/challenge')
        ->controller(ChallengeController::class)
        ->methods(['GET']);
};
