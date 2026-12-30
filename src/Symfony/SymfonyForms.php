<?php

declare(strict_types=1);

namespace Nip\Form\Symfony;

use Psr\Container\ContainerInterface;
use Symfony\Component\Form\Extension\Core\CoreExtension;
use Symfony\Component\Form\Extension\Csrf\CsrfExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormExtensionInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormRenderer;
use Symfony\Component\Form\FormRendererInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\OptionsResolver\Exception\UndefinedOptionsException;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Finds the services that Symfony forms need, or creates them when the application has none.
 */
final class SymfonyForms
{
    /**
     * A bundle's own services, when bytic/application makes them available under this prefix.
     */
    public const BUNDLES_PREFIX = 'bundles.';

    private static ?FormFactoryInterface $factory = null;

    private static ?ValidatorInterface $validator = null;

    public static function factory(): FormFactoryInterface
    {
        $factory = self::find('form.factory', FormFactoryInterface::class);
        if ($factory !== null) {
            return $factory;
        }

        return self::$factory ??= Forms::createFormFactoryBuilder()
            ->addExtensions(self::extensions())
            ->getFormFactory();
    }

    /**
     * The extensions that FrameworkBundle also adds, for the packages that are installed.
     *
     * @return FormExtensionInterface[]
     */
    public static function extensions(?ContainerInterface $container = null): array
    {
        $extensions = [new CoreExtension(), new Extension\RequestExtension()];

        $tokens = self::csrfTokenManager($container);
        if ($tokens !== null) {
            $extensions[] = new CsrfExtension($tokens, self::translator($container));
        }

        $validator = self::validator($container);
        if ($validator !== null) {
            $extensions[] = new ValidatorExtension($validator, false);
        }

        $container = $container ?? self::container();
        if ($container !== null) {
            $extensions[] = new Extension\ContainerExtension($container);
        }

        return $extensions;
    }

    /**
     * Null when symfony/validator is not installed.
     */
    public static function validator(?ContainerInterface $container = null): ?ValidatorInterface
    {
        if (!class_exists(Validation::class)) {
            return null;
        }
        $validator = self::find('validator', ValidatorInterface::class, $container);
        if ($validator !== null) {
            return $validator;
        }
        if (self::$validator === null) {
            $builder = Validation::createValidatorBuilder();
            method_exists($builder, 'enableAttributeMapping')
                ? $builder->enableAttributeMapping()
                : $builder->enableAnnotationMapping();
            $translator = self::translator($container);
            if ($translator !== null) {
                $builder->setTranslator($translator);
            }
            self::$validator = $builder->getValidator();
        }

        return self::$validator;
    }

    public static function translator(?ContainerInterface $container = null): ?TranslatorInterface
    {
        return self::find('translator', TranslatorInterface::class, $container);
    }

    public static function csrfTokenManager(?ContainerInterface $container = null): ?CsrfTokenManagerInterface
    {
        return self::find('security.csrf.token_manager', CsrfTokenManagerInterface::class, $container);
    }

    /**
     * Builder of an unnamed form without a CSRF token, for forms that are only a part of something else.
     */
    public static function unprotectedBuilder(string $type, array $options = []): FormBuilderInterface
    {
        try {
            return self::factory()->createNamedBuilder('', $type, null, $options + ['csrf_protection' => false]);
        } catch (UndefinedOptionsException $exception) {
            // The option only exists together with the CSRF extension
            return self::factory()->createNamedBuilder('', $type, null, $options);
        }
    }

    /**
     * Renders forms without Twig.
     */
    public static function renderer(?FormTheme $theme = null): FormRendererInterface
    {
        $engine = new PhpRendererEngine([$theme ?? new FormTheme(self::translator())]);
        $renderer = new FormRenderer($engine, self::csrfTokenManager());
        $engine->setRenderer($renderer);

        return $renderer;
    }

    /**
     * Forgets the services created here, for tests and long running processes.
     */
    public static function reset(): void
    {
        self::$factory = null;
        self::$validator = null;
    }

    private static function container(): ?ContainerInterface
    {
        $container = function_exists('app') ? app() : null;

        return $container instanceof ContainerInterface ? $container : null;
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T|null
     */
    private static function find(string $id, string $class, ?ContainerInterface $container = null): ?object
    {
        $container = $container ?? self::container();
        foreach ($container === null ? [] : [$id, self::BUNDLES_PREFIX . $id] as $name) {
            $service = $container->has($name) ? $container->get($name) : null;
            if ($service instanceof $class) {
                return $service;
            }
        }

        return null;
    }
}
