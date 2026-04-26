<?php

declare(strict_types=1);

use KiraKyuukyoku\AltchaBundle\Controller\ChallengeController;
use KiraKyuukyoku\AltchaBundle\Form\AltchaType;
use KiraKyuukyoku\AltchaBundle\Service\ChallengeService;
use KiraKyuukyoku\AltchaBundle\Service\ChallengeServiceInterface;
use KiraKyuukyoku\AltchaBundle\Service\VerificationService;
use KiraKyuukyoku\AltchaBundle\Service\VerificationServiceInterface;
use KiraKyuukyoku\AltchaBundle\Twig\AltchaExtension;
use KiraKyuukyoku\AltchaBundle\Validator\AltchaValidator;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set(ChallengeService::class)
        ->arg('$hmacKey', param('altcha.hmac_key'))
        ->arg('$complexity', param('altcha.complexity'))
        ->arg('$expiration', param('altcha.expiration'));

    $services->set(VerificationService::class)
        ->arg('$hmacKey', param('altcha.hmac_key'))
        ->arg('$expiration', param('altcha.expiration'));
        // $cache is wired dynamically in AltchaBundle::loadExtension() from config cache_pool

    $services->set(ChallengeController::class)
        ->arg('$challengeService', service(ChallengeService::class))
        ->tag('controller.service_arguments');

    $services->alias(ChallengeServiceInterface::class, ChallengeService::class);
    $services->alias(VerificationServiceInterface::class, VerificationService::class);

    $services->set(AltchaValidator::class)
        ->arg('$verificationService', service(VerificationServiceInterface::class))
        ->tag('validator.constraint_validator');

    $services->set(AltchaType::class)
        ->arg('$router', service('router'))
        ->tag('form.type');

    $services->set(AltchaExtension::class)
        ->arg('$router', service('router'))
        ->arg('$scriptUrl', param('altcha.script_url'))
        ->arg('$useAssetMapper', param('altcha.use_asset_mapper'))
        ->tag('twig.extension');
};
