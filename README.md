# kira-kyuukyoku/altcha-bundle

![CI](https://github.com/Kira-kyuukyoku/altcha-bundle/actions/workflows/tests.yml/badge.svg?branch=main)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-blue)
![Symfony](https://img.shields.io/badge/Symfony-6.4%20%7C%207.x%20%7C%208.x-black)
![License](https://img.shields.io/badge/license-MIT-green)

Symfony bundle integrating [Altcha](https://altcha.org) — a proof-of-work CAPTCHA that is GDPR-compliant, RGAA-accessible, and fully self-hosted. No third-party requests, no tracking, no cookies.

This bundle covers the core proof-of-work flow (challenge generation, HMAC signing, PBKDF2 verification, anti-replay protection). It intentionally does not implement the [Altcha Sentinel](https://altcha.org/docs/api/sentinel/) feature, which relies on Altcha's external API and would break GDPR compliance.

**Requires:** PHP 8.2+ · Symfony 6.4, 7.x or 8.x

## Table of contents

- [Installation](#installation)
- [Configuration](#configuration)
- [Usage](#usage)
  - [With Symfony Form](#with-symfony-form)
  - [Standalone (without Symfony Form)](#standalone-without-symfony-form)
  - [Twig functions](#twig-functions-standalone)
  - [Multiple widgets on the same page](#multiple-widgets-on-the-same-page)
  - [Widget i18n](#widget-i18n)
  - [Self-hosting the JS](#self-hosting-the-js-eco-design)
  - [Validator constraint (on a DTO)](#validator-constraint-on-a-dto)
- [Translations](#translations)
- [Security](#security)
  - [Access control](#access-control)
  - [Rate limiting](#rate-limiting)
  - [CSP and Web Workers](#csp-and-web-workers)
  - [CSP nonce](#csp-nonce)
- [Testing](#testing)
  - [Unit and integration tests](#unit-and-integration-tests)
  - [Browser / functional tests](#browser--functional-tests)
- [License](#license)

## Installation

```bash
composer require kira-kyuukyoku/altcha-bundle
```

Register the bundle in `config/bundles.php`:

```php
return [
    // ...
    KiraKyuukyoku\AltchaBundle\AltchaBundle::class => ['all' => true],
];
```

Import the challenge route — pick **one** of the three methods below. The route is also declared via a `#[Route]` attribute on the controller, so combining two methods (e.g. a YAML import *and* attribute scanning over `@AltchaBundle/src/Controller/`) registers `altcha_challenge` twice and Symfony will throw `A route named "altcha_challenge" already exists`.

**PHP** (`config/routes.php`):
```php
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return function (RoutingConfigurator $routes): void {
    $routes->import('@AltchaBundle/config/routes.php');
};
```

**YAML** (`config/routes.yaml`):
```yaml
altcha:
    resource: '@AltchaBundle/config/routes.yaml'
```

**PHP attributes** — if your project already scans controllers via attributes:
```yaml
altcha:
    resource: '@AltchaBundle/src/Controller/'
    type: attribute
```

## Configuration

Create `config/packages/altcha.yaml`:

```yaml
altcha:
    hmac_key: '%env(ALTCHA_HMAC_KEY)%'   # required, min 64 chars
    complexity: low                        # low (5k) | medium (50k) | high (200k) iterations
    expiration: 300                        # challenge lifetime in seconds
    cache_pool: cache.app                  # PSR-6 pool for replay protection
    script_url: ~                          # null = jsDelivr CDN (see Self-hosting section below)
```

Generate a secure key:

```bash
php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"
```

Add it to your `.env`:

```dotenv
ALTCHA_HMAC_KEY=your_64_char_hex_key_here
```

## Usage

### With Symfony Form

Add `AltchaType` to your form class:

```php
use KiraKyuukyoku\AltchaBundle\Form\AltchaType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

final class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class)
            ->add('message', TextareaType::class)
            ->add('altcha', AltchaType::class);
    }
}
```

The bundle registers a form theme automatically — `form_row(form.altcha)` renders both the hidden input and the `<altcha-widget>` in one call:

```twig
{{ form_start(form) }}
    {{ form_row(form.name) }}
    {{ form_row(form.message) }}
    {{ form_row(form.altcha) }}
    <button type="submit">Send</button>
{{ form_end(form) }}

{{ altcha_script() }}  {# place before </body> #}
```

Available options:

```php
$builder->add('altcha', AltchaType::class, [
    // Automation
    'auto' => 'onsubmit',  // 'onsubmit' | 'onfocus' | 'onload' | 'off' (default: 'onsubmit')

    // UI
    'display' => null,     // 'standard' | 'bar' | 'floating' | 'overlay' | 'invisible'
    'type' => null,        // 'checkbox' | 'switch' | 'native'
    'theme' => null,       // 'default' | 'dark' | 'flat' | ...
    'hidelogo' => false,
    'hidefooter' => false,

    // i18n (widget auto-detects browser language — override if needed)
    'language' => null,    // ISO 639-1 code, e.g. 'fr'
    'strings' => null,     // override specific labels

    // Performance / behaviour
    'workers' => null,     // number of Web Workers for PoW
    'timeout' => null,     // ms before timeout (default: 90000)
    'validationMessage' => null,  // custom HTML5 setCustomValidity message

    // Catch-all for advanced settings (JSON-encoded as `configuration` attribute)
    'configuration' => ['minDuration' => 500],

    // Debug / testing
    'debug' => false,
    'test' => false,
]);
```

### Standalone (without Symfony Form)

Use `altcha_widget()` directly in any template and validate manually in the controller:

```php
use KiraKyuukyoku\AltchaBundle\Service\VerificationServiceInterface;

public function contact(Request $request, VerificationServiceInterface $altcha): Response
{
    if ($request->isMethod('POST')) {
        if (!$altcha->verify($request->request->getString('altcha'))) {
            // verification failed
        }
    }
}
```

```twig
<form method="post">
    {{ altcha_widget() }}
    <button type="submit">Send</button>
</form>

{{ altcha_script() }}  {# place before </body> #}
```

### Twig functions (standalone)

| Function | Description |
|----------|-------------|
| `altcha_widget(name, auto, id, strings, hidelogo, hidefooter, language, theme, display, type, workers, timeout, validationMessage, configuration, debug, test)` | Renders the `<altcha-widget>` web component |
| `altcha_script(nonce)` | Renders the `<script type="module">` tag |

### Multiple widgets on the same page

Each `<altcha-widget>` is a standalone web component that fetches its own challenge independently — there is no shared state between widgets.

For two separate forms on the same page, render each widget with a distinct `id` so you can target them individually with CSS or JavaScript:

```php
// ContactController
$loginForm  = $this->createForm(LoginType::class);
$contactForm = $this->createForm(ContactType::class);
```

```twig
{# Login form #}
{{ form_start(loginForm) }}
    {{ form_row(loginForm.altcha) }}
    <button type="submit">Log in</button>
{{ form_end(loginForm) }}

{# Contact form #}
{{ form_start(contactForm) }}
    {{ form_row(contactForm.altcha) }}
    <button type="submit">Send</button>
{{ form_end(contactForm) }}

{{ altcha_script() }}  {# one <script> tag is enough for all widgets #}
```

The `id` parameter is optional — omit it when you have only one widget per page.

### Widget i18n

The default CDN build (`altcha.i18n.min.js`) and the AssetMapper import (`altcha/dist/altcha.i18n.js`) **automatically detect the browser language** — no configuration required. If the user's browser is set to French, German, or any supported language, the widget UI adapts accordingly.

The `strings` option is only needed to **override specific strings** (custom wording, brand voice, unsupported language):

```php
// AltchaType option
$builder->add('altcha', AltchaType::class, [
    'strings' => ['label' => 'Please verify you are human'],
]);
```

```twig
{# Standalone Twig function #}
{{ altcha_widget(strings={'label': 'Please verify you are human'}) }}
```

Available override keys: `label`, `verified`, `verifying`, `error`, `expired`, `waitAlert`, `loading`, `verify`, `reload`, `cancel`, `footer`, `ariaLinkLabel`, `getAudioChallenge`, `enterCode`, `enterCodeAria`, `verificationRequired`, `enterCodeFromImage`.

> The `strings` option affects the visual widget only. PHP-side validation error messages use the Symfony `validators` translation domain — see [Translations](#translations).

### Self-hosting the JS (eco-design)

By default, `altcha_script()` loads the JS from the jsDelivr CDN. If you want zero external HTTP requests at runtime — for eco-design or strict CSP — manage the JS via npm and point `script_url` to your local build.

**With Webpack Encore:**

```bash
npm install altcha
```

In `webpack.config.js`:

```js
.copyFiles({
    from: './node_modules/altcha/dist/main',
    to: 'js/altcha.i18n.min.js',
    pattern: /altcha\.i18n\.min\.js$/,
})
```

**With AssetMapper:**

The bundle auto-detects AssetMapper. When detected, `altcha_script()` renders an ES module import instead of a CDN `<script>` tag. Register the i18n build once:

```bash
php bin/console importmap:require altcha/dist/altcha.i18n.js
```

That's it — no `script_url` config needed.

Update the JS anytime with `php bin/console importmap:update altcha`.

**With Webpack Encore:** update the JS anytime with `npm update altcha`.

### Validator constraint (on a DTO)

```php
use KiraKyuukyoku\AltchaBundle\Validator\Altcha;

final class ContactData
{
    #[Altcha]
    public string $altcha = '';
}
```

## Translations

There are two independent translation layers:

| Layer | Handled by | How |
|-------|-----------|-----|
| Widget UI ("I'm not a robot", "Verifying…") | Altcha i18n JS build | Auto-detected from browser language |
| PHP validation errors ("CAPTCHA failed") | Symfony `validators` domain | Ships with EN + FR, auto-loaded |

To override a PHP-side error message, add the key to your own `translations/validators.fr.yaml`:

```yaml
altcha.invalid: 'Vérification échouée, veuillez réessayer.'
altcha.empty: 'Merci de compléter le CAPTCHA.'
```

## Security

### Access control

The challenge endpoint (`/altcha/challenge`) must be publicly accessible — unauthenticated users need to reach it to receive a challenge before submitting any form.

If your application restricts access globally, explicitly allow the endpoint **before** the catch-all rule:

```yaml
# config/packages/security.yaml
security:
    access_control:
        - { path: ^/altcha/challenge, roles: PUBLIC_ACCESS }
        - { path: ^/, roles: ROLE_USER }  # your global rule
```

Without this, the widget will silently fail to fetch a challenge and the form will never submit.

- The HMAC key signs every challenge — forged challenges are rejected.
- Every solved challenge is stored in the cache pool and rejected on reuse (anti-replay).
- Challenge expiry is verified locally before calling the upstream library.
- The challenge endpoint returns `Cache-Control: no-store, no-cache` and `Pragma: no-cache`.

### Rate limiting

The `/altcha/challenge` endpoint is public and unauthenticated. Add rate limiting to prevent abuse. With `symfony/rate-limiter`:

```yaml
# config/packages/rate_limiter.yaml
framework:
    rate_limiter:
        altcha_challenge:
            policy: sliding_window
            limit: 20
            interval: '1 minute'
```

```php
// In a kernel event listener or middleware
use Symfony\Component\RateLimiter\RateLimiterFactory;

public function __construct(
    #[Target('altchaChallenge')] private RateLimiterFactory $limiter,
) {}
```

Or apply a rate limit at the reverse-proxy level (Nginx, Caddy, Cloudflare) on the path `/altcha/challenge`.

### CSP and Web Workers

The Altcha widget solves proof-of-work using **Web Workers** created from `blob:` URLs. If your application sets a `Content-Security-Policy`, you must add `worker-src blob:` — otherwise the widget will silently fail and display a verification error.

```apache
# .htaccess (Apache)
Header always set Content-Security-Policy "... worker-src blob:; ..."
```

```nginx
# nginx
add_header Content-Security-Policy "... worker-src blob:; ...";
```

If you cannot modify the CSP (e.g. CDN-managed headers), you can disable workers and fall back to main-thread computation — slightly slower but no `blob:` requirement:

```twig
{{ altcha_widget(workers=0) }}
```

Or via the form type:

```php
$builder->add('altcha', AltchaType::class, ['workers' => 0]);
```

### CSP nonce

If your application uses a Content-Security-Policy with a nonce, pass it to `altcha_script()`:

```twig
{{ altcha_script(nonce=csp_nonce()) }}
```

## Testing

### Unit and integration tests

Mock `VerificationServiceInterface` so the validator always passes without a real challenge:

```php
use KiraKyuukyoku\AltchaBundle\Service\VerificationServiceInterface;

$this->mock(VerificationServiceInterface::class)
    ->shouldReceive('verify')
    ->andReturn(true);
```

Or bind a fake service in `config/services_test.yaml`:

```yaml
KiraKyuukyoku\AltchaBundle\Service\VerificationServiceInterface:
    class: App\Tests\Fake\AlwaysValidAltcha
```

```php
// src/Tests/Fake/AlwaysValidAltcha.php
final class AlwaysValidAltcha implements VerificationServiceInterface
{
    public function verify(string $payload): bool { return true; }
}
```

### Browser / functional tests

Add `test: true` to the widget so it auto-solves without a real proof-of-work, then bind `AlwaysValidAltcha` server-side as above:

```php
$builder->add('altcha', AltchaType::class, ['test' => true]);
```

Or set it globally via `when@test` in your form factory / test kernel.

## License

MIT — [Kira-kyuukyoku](https://www.nekoro.fr)
