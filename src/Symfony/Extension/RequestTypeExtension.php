<?php

declare(strict_types=1);

namespace Nip\Form\Symfony\Extension;

use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormBuilderInterface;

class RequestTypeExtension extends AbstractTypeExtension
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->setRequestHandler(new RequestHandler());
    }

    public static function getExtendedTypes(): iterable
    {
        return [FormType::class];
    }
}
