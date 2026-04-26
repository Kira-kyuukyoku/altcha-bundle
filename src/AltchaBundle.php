<?php

declare(strict_types=1);

namespace KiraKyuukyoku\AltchaBundle;

use KiraKyuukyoku\AltchaBundle\Enum\Complexity;
use KiraKyuukyoku\AltchaBundle\Service\VerificationService;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class AltchaBundle extends AbstractBundle implements PrependExtensionInterface
{
    public function prepend(ContainerBuilder $container): void
    {
        $container->prependExtensionConfig('framework', [
            'translator' => [
                'paths' => [\dirname($this->getPath()) . '/translations'],
            ],
        ]);

        $container->prependExtensionConfig('twig', [
            'paths' => [\dirname($this->getPath()) . '/templates' => 'Altcha'],
            'form_themes' => ['@Altcha/form/altcha.html.twig'],
        ]);
    }

    public function configure(DefinitionConfigurator $definition): void
    {
        /** @var ArrayNodeDefinition $rootNode */
        $rootNode = $definition->rootNode();
        $rootNode
            ->children()
                ->scalarNode('hmac_key')
                    ->isRequired()
                    ->info('HMAC key (min 64 chars). Use an env var: "%env(ALTCHA_HMAC_KEY)%".')
                ->end()
                ->enumNode('complexity')
                    ->values(array_column(Complexity::cases(), 'value'))
                    ->defaultValue(Complexity::Low->value)
                    ->info('PBKDF2 difficulty: low (5k), medium (50k), high (200k) iterations.')
                ->end()
                ->integerNode('expiration')
                    ->defaultValue(300)
                    ->min(60)
                    ->info('Challenge lifetime in seconds.')
                ->end()
                ->scalarNode('cache_pool')
                    ->defaultValue('cache.app')
                    ->info('Cache pool service id used for replay protection.')
                ->end()
                ->scalarNode('script_url')
                    ->defaultNull()
                    ->info('Custom URL for the Altcha JS. Null = jsDelivr CDN. Set to a local path for self-hosting.')
                ->end()
            ->end();
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->import('../config/services.php');

        $container->parameters()
            ->set('altcha.hmac_key', $config['hmac_key'])
            ->set('altcha.complexity', $config['complexity'])
            ->set('altcha.expiration', $config['expiration'])
            ->set('altcha.script_url', $config['script_url'])
            ->set('altcha.use_asset_mapper', class_exists(\Symfony\Component\AssetMapper\AssetMapperInterface::class));

        $cachePool = $config['cache_pool'];
        \assert(\is_string($cachePool));
        $builder->getDefinition(VerificationService::class)
            ->setArgument('$cache', new Reference($cachePool));
    }
}
