# ByTIC and Symfony forms together

An application can use both kinds of forms, and each kind can be used inside the other:

| You have | You want | Use |
|---|---|---|
| a ByTIC form | a Symfony field type in it | `$form->add('email', EmailType::class, [...])` |
| a Symfony form | a ByTIC element in it | `->add('day', ByticElementType::class, ['element' => 'dateselect'])` |
| a Symfony form | a whole ByTIC form in it | `->add('address', ByticFormType::class, ['form' => AddressForm::class])` |
| a ByTIC form | the view of a Symfony form, for Twig | `$form->createFormView()` |
| a Plates template | `form_row()` and the others, for both kinds | nothing: `bytic/view` 2.2 adds them |

Existing forms keep working as they are.

## Symfony forms in a ByTIC application

```php
$form = $this->createForm(PostType::class, $post); // in Nip\Controllers\AbstractController 2.2
$form->handleRequest($this->getRequest());

if ($form->isSubmitted() && $form->isValid()) {
    // ...
}
```

Outside a controller, `Nip\Form\Symfony\SymfonyForms::factory()` returns the same factory: the `form.factory` service of the application, then the one of FrameworkBundle, or else a new one. A new one also uses these, when they are there:

- `symfony/validator`: the `constraints` option and the constraints of the data class
- the `security.csrf.token_manager` service: each form gets a CSRF token. Turn it off with `'csrf_protection' => false`.
- the `translator` service
- the container, for form types with constructor arguments

With FrameworkBundle, its own configuration decides. For CSRF tokens that is `framework.csrf_protection` or `framework.form.csrf_protection`.

`handleRequest()` accepts a Symfony request, the request of a ByTIC controller, or nothing. Without a request it reads `$_POST` or `$_GET`.

## Showing forms

In Plates templates, the functions have the names and arguments of Symfony's Twig functions. They accept both kinds of forms:

```php
<?= $this->form_start($form) ?>
<?= $this->form_row($form->get('title')) ?>
<?= $this->form_end($form) ?>
```

The markup is for Bootstrap 5. To change it, extend `Nip\Form\Symfony\FormTheme` and use it with `$this->form_theme($form, new MyTheme())`. Its methods have the names of the blocks in Symfony's themes, such as `form_row` or `_post_title_widget`.

In Twig templates with TwigBundle, add the theme for ByTIC elements:

```yaml
twig:
    paths:
        '%kernel.project_dir%/vendor/bytic/form/resources/twig': ByticForm
    form_themes: ['bootstrap_5_layout.html.twig', '@ByticForm/bytic_form.html.twig']
```

Pass `$form->createView()` of a Symfony form, or `$form->createFormView()` of a ByTIC form, to the template.

`$form->render()` of a ByTIC form still works, also when it has Symfony fields.

## Which text is escaped, and when

- ByTIC elements escape HTML **before** the text is stored. That is still the default.
- Symfony fields, and ByTIC elements inside Symfony forms, keep the text as it was typed. Escape it when you print it. Twig does that by itself, Plates needs `$this->e($text)`.
- `$form->setOption('plain_text', true)` makes a ByTIC form work the Symfony way. It is also an option of a single element.

Forms print both kinds of stored text correctly. Take care with other templates: one that prints stored text without escaping is only safe while all the forms that write that text escape it.

## Validation

`constraints` works on ByTIC elements too, with `symfony/validator`:

```php
$form->add('name', 'input', ['constraints' => [new Assert\Length(max: 80)]]);
```

A ByTIC form inside a Symfony form runs its own validation, and its errors are added to the fields. `process()` is not called.

# Symfony-style methods on ByTIC forms

ByTIC forms have the most used methods of Symfony's form API next to the existing ones. Both can be used on the same form, and existing forms keep working as they are.

The forms are still ByTIC forms. They do not implement `Symfony\Component\Form\FormInterface`, so they cannot be passed to code that needs a real Symfony form.

## Adding elements

`add()` accepts two styles. It uses the Symfony style when the third argument is an array.

```php
// ByTIC: name, label, type, required, options
$form->add('username', 'Username', 'input', true);

// Symfony: name, type, options
$form->add('username', 'input', ['label' => 'Username', 'required' => true]);
$form->add('phone', null, ['label' => 'Phone']);
```

- The type is a ByTIC element type, such as `input`, `select` or `dateinput`, the class of a ByTIC element, or a Symfony type class, such as `EmailType::class`.
- Elements are optional unless `required` is true. In Symfony, fields are required by default.
- Without options, pass an empty array. `add('username', 'password')` is the ByTIC style, where the second argument is the label.

`createBuilder()` returns a small builder with `add()`, `get()`, `has()`, `remove()`, `all()` and `getForm()`. It always uses the Symfony style, and works on the form itself:

```php
$form->createBuilder()
    ->add('username')
    ->add('password', 'password', ['required' => true])
    ->getForm();
```

## Reading and removing elements

| Symfony style | ByTIC |
|---|---|
| `all()` | `getElements()` |
| `has($name)` | `hasElement($name)` |
| `get($name)` | `getElement($name)` |
| `remove($name)` | `removeElement($name)` |

## Data and submission

```php
$form->setData(['username' => 'john', 'address' => ['city' => 'Cluj']]); // or an object
$form->submit($_POST);

if ($form->isSubmitted() && $form->isValid()) {
    $data = $form->getData();
}
```

- `setData()` fills the elements that have a value in the array or object. For an object it uses the getter, or else the property.
- `handleRequest($request)` submits the form if the request has its method and one of its fields. `setRequest($request)` makes `execute()` and `validate()` read a request object instead of `$_POST`.
- `submit()` cleans and validates the data in the same way as `validate()`. It does not call `process()`.
- `submit($data, false)` leaves the elements that are missing in the data as they are.
- `isSubmitted()` is true after `submit()`, `validate()` or `execute()`.
- `getNormData()` and `getViewData()` return the same as `getData()`.

## Other methods

- `getConfig()` returns the form itself, which has `getOptions()`, `hasOption()`, `getOption()`, `getType()` and `getDataClass()`.
- `createView()` returns the form itself, because the renderers work with the form. `createFormView()` returns a `Symfony\Component\Form\FormView`.
- `setParent()`, `getParent()`, `getRoot()` and `isRoot()` only keep a reference to the parent. The data and errors of a child form are not added to the parent.

ByTIC forms have no form events and data transformers of their own. The Symfony fields in them do.

## Forms that extend ByTIC forms

A form class of your own that already has a method with one of these names, such as `get()` or `setData()`, keeps its own method. PHP requires that it can be called with the same arguments as the new one.
