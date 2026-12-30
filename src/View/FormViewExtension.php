<?php

declare(strict_types=1);

namespace Nip\Form\View;

use League\Plates\Engine;
use League\Plates\Extension\ExtensionInterface;
use Nip\Form\AbstractForm;
use Nip\Form\Elements\AbstractElement;
use Nip\Form\Symfony\FormViews;
use Nip\Form\Symfony\SymfonyForms;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormRendererInterface;
use Symfony\Component\Form\FormView;

/**
 * Adds Symfony's form functions, such as form_start() and form_row(), to bytic views.
 *
 * They have the names and the arguments of the Twig functions, and accept bytic forms too:
 *
 *     <?= $this->form_row($form['title']) ?>
 */
class FormViewExtension implements ExtensionInterface
{
    private ?FormRendererInterface $renderer;

    public function __construct(?FormRendererInterface $renderer = null)
    {
        $this->renderer = $renderer;
    }

    public function register(Engine $engine)
    {
        foreach (['form', 'form_start', 'form_end'] as $block) {
            $engine->registerFunction($block, function ($form, array $variables = []) use ($block) {
                return $this->renderer()->renderBlock($this->view($form), $block, $variables);
            });
        }
        foreach (['widget', 'errors', 'help', 'row', 'rest'] as $part) {
            $engine->registerFunction('form_' . $part, function ($form, array $variables = []) use ($part) {
                return $this->renderer()->searchAndRenderBlock($this->view($form), $part, $variables);
            });
        }
        $engine->registerFunction('form_label', function ($form, $label = null, array $variables = []) {
            if ($label !== null) {
                $variables['label'] = $label;
            }

            return $this->renderer()->searchAndRenderBlock($this->view($form), 'label', $variables);
        });
        $engine->registerFunction('form_theme', function ($form, $themes, bool $useDefaultThemes = true) {
            $this->renderer()->setTheme($this->view($form), is_array($themes) ? $themes : [$themes], $useDefaultThemes);
        });
    }

    /**
     * @param FormView|FormInterface|AbstractForm|AbstractElement $form
     */
    private function view($form): FormView
    {
        return FormViews::of($form);
    }

    private function renderer(): FormRendererInterface
    {
        return $this->renderer ??= SymfonyForms::renderer();
    }
}
