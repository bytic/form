<?php

declare(strict_types=1);

namespace Nip\Form\Symfony;

use Symfony\Component\Form\AbstractRendererEngine;
use Symfony\Component\Form\FormRendererInterface;
use Symfony\Component\Form\FormView;

/**
 * Renders the blocks of Symfony forms with PHP themes, where TwigRendererEngine uses Twig themes.
 */
class PhpRendererEngine extends AbstractRendererEngine
{
    private ?FormRendererInterface $renderer = null;

    /**
     * Blocks use the renderer for the children of a form.
     */
    public function setRenderer(FormRendererInterface $renderer): void
    {
        $this->renderer = $renderer;
    }

    public function renderBlock(FormView $view, mixed $resource, string $blockName, array $variables = []): string
    {
        $resource->setRenderer($this->renderer);

        return $resource->render($view, $blockName, $variables);
    }

    protected function loadResourceForBlockName(string $cacheKey, FormView $view, string $blockName): bool
    {
        $themes = array_reverse($this->themes[$cacheKey] ?? []);
        if (!$view->parent && ($this->useDefaultThemes[$cacheKey] ?? true)) {
            $themes = array_merge($themes, array_reverse($this->defaultThemes));
        }
        foreach ($themes as $theme) {
            if ($theme->has($blockName)) {
                $this->resources[$cacheKey][$blockName] = $theme;

                return true;
            }
        }

        $this->resources[$cacheKey][$blockName] = false;
        if (!$view->parent) {
            return false;
        }

        $parentKey = $view->parent->vars[self::CACHE_KEY_VAR];
        if (!isset($this->resources[$parentKey][$blockName])) {
            $this->loadResourceForBlockName($parentKey, $view->parent, $blockName);
        }
        $this->resources[$cacheKey][$blockName] = $this->resources[$parentKey][$blockName];

        return $this->resources[$cacheKey][$blockName] !== false;
    }
}
