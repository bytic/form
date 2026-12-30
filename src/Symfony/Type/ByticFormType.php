<?php

declare(strict_types=1);

namespace Nip\Form\Symfony\Type;

use Nip\Form\AbstractForm;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * A bytic form as a Symfony form, or as a part of one.
 *
 *     $builder->add('address', ByticFormType::class, ['form' => AddressForm::class]);
 *
 * Each element becomes a Symfony field. The form still validates itself, but process() is not called.
 */
class ByticFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $form = $options['form'];
        if (is_string($form)) {
            $form = new $form();
            $form->setOption('plain_text', true);
        }
        $form->initializeIfNotInitialized();

        $names = [];
        foreach ($form->getElements() as $name => $element) {
            $child = trim((string) preg_replace('/[^a-zA-Z0-9_]+/', '_', (string) $name), '_');
            $names[$child] = $element;
            $builder->add($child, ByticElementType::class, [
                'element' => $element,
                'required' => $element->isRequired(),
                'property_path' => $this->propertyPath((string) $name, $options['data_class'] ?? null),
                'validate_element' => false,
                'keep_name' => $options['keep_names'],
            ]);
        }
        $builder->setAttribute('bytic_form', $form);

        $builder->addEventListener(FormEvents::POST_SUBMIT, static function (FormEvent $event) use ($form, $names) {
            foreach ($names as $element) {
                $element->setErrors([]);
            }
            $form->processValidation();
            foreach ($names as $name => $element) {
                ByticElementType::copyErrors($element->getErrors(), $event->getForm()->get($name));
            }
            ByticElementType::copyErrors((array) $form->getMessagesType('error'), $event->getForm());
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('form');
        $resolver->setAllowedTypes('form', ['string', AbstractForm::class]);
        $resolver->setAllowedValues('form', static function ($form) {
            return is_object($form) || is_subclass_of($form, AbstractForm::class);
        });
        // For a view of a form that is submitted as a bytic form
        $resolver->setDefault('keep_names', false);
    }

    public function getBlockPrefix(): string
    {
        return 'bytic_form';
    }

    /**
     * address[city] is [address][city] in an array, and address.city in an object.
     */
    private function propertyPath(string $name, ?string $dataClass): string
    {
        $parts = array_filter(explode('[', str_replace(']', '', $name)), 'strlen');

        return $dataClass === null ? '[' . implode('][', $parts) . ']' : implode('.', $parts);
    }
}
