<?php

declare(strict_types=1);

namespace KiraKyuukyoku\AltchaBundle\Twig;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class AltchaExtension extends AbstractExtension
{
    private const DEFAULT_SCRIPT_URL = 'https://cdn.jsdelivr.net/npm/altcha/dist/main/altcha.i18n.min.js';

    public function __construct(
        private readonly UrlGeneratorInterface $router,
        private readonly ?string $scriptUrl,
        private readonly bool $useAssetMapper = false,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('altcha_widget', $this->renderWidget(...), ['is_safe' => ['html']]),
            new TwigFunction('altcha_script', $this->renderScript(...), ['is_safe' => ['html']]),
        ];
    }

    /**
     * Renders the <altcha-widget> web component.
     *
     * Requires the i18n build of the Altcha JS (default CDN URL uses altcha.i18n.min.js).
     *
     * @param string                    $name              Form field name (use form.altcha.vars.full_name).
     * @param string                    $auto              'onsubmit' | 'onfocus' | 'onload' | 'off'
     * @param string|null               $id                HTML id attribute for CSS/JS targeting
     * @param array<string,string>|null $strings           override widget UI strings (i18n auto-detects browser lang)
     * @param bool                      $hidelogo          hide the Altcha logo
     * @param bool                      $hidefooter        hide the Altcha footer/attribution
     * @param string|null               $language          ISO 639-1 code ('fr', 'de'...) — overrides auto-detect.
     * @param string|null               $theme             Visual theme ('default', 'dark', 'flat'...).
     * @param string|null               $display           layout: 'standard'|'bar'|'floating'|'overlay'|'invisible'
     * @param string|null               $type              interaction style: 'checkbox'|'switch'|'native'
     * @param int|null                  $workers           number of Web Workers for PoW computation
     * @param int|null                  $timeout           verification timeout in ms (default: 90000)
     * @param string|null               $validationMessage custom HTML5 setCustomValidity message
     * @param array<string,mixed>|null  $configuration     JSON-encoded catch-all for advanced settings
     * @param bool                      $debug             enable verbose console logging
     * @param bool                      $test              mock a successful verification (testing only)
     */
    public function renderWidget(
        string $name = 'altcha',
        string $auto = 'onsubmit',
        ?string $id = null,
        ?array $strings = null,
        bool $hidelogo = false,
        bool $hidefooter = false,
        ?string $language = null,
        ?string $theme = null,
        ?string $display = null,
        ?string $type = null,
        ?int $workers = null,
        ?int $timeout = null,
        ?string $validationMessage = null,
        ?array $configuration = null,
        bool $debug = false,
        bool $test = false,
    ): string {
        $challengeUrl = $this->router->generate('altcha_challenge');

        $attrs = \sprintf(
            'name="%s" challenge="%s" auto="%s"',
            htmlspecialchars($name, \ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($challengeUrl, \ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($auto, \ENT_QUOTES, 'UTF-8'),
        );

        if (null !== $id) {
            $attrs .= \sprintf(' id="%s"', htmlspecialchars($id, \ENT_QUOTES, 'UTF-8'));
        }

        if (null !== $language) {
            $attrs .= \sprintf(' language="%s"', htmlspecialchars($language, \ENT_QUOTES, 'UTF-8'));
        }

        if (null !== $theme) {
            $attrs .= \sprintf(' theme="%s"', htmlspecialchars($theme, \ENT_QUOTES, 'UTF-8'));
        }

        if (null !== $display) {
            $attrs .= \sprintf(' display="%s"', htmlspecialchars($display, \ENT_QUOTES, 'UTF-8'));
        }

        if (null !== $type) {
            $attrs .= \sprintf(' type="%s"', htmlspecialchars($type, \ENT_QUOTES, 'UTF-8'));
        }

        if (null !== $workers) {
            $attrs .= \sprintf(' workers="%d"', $workers);
        }

        // timeout, validationMessage, hideLogo, hideFooter, debug, test, strings
        // are not observed attributes in altcha v3 — they go via the configuration JSON.
        $configOverrides = [];
        if (null !== $timeout) {
            $configOverrides['timeout'] = $timeout;
        }
        if (null !== $validationMessage) {
            $configOverrides['validationMessage'] = $validationMessage;
        }
        if ($hidelogo) {
            $configOverrides['hideLogo'] = true;
        }
        if ($hidefooter) {
            $configOverrides['hideFooter'] = true;
        }
        if ($debug) {
            $configOverrides['debug'] = true;
        }
        if ($test) {
            $configOverrides['test'] = true;
        }
        if (null !== $strings) {
            $configOverrides['strings'] = $strings;
        }

        $mergedConfig = array_replace($configOverrides, $configuration ?? []);

        if ([] !== $mergedConfig) {
            $attrs .= \sprintf(
                ' configuration="%s"',
                htmlspecialchars(
                    json_encode($mergedConfig, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE),
                    \ENT_QUOTES,
                    'UTF-8',
                ),
            );
        }

        return \sprintf('<altcha-widget %s></altcha-widget>', $attrs);
    }

    /**
     * Renders the <script type="module"> tag for the Altcha web component.
     * Place before </body> for optimal performance.
     */
    public function renderScript(?string $nonce = null): string
    {
        $nonceAttr = null !== $nonce
            ? \sprintf(' nonce="%s"', htmlspecialchars($nonce, \ENT_QUOTES, 'UTF-8'))
            : '';

        if ($this->useAssetMapper && null === $this->scriptUrl) {
            return \sprintf(
                '<script type="module"%s>import \'altcha/dist/altcha.i18n.js\';</script>',
                $nonceAttr,
            );
        }

        $url = $this->scriptUrl ?? self::DEFAULT_SCRIPT_URL;

        return \sprintf(
            '<script type="module" src="%s"%s></script>',
            htmlspecialchars($url, \ENT_QUOTES, 'UTF-8'),
            $nonceAttr,
        );
    }
}
