<?php

declare(strict_types=1);

namespace KiraKyuukyoku\AltchaBundle\Tests\Unit\Form;

use KiraKyuukyoku\AltchaBundle\Form\AltchaType;
use KiraKyuukyoku\AltchaBundle\Validator\Altcha;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class AltchaTypeTest extends TestCase
{
    private UrlGeneratorInterface&Stub $router;
    private AltchaType $type;

    protected function setUp(): void
    {
        $this->router = $this->createStub(UrlGeneratorInterface::class);
        $this->router->method('generate')->willReturnCallback(
            static fn (string $route): string => match ($route) {
                'altcha_challenge' => '/altcha/challenge',
            },
        );

        $this->type = new AltchaType($this->router);
    }

    public function testBlockPrefixIsAltcha(): void
    {
        $this->assertSame('altcha', $this->type->getBlockPrefix());
    }

    public function testDefaultOptions(): void
    {
        $resolver = new OptionsResolver();
        $this->type->configureOptions($resolver);
        $options = $resolver->resolve([]);

        $this->assertFalse($options['mapped']);
        $this->assertFalse($options['label']);
        $this->assertSame('onsubmit', $options['auto']);
        $this->assertNull($options['strings']);
        $this->assertFalse($options['hidelogo']);
        $this->assertFalse($options['hidefooter']);
        $this->assertNull($options['language']);
        $this->assertNull($options['theme']);
        $this->assertNull($options['display']);
        $this->assertNull($options['type']);
        $this->assertNull($options['workers']);
        $this->assertNull($options['timeout']);
        $this->assertNull($options['validationMessage']);
        $this->assertNull($options['configuration']);
        $this->assertFalse($options['debug']);
        $this->assertFalse($options['test']);

        $constraints = $options['constraints'];
        $this->assertIsArray($constraints);
        $this->assertCount(1, $constraints);
        $this->assertInstanceOf(Altcha::class, $constraints[0]);
    }

    public function testBuildViewSetsRequiredVars(): void
    {
        $view = new FormView();
        $form = $this->createStub(FormInterface::class);

        $this->type->buildView($view, $form, $this->defaultOptions());

        $this->assertSame('/altcha/challenge', $view->vars['challenge_url']);
        $this->assertSame('onsubmit', $view->vars['auto']);
        $this->assertNull($view->vars['language']);
        $this->assertNull($view->vars['display']);
        $this->assertNull($view->vars['configuration']);
    }

    public function testBuildViewWithAutoOff(): void
    {
        $view = new FormView();
        $form = $this->createStub(FormInterface::class);

        $this->type->buildView($view, $form, $this->defaultOptions(['auto' => 'off']));

        $this->assertSame('off', $view->vars['auto']);
    }

    public function testBuildViewWithStrings(): void
    {
        $strings = ['label' => 'Je ne suis pas un robot', 'verified' => 'Vérifié'];
        $view = new FormView();
        $form = $this->createStub(FormInterface::class);

        $this->type->buildView($view, $form, $this->defaultOptions(['strings' => $strings]));

        $this->assertIsArray($view->vars['configuration']);
        $this->assertSame($strings, $view->vars['configuration']['strings']);
    }

    public function testBuildViewWithHideBranding(): void
    {
        $view = new FormView();
        $form = $this->createStub(FormInterface::class);

        $this->type->buildView(
            $view,
            $form,
            $this->defaultOptions(['hidelogo' => true, 'hidefooter' => true]),
        );

        $this->assertIsArray($view->vars['configuration']);
        $this->assertTrue($view->vars['configuration']['hideLogo']);
        $this->assertTrue($view->vars['configuration']['hideFooter']);
    }

    public function testBuildViewWithDisplayAndType(): void
    {
        $view = new FormView();
        $form = $this->createStub(FormInterface::class);

        $this->type->buildView(
            $view,
            $form,
            $this->defaultOptions(['display' => 'floating', 'type' => 'switch']),
        );

        $this->assertSame('floating', $view->vars['display']);
        $this->assertSame('switch', $view->vars['altcha_type']);
    }

    public function testBuildViewWithConfiguration(): void
    {
        $config = ['minDuration' => 1000, 'floatingOffset' => 20];
        $view = new FormView();
        $form = $this->createStub(FormInterface::class);

        $this->type->buildView($view, $form, $this->defaultOptions(['configuration' => $config]));

        $this->assertSame($config, $view->vars['configuration']);
    }

    public function testBuildViewWithDebugAndTest(): void
    {
        $view = new FormView();
        $form = $this->createStub(FormInterface::class);

        $this->type->buildView(
            $view,
            $form,
            $this->defaultOptions(['debug' => true, 'test' => true]),
        );

        $this->assertIsArray($view->vars['configuration']);
        $this->assertTrue($view->vars['configuration']['debug']);
        $this->assertTrue($view->vars['configuration']['test']);
    }

    public function testBuildViewWithTimeout(): void
    {
        $view = new FormView();
        $form = $this->createStub(FormInterface::class);

        $this->type->buildView($view, $form, $this->defaultOptions(['timeout' => 30000]));

        $this->assertIsArray($view->vars['configuration']);
        $this->assertSame(30000, $view->vars['configuration']['timeout']);
    }

    public function testBuildViewUserConfigurationOverridesNamedParams(): void
    {
        $view = new FormView();
        $form = $this->createStub(FormInterface::class);

        $this->type->buildView(
            $view,
            $form,
            $this->defaultOptions(['timeout' => 30000, 'configuration' => ['timeout' => 60000]]),
        );

        $this->assertSame(60000, $view->vars['configuration']['timeout']);
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function defaultOptions(array $overrides = []): array
    {
        return array_merge([
            'auto' => 'onsubmit',
            'strings' => null,
            'hidelogo' => false,
            'hidefooter' => false,
            'language' => null,
            'theme' => null,
            'display' => null,
            'type' => null,
            'workers' => null,
            'timeout' => null,
            'validationMessage' => null,
            'configuration' => null,
            'debug' => false,
            'test' => false,
        ], $overrides);
    }
}
