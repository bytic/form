<?php

namespace Nip\Form\Tests\Integration;

use Nip\Form\Form;
use Nip\Form\Tests\AbstractTest;

/**
 * Test Symfony Form Component Integration
 *
 * These tests verify that our forms work with Symfony Form component APIs
 * while maintaining backward compatibility with the existing Nip Form API.
 */
class SymfonyIntegrationTest extends AbstractTest
{
    /**
     * Test that forms support Symfony's all() method
     */
    public function testAllMethodReturnsElements()
    {
        $form = new Form();
        $form->add('username', 'Username', 'input');
        $form->add('email', 'Email', 'input');

        $elements = $form->all();

        $this->assertIsArray($elements);
        $this->assertCount(2, $elements);
        $this->assertTrue($form->has('username'));
        $this->assertTrue($form->has('email'));
    }

    /**
     * Test that forms support Symfony's has() method
     */
    public function testHasMethodChecksElementExistence()
    {
        $form = new Form();
        $form->add('username', 'Username', 'input');

        $this->assertTrue($form->has('username'));
        $this->assertFalse($form->has('password'));
    }

    /**
     * Test that forms support Symfony's get() method
     */
    public function testGetMethodReturnsElement()
    {
        $form = new Form();
        $form->add('username', 'Username', 'input');

        $element = $form->get('username');

        $this->assertNotNull($element);
        $this->assertEquals('username', $element->getName());
    }

    /**
     * Test that forms support Symfony's remove() method
     */
    public function testRemoveMethodRemovesElement()
    {
        $form = new Form();
        $form->add('username', 'Username', 'input');
        $form->add('email', 'Email', 'input');

        $this->assertTrue($form->has('username'));

        $form->remove('username');

        $this->assertFalse($form->has('username'));
        $this->assertTrue($form->has('email'));
    }

    /**
     * Test Symfony's getData() and setData() methods
     */
    public function testGetDataAndSetData()
    {
        $form = new Form();
        $form->add('username', 'Username', 'input');
        $form->add('email', 'Email', 'input');

        $data = [
            'username' => 'john_doe',
            'email' => 'john@example.com',
        ];

        $form->setData($data);

        $this->assertEquals('john_doe', $form->get('username')->getValue());
        $this->assertEquals('john@example.com', $form->get('email')->getValue());
    }

    /**
     * Test Symfony's submit() method
     */
    public function testSubmitMethod()
    {
        $form = new Form();
        $form->add('username', 'Username', 'input');
        $form->add('email', 'Email', 'input');

        $this->assertFalse($form->isSubmitted());

        $submittedData = [
            'username' => 'jane_doe',
            'email' => 'jane@example.com',
        ];

        $form->submit($submittedData);

        $this->assertTrue($form->isSubmitted());
        $this->assertEquals('jane_doe', $form->get('username')->getValue());
        $this->assertEquals('jane@example.com', $form->get('email')->getValue());
    }

    /**
     * Test Symfony's isRoot() and getRoot() methods
     */
    public function testIsRootAndGetRoot()
    {
        $form = new Form();

        $this->assertTrue($form->isRoot());
        $this->assertSame($form, $form->getRoot());
        $this->assertNull($form->getParent());
    }

    /**
     * Test Symfony's getConfig() method
     */
    public function testGetConfigMethod()
    {
        $form = new Form();
        $config = $form->getConfig();

        $this->assertNotNull($config);
        // Config should return the form itself for our implementation
        $this->assertSame($form, $config);
    }

    /**
     * Test Symfony's createView() method
     */
    public function testCreateViewMethod()
    {
        $form = new Form();
        $view = $form->createView();

        // For backward compatibility, createView returns the form itself
        $this->assertNotNull($view);
    }

    /**
     * Test createBuilder() method returns a builder adapter
     */
    public function testCreateBuilderMethod()
    {
        $form = new Form();
        $builder = $form->createBuilder();

        $this->assertInstanceOf(\Nip\Form\Adapter\SymfonyFormBuilderAdapter::class, $builder);
    }

    /**
     * Test that builder can add fields fluently
     */
    public function testBuilderFluentInterface()
    {
        $form = new Form();
        $builder = $form->createBuilder();

        $builder
            ->add('username', 'input', ['label' => 'Username'])
            ->add('email', 'input', ['label' => 'Email'])
            ->add('password', 'password', ['label' => 'Password']);

        $resultForm = $builder->getForm();

        $this->assertTrue($resultForm->has('username'));
        $this->assertTrue($resultForm->has('email'));
        $this->assertTrue($resultForm->has('password'));
    }

    /**
     * Test backward compatibility - existing API still works
     */
    public function testBackwardCompatibilityWithExistingAPI()
    {
        $form = new Form();

        // Old API should still work
        $form->add('username', 'Username', 'input', true, ['value' => 'test']);

        $this->assertTrue($form->hasElement('username'));
        $this->assertNotNull($form->getElement('username'));

        // New Symfony-compatible API should also work
        $this->assertTrue($form->has('username'));
        $this->assertNotNull($form->get('username'));
    }

    public function testRemoveFirstElementKeepsTheOthersUsable()
    {
        $form = new Form();
        $form->add('username', 'input', []);
        $form->add('email', 'input', []);

        $form->remove('username');

        $this->assertSame(['email'], array_keys($form->all()));
    }

    public function testSymfonyStyleAddUsesLabelAndRequiredOptions()
    {
        $form = new Form();
        $form->add('pass', 'password', ['label' => 'Secret', 'required' => true]);
        $form->add('phone', null, []);

        $this->assertInstanceOf(\Nip_Form_Element_Password::class, $form->get('pass'));
        $this->assertSame('Secret', $form->get('pass')->getLabel());
        $this->assertTrue($form->get('pass')->isRequired());
        $this->assertInstanceOf(\Nip_Form_Element_Input::class, $form->get('phone'));
        $this->assertSame('Phone', $form->get('phone')->getLabel());
        $this->assertFalse($form->get('phone')->isRequired());
    }

    public function testSubmitValidatesTheElements()
    {
        $form = new class () extends Form {
            protected $_messageTemplates = ['no-username' => 'Username is missing'];
        };
        $form->add('username', 'input', ['required' => true]);

        $form->submit([]);
        $this->assertTrue($form->isSubmitted());
        $this->assertFalse($form->isValid());
        $this->assertSame(['Username is missing'], $form->getErrors());

        $form->get('username')->setErrors([]);
        $form->submit(['username' => 'john']);
        $this->assertTrue($form->isValid());
    }

    public function testSubmitCleansTheData()
    {
        $form = new Form();
        $form->add('username', 'input', []);

        $form->submit(['username' => 'john<script>alert(1)</script>']);

        $this->assertStringNotContainsString('<script>', $form->get('username')->getValue());
    }

    public function testSubmitChecksAndUnchecksCheckboxes()
    {
        $form = new Form();
        $form->add('terms', 'checkbox', []);

        $form->submit(['terms' => '1']);
        $this->assertTrue($form->get('terms')->isChecked());

        $form->submit([], false);
        $this->assertTrue($form->get('terms')->isChecked());

        $form->submit([]);
        $this->assertFalse($form->get('terms')->isChecked());
    }

    public function testNestedNames()
    {
        $form = new Form();
        $form->add('address[city]', 'input', []);
        $form->add('address[street]', 'input', []);

        $form->setData(['address' => ['city' => 'Cluj']]);
        $this->assertSame('Cluj', $form->get('address[city]')->getValue());

        $form->submit(['address' => ['city' => 'Iasi', 'street' => 'Main']]);
        $this->assertSame(['address' => ['city' => 'Iasi', 'street' => 'Main']], $form->getData());

        $form->submit([]);
        $this->assertNull($form->get('address[city]')->getValue() ?: null);
    }

    public function testSetDataFromObject()
    {
        $object = new class () {
            public $email = 'john@example.com';
            private $secret = 'hidden';

            public function getUsername()
            {
                return 'john';
            }
        };

        $form = new Form();
        $form->add('username', 'input', []);
        $form->add('email', 'input', []);
        $form->add('secret', 'input', []);
        $form->setData($object);

        $this->assertSame('john', $form->get('username')->getValue());
        $this->assertSame('john@example.com', $form->get('email')->getValue());
        $this->assertNull($form->get('secret')->getValue());
    }

    public function testElementsAreStillSymfonyFormTypes()
    {
        $this->assertInstanceOf(\Symfony\Component\Form\AbstractType::class, new \Nip_Form_Element_Input());
    }

    public function testFormsCanHaveTheirOwnPropertiesWithTheSameNames()
    {
        $form = new class () extends Form {
            private bool $submitted = true;
            private $formType = 'own';

            public function ownValues()
            {
                return [$this->submitted, $this->formType];
            }
        };

        $this->assertFalse($form->isSubmitted());
        $this->assertNull($form->getType());
        $this->assertSame([true, 'own'], $form->ownValues());
    }
}
