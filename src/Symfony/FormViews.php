<?php

declare(strict_types=1);

namespace Nip\Form\Symfony;

use InvalidArgumentException;
use Nip\Form\AbstractForm;
use Nip\Form\Elements\AbstractElement;
use Nip\Form\Symfony\Type\ByticElementType;
use Nip\Form\Symfony\Type\ByticFormType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use WeakMap;

/**
 * Gives the Symfony view of any form: bytic or Symfony, or one field of it.
 */
final class FormViews
{
    /**
     * A view knows which fields were printed, so a template has to use the same one each time.
     */
    private static ?WeakMap $views = null;

    /**
     * @param FormView|FormInterface|AbstractForm|AbstractElement $form
     */
    public static function of($form): FormView
    {
        if ($form instanceof FormView) {
            return $form;
        }
        if ($form instanceof AbstractForm) {
            return self::cached($form, static function () use ($form) {
                return self::fromByticForm($form);
            });
        }
        if ($form instanceof AbstractElement) {
            foreach (self::of($form->getForm()) as $child) {
                if ($child->vars['bytic_element'] === $form) {
                    return $child;
                }
            }
        }
        if ($form instanceof FormInterface) {
            return $form->getParent() === null
                ? self::cached($form, static function () use ($form) {
                    return $form->createView();
                })
                : self::of($form->getParent())->children[$form->getName()];
        }

        throw new InvalidArgumentException('Expected a form, a field of a form or a form view.');
    }

    public static function fromByticForm(AbstractForm $form): FormView
    {
        $form->initializeIfNotInitialized();
        $attributes = $form->getAttribs();
        $symfonyForm = SymfonyForms::unprotectedBuilder(ByticFormType::class, [
            'form' => $form,
            'keep_names' => true,
            'method' => strtoupper($attributes['method'] ?? 'get'),
            'action' => (string) ($attributes['action'] ?? ''),
            'attr' => array_diff_key($attributes, ['method' => 1, 'action' => 1, 'enctype' => 1]),
        ])->getForm();

        ByticElementType::copyErrors((array) $form->getMessagesType('error'), $symfonyForm);
        foreach ($symfonyForm as $child) {
            ByticElementType::copyErrors(
                $child->getConfig()->getAttribute('bytic_element')->getErrors(),
                $child
            );
        }

        $view = $symfonyForm->createView();
        $view->vars['multipart'] = ($attributes['enctype'] ?? '') === AbstractForm::ENCTYPE_MULTIPART;
        $view->vars['submitted'] = $form->isSubmitted();
        foreach ($view as $child) {
            $child->vars['valid'] = count($child->vars['errors']) === 0;
        }

        return $view;
    }

    private static function cached(object $form, callable $create): FormView
    {
        self::$views ??= new WeakMap();

        return self::$views[$form] ??= $create();
    }
}
