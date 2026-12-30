<?php

declare(strict_types=1);

namespace Nip\Form\Tests\Integration;

use DateTimeImmutable;
use League\Plates\Engine;
use Nip\Container\Utility\Container;
use Nip\Form\Form;
use Nip\Form\FormFactory;
use Nip\Form\Symfony\SymfonyForms;
use Nip\Form\Symfony\Type\ByticElementType;
use Nip\Form\Symfony\Type\ByticFormType;
use Nip\Form\Tests\AbstractTest;
use Nip\Form\View\FormViewExtension;
use Symfony\Component\Form\Extension\Core\Type as Type;
use Symfony\Component\Form\Extension\Csrf\CsrfExtension;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Security\Csrf\TokenGenerator\UriSafeTokenGenerator;
use Symfony\Component\Security\Csrf\TokenStorage\NativeSessionTokenStorage;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Bytic and Symfony forms side by side, and inside each other.
 */
class SymfonyFormsTest extends AbstractTest
{
    protected function setUp(): void
    {
        parent::setUp();
        SymfonyForms::reset();
    }

    public function testSymfonyFormReadsRequestObjects()
    {
        $form = $this->contactForm();
        $form->handleRequest(Request::create('/', 'POST', ['form' => ['email' => 'wrong', 'message' => '<b>Hi</b>']]));

        self::assertTrue($form->isSubmitted());
        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get('email')->getErrors());
        self::assertSame('<b>Hi</b>', $form->getData()['message']);
    }

    public function testSymfonyFormStillReadsGlobals()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['form' => ['email' => 'ana@example.com', 'message' => 'Hi']];
        $form = $this->contactForm();
        $form->handleRequest();
        $_POST = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';

        self::assertTrue($form->isValid());
        self::assertSame('Hi', $form->getData()['message']);
    }

    public function testBlocksOfTheTheme()
    {
        $form = $this->contactForm(['message' => '"><script>']);
        $form->handleRequest(Request::create('/', 'POST', ['form' => ['email' => 'wrong"', 'message' => '</textarea><script>']]));
        $html = $this->engine()->getFunction('form')->call(null, [$form]);

        self::assertStringStartsWith('<form name="form" method="post">', $html);
        self::assertStringEndsWith('</form>', $html);
        self::assertStringContainsString('<label for="form_email" class="form-label required">Email</label>', $html);
        self::assertStringContainsString('type="email" id="form_email" name="form[email]" required="required"', $html);
        self::assertStringContainsString('is-invalid', $html);
        self::assertStringContainsString('value="wrong&quot;"', $html);
        self::assertStringContainsString('<div class="invalid-feedback d-block" id="form_email_error1">', $html);
        self::assertStringNotContainsString('<script>', $html);
        self::assertSame(1, substr_count($html, 'name="form[message]"'));
    }

    public function testEveryCoreTypeCanBeRendered()
    {
        $builder = SymfonyForms::factory()->createNamedBuilder('all', Type\FormType::class, null, ['method' => 'PUT']);
        $choices = ['choices' => ['Group' => ['A' => 'a'], 'B' => 'b']];
        $types = [
            'text' => [Type\TextType::class, ['help' => 'Some <help>', 'attr' => ['placeholder' => 'Type']]],
            'textarea' => [Type\TextareaType::class], 'email' => [Type\EmailType::class],
            'integer' => [Type\IntegerType::class], 'number' => [Type\NumberType::class],
            'money' => [Type\MoneyType::class, ['currency' => 'EUR']], 'percent' => [Type\PercentType::class],
            'password' => [Type\PasswordType::class], 'url' => [Type\UrlType::class, ['default_protocol' => null]],
            'search' => [Type\SearchType::class], 'tel' => [Type\TelType::class], 'color' => [Type\ColorType::class],
            'range' => [Type\RangeType::class], 'hidden' => [Type\HiddenType::class], 'file' => [Type\FileType::class],
            'choice' => [Type\ChoiceType::class, $choices + ['data' => 'b', 'placeholder' => 'Pick', 'required' => false]],
            'multiple' => [Type\ChoiceType::class, $choices + ['multiple' => true, 'data' => ['a']]],
            'radios' => [Type\ChoiceType::class, $choices + ['expanded' => true, 'data' => 'a']],
            'checks' => [Type\ChoiceType::class, $choices + ['expanded' => true, 'multiple' => true]],
            'preferred' => [Type\ChoiceType::class, $choices + ['preferred_choices' => ['b']]],
            'checkbox' => [Type\CheckboxType::class, ['data' => true]],
            'date' => [Type\DateType::class, ['widget' => 'single_text']],
            'dates' => [Type\DateType::class, ['widget' => 'choice']], 'time' => [Type\TimeType::class, ['widget' => 'choice']],
            'datetime' => [Type\DateTimeType::class, ['widget' => 'choice']],
            'interval' => [Type\DateIntervalType::class, ['widget' => 'integer']], 'week' => [Type\WeekType::class, ['widget' => 'choice']],
            'birthday' => [Type\BirthdayType::class, ['widget' => 'single_text']],
            'country' => [Type\CountryType::class], 'timezone' => [Type\TimezoneType::class],
            'repeated' => [Type\RepeatedType::class, ['type' => Type\PasswordType::class]],
            'collection' => [Type\CollectionType::class, ['allow_add' => true, 'data' => ['x'], 'prototype_data' => 'new']],
            'button' => [Type\ButtonType::class], 'reset' => [Type\ResetType::class], 'save' => [Type\SubmitType::class],
        ];
        foreach ($types as $name => $type) {
            $builder->add($name, $type[0], $type[1] ?? []);
        }
        $form = $builder->getForm();
        $html = $this->engine()->getFunction('form')->call(null, [$form]);

        $document = new \DOMDocument();
        self::assertTrue(@$document->loadHTML($html));
        $names = [];
        foreach ((new \DOMXPath($document))->query('//*[@name]') as $node) {
            $names[] = $node->getAttribute('name');
        }
        foreach (array_keys($types) as $name) {
            self::assertNotEmpty(preg_grep('/^all\[' . $name . '\]/', $names), $name);
        }
        self::assertStringContainsString('name="_method" value="PUT"', $html);
        self::assertStringContainsString('enctype="multipart/form-data"', $html);
        self::assertStringContainsString('Some &lt;help&gt;', $html);
        self::assertStringContainsString('<option value="b" selected="selected">B</option>', $html);
        self::assertStringContainsString('<optgroup label="Group"><option value="a" selected="selected">', $html);
        self::assertStringContainsString('data-prototype="&lt;div', $html);
        self::assertMatchesRegularExpression('/value="1" checked="checked"><label [^>]*for="all_checkbox"/', $html);
    }

    public function testThemeCanBeExtended()
    {
        $theme = new class () extends \Nip\Form\Symfony\FormTheme {
            public function _form_email_row($form, array $vars): string
            {
                return '<my-row>' . $this->form_row($form, $vars) . '</my-row>';
            }
        };
        $renderer = SymfonyForms::renderer($theme);
        $html = $renderer->renderBlock($this->contactForm()->createView(), 'form');

        self::assertStringContainsString('<my-row><div class="mb-3"><label for="form_email"', $html);
        self::assertStringContainsString('<div class="mb-3"><label for="form_message"', $html);
    }

    public function testSymfonyTypesInByticForm()
    {
        $form = $this->profileForm();
        $form->submit([
            'email' => 'wrong<b>',
            'born' => '1990-02-03',
            'address' => ['city' => 'Cluj & Iasi'],
            'colors' => ['red'],
            'terms' => '1',
        ]);

        self::assertFalse($form->isValid());
        self::assertSame(['email'], array_keys($form->getErrorsByField()));
        self::assertCount(1, $form->getErrors());
        self::assertSame('Cluj & Iasi', $form->get('address[city]')->getValue());
        self::assertSame('1990-02-03', $form->get('born')->getValue('model'));
        self::assertInstanceOf(\DateTimeInterface::class, $form->getData()['born']);
        self::assertSame(['red'], $form->getData()['colors']);
        self::assertSame(1, $form->get('terms')->getValue('model'));

        $html = $form->setRendererType('bootstrap5')->render();
        self::assertStringContainsString('name="email"', $html);
        self::assertStringContainsString('value="wrong&lt;b&gt;"', $html);
        self::assertStringContainsString('is-invalid', $html);
        self::assertStringContainsString('name="address[city]"', $html);
        self::assertStringContainsString('value="Cluj &amp; Iasi"', $html);
        self::assertStringContainsString('name="colors[]"', $html);
        self::assertStringContainsString('value="1990-02-03"', $html);
        self::assertStringContainsString('name="name"', $html);
        self::assertSame(1, substr_count($html, 'name="secret"'));
        self::assertSame(1, substr_count($html, '>Terms'));
    }

    public function testSymfonyTypesCanBeSubmittedAgain()
    {
        $form = $this->profileForm();
        $form->submit(['email' => 'a@example.com', 'born' => '']);
        self::assertNull($form->get('born')->getValue('model'));
        $form->submit(['email' => 'b@example.com', 'born' => '2000-01-01']);

        self::assertTrue($form->isValid());
        self::assertSame('b@example.com', $form->get('email')->getValue());
        self::assertSame(0, $form->get('terms')->getValue('model'));
    }

    public function testModelDataForSymfonyTypes()
    {
        $form = $this->profileForm();
        $form->add('seen', Type\DateTimeType::class, ['widget' => 'single_text', 'input' => 'datetime_immutable']);
        $form->setData([
            'born' => '1990-02-03 00:00:00', 'terms' => '1', 'email' => 'a@example.com', 'seen' => new \DateTime('2026-01-02 03:04:05'),
        ]);

        self::assertSame('1990-02-03', $form->get('born')->getValue('model'));
        self::assertTrue($form->get('terms')->getValue());
        self::assertSame('2026-01-02 03:04:05', $form->get('seen')->getValue('model'));
        self::assertInstanceOf(DateTimeImmutable::class, $form->get('seen')->getValue());
        self::assertStringContainsString('value="a@example.com"', $form->get('email')->renderElement());

        $form->setData(['born' => '0000-00-00']);
        self::assertNull($form->get('born')->getValue('model'));
    }

    public function testRequiredSymfonyTypes()
    {
        $form = new class () extends Form {
            protected $_messageTemplates = ['no-email' => 'Email is missing'];
        };
        $form->add('email', Type\EmailType::class, ['required' => true]);
        $form->add('count', Type\IntegerType::class, ['required' => true]);
        $form->submit(['count' => '0']);

        self::assertSame(['Email is missing'], $form->getErrors());
    }

    public function testConstraintsOnByticElements()
    {
        $form = new Form();
        $form->add('name', 'input', ['constraints' => [new Assert\Length(max: 3)]]);
        $form->add('color', 'select', ['constraints' => new Assert\NotBlank()]);
        $form->get('color')->addOptions(['red' => 'Red']);

        $form->submit(['name' => 'a&b', 'color' => 'red']);
        self::assertTrue($form->isValid(), implode($form->getErrors()));

        $form->submit(['name' => '<i>x']);
        self::assertSame(['name'], array_keys($form->getErrorsByField()));
    }

    public function testPlainTextIsEscapedWhenItIsPrinted()
    {
        $form = new Form();
        $form->setOption('plain_text', true);
        $form->add('name', 'input', []);
        $form->add('text', 'textarea', []);
        $form->submit(['name' => ' O\'Neil "\\" <b> ', 'text' => '</textarea>']);

        self::assertSame(['name' => 'O\'Neil "\\" <b>', 'text' => '</textarea>'], $form->getData());
        self::assertStringContainsString(
            'value="O&#039;Neil &quot;\\&quot; &lt;b&gt;"',
            $form->get('name')->renderElement()
        );
        self::assertStringContainsString('>&lt;/textarea&gt;</textarea>', $form->get('text')->renderElement());
    }

    public function testInputIsStillEscapedByDefault()
    {
        $form = new Form();
        $form->add('name', 'input', []);
        $group = $form->getNewElement('multiElement')->setName('group');
        $group->addElement($form->getNewElement('input')->setName('a'));
        $form->addElement($group);
        $form->submit(['name' => '"<b>', 'group' => ['a' => '"<b>']]);

        self::assertSame('&quot;&lt;b&gt;', $form->get('name')->getValue());
        self::assertSame('&quot;&lt;b&gt;', $group->getElement('a')->getValue());
    }

    public function testByticFormReadsRequestObjects()
    {
        $form = new Form();
        $form->setMethod('post');
        $form->add('name', 'input', []);

        $form->handleRequest(Request::create('/?name=x'));
        self::assertFalse($form->isSubmitted());
        $form->handleRequest(Request::create('/', 'POST', ['other' => 'x']));
        self::assertFalse($form->isSubmitted());

        $form->handleRequest(Request::create('/', 'POST', ['name' => 'Ana']));
        self::assertTrue($form->isSubmitted());
        self::assertSame('Ana', $form->get('name')->getValue());

        $form->setRequest(Request::create('/', 'POST', ['name' => 'Ion']));
        self::assertTrue($form->execute());
        self::assertSame('Ion', $form->get('name')->getValue());
    }

    public function testUploadsInByticForm()
    {
        $form = new Form();
        $form->setMethod('post');
        $form->add('photo', Type\FileType::class, []);
        $file = new UploadedFile(__FILE__, 'photo.txt', null, null, true);
        $form->handleRequest(Request::create('/', 'POST', [], [], ['photo' => $file]));

        self::assertTrue($form->isValid(), implode($form->getErrors()));
        self::assertSame($file, $form->get('photo')->getValue());
    }

    public function testByticElementsInSymfonyForm()
    {
        $form = $this->eventForm(['day' => '2026-05-06', 'title' => 'Old <b>']);
        $html = $this->engine()->getFunction('form')->call(null, [$form]);
        self::assertStringContainsString('name="form[title]"', $html);
        self::assertStringContainsString('value="Old &lt;b&gt;"', $html);
        self::assertStringContainsString('name="form[day]"', $html);
        self::assertStringContainsString('value="2026-05-06"', $html);
        self::assertStringContainsString('name="form[size]"', $html);
        self::assertStringContainsString('name="form[tags][]"', $html);

        $form = $this->eventForm();
        $form->submit(['title' => 'A & B', 'day' => '2026-07-08', 'size' => 'm', 'tags' => ['x']]);
        self::assertTrue($form->isValid(), (string) $form->getErrors(true));
        self::assertSame(['title' => 'A & B', 'day' => '2026-07-08', 'size' => 'm', 'tags' => ['x']], $form->getData());

        $form = $this->eventForm();
        $form->submit(['title' => 'A', 'day' => 'never']);
        self::assertFalse($form->isValid());
        self::assertCount(1, $form->get('day')->getErrors());
        self::assertCount(0, $form->get('title')->getErrors());
    }

    public function testByticFormInSymfonyForm()
    {
        $create = function () {
            return SymfonyForms::factory()->createBuilder(Type\FormType::class, ['address' => ['city' => 'Cluj']])
                ->add('address', ByticFormType::class, ['form' => AddressForm::class])
                ->getForm();
        };
        $html = $this->engine()->getFunction('form')->call(null, [$create()]);
        self::assertStringContainsString('name="form[address][city]"', $html);
        self::assertStringContainsString('value="Cluj"', $html);

        $form = $create();
        $form->submit(['address' => ['city' => 'Iasi', 'zip' => '1']]);
        self::assertFalse($form->isValid());
        self::assertSame('Zip is too short', $form->get('address')->get('zip')->getErrors()[0]->getMessage());
        self::assertSame(['address' => ['city' => 'Iasi', 'zip' => '1']], $form->getData());

        $form = $create();
        $form->submit(['address' => ['city' => 'Iasi', 'zip' => '12345']]);
        self::assertTrue($form->isValid());
    }

    public function testFormFunctionsWithByticForm()
    {
        $form = new AddressForm();
        $form->setMethod('post')->setAction('/save');
        $form->addHidden('token', 'Token')->getElement('token')->setValue('abc');
        $form->submit(['city' => 'A"', 'zip' => '1']);

        $engine = $this->engine();
        self::assertStringContainsString('method="post" action="/save"', $engine->getFunction('form_start')->call(null, [$form]));
        $row = $engine->getFunction('form_row')->call(null, [$form->get('zip')]);
        self::assertStringContainsString('name="zip"', $row);
        self::assertStringContainsString('Zip is too short', $row);
        self::assertStringContainsString('is-invalid', $row);
        self::assertMatchesRegularExpression('/<label for="([^"]+)".* id="\1"/', $row);
        self::assertStringContainsString(
            'My label',
            $engine->getFunction('form_label')->call(null, [$form->get('city'), 'My label'])
        );

        $end = $engine->getFunction('form_end')->call(null, [$form]);
        self::assertStringContainsString('name="city"', $end);
        self::assertStringContainsString('name="token"', $end);
        self::assertStringNotContainsString('Token', $this->withoutAttributes($end));
        self::assertStringNotContainsString('name="zip"', $end);
    }

    public function testFactoryCreatesBothKinds()
    {
        $factory = new FormFactory();
        $form = $factory->create(AddressForm::class, ['city' => 'Cluj'], ['method' => 'POST', 'action' => '/x', 'own' => 1]);

        self::assertInstanceOf(AddressForm::class, $form);
        self::assertSame('Cluj', $form->get('city')->getValue());
        self::assertSame(['post', '/x', 1], [$form->getAttrib('method'), $form->getAttrib('action'), $form->getOption('own')]);
        self::assertInstanceOf(\Symfony\Component\Form\FormInterface::class, $factory->create(Type\FormType::class));
    }

    public function testCsrfTokenIsAddedWhenTheApplicationHasTokens()
    {
        $container = Container::container(true);
        $_SESSION = [];
        $container->share('security.csrf.token_manager', new CsrfTokenManager(
            new UriSafeTokenGenerator(),
            new class () extends NativeSessionTokenStorage {
                private array $tokens = [];

                public function getToken(string $tokenId): string
                {
                    return $this->tokens[$tokenId];
                }

                public function setToken(string $tokenId, string $token): void
                {
                    $this->tokens[$tokenId] = $token;
                }

                public function hasToken(string $tokenId): bool
                {
                    return isset($this->tokens[$tokenId]);
                }
            },
            ''
        ));

        $classes = array_map('get_class', SymfonyForms::extensions($container));
        self::assertContains(CsrfExtension::class, $classes);
        $form = \Symfony\Component\Form\Forms::createFormFactoryBuilder()
            ->addExtensions(SymfonyForms::extensions($container))->getFormFactory()
            ->create(Type\FormType::class);
        self::assertNotEmpty($form->createView()['_token']->vars['value']);
        $form->submit([]);
        self::assertFalse($form->isValid());
    }

    private function contactForm($data = null)
    {
        return SymfonyForms::factory()->createBuilder(Type\FormType::class, $data)
            ->add('email', Type\EmailType::class, ['constraints' => [new Assert\Email()]])
            ->add('message', Type\TextareaType::class)
            ->getForm();
    }

    private function profileForm(): Form
    {
        $form = new Form();
        $form->add('name', 'Name');
        $form->add('email', Type\EmailType::class, ['constraints' => [new Assert\Email()]]);
        $form->add('born', Type\DateType::class, ['widget' => 'single_text']);
        $form->add('address[city]', Type\TextType::class, ['label' => 'City']);
        $form->add('colors', Type\ChoiceType::class, ['choices' => ['Red' => 'red'], 'multiple' => true]);
        $form->add('terms', Type\CheckboxType::class, []);
        $form->add('secret', Type\HiddenType::class, []);

        return $form;
    }

    private function eventForm($data = null)
    {
        $options = function (array $options) {
            return function ($element) use ($options) {
                $element->addOptions($options);
            };
        };

        return SymfonyForms::factory()->createBuilder(Type\FormType::class, $data)
            ->add('title', ByticElementType::class)
            ->add('day', ByticElementType::class, ['element' => 'dateinput', 'required' => false])
            ->add('size', ByticElementType::class, [
                'element' => 'select', 'required' => false, 'configure' => $options(['s' => 'Small', 'm' => 'Medium']),
            ])
            ->add('tags', ByticElementType::class, [
                'element' => 'checkboxGroup', 'required' => false,
                'configure' => function ($element) {
                    $element->addOption('x', 'X')->addOption('y', 'Y');
                },
            ])
            ->getForm();
    }

    private function engine(): Engine
    {
        $engine = new Engine();
        $engine->loadExtension(new FormViewExtension());

        return $engine;
    }

    private function withoutAttributes(string $html): string
    {
        return strip_tags($html);
    }

    public function testRequestOfByticControllersIsAccepted()
    {
        $request = new class () {
            public function getSymfonyRequest()
            {
                return \Symfony\Component\HttpFoundation\Request::create('/', 'POST', ['city' => 'Cluj']);
            }
        };

        $symfony = \Nip\Form\Symfony\SymfonyForms::unprotectedBuilder(
            \Symfony\Component\Form\Extension\Core\Type\FormType::class
        )->add('city')->getForm();
        $symfony->handleRequest($request);
        self::assertSame(['city' => 'Cluj'], $symfony->getData());

        $bytic = new \Nip\Form\Form();
        $bytic->setAttrib('method', 'post');
        $bytic->add('city', 'City');
        $bytic->handleRequest($request);
        self::assertTrue($bytic->isSubmitted());
        self::assertSame('Cluj', $bytic->get('city')->getValue());
    }

    public function testStoredTextIsSafeToShowInByticForms()
    {
        $form = new \Nip\Form\Form();
        $form->add('city', 'City');
        $form->add('notes', 'Notes', 'textarea');
        // As typed (stored by a Symfony form), and escaped before it was stored (by a bytic form)
        $form->setData(['city' => '" x="1', 'notes' => '</textarea><b>']);
        self::assertStringContainsString('value="&quot; x=&quot;1"', $form->get('city')->render());
        self::assertStringContainsString('>&lt;/textarea&gt;&lt;b&gt;</textarea>', $form->get('notes')->render());

        $form->setData(['city' => 'A &amp; &quot;B&quot;']);
        self::assertStringContainsString('value="A &amp; &quot;B&quot;"', $form->get('city')->render());
    }
}
