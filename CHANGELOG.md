# Changelog
All notable changes to this project will be documented in this file, in reverse chronological order by release.


## 2.2.1 - Unreleased

### Fixed

- A PHP deprecation notice when an option is set on an element that was added without options.

## 2.2.0 - 2026-12-30

### Added

- Symfony form types in ByTIC forms: `$form->add('email', EmailType::class)`.
- ByTIC elements and forms in Symfony forms: `ByticElementType` and `ByticFormType`.
- `handleRequest()`, `setRequest()` and `createFormView()` on ByTIC forms.
- The option `constraints` on ByTIC elements, with `symfony/validator`.
- Symfony's form functions, such as `form_row()`, for Plates templates, and a Twig theme for ByTIC elements.
- The option `plain_text`: text is stored as it was typed and escaped when it is printed.
- `FormFactory::create()` and `SymfonyForms::factory()`.

### Changed

- The `form.factory` service reads request objects, validates constraints and adds CSRF tokens when the application has
  the services for it. With FrameworkBundle it is the factory of the bundle.
- Text inputs and textareas escape their value when they print it. Values that were already escaped look the same.

### Fixed

- The elements in a `multiElement` clean their input like all others.
- `createFormModel()` failed when it got a type.

See [SYMFONY_INTEGRATION.md](SYMFONY_INTEGRATION.md).
