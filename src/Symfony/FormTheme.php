<?php

declare(strict_types=1);

namespace Nip\Form\Symfony;

use Symfony\Component\Form\ChoiceList\View\ChoiceGroupView;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Component\Form\FormRendererInterface;
use Symfony\Component\Form\FormView;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Bootstrap 5 theme in PHP, with the blocks of Symfony's bootstrap_5_layout.html.twig.
 *
 * Each public method with an underscore in its name is a block. To change one, extend this class
 * and override the method, or add one with the name of your type, such as color_picker_widget().
 */
class FormTheme
{
    protected ?TranslatorInterface $translator;

    protected ?FormRendererInterface $renderer = null;

    public function __construct(?TranslatorInterface $translator = null)
    {
        $this->translator = $translator;
    }

    /**
     * The renderer that the blocks use for the children of a form.
     */
    public function setRenderer(FormRendererInterface $renderer): void
    {
        $this->renderer = $renderer;
    }

    public function has(string $block): bool
    {
        return ($block === 'form' || strpos($block, '_') > 0 || strpos($block, '_') === 0)
            && strpos($block, '__') !== 0
            && is_callable([$this, $block])
            && method_exists($this, $block);
    }

    public function render(FormView $view, string $block, array $vars): string
    {
        return $this->{$block}($view, $vars);
    }

    // Form

    public function form(FormView $form, array $vars): string
    {
        return $this->form_start($form, $form->vars) . $this->part($form, 'widget') . $this->form_end($form, $vars);
    }

    public function form_start(FormView $form, array $vars): string
    {
        $form->setMethodRendered();
        $method = strtoupper($vars['method'] ?? 'POST');
        $formMethod = in_array($method, ['GET', 'POST'], true) ? $method : 'POST';
        $attr = $vars['attr'] ?? [];
        $html = '<form' . (($vars['name'] ?? '') !== '' ? ' name="' . $this->e($vars['name']) . '"' : '')
            . ' method="' . strtolower($formMethod) . '"'
            . (($vars['action'] ?? '') !== '' ? ' action="' . $this->e($vars['action']) . '"' : '')
            . $this->attributes($attr, $vars)
            . (!empty($vars['multipart']) ? ' enctype="multipart/form-data"' : '') . '>';

        return $html . $this->methodField($method, $formMethod);
    }

    public function form_end(FormView $form, array $vars): string
    {
        return (($vars['render_rest'] ?? true) ? $this->part($form, 'rest') : '') . '</form>';
    }

    public function form_rest(FormView $form, array $vars): string
    {
        $html = $this->form_rows($form, $vars);
        if (!$form->isMethodRendered() && $form->parent === null) {
            $form->setMethodRendered();
            $method = strtoupper($vars['method'] ?? 'POST');
            $html .= $this->methodField($method, in_array($method, ['GET', 'POST'], true) ? $method : 'POST');
        }

        return $html;
    }

    public function form_rows(FormView $form, array $vars): string
    {
        $html = '';
        foreach ($form as $child) {
            if (!$child->isRendered()) {
                $html .= $this->part($child, 'row');
            }
        }

        return $html;
    }

    // Rows

    public function form_row(FormView $form, array $vars): string
    {
        $describedBy = !empty($vars['help']) ? [$vars['id'] . '_help'] : [];
        $count = isset($vars['errors']) ? count($vars['errors']) : 0;
        for ($i = 1; $i <= $count; $i++) {
            $describedBy[] = $vars['id'] . '_error' . $i;
        }
        // A part keeps the attributes given to form_row(), so only the ones of the row are added
        $attr = array_filter([
            'aria-describedby' => implode(' ', $describedBy),
            'aria-invalid' => $count ? 'true' : '',
        ]);
        $tag = !empty($vars['compound']) ? 'fieldset' : 'div';
        $rowAttr = $vars['row_attr'] ?? [];
        $rowAttr['class'] = trim($rowAttr['class'] ?? 'mb-3');
        $widget = $this->part($form, 'widget', $attr ? ['attr' => $attr + ($vars['attr'] ?? [])] : []);
        $label = $this->part($form, 'label');
        $floating = strpos($rowAttr['class'], 'form-floating') !== false;

        return '<' . $tag . $this->attributes($rowAttr, $vars) . '>'
            . ($floating ? $widget . $label : $label . $widget)
            . $this->part($form, 'help') . $this->part($form, 'errors')
            . '</' . $tag . '>';
    }

    /**
     * The errors of a repeated field are on its first child.
     */
    public function repeated_row(FormView $form, array $vars): string
    {
        return $this->form_rows($form, $vars);
    }

    public function button_row(FormView $form, array $vars): string
    {
        $rowAttr = $vars['row_attr'] ?? [];
        $rowAttr['class'] = trim($rowAttr['class'] ?? 'mb-3');

        return '<div' . $this->attributes($rowAttr, $vars) . '>' . $this->part($form, 'widget') . '</div>';
    }

    public function hidden_row(FormView $form, array $vars): string
    {
        return $this->part($form, 'widget');
    }

    // Labels, help and errors

    public function form_label(FormView $form, array $vars): string
    {
        if (($vars['label'] ?? null) === false) {
            return '';
        }
        $attr = $vars['label_attr'] ?? [];
        $tag = !empty($vars['compound']) ? 'legend' : 'label';
        if ($tag === 'label') {
            $attr['for'] = $vars['id'];
        }
        $attr = $this->addClass($attr, $tag === 'legend' ? 'col-form-label' : 'form-label');
        if (!empty($vars['required'])) {
            $attr = $this->addClass($attr, 'required');
        }

        return '<' . $tag . $this->attributes($attr, $vars) . '>' . $this->labelContent($vars) . '</' . $tag . '>';
    }

    public function button_label(FormView $form, array $vars): string
    {
        return '';
    }

    /**
     * The widget prints the label.
     */
    public function checkbox_label(FormView $form, array $vars): string
    {
        return '';
    }

    public function radio_label(FormView $form, array $vars): string
    {
        return '';
    }

    public function form_help(FormView $form, array $vars): string
    {
        if (empty($vars['help'])) {
            return '';
        }
        $text = $this->trans($vars['help'], $vars['help_translation_parameters'] ?? [], $vars);
        $attr = $this->addClass($vars['help_attr'] ?? [], 'form-text mb-0');

        return '<div id="' . $this->e($vars['id']) . '_help"' . $this->attributes($attr, $vars) . '>'
            . (!empty($vars['help_html']) ? $text : $this->e($text)) . '</div>';
    }

    public function form_errors(FormView $form, array $vars): string
    {
        $html = '';
        $index = 0;
        $class = $form->parent !== null ? 'invalid-feedback' : 'alert alert-danger';
        foreach ($vars['errors'] ?? [] as $error) {
            $html .= '<div class="' . $class . ' d-block" id="' . $this->e($vars['id']) . '_error' . ++$index . '">'
                . $this->e($error->getMessage()) . '</div>';
        }

        return $html;
    }

    // Widgets

    public function form_widget(FormView $form, array $vars): string
    {
        return !empty($vars['compound'])
            ? $this->form_widget_compound($form, $vars)
            : $this->form_widget_simple($form, $vars);
    }

    public function form_widget_compound(FormView $form, array $vars): string
    {
        return '<div' . $this->containerAttributes($vars) . '>'
            . ($form->parent === null ? $this->part($form, 'errors') : '')
            . $this->form_rows($form, $vars)
            . $this->part($form, 'rest')
            . '</div>';
    }

    public function form_widget_simple(FormView $form, array $vars): string
    {
        $type = $vars['type'] ?? 'text';
        if ($type !== 'hidden') {
            $class = $type === 'range' ? 'form-range' : 'form-control' . ($type === 'color' ? ' form-control-color' : '');
            $vars['attr'] = $this->addClass($vars['attr'] ?? [], $class);
        }
        if (in_array($type, ['range', 'color'], true)) {
            $vars['required'] = false;
        }
        $value = $vars['value'] ?? '';
        $hasValue = $value !== '' && $value !== null && $value !== false && $value !== [];

        return '<input type="' . $this->e($type) . '"' . $this->widgetAttributes($vars)
            . ($hasValue ? ' value="' . $this->e($value) . '"' : '') . '>';
    }

    public function textarea_widget(FormView $form, array $vars): string
    {
        $vars['attr'] = $this->addClass($vars['attr'] ?? [], 'form-control');

        return '<textarea' . $this->widgetAttributes($vars) . '>' . $this->e($vars['value'] ?? '') . '</textarea>';
    }

    public function email_widget(FormView $form, array $vars): string
    {
        return $this->form_widget_simple($form, $vars + ['type' => 'email']);
    }

    public function password_widget(FormView $form, array $vars): string
    {
        return $this->form_widget_simple($form, $vars + ['type' => 'password']);
    }

    public function url_widget(FormView $form, array $vars): string
    {
        return $this->form_widget_simple($form, $vars + ['type' => 'url']);
    }

    public function search_widget(FormView $form, array $vars): string
    {
        return $this->form_widget_simple($form, $vars + ['type' => 'search']);
    }

    public function tel_widget(FormView $form, array $vars): string
    {
        return $this->form_widget_simple($form, $vars + ['type' => 'tel']);
    }

    public function integer_widget(FormView $form, array $vars): string
    {
        return $this->form_widget_simple($form, $vars + ['type' => 'number']);
    }

    public function range_widget(FormView $form, array $vars): string
    {
        return $this->form_widget_simple($form, $vars + ['type' => 'range']);
    }

    public function color_widget(FormView $form, array $vars): string
    {
        return $this->form_widget_simple($form, $vars + ['type' => 'color']);
    }

    public function hidden_widget(FormView $form, array $vars): string
    {
        return $this->form_widget_simple($form, $vars + ['type' => 'hidden']);
    }

    public function money_widget(FormView $form, array $vars): string
    {
        [$before, $after] = explode('{{ widget }}', $vars['money_pattern'] ?? '{{ widget }}', 2) + ['', ''];

        return $this->inputGroup($before, $this->form_widget_simple($form, $vars), $after);
    }

    public function percent_widget(FormView $form, array $vars): string
    {
        $symbol = $vars['symbol'] ?? '%';

        return $this->inputGroup('', $this->form_widget_simple($form, $vars), $symbol === false ? '' : (string) $symbol);
    }

    public function button_widget(FormView $form, array $vars): string
    {
        return $this->button($vars, 'button', 'btn-secondary');
    }

    public function submit_widget(FormView $form, array $vars): string
    {
        return $this->button($vars, 'submit', 'btn-primary');
    }

    public function reset_widget(FormView $form, array $vars): string
    {
        return $this->button($vars, 'reset', 'btn-secondary');
    }

    public function checkbox_widget(FormView $form, array $vars): string
    {
        return $this->check($vars, 'checkbox');
    }

    public function radio_widget(FormView $form, array $vars): string
    {
        return $this->check($vars, 'radio');
    }

    public function choice_widget(FormView $form, array $vars): string
    {
        return !empty($vars['expanded'])
            ? $this->choice_widget_expanded($form, $vars)
            : $this->choice_widget_collapsed($form, $vars);
    }

    public function choice_widget_expanded(FormView $form, array $vars): string
    {
        $html = '<div' . $this->containerAttributes($vars) . '>';
        foreach ($form as $child) {
            $html .= $this->part($child, 'widget', [
                'translation_domain' => $vars['choice_translation_domain'] ?? null,
                'parent_label_class' => $vars['label_attr']['class'] ?? '',
                'label_required' => false,
                'valid' => $vars['valid'] ?? true,
            ]);
        }

        return $html . '</div>';
    }

    public function choice_widget_collapsed(FormView $form, array $vars): string
    {
        $placeholder = $vars['placeholder'] ?? null;
        $multiple = !empty($vars['multiple']);
        // A select without an empty option cannot be left empty, so browsers refuse "required" there
        if ($placeholder === null && empty($vars['placeholder_in_choices']) && !$multiple
            && ($vars['attr']['size'] ?? 1) <= 1) {
            $vars['required'] = false;
        }
        $vars['attr'] = $this->addClass($vars['attr'] ?? [], 'form-select');

        $html = '<select' . $this->widgetAttributes($vars) . ($multiple ? ' multiple="multiple"' : '') . '>';
        if ($placeholder !== null) {
            $isEmpty = in_array($vars['value'] ?? null, [null, '', []], true);
            $html .= '<option value=""' . $this->attributes($vars['placeholder_attr'] ?? [], $vars)
                . (!empty($vars['required']) && $isEmpty ? ' selected="selected"' : '') . '>'
                . $this->e($placeholder === '' ? '' : $this->trans($placeholder, [], $vars)) . '</option>';
        }
        $preferred = $vars['preferred_choices'] ?? [];
        if (count($preferred)) {
            $html .= $this->options($preferred, $vars, true);
            if (count($vars['choices']) && ($vars['separator'] ?? null) !== null) {
                $html .= !empty($vars['separator_html'])
                    ? $vars['separator']
                    : '<option disabled="disabled">' . $this->e($vars['separator']) . '</option>';
            }
        }

        return $html . $this->options($vars['choices'], $vars, false) . '</select>';
    }

    public function collection_widget(FormView $form, array $vars): string
    {
        $prototype = $vars['prototype'] ?? null;
        if ($prototype instanceof FormView && !$prototype->isRendered()) {
            $vars['attr']['data-prototype'] = $this->part($prototype, 'row');
        }

        return $this->form_widget($form, $vars);
    }

    public function date_widget(FormView $form, array $vars): string
    {
        if (($vars['widget'] ?? '') === 'single_text') {
            return $this->form_widget_simple($form, $vars);
        }
        $parts = [];
        foreach (['year', 'month', 'day'] as $name) {
            $parts['{{ ' . $name . ' }}'] = isset($form[$name]) ? $this->part($form[$name], 'widget') : '';
        }

        return '<div' . $this->containerAttributes($vars) . '><div class="input-group">'
            . strtr($vars['date_pattern'] ?? '{{ year }}{{ month }}{{ day }}', $parts) . '</div></div>';
    }

    public function time_widget(FormView $form, array $vars): string
    {
        if (($vars['widget'] ?? '') === 'single_text') {
            return $this->form_widget_simple($form, $vars);
        }

        return $this->parts($form, $vars, ['hour', 'minute', 'second'], ':');
    }

    public function datetime_widget(FormView $form, array $vars): string
    {
        if (($vars['widget'] ?? '') === 'single_text') {
            return $this->form_widget_simple($form, $vars);
        }
        $html = '<div' . $this->containerAttributes($vars) . '>';
        foreach (['date', 'time'] as $name) {
            $html .= $this->part($form[$name], 'widget') . $this->part($form[$name], 'errors');
        }

        return $html . '</div>';
    }

    public function week_widget(FormView $form, array $vars): string
    {
        if (($vars['widget'] ?? '') === 'single_text') {
            return $this->form_widget_simple($form, $vars);
        }

        return $this->parts($form, $vars, ['year', 'week'], '-');
    }

    public function dateinterval_widget(FormView $form, array $vars): string
    {
        if (($vars['widget'] ?? '') === 'single_text') {
            return $this->form_widget_simple($form, $vars);
        }
        $html = '<div' . $this->containerAttributes($vars) . '>';
        foreach ($form as $name => $child) {
            $html .= $name === 'invert'
                ? $this->part($child, 'widget')
                : '<div class="col-auto mb-3">' . $this->part($child, 'label') . $this->part($child, 'widget') . '</div>';
        }

        return $html . '</div>';
    }

    /**
     * An element of a bytic form, printed by its own renderer.
     */
    public function bytic_element_widget(FormView $form, array $vars): string
    {
        return (string) $vars['bytic_element']->renderElement();
    }

    // Helpers

    protected function part(FormView $form, string $suffix, array $vars = []): string
    {
        return $this->renderer->searchAndRenderBlock($form, $suffix, $vars);
    }

    /**
     * @param mixed $value
     */
    protected function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * @param string|TranslatableInterface $text
     */
    protected function trans($text, array $parameters, array $vars, string $domainKey = 'translation_domain'): string
    {
        $domain = $vars[$domainKey] ?? null;
        if ($text instanceof TranslatableInterface) {
            return $this->translator ? $text->trans($this->translator) : (string) $text;
        }
        if ($domain === false) {
            return (string) $text;
        }

        return $this->translator
            ? $this->translator->trans((string) $text, $parameters, $domain)
            : strtr((string) $text, $parameters);
    }

    protected function labelContent(array $vars): string
    {
        $label = $vars['label'] ?? null;
        if ($label === null || $label === '' || $label === false) {
            $format = $vars['label_format'] ?? '';
            $label = $format
                ? strtr($format, ['%name%' => $vars['name'], '%id%' => $vars['id']])
                : $this->renderer->humanize($vars['name']);
        }
        $label = $this->trans($label, $vars['label_translation_parameters'] ?? [], $vars);

        return !empty($vars['label_html']) ? $label : $this->e($label);
    }

    protected function addClass(array $attr, string $class): array
    {
        $attr['class'] = trim(($attr['class'] ?? '') . ' ' . $class);

        return $attr;
    }

    protected function attributes(array $attr, array $vars): string
    {
        $html = '';
        foreach ($attr as $name => $value) {
            if ($value === false) {
                continue;
            }
            if ($value === true) {
                $value = $name;
            } elseif ($value !== null && in_array($name, ['placeholder', 'title'], true)) {
                $value = $this->trans($value, $vars['attr_translation_parameters'] ?? [], $vars);
            }
            $html .= ' ' . $this->e($name) . '="' . $this->e($value) . '"';
        }

        return $html;
    }

    protected function widgetAttributes(array $vars): string
    {
        $attr = $vars['attr'] ?? [];
        if (!($vars['valid'] ?? true)) {
            $attr = $this->addClass($attr, 'is-invalid');
        }

        return ' id="' . $this->e($vars['id']) . '" name="' . $this->e($vars['full_name']) . '"'
            . (!empty($vars['disabled']) ? ' disabled="disabled"' : '')
            . (!empty($vars['required']) ? ' required="required"' : '')
            . $this->attributes($attr, $vars);
    }

    protected function containerAttributes(array $vars): string
    {
        return (($vars['id'] ?? '') !== '' ? ' id="' . $this->e($vars['id']) . '"' : '')
            . $this->attributes($vars['attr'] ?? [], $vars);
    }

    protected function methodField(string $method, string $formMethod): string
    {
        return $method === $formMethod ? '' : '<input type="hidden" name="_method" value="' . $this->e($method) . '">';
    }

    protected function inputGroup(string $before, string $widget, string $after): string
    {
        [$before, $after] = [trim($before), trim($after)];
        if ($before === '' && $after === '') {
            return $widget;
        }

        return '<div class="input-group">'
            . ($before !== '' ? '<span class="input-group-text">' . $this->e($before) . '</span>' : '') . $widget
            . ($after !== '' ? '<span class="input-group-text">' . $this->e($after) . '</span>' : '')
            . '</div>';
    }

    protected function parts(FormView $form, array $vars, array $names, string $separator): string
    {
        $html = [];
        foreach ($names as $name) {
            if (isset($form[$name])) {
                $html[] = $this->part($form[$name], 'widget');
            }
        }

        return '<div' . $this->containerAttributes($vars) . '><div class="input-group">'
            . implode('<span class="input-group-text">' . $separator . '</span>', $html) . '</div></div>';
    }

    protected function button(array $vars, string $type, string $class): string
    {
        $attr = $vars['attr'] ?? [];
        $attr['class'] = trim(($attr['class'] ?? $class) . ' btn');

        return '<button type="' . $this->e($vars['type'] ?? $type) . '" id="' . $this->e($vars['id']) . '" name="'
            . $this->e($vars['full_name']) . '"' . (!empty($vars['disabled']) ? ' disabled="disabled"' : '')
            . $this->attributes($attr, $vars) . '>' . $this->labelContent($vars) . '</button>';
    }

    protected function check(array $vars, string $type): string
    {
        $labelClass = $vars['parent_label_class'] ?? $vars['label_attr']['class'] ?? '';
        $class = 'form-check'
            . (preg_match('/(checkbox|radio)-inline/', $labelClass) ? ' form-check-inline' : '')
            . (strpos($labelClass, 'checkbox-switch') !== false ? ' form-switch' : '');
        $vars['attr'] = $this->addClass($vars['attr'] ?? [], 'form-check-input');
        $input = '<input type="' . $type . '"' . $this->widgetAttributes($vars)
            . (isset($vars['value']) ? ' value="' . $this->e($vars['value']) . '"' : '')
            . (!empty($vars['checked']) ? ' checked="checked"' : '') . '>';

        $label = '';
        if (($vars['label'] ?? null) !== false) {
            $attr = $this->addClass($vars['label_attr'] ?? [], 'form-check-label');
            if ($vars['label_required'] ?? $vars['required'] ?? false) {
                $attr = $this->addClass($attr, 'required');
            }
            $attr['for'] = $vars['id'];
            $label = '<label' . $this->attributes($attr, $vars) . '>' . $this->labelContent($vars) . '</label>';
        }

        return '<div class="' . $class . '">' . $input . $label . '</div>';
    }

    /**
     * @param iterable<ChoiceView|ChoiceGroupView> $choices
     */
    protected function options(iterable $choices, array $vars, bool $preferred): string
    {
        $html = '';
        $selected = $vars['value'] ?? null;
        // The same choice can be in both lists, and only one of them can be selected
        $canSelect = !$preferred || !($vars['duplicate_preferred_choices'] ?? true);
        foreach ($choices as $group => $choice) {
            if ($choice instanceof ChoiceGroupView || is_array($choice)) {
                $label = $choice instanceof ChoiceGroupView ? $choice->label : $group;
                $html .= '<optgroup label="' . $this->e($this->trans($label, [], $vars, 'choice_translation_domain'))
                    . '">' . $this->options($choice, $vars, $preferred) . '</optgroup>';
                continue;
            }
            $isSelected = is_array($selected)
                ? in_array($choice->value, $selected, true)
                : $choice->value === $selected;
            $label = $this->trans(
                $choice->label,
                $choice->labelTranslationParameters ?? [],
                $vars,
                'choice_translation_domain'
            );
            $html .= '<option value="' . $this->e($choice->value) . '"'
                . $this->attributes((array) $choice->attr, $vars)
                . ($canSelect && $isSelected ? ' selected="selected"' : '') . '>' . $this->e($label) . '</option>';
        }

        return $html;
    }
}
