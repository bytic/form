<?php

namespace Nip\Form\Traits;

use Nip\Form\Elements\AbstractElement;

/**
 * Trait SymfonyFormCompatibilityTrait
 *
 * Provides Symfony FormInterface-compatible methods for backward compatibility
 * while maintaining the existing API.
 *
 * @package Nip\Form\Traits
 */
trait SymfonyFormCompatibilityTrait
{
    private $submitted = false;
    private $formParent = null;

    /**
     * Returns all children in the form.
     *
     * @return array An array of FormInterface instances
     */
    public function all()
    {
        return $this->getElements();
    }

    /**
     * Returns whether the form has a child with the given name.
     *
     * @param string $name
     *
     * @return bool
     */
    public function has($name)
    {
        return $this->hasElement($name);
    }

    /**
     * Returns the child with the given name.
     *
     * @param string $name
     *
     * @return FormInterface|AbstractElement
     */
    public function get($name)
    {
        return $this->getElement($name);
    }

    /**
     * Removes the child with the given name.
     *
     * @param string $name
     *
     * @return $this
     */
    public function remove($name)
    {
        return $this->removeElement($name);
    }

    /**
     * Returns whether the form is the root of the form tree.
     *
     * @return bool
     */
    public function isRoot()
    {
        return null === $this->formParent;
    }

    /**
     * Returns the parent form.
     *
     * @return FormInterface|null
     */
    public function getParent()
    {
        return $this->formParent;
    }

    /**
     * Returns the root of the form tree.
     *
     * @return FormInterface The root of the tree
     */
    public function getRoot()
    {
        return $this->formParent ? $this->formParent->getRoot() : $this;
    }

    /**
     * Sets the parent form.
     *
     * @param FormInterface|null $parent
     *
     * @return $this
     */
    public function setParent($parent = null)
    {
        $this->formParent = $parent;

        return $this;
    }

    /**
     * Fills the elements with the values of an array or of an object.
     * Elements without a value in the data are left as they are.
     *
     * @param array|object|null $modelData
     *
     * @return $this
     */
    public function setData($modelData)
    {
        $this->initializeIfNotInitialized();

        foreach ($this->getElements() as $name => $element) {
            $value = is_object($modelData)
                ? $this->getValueFromObject($modelData, $name)
                : $this->getValueByElementName((array) $modelData, $name);

            if ($value !== null) {
                $element->getData($value, 'model');
            }
        }

        return $this;
    }

    /**
     * @param object $object
     * @param string $name
     * @return mixed|null
     */
    private function getValueFromObject($object, $name)
    {
        $getter = 'get' . ucfirst($name);
        if (method_exists($object, $getter) && is_callable([$object, $getter])) {
            return $object->$getter();
        }

        return isset($object->$name) ? $object->$name : null;
    }

    /**
     * Returns the normalized data of the field.
     *
     * Note: getData() is provided by DataProcessingTrait
     * which collects data from form elements
     *
     * @return mixed When the field is not submitted, the default data is returned.
     *               When the field is submitted, the normalized submitted data is returned.
     */
    public function getNormData()
    {
        return $this->getData();
    }

    /**
     * Returns the data transformed by the value transformer.
     *
     * @return mixed
     */
    public function getViewData()
    {
        return $this->getData();
    }

    /**
     * Submits data to the form and validates it.
     *
     * Reads and validates the elements in the same way as validate(), but takes the data
     * as a parameter instead of from $_POST or $_GET. It does not call process().
     *
     * @param array|null $submittedData The submitted data
     * @param bool $clearMissing Whether to empty the elements that are missing in the submitted data
     *
     * @return $this
     */
    public function submit($submittedData, $clearMissing = true)
    {
        $this->initializeIfNotInitialized();
        $submittedData = (array) $submittedData;

        if ($clearMissing) {
            $this->getDataFromRequest($submittedData);
        } else {
            foreach ($this->getElements() as $name => $element) {
                if (array_key_exists(explode('[', $name)[0], $submittedData)) {
                    $this->getElementDataFromRequest($element, $name, $submittedData);
                }
            }
        }

        $this->submitted = true;
        $this->errorsByField = null;
        $this->processValidation();

        return $this;
    }

    /**
     * Returns whether data was submitted with submit() or read by validate().
     *
     * @return bool
     */
    public function isSubmitted()
    {
        return $this->submitted;
    }

    /**
     * Elements have no data transformers that can fail, so this is always true.
     *
     * @return bool
     */
    public function isSynchronized()
    {
        return true;
    }

    /**
     * Note: isValid() is provided by HasExecutionMethodsTrait
     * which checks if the form has any errors
     */
}
