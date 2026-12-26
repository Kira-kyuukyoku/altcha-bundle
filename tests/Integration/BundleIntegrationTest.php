<?php

declare(strict_types=1);

namespace KiraKyuukyoku\AltchaBundle\Tests\Integration;

use KiraKyuukyoku\AltchaBundle\Form\AltchaType;
use KiraKyuukyoku\AltchaBundle\Service\ChallengeServiceInterface;
use KiraKyuukyoku\AltchaBundle\Service\VerificationServiceInterface;
use KiraKyuukyoku\AltchaBundle\Twig\AltchaExtension;
use KiraKyuukyoku\AltchaBundle\Validator\AltchaValidator;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class BundleIntegrationTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    public function testBundleServicesAreWired(): void
    {
        $container = self::getContainer();

        $this->assertInstanceOf(
            ChallengeServiceInterface::class,
            $container->get(ChallengeServiceInterface::class),
        );
        $this->assertInstanceOf(
            VerificationServiceInterface::class,
            $container->get(VerificationServiceInterface::class),
        );
        $this->assertInstanceOf(AltchaType::class, $container->get(AltchaType::class));
        $this->assertInstanceOf(AltchaExtension::class, $container->get(AltchaExtension::class));
        $this->assertInstanceOf(AltchaValidator::class, $container->get(AltchaValidator::class));
    }

    public function testChallengeRouteIsRegistered(): void
    {
        $router = self::getContainer()->get('router');
        $this->assertInstanceOf(RouterInterface::class, $router);

        $route = $router->getRouteCollection()->get('altcha_challenge');
        $this->assertNotNull($route, 'altcha_challenge route should be registered');
        $this->assertSame('/altcha/challenge', $route->getPath());
        $this->assertSame(['GET'], $route->getMethods());
    }

    public function testFormThemeTemplateIsDiscoverable(): void
    {
        $twig = self::getContainer()->get('twig');
        $this->assertInstanceOf(Environment::class, $twig);

        $loader = $twig->getLoader();
        $this->assertInstanceOf(FilesystemLoader::class, $loader);

        $altchaPaths = $loader->getPaths('Altcha');
        $this->assertNotEmpty($altchaPaths, '@Altcha namespace should be registered in Twig');
        $this->assertTrue(
            $loader->exists('@Altcha/form/altcha.html.twig'),
            'Form theme template should be discoverable',
        );
    }

    public function testFormRowRendersAltchaWidget(): void
    {
        $container = self::getContainer();
        $formFactory = $container->get('test.form.factory');
        $this->assertInstanceOf(FormFactoryInterface::class, $formFactory);
        $twig = $container->get('twig');
        $this->assertInstanceOf(Environment::class, $twig);

        $form = $formFactory->createNamedBuilder('contact')->add('altcha', AltchaType::class)->getForm();
        $html = $twig->createTemplate('{{ form_row(form.altcha) }}')->render(['form' => $form->createView()]);

        $this->assertStringContainsString('<altcha-widget', $html);
        $this->assertStringContainsString('name="contact[altcha]"', $html);
        $this->assertStringContainsString('challenge="/altcha/challenge"', $html);
    }

    public function testScriptUsesAssetMapperWhenInstalled(): void
    {
        $extension = self::getContainer()->get(AltchaExtension::class);
        $this->assertInstanceOf(AltchaExtension::class, $extension);

        $this->assertStringContainsString("import 'altcha/i18n'", $extension->renderScript());
    }

    public function testValidatorTranslationsAreLoaded(): void
    {
        $translator = self::getContainer()->get('translator');
        $this->assertInstanceOf(TranslatorInterface::class, $translator);

        $this->assertSame(
            'Le CAPTCHA est requis.',
            $translator->trans('altcha.empty', [], 'validators', 'fr'),
        );
        $this->assertSame(
            'The CAPTCHA verification failed. Please try again.',
            $translator->trans('altcha.invalid', [], 'validators', 'en'),
        );
    }

    public function testHmacKeyTooShortIsRejected(): void
    {
        $kernel = new TestKernel('test', true, ['hmac_key' => 'too-short']);
        $kernel->boot();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('altcha.hmac_key must be >= 64 chars');

        try {
            $kernel->getContainer()->get('test.service_container')->get(ChallengeServiceInterface::class);
        } finally {
            $kernel->shutdown();
        }
    }
}
