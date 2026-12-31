<?php

namespace Nip\Form\Tests\Elements\Traits;

use Nip\Form\Form;
use Nip\Form\Tests\AbstractTest;

class HasOptionsTraitTest extends AbstractTest
{
    public function testSetOptionOnElementAddedWithoutOptions()
    {
        $notices = [];
        set_error_handler(function ($level, $message) use (&$notices) {
            $notices[] = $message;

            return true;
        }, E_DEPRECATED);

        try {
            $form = new Form();
            $form->addInput('city', 'City');
            $element = $form->getElement('city');
            $notices = [];
            $element->setOption('plain_text', true);
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $notices);
        self::assertTrue($element->getOption('plain_text'));
    }
}
