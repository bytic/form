<?php

namespace Nip\Form\Traits;

use LogicException;
use Nip\Form\Elements\AbstractElement;
use Nip\Form\Elements\SymfonyElement;
use Nip\Form\Symfony\SymfonyForms;

/**
 * Checks the Symfony constraints in the option "constraints" of an element.
 *
 * @package Nip\Form\Traits
 */
trait ValidatesConstraintsTrait
{
    /**
     * @param AbstractElement $element
     */
    private function validateConstraints($element): void
    {
        // Select elements return their choices from getOptions(), so this asks for the option itself
        $constraints = $element instanceof SymfonyElement ? null : $element->getOption('constraints');
        if (!$constraints) {
            return;
        }
        $validator = SymfonyForms::validator();
        if ($validator === null) {
            throw new LogicException('The "constraints" option needs a package. Run: composer require symfony/validator');
        }

        $value = $element->getValue();
        if (is_string($value) && !$element->isPlainText()) {
            // The rules are about what was typed, not about its escaped form
            $value = html_entity_decode($value, ENT_QUOTES, 'UTF-8');
        }
        foreach ($validator->validate($value, $constraints) as $violation) {
            // Forms print messages as they are, and this one can contain what was typed
            $element->addError(htmlspecialchars((string) $violation->getMessage(), ENT_QUOTES));
        }
    }
}
