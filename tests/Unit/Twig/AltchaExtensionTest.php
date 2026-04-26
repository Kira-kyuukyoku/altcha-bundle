<?php

declare(strict_types=1);

namespace KiraKyuukyoku\AltchaBundle\Tests\Unit\Twig;

use KiraKyuukyoku\AltchaBundle\Twig\AltchaExtension;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class AltchaExtensionTest extends TestCase
{
    private UrlGeneratorInterface&MockObject $router;

    protected function setUp(): void
    {
        $this->router = $this->createMock(UrlGeneratorInterface::class);
        $this->router->method('generate')
            ->with('altcha_challenge')
            ->willReturn('/altcha/challenge');
    }

    public function testRenderWidgetContainsRequiredAttributes(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget();

        $this->assertStringContainsString('name="altcha"', $html);
        $this->assertStringContainsString('challenge="/altcha/challenge"', $html);
        $this->assertStringContainsString('auto="onsubmit"', $html);
    }

    public function testRenderWidgetWithCustomName(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget(name: 'contact[altcha]');

        $this->assertStringContainsString('name="contact[altcha]"', $html);
    }

    public function testRenderWidgetWithAutoOff(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget(auto: 'off');

        $this->assertStringContainsString('auto="off"', $html);
        $this->assertStringNotContainsString('auto="onsubmit"', $html);
    }

    public function testRenderWidgetWithAutoOnfocus(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget(auto: 'onfocus');

        $this->assertStringContainsString('auto="onfocus"', $html);
    }

    public function testRenderWidgetEscapesXssInName(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget(name: '"xss"');

        $this->assertStringNotContainsString('"xss"', $html);
        $this->assertStringContainsString('&quot;xss&quot;', $html);
    }

    public function testRenderWidgetWithId(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget(id: 'altcha-login');

        $this->assertStringContainsString('id="altcha-login"', $html);
    }

    public function testRenderWidgetWithoutIdHasNoIdAttribute(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget();

        $this->assertStringNotContainsString('id=', $html);
    }

    public function testRenderWidgetEscapesXssInId(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget(id: '"xss"');

        $this->assertStringNotContainsString('"xss"', $html);
        $this->assertStringContainsString('&quot;xss&quot;', $html);
    }

    public function testRenderWidgetWithStrings(): void
    {
        $strings = ['label' => 'Je ne suis pas un robot', 'verified' => 'Vérifié'];
        $html = (new AltchaExtension($this->router, null))->renderWidget(strings: $strings);

        $this->assertStringContainsString('configuration="', $html);
        $this->assertStringContainsString('Je ne suis pas un robot', $html);
        $this->assertStringContainsString('Vérifié', $html);
    }

    public function testRenderWidgetWithoutStringsHasNoStringsInConfiguration(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget();

        $this->assertStringNotContainsString('"strings"', $html);
    }

    public function testRenderWidgetStringsJsonIsHtmlEncoded(): void
    {
        $strings = ['label' => 'I\'m not a robot'];
        $html = (new AltchaExtension($this->router, null))->renderWidget(strings: $strings);

        $this->assertStringContainsString('configuration="', $html);
        $this->assertStringNotContainsString('configuration=\'', $html);
    }

    public function testRenderWidgetWithHidelogo(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget(hidelogo: true);

        $this->assertStringContainsString('configuration="', $html);
        $this->assertStringContainsString('hideLogo', $html);
    }

    public function testRenderWidgetWithHidefooter(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget(hidefooter: true);

        $this->assertStringContainsString('configuration="', $html);
        $this->assertStringContainsString('hideFooter', $html);
    }

    public function testRenderWidgetWithoutHideBrandingHasNoHideInConfiguration(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget();

        $this->assertStringNotContainsString('hideLogo', $html);
        $this->assertStringNotContainsString('hideFooter', $html);
    }

    public function testRenderWidgetWithLanguage(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget(language: 'fr');

        $this->assertStringContainsString('language="fr"', $html);
    }

    public function testRenderWidgetWithTheme(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget(theme: 'dark');

        $this->assertStringContainsString('theme="dark"', $html);
    }

    public function testRenderWidgetWithDisplay(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget(display: 'floating');

        $this->assertStringContainsString('display="floating"', $html);
    }

    public function testRenderWidgetWithType(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget(type: 'switch');

        $this->assertStringContainsString('type="switch"', $html);
    }

    public function testRenderWidgetWithWorkers(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget(workers: 2);

        $this->assertStringContainsString('workers="2"', $html);
    }

    public function testRenderWidgetWithTimeout(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget(timeout: 30000);

        $this->assertStringContainsString('configuration="', $html);
        $this->assertStringContainsString('&quot;timeout&quot;:30000', $html);
    }

    public function testRenderWidgetWithValidationMessage(): void
    {
        $html = (new AltchaExtension($this->router, null))
            ->renderWidget(validationMessage: 'Please complete the CAPTCHA');

        $this->assertStringContainsString('configuration="', $html);
        $this->assertStringContainsString('validationMessage', $html);
        $this->assertStringContainsString('Please complete the CAPTCHA', $html);
    }

    public function testRenderWidgetWithConfiguration(): void
    {
        $html = (new AltchaExtension($this->router, null))
            ->renderWidget(configuration: ['minDuration' => 1000]);

        $this->assertStringContainsString('configuration="', $html);
        $this->assertStringContainsString('minDuration', $html);
    }

    public function testRenderWidgetWithDebug(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget(debug: true);

        $this->assertStringContainsString('configuration="', $html);
        $this->assertStringContainsString('&quot;debug&quot;:true', $html);
    }

    public function testRenderWidgetWithTest(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget(test: true);

        $this->assertStringContainsString('configuration="', $html);
        $this->assertStringContainsString('&quot;test&quot;:true', $html);
    }

    public function testRenderWidgetDebugAndTestAbsentByDefault(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderWidget();

        $this->assertStringNotContainsString('"debug"', $html);
        $this->assertStringNotContainsString('"test"', $html);
    }

    public function testRenderWidgetConfigurationMergesOverridesWithUserConfig(): void
    {
        $html = (new AltchaExtension($this->router, null))
            ->renderWidget(timeout: 30000, configuration: ['minDuration' => 500]);

        $this->assertStringContainsString('&quot;timeout&quot;:30000', $html);
        $this->assertStringContainsString('&quot;minDuration&quot;:500', $html);
    }

    public function testRenderWidgetUserConfigurationOverridesNamedParams(): void
    {
        $html = (new AltchaExtension($this->router, null))
            ->renderWidget(timeout: 30000, configuration: ['timeout' => 60000]);

        $this->assertStringContainsString('&quot;timeout&quot;:60000', $html);
        $this->assertStringNotContainsString('&quot;timeout&quot;:30000', $html);
    }

    public function testRenderScriptUsesJsDelivrByDefault(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderScript();

        $this->assertStringContainsString('type="module"', $html);
        $this->assertStringContainsString('cdn.jsdelivr.net/npm/altcha', $html);
        $this->assertStringContainsString('altcha.i18n.min.js', $html);
    }

    public function testRenderScriptUsesCustomUrl(): void
    {
        $html = (new AltchaExtension($this->router, 'https://cdn.example.com/altcha.min.js'))->renderScript();

        $this->assertStringContainsString('https://cdn.example.com/altcha.min.js', $html);
    }

    public function testRenderScriptAddsNonceAttribute(): void
    {
        $html = (new AltchaExtension($this->router, null))->renderScript(nonce: 'abc123');

        $this->assertStringContainsString('nonce="abc123"', $html);
    }

    public function testRenderScriptAddsNonceOnAssetMapperInlineScript(): void
    {
        $html = (new AltchaExtension($this->router, null, useAssetMapper: true))->renderScript(nonce: 'abc123');

        $this->assertStringContainsString('nonce="abc123"', $html);
        $this->assertStringContainsString("import 'altcha/dist/altcha.i18n.js'", $html);
    }

    public function testRenderScriptEscapesXssInUrl(): void
    {
        $html = (new AltchaExtension($this->router, '"><script>alert(1)</script>'))->renderScript();

        $this->assertStringNotContainsString('<script>', $html);
    }

    public function testRenderScriptUsesImportWithAssetMapper(): void
    {
        $html = (new AltchaExtension($this->router, null, useAssetMapper: true))->renderScript();

        $this->assertStringContainsString("import 'altcha/dist/altcha.i18n.js'", $html);
        $this->assertStringNotContainsString('src=', $html);
    }

    public function testRenderScriptUsesCustomUrlEvenWithAssetMapper(): void
    {
        $html = (new AltchaExtension($this->router, '/build/js/altcha.min.js', useAssetMapper: true))->renderScript();

        $this->assertStringContainsString('src="/build/js/altcha.min.js"', $html);
        $this->assertStringNotContainsString("import 'altcha/dist/altcha.i18n.js'", $html);
    }
}
