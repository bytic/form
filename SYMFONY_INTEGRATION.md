# Symfony-style methods on forms

Forms have the most used methods of Symfony's form API next to the existing ones. Both can be used on the same form, and existing forms keep working as they are.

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

- The type is a ByTIC element type, such as `input`, `select` or `dateinput`. Symfony type classes, such as `EmailType::class`, are not supported.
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
- `submit()` cleans and validates the data in the same way as `validate()`. It does not call `process()`.
- `submit($data, false)` leaves the elements that are missing in the data as they are.
- `isSubmitted()` is true after `submit()`, `validate()` or `execute()`.
- `getNormData()` and `getViewData()` return the same as `getData()`.

## Other methods

- `getConfig()` returns the form itself, which has `getOptions()`, `hasOption()`, `getOption()`, `getType()` and `getDataClass()`.
- `createView()` returns the form itself, because the renderers work with the form.
- `setParent()`, `getParent()`, `getRoot()` and `isRoot()` only keep a reference to the parent. The data and errors of a child form are not added to the parent.

Form events, data transformers and collections are not supported.

## Forms that extend ByTIC forms

A form class of your own that already has a method with one of these names, such as `get()` or `setData()`, keeps its own method. PHP requires that it can be called with the same arguments as the new one.
