<?php

declare(strict_types=1);

namespace KiraKyuukyoku\AltchaBundle\Form;

use KiraKyuukyoku\AltchaBundle\Validator\Altcha;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/** @extends AbstractType<array<string, mixed>> */
final class AltchaType extends AbstractType
{
    public function __construct(
        private readonly UrlGeneratorInterface $router,
    ) {
    }

    public function getParent(): string
    {
        return HiddenType::class;
    }

    public function getBlockPrefix(): string
    {
        return 'altcha';
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'mapped' => false,
            'label' => false,
            'constraints' => [new Altcha()],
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
        ]);

        $resolver->setAllowedValues('auto', ['off', 'onfocus', 'onload', 'onsubmit']);
        $resolver->setAllowedValues('display', [null, 'standard', 'bar', 'floating', 'overlay', 'invisible']);
        $resolver->setAllowedValues('type', [null, 'checkbox', 'switch', 'native']);
        $resolver->setAllowedTypes('strings', ['null', 'array']);
        $resolver->setAllowedTypes('hidelogo', 'bool');
        $resolver->setAllowedTypes('hidefooter', 'bool');
        $resolver->setAllowedTypes('language', ['null', 'string']);
        $resolver->setAllowedTypes('theme', ['null', 'string']);
        $resolver->setAllowedTypes('workers', ['null', 'int']);
        $resolver->setAllowedTypes('timeout', ['null', 'int']);
        $resolver->setAllowedTypes('validationMessage', ['null', 'string']);
        $resolver->setAllowedTypes('configuration', ['null', 'array']);
        $resolver->setAllowedTypes('debug', 'bool');
        $resolver->setAllowedTypes('test', 'bool');
    }

    /**
     * @param array<string, mixed> $options
     */
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $configOverrides = [];
        if (null !== $options['timeout']) {
            $configOverrides['timeout'] = $options['timeout'];
        }
        if (null !== $options['validationMessage']) {
            $configOverrides['validationMessage'] = $options['validationMessage'];
        }
        if ($options['hidelogo']) {
            $configOverrides['hideLogo'] = true;
        }
        if ($options['hidefooter']) {
            $configOverrides['hideFooter'] = true;
        }
        if ($options['debug']) {
            $configOverrides['debug'] = true;
        }
        if ($options['test']) {
            $configOverrides['test'] = true;
        }
        if (null !== $options['strings']) {
            $configOverrides['strings'] = $options['strings'];
        }

        /** @var array<string, mixed> $userConfig */
        $userConfig = $options['configuration'] ?? [];
        $mergedConfig = array_replace($configOverrides, $userConfig);

        /** @var array<string, mixed> $vars */
        $vars = $view->vars;
        $view->vars = array_replace($vars, [
            'challenge_url' => $this->router->generate('altcha_challenge'),
            'auto' => $options['auto'],
            'language' => $options['language'],
            'theme' => $options['theme'],
            'display' => $options['display'],
            'altcha_type' => $options['type'],
            'workers' => $options['workers'],
            'configuration' => [] !== $mergedConfig ? $mergedConfig : null,
        ]);
    }
}
