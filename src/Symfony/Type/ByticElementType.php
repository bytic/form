<?php

declare(strict_types=1);

namespace Nip\Form\Symfony\Type;

use Nip\Form\Elements\AbstractElement;
use Nip\Form\Form;
use Nip_Form_Element_Input_Group as InputGroup;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Field of a Symfony form that uses an element of bytic forms, such as "dateselect".
 *
 *     $builder->add('birthday', ByticElementType::class, ['element' => 'dateselect']);
 */
class ByticElementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $element = $this->createElement($builder->getName(), $options);

        $submitted = false;

        $builder->setAttribute('bytic_element', $element);
        $builder->addViewTransformer(new CallbackTransformer(
            static function ($data) use ($element, &$submitted) {
                // Symfony also calls this after a submit, when the element has to keep what was typed
                if ($data !== null && !$submitted) {
                    $element->getData($data, 'model');
                }

                return $element->getValue();
            },
            static function ($value) use ($element, &$submitted) {
                $submitted = true;
                $element->getData($value === '' ? null : $value, 'request');

                return $element->getValue('model');
            }
        ));

        if ($options['validate_element']) {
            $builder->addEventListener(FormEvents::POST_SUBMIT, static function (FormEvent $event) use ($element) {
                $element->setErrors([]);
                $element->validate();
                self::copyErrors($element->getErrors(), $event->getForm());
            });
        }
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        /** @var AbstractElement $element */
        $element = $form->getConfig()->getAttribute('bytic_element');
        if ($options['keep_name']) {
            $view->vars['full_name'] = $element->getName();
        } else {
            $this->renameElement($element, $view->vars['full_name']);
        }
        if (!$element->getId()) {
            $element->setId($view->vars['id']);
        }
        $view->vars['id'] = $element->getId();
        $view->vars['bytic_element'] = $element;
        if ($element->getType() === 'hidden') {
            // Printed without a label and a row
            array_splice($view->vars['block_prefixes'], -2, 0, ['hidden']);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'compound' => false,
            // Some elements send an array
            'multiple' => true,
            'element' => 'input',
            // Options of the element. It keeps plain text, as Symfony forms do
            'element_options' => [],
            // Receives the element, to add choices to a select for example
            'configure' => null,
            'validate_element' => true,
            'keep_name' => false,
        ]);
        $resolver->setAllowedTypes('element', ['string', AbstractElement::class]);
        $resolver->setAllowedTypes('element_options', 'array');
        $resolver->setAllowedTypes('configure', ['null', 'callable']);
        $resolver->setDefault('label', static function (Options $options) {
            return $options['element'] instanceof AbstractElement ? $options['element']->getLabel() : null;
        });
    }

    public function getBlockPrefix(): string
    {
        return 'bytic_element';
    }

    /**
     * Messages of bytic forms are HTML, and Symfony escapes them when it prints them.
     *
     * @internal
     */
    public static function copyErrors(array $messages, FormInterface $form): void
    {
        foreach ($messages as $message) {
            $form->addError(new FormError(html_entity_decode(strip_tags((string) $message), ENT_QUOTES, 'UTF-8')));
        }
    }

    private function createElement(string $name, array $options): AbstractElement
    {
        $element = $options['element'];
        if ($element instanceof AbstractElement) {
            return $element;
        }

        $form = new Form();
        $form->setRendererType('bootstrap5');
        $form->setOption('plain_text', $options['element_options']['plain_text'] ?? true);
        $element = $form->getNewElement($element);
        $element->setName($name);
        $element->setLabel(is_string($options['label']) ? $options['label'] : ucfirst($name));
        $element->setRequired($options['required']);
        foreach ($options['element_options'] as $key => $value) {
            $element->setOption($key, $value);
        }
        if ($options['configure'] !== null) {
            $options['configure']($element);
        }
        $form->addElement($element);

        return $element;
    }

    private function renameElement(AbstractElement $element, string $name): void
    {
        $element->setName($name);
        if (!$element instanceof InputGroup) {
            return;
        }
        // These elements get their name when they are added to the group
        foreach ($element->getElements() as $child) {
            $child->setName($name . ($element->isRequestArray() ? '[]' : ''));
        }
    }
}
