<?php

declare(strict_types=1);

namespace Nip\Form\Symfony\Extension;

use Symfony\Component\Form\AbstractExtension;

/**
 * Lets Symfony forms read a request object, and still read $_POST when they get none.
 */
class RequestExtension extends AbstractExtension
{
    protected function loadTypeExtensions(): array
    {
        return [new RequestTypeExtension()];
    }
}
