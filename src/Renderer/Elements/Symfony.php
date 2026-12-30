<?php

use Nip\Form\Renderer\Elements\AbstractElementRenderer;
use Nip\Form\Symfony\SymfonyForms;

/**
 * Prints a Symfony form type with the PHP theme.
 */
class Nip_Form_Renderer_Elements_Symfony extends AbstractElementRenderer
{
    /**
     * @return string
     */
    public function generateElement()
    {
        $view = $this->getElement()->getView();
        if (in_array('checkbox', $view->vars['block_prefixes'], true)) {
            // The row of the bytic form has the label
            $view->vars['label'] = false;
        }

        return SymfonyForms::renderer()->searchAndRenderBlock($view, 'widget');
    }

    public function renderErrors()
    {
        return $this->getElement()->getType() === 'hidden' ? '' : parent::renderErrors();
    }
}
