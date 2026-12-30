<?php

namespace Nip\Form;

use Nip\Form\Symfony\SymfonyForms;
use Nip\Records\AbstractModels\Record;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormInterface as SymfonyFormInterface;

/**
 * Creates both kinds of forms: bytic form classes and Symfony form types.
 *
 * @package Nip\Form
 */
class FormFactory
{
    /**
     * @param string $type A class that extends AbstractForm, or a Symfony form type
     * @param mixed $data The model, object or array with the first values
     * @param array $options Options of the type. For a bytic form, "method" and "action" are its attributes
     * @return AbstractForm|SymfonyFormInterface
     */
    public function create(string $type = FormType::class, $data = null, array $options = [])
    {
        if (is_subclass_of($type, AbstractForm::class)) {
            return $this->createByticForm($type, $data, $options);
        }

        return SymfonyForms::factory()->create($type, $data, $options);
    }

    /**
     * @param string|null $type The form class
     * @return AbstractForm|null
     */
    public function createFormModel(Record $model, $type = null)
    {
        return $type === null ? null : $this->createByticForm($type, $model, []);
    }

    private function createByticForm(string $type, $data, array $options): AbstractForm
    {
        $attributes = array_intersect_key($options, ['method' => 1, 'action' => 1]);
        /** @var AbstractForm $form */
        $form = new $type();
        foreach (array_diff_key($options, $attributes) as $name => $value) {
            $form->setOption($name, $value);
        }

        // A form of a model reads it when it is initialized
        $isModel = $data instanceof Record && method_exists($form, 'setModel');
        if ($isModel) {
            $form->setModel($data);
        }
        $form->initializeIfNotInitialized();
        if (isset($attributes['method'])) {
            $form->setMethod(strtolower($attributes['method']));
        }
        if (isset($attributes['action'])) {
            $form->setAction($attributes['action']);
        }

        return $isModel || $data === null ? $form : $form->setData($data);
    }
}
