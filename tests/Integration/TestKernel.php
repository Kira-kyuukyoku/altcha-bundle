<?php

declare(strict_types=1);

namespace KiraKyuukyoku\AltchaBundle\Tests\Integration;

use KiraKyuukyoku\AltchaBundle\AltchaBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    public const string HMAC_KEY = '0000000000000000000000000000000000000000000000000000000000000000';

    /**
     * @param array<string, mixed> $altchaConfig
     */
    public function __construct(
        string $environment = 'test',
        bool $debug = true,
        private readonly array $altchaConfig = [],
    ) {
        parent::__construct($environment, $debug);
    }

    public function registerBundles(): iterable
    {
        return [
            new FrameworkBundle(),
            new TwigBundle(),
            new AltchaBundle(),
        ];
    }

    public function getProjectDir(): string
    {
        return $this->getCacheDir();
    }

    public function getCacheDir(): string
    {
        return \sprintf('%s/altcha-bundle-test/%s/cache', sys_get_temp_dir(), spl_object_hash($this));
    }

    public function getLogDir(): string
    {
        return \sprintf('%s/altcha-bundle-test/%s/logs', sys_get_temp_dir(), spl_object_hash($this));
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'test',
            'test' => true,
            'http_method_override' => false,
            'handle_all_throwables' => true,
            'php_errors' => ['log' => true],
            'router' => ['utf8' => true],
            'validation' => ['email_validation_mode' => 'html5'],
        ]);

        $container->extension('twig', [
            'strict_variables' => true,
        ]);

        $container->extension('altcha', array_replace(
            ['hmac_key' => self::HMAC_KEY],
            $this->altchaConfig,
        ));

        $container->services()->alias('test.form.factory', 'form.factory')->public();
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('@AltchaBundle/config/routes.php');
    }
}
