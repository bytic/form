<?php

declare(strict_types=1);

namespace Nip\Form\Tests\Integration;

use Nip\Form\Form;

class AddressForm extends Form
{
    public function initialize()
    {
        parent::initialize();
        $this->add('city', 'City');
        $this->add('zip', 'Zip');
    }

    public function processValidation()
    {
        parent::processValidation();
        if (strlen((string) $this->get('zip')->getValue()) < 5) {
            $this->get('zip')->addError('Zip is <b>too short</b>');
        }
    }
}
