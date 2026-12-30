<?php

namespace Nip\Form;

use Nip\Container\ServiceProviders\Providers\AbstractServiceProvider;
use Nip\Container\ServiceProviders\Providers\BootableServiceProviderInterface;
use Nip\Form\Symfony\SymfonyForms;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormRegistry;
use Symfony\Component\Form\ResolvedFormTypeFactory;

/**
 * Class FilesystemServiceProvider
 * @package Nip\Filesystem
 *
 * @inspiration https://github.com/laravel/framework/blob/5.4/src/Illuminate/Filesystem/FilesystemServiceProvider.php
 *
 */
class FormServiceProvider extends AbstractServiceProvider implements BootableServiceProviderInterface
{
    public const FORM_REGISTRY = 'form.registry';
    public const FORM_EXTENSIONS = 'form.extensions';
    public const FORM_FACTORY = 'form.factory';

    /**
     * @inheritdoc
     */
    public function provides(): array
    {
        return [
            static::FORM_REGISTRY,
            static::FORM_EXTENSIONS,
            static::FORM_FACTORY,
        ];
    }

    /**
     * @inheritdoc
     */
    public function register()
    {
        $this->registerFormRegistry();
        $this->registerFormExtensions();
        $this->registerFormFactory();
    }

    public function boot()
    {
        //        $this->mergeDefaultFilesystem();
    }

    /**
     * Register the native filesystem implementation.
     *
     * @return void
     */
    protected function registerFormRegistry()
    {
        $this->getContainer()->share(
            static::FORM_REGISTRY,
            function () {
                // The container wraps arrays in a collection, Symfony expects an array
                $extensions = $this->getContainer()->get(static::FORM_EXTENSIONS);
                $extensions = is_array($extensions) ? $extensions : iterator_to_array($extensions);

                return new FormRegistry(
                    // The extensions of the application come first, so that they can replace a type
                    array_merge($extensions, $this->missingExtensions($extensions)),
                    new ResolvedFormTypeFactory()
                );
            }
        );
    }

    /**
     * An extension that is added twice would, for example, report each error twice.
     */
    private function missingExtensions(array $extensions): array
    {
        $classes = array_map('get_class', $extensions);

        return array_filter(
            SymfonyForms::extensions($this->getContainer()),
            static function ($extension) use ($classes) {
                return !in_array(get_class($extension), $classes, true);
            }
        );
    }

    /**
     * Register the native filesystem implementation.
     *
     * @return void
     */
    protected function registerFormExtensions()
    {
        $this->getContainer()->share(
            static::FORM_EXTENSIONS,
            function () {
                return [

                ];
            }
        );
    }

    /**
     * Register the native filesystem implementation.
     *
     * @return void
     */
    protected function registerFormFactory()
    {
        $this->getContainer()->share(
            static::FORM_FACTORY,
            function () {
                // FrameworkBundle has a factory with the form types and extensions of the bundles
                $id = SymfonyForms::BUNDLES_PREFIX . static::FORM_FACTORY;
                $factory = $this->getContainer()->has($id) ? $this->getContainer()->get($id) : null;
                if ($factory instanceof FormFactoryInterface) {
                    return $factory;
                }

                return new \Symfony\Component\Form\FormFactory(
                    $this->getContainer()->get(static::FORM_REGISTRY)
                );
            }
        );
    }
}
