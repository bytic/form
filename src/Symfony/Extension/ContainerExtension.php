<?php

declare(strict_types=1);

namespace Nip\Form\Symfony\Extension;

use Psr\Container\ContainerInterface;
use ReflectionClass;
use Symfony\Component\Form\FormExtensionInterface;
use Symfony\Component\Form\FormTypeGuesserInterface;
use Symfony\Component\Form\FormTypeInterface;

/**
 * Gets the form types that have constructor arguments from the container.
 */
class ContainerExtension implements FormExtensionInterface
{
    private ContainerInterface $container;

    public function __construct(ContainerInterface $container)
    {
        $this->container = $container;
    }

    public function getType(string $name): FormTypeInterface
    {
        return $this->container->get($name);
    }

    public function hasType(string $name): bool
    {
        if (!class_exists($name)) {
            return false;
        }
        $constructor = (new ReflectionClass($name))->getConstructor();

        return $constructor !== null
            && $constructor->getNumberOfRequiredParameters() > 0
            && $this->container->has($name);
    }

    public function getTypeExtensions(string $name): array
    {
        return [];
    }

    public function hasTypeExtensions(string $name): bool
    {
        return false;
    }

    public function getTypeGuesser(): ?FormTypeGuesserInterface
    {
        return null;
    }
}
