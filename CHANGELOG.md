# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - Unreleased

### Fixed
- The form theme is now registered: `form_row(form.altcha)` renders the `<altcha-widget>` instead of an empty hidden input
- AssetMapper is now detected when installed (the previous check always returned `false`)
- AssetMapper import uses `altcha/i18n`, the former `altcha/dist/altcha.i18n.js` path does not exist in altcha 3. Run `php bin/console importmap:require altcha/i18n`, or set `script_url` to keep a script URL

### Changed
- The default CDN URL is pinned to altcha v3
- Requires `altcha-org/altcha` ^2.5 (security fixes)
- **Requires PHP 8.4+** (was 8.2+)
- Dev tools: PHPUnit 13, PHP_CodeSniffer 4
- CI runs PHP 8.4 / 8.5 against Symfony 6.4, 7.4 and 8.2

## [1.0.0] - 2026-04-26

### Added

#### Core
- Proof-of-work challenge generation via `ChallengeService` (PBKDF2-SHA256, configurable complexity)
- HMAC-SHA256 challenge signing — minimum 64-character key enforced at boot
- PBKDF2 verification with configurable complexity: `low` (5k), `medium` (50k), `high` (200k) iterations
- Anti-replay protection via PSR-6 cache pool (`cache_pool` config option)
- Local expiry check before upstream library verification (`expiration` config option)
- `ChallengeServiceInterface` and `VerificationServiceInterface` for testability and extensibility
- `ChallengeController` returns `Cache-Control: no-store, no-cache` and `Pragma: no-cache`

#### Symfony integration
- `AltchaType` form type (extends `HiddenType`, `mapped: false`) with full widget option surface: `auto`, `display`, `type`, `theme`, `language`, `workers`, `timeout`, `validationMessage`, `strings`, `configuration`, `hidelogo`, `hidefooter`, `debug`, `test`
- Form theme auto-registered: `form_row(form.altcha)` renders both hidden input and `<altcha-widget>` — no separate Twig call needed
- Validator constraint `#[Altcha]` usable on DTOs and form types
- `PrependExtensionInterface` for automatic translation path and form theme registration
- Compatible with Symfony 6.4, 7.x and 8.x

#### Twig
- `altcha_widget()` — renders `<altcha-widget>` web component with all native attributes: `name`, `auto`, `id`, `strings`, `hidelogo`, `hidefooter`, `language`, `theme`, `display`, `type`, `workers`, `timeout`, `validationMessage`, `configuration`, `debug`, `test`
- `altcha_script(nonce)` — renders `<script type="module">` tag with optional CSP nonce support
- jsDelivr CDN default uses i18n build (`altcha.i18n.min.js`) — auto-detects browser language, no configuration needed
- Auto-detection of AssetMapper: renders `import 'altcha/dist/altcha.i18n.js'` ES module import when detected
- Custom `script_url` config to self-host the JS (Webpack Encore or any CDN)

#### Translations
- English (`validators.en.yaml`) and French (`validators.fr.yaml`) translations
- Translation keys: `altcha.invalid`, `altcha.empty`
- Override-friendly via standard Symfony translation path priority

#### Quality & tooling
- PHPStan level 10 with `phpstan-symfony` extension
- PHPCS (PSR-12, 120-character line limit)
- PHP CS Fixer (`@Symfony`, `@PHP82Migration` rulesets)
- Rector (`PHP82`, `CODE_QUALITY`, `DEAD_CODE`, `TYPE_DECLARATION` sets)
- PHPUnit 11 — 69 tests, 171 assertions covering all services, form type, Twig extension, validator and controller
- CI matrix: PHP 8.2 / 8.3 / 8.4 / 8.5 × Symfony 6.4 / 7.4 / 8.0
- `roave/security-advisories` in dev dependencies

#### Open source
- MIT license
- `.gitattributes` with `export-ignore` for all dev files (clean Composer archive)
- `suggest` section: `symfony/asset-mapper`, `symfony/rate-limiter`
- Support links (issues, source) in `composer.json`

[1.1.0]: https://github.com/kira-kyuukyoku/altcha-bundle/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/kira-kyuukyoku/altcha-bundle/releases/tag/v1.0.0
