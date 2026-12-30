<?php

declare(strict_types=1);

namespace Nip\Form\Elements;

use DateTimeImmutable;
use DateTimeInterface;
use Nip\Form\Symfony\SymfonyForms;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\Form\FormView;

/**
 * Element of a bytic form that uses a Symfony form type, such as EmailType::class.
 *
 * The options are those of the type. The value is the data of the type: a DateTime for a date, for example.
 * As in Symfony, text is kept as it was typed, and escaped when it is printed.
 */
class SymfonyElement extends AbstractElement
{
    /**
     * Options of bytic elements, which Symfony types do not know.
     */
    private const OWN_OPTIONS = ['render_label', 'form-help', 'plain_text'];

    private string $symfonyType;

    private ?FormInterface $symfonyForm = null;

    /** @var mixed */
    private $data = null;

    public function __construct($form = null, string $symfonyType = FormType::class)
    {
        $this->symfonyType = $symfonyType;
        parent::__construct($form);
    }

    /**
     * Whether the name is a Symfony form type. Bytic elements also extend Symfony's AbstractType.
     *
     * @param mixed $type
     */
    public static function supports($type): bool
    {
        return is_string($type)
            && strpos($type, '\\') !== false
            && is_subclass_of($type, FormTypeInterface::class)
            && !is_subclass_of($type, ElementInterface::class);
    }

    public function getSymfonyType(): string
    {
        return $this->symfonyType;
    }

    /**
     * The renderers treat hidden fields and checkboxes in their own way.
     */
    public function getType()
    {
        $prefixes = $this->getView()->vars['block_prefixes'];
        foreach (['hidden', 'checkbox'] as $type) {
            if (in_array($type, $prefixes, true)) {
                return $type;
            }
        }

        return 'symfony';
    }

    public function setOptions($options)
    {
        parent::setOptions(is_array($options) ? $options : []);
        $this->symfonyForm = null;
    }

    public function setOption($key, $value)
    {
        $this->symfonyForm = null;

        return parent::setOption($key, $value);
    }

    public function setName($name)
    {
        $this->symfonyForm = null;

        return parent::setName($name);
    }

    public function isPlainText(): bool
    {
        return true;
    }

    /**
     * The form of the field itself. Its root is an unnamed form, so that the names stay as in bytic forms.
     */
    public function getSymfonyForm(): FormInterface
    {
        if ($this->symfonyForm === null) {
            $this->symfonyForm = $this->createSymfonyForm();
        }

        return $this->symfonyForm;
    }

    public function getView(): FormView
    {
        $view = $this->getSymfonyForm()->getRoot()->createView();
        foreach ($this->path() as $name) {
            $view = $view->children[$name];
        }
        $view->vars['attr'] = $this->viewAttributes() + $view->vars['attr'];

        return $view;
    }

    public function setValue($value)
    {
        $this->data = $value;
        $this->symfonyForm = null;

        return $this;
    }

    /**
     * For a model, a date is the text that the bytic date elements give, and a checkbox is 0 or 1.
     */
    public function getValue($requester = 'abstract')
    {
        $data = $this->symfonyForm !== null ? $this->symfonyForm->getData() : $this->data;
        if ($requester !== 'model') {
            return $data;
        }
        if ($data instanceof DateTimeInterface) {
            $formats = ['date' => 'Y-m-d', 'time' => 'H:i:s'];

            return $data->format($formats[$this->dateType()] ?? 'Y-m-d H:i:s');
        }

        return is_bool($data) ? (int) $data : $data;
    }

    public function hasValue()
    {
        return !$this->isEmpty($this->getValue());
    }

    public function getDataFromModel($data)
    {
        if ($this->dateType() !== null && is_string($data) && $this->config('input') !== 'string') {
            $data = $data === '' || strpos($data, '0000-00-00') === 0 ? null : new DateTimeImmutable($data);
        }
        if ($data instanceof DateTimeInterface) {
            $input = $this->config('input');
            if ($input === 'datetime' && $data instanceof DateTimeImmutable) {
                $data = \DateTime::createFromFormat('U.u', $data->format('U.u'))->setTimezone($data->getTimezone());
            } elseif ($input === 'datetime_immutable' && !$data instanceof DateTimeImmutable) {
                $data = DateTimeImmutable::createFromFormat('U.u', $data->format('U.u'))
                    ->setTimezone($data->getTimezone());
            }
        }
        if ($this->hasPrefix('checkbox') && $data !== null) {
            $data = (bool) $data;
        }

        return $this->setValue($data);
    }

    public function getDataFromRequest($request)
    {
        $this->symfonyForm = $this->createSymfonyForm();
        $form = $this->getForm();
        if ($form !== null) {
            $request = $form->withUploadedFiles($this->getName(), $request);
        }
        foreach (array_reverse($this->path()) as $name) {
            $request = [$name => $request];
        }
        $this->symfonyForm->getRoot()->submit($request);
        $this->data = $this->symfonyForm->getData();

        return $this;
    }

    public function validate()
    {
        $form = $this->getSymfonyForm();
        if ($form->isSubmitted()) {
            foreach ($form->getErrors(true) as $error) {
                // Bytic forms print messages as they are, and this one can contain what was typed
                $this->addError(htmlspecialchars($error->getMessage(), ENT_QUOTES));
            }
        }
        if (!$this->isError()) {
            parent::validate();
        }
    }

    protected function isValueMissing(): bool
    {
        return $this->isEmpty($this->getValue());
    }

    /**
     * @param mixed $value
     */
    private function isEmpty($value): bool
    {
        return in_array($value, [null, '', [], false], true);
    }

    private function createSymfonyForm(): FormInterface
    {
        $path = $this->path();
        $leaf = array_pop($path);
        // The bytic form around it is the one to protect
        $builder = $root = SymfonyForms::unprotectedBuilder(FormType::class, ['allow_extra_fields' => true]);
        foreach ($path as $name) {
            $child = $root->create($name, FormType::class, ['label' => false]);
            $builder->add($child);
            $builder = $child;
        }
        $options = array_diff_key((array) $this->_options, array_flip(self::OWN_OPTIONS));
        $options['required'] = $this->isRequired();
        $options['label'] = $options['label'] ?? $this->getLabel();
        $builder->add($leaf, $this->symfonyType, $options);

        $form = $root->getForm();
        // The root fills its children when it is read for the first time, so that has to be done before setData()
        $form->getData();
        foreach ($this->path() as $name) {
            $form = $form->get($name);
        }
        if ($this->data !== null) {
            $form->setData($this->data);
        }

        return $form;
    }

    /**
     * @return string[] address[city] is ['address', 'city']
     */
    private function path(): array
    {
        return array_values(array_filter(
            explode('[', str_replace(']', '', (string) $this->getName())),
            static function (string $part): bool {
                return $part !== '';
            }
        ));
    }

    private function viewAttributes(): array
    {
        $attributes = [];
        foreach ((array) $this->getAttribs() as $name => $value) {
            if (strpos($name, 'data-') === 0 || in_array($name, ['placeholder', 'style', 'readonly', 'rows'], true)) {
                $attributes[$name] = $value;
            } elseif ($name === 'class') {
                // The theme of the Symfony field adds the Bootstrap classes itself
                $classes = array_diff(explode(' ', (string) $value), ['form-control', 'form-select', '']);
                if ($classes) {
                    $attributes['class'] = implode(' ', array_unique($classes));
                }
            }
        }

        return $attributes;
    }

    private function dateType(): ?string
    {
        foreach (['datetime', 'date', 'time'] as $type) {
            if ($this->hasPrefix($type)) {
                return $type;
            }
        }

        return null;
    }

    private function hasPrefix(string $prefix): bool
    {
        for ($type = $this->getSymfonyForm()->getConfig()->getType(); $type !== null; $type = $type->getParent()) {
            if ($type->getBlockPrefix() === $prefix) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return mixed
     */
    private function config(string $option)
    {
        return $this->getSymfonyForm()->getConfig()->getOption($option);
    }
}
