# form
Form Component

[![Latest Version on Packagist](https://img.shields.io/packagist/v/bytic/form.svg?style=flat-square)](https://packagist.org/packages/bytic/form)
[![Latest Stable Version](https://poser.pugx.org/bytic/form/v/stable)](https://packagist.org/packages/bytic/form)
[![Latest Unstable Version](https://poser.pugx.org/bytic/form/v/unstable)](https://packagist.org/packages/bytic/form)

[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)
[![Build Status](https://img.shields.io/travis/ByTIC/framework/master.svg?style=flat-square)](https://travis-ci.org/ByTIC/framework)
[![SensioLabsInsight](https://img.shields.io/sensiolabs/i/6298a2a3-71c5-4dbc-a3d0-a9e3881efa5b.svg?style=flat-square)](https://insight.sensiolabs.com/projects/6298a2a3-71c5-4dbc-a3d0-a9e3881efa5b)
[![Quality Score](https://img.shields.io/scrutinizer/g/bytic/form.svg?style=flat-square)](https://scrutinizer-ci.com/g/bytic/form)
[![StyleCI](https://styleci.io/repos/114482771/shield?branch=master)](https://styleci.io/repos/114482771)
[![Total Downloads](https://img.shields.io/packagist/dt/bytic/form.svg?style=flat-square)](https://packagist.org/packages/bytic/form)

## Installation

```bash
composer require bytic/form
```

## With Symfony forms

ByTIC and Symfony forms work side by side, and inside each other:

```php
$form->add('email', EmailType::class, ['constraints' => [new Assert\Email()]]); // Symfony field, ByTIC form
$builder->add('day', ByticElementType::class, ['element' => 'dateselect']);     // ByTIC element, Symfony form
```

## Symfony-style methods

Forms also have the most used methods of Symfony's form API:

```php
$form->add('username', 'input', ['label' => 'Username', 'required' => true]);
$form->submit($_POST);

if ($form->isSubmitted() && $form->isValid()) {
    $data = $form->getData();
}
```

See [SYMFONY_INTEGRATION.md](SYMFONY_INTEGRATION.md) for what is supported.

# Inspiration
* https://github.com/symfony/form
* https://github.com/auraphp/Aura.Input
* https://github.com/nette/forms
* https://github.com/laminas/laminas-form
* https://github.com/formr/Formr
* https://docs.phalcon.io/4.0/en/forms