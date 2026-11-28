# PHP Autoloader

[![Tests](https://github.com/programster/package-autoloader/actions/workflows/tests.yml/badge.svg?branch=master)](https://github.com/programster/package-autoloader/actions/workflows/tests.yml)

## Contents
- [About](#about)
- [Requirements](#requirements)
- [Installation](#installation)
- [Quick start](#quick-start)
- [Usage](docs/usage.md)
- [Upgrading](docs/upgrading.md)
- [Testing](docs/testing.md)
- [Alternatives](#alternatives)
- [Design principles](#design-principles)
- [Licence](#licence)

## About
A package for PHP which simplifies the setup of autoloading, for code that isn't laid out for Composer's PSR-4
autoloading. You give it a list of folders, and when a class is used that hasn't been loaded yet, it looks for a file
named after the class in each of them, e.g. the class `MyClass` in a file called `MyClass.php`.

This requires your class names to exactly reflect your file names, and your class names to be unique across the
folders: if a class's file is in more than one of them, it throws an exception, rather than guessing which you meant.
Each folder must exist, and be listed only once, which is checked when the autoloader is created.

## Requirements
PHP 8.2, 8.3, 8.4, 8.5 or 8.6. It has no other dependencies.

## Installation
```bash
composer require programster/autoloader
```

## Quick start
```php
<?php
require_once(__DIR__ . '/vendor/autoload.php'); # this autoloads all vendor packages

$autoloader = new Programster\Autoloader\Autoloader([
    __DIR__ . '/controllers',
    __DIR__ . '/libs',
    __DIR__ . '/views',
    __DIR__ . '/middleware',
    __DIR__ . '/models',
]);
```

That's it! Now all of your classes will automatically load. You don't need to use any `include` or `require`
statements. To load classes from files named some other way, see [Usage](docs/usage.md).

## Alternatives
Composer can autoload your own code too, so check whether it already does what you need:

- **If your classes are in namespaces**, use Composer's
  [PSR-4 autoloading](https://getcomposer.org/doc/04-schema.md#psr-4), which maps each namespace to a folder. This
  package doesn't support namespaced classes.
- **If they aren't**, Composer's [`classmap`](https://getcomposer.org/doc/04-schema.md#classmap) does the same job as
  this package, and is faster, as it builds an index of every class's file in advance:

  ```json
  "autoload": {
      "classmap": ["controllers/", "libs/", "models/"]
  }
  ```

  The catch is that you have to run `composer dump-autoload` after adding, renaming or removing a class, or it won't
  be found. This package finds new classes straight away, with nothing to regenerate.

## Design principles
- **No guessing.** If a class's file is in more than one of the folders, it throws, rather than loading whichever it
  finds first, so a clash is found straight away rather than causing a confusing bug later.
- **Mistakes are caught where they're made.** A folder that doesn't exist, isn't a folder, or is listed twice (however
  it's written) is refused when the autoloader is created, rather than its classes silently never being found.
- **No side effects beyond its own.** It only registers itself, and can be unregistered again. It doesn't change any
  of PHP's settings.
- **Small.** It does one job, and has no dependencies.

## Licence
MIT. See [LICENSE](LICENSE).
