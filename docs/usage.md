# Usage

## Loading classes from a list of folders
Create an `Autoloader` with the folders to look in. It registers itself with `spl_autoload_register()` straight away,
so there's nothing else to do. When a class is used that hasn't been loaded yet, it looks in every folder for a file
named after the class, followed by `.php`.

```php
<?php
use Programster\Autoloader\Autoloader;

$autoloader = new Autoloader([
    __DIR__ . '/controllers',
    __DIR__ . '/models',
]);
```

The folders aren't searched recursively, so a class in a subfolder (e.g. `models/users/User.php`) needs that subfolder
in the list too.

## Class names must be unique
Every folder is checked, even once the class's file has been found. If its file is in more than one of them, an
`Exception` is thrown, rather than loading whichever was found first, so rename one of the classes, or take one of the
folders out of the list.

## Files named some other way
To load classes from files named some other way, pass a function that's given the class's name and returns the name
of its file, relative to the folders. It must return a string, or loading the class throws an `Exception`.

```php
<?php
use Programster\Autoloader\Autoloader;

$convertToFilename = function (string $className): string {
    return "{$className}.class.php";
};

$autoloader = new Autoloader([__DIR__ . '/libs'], $convertToFilename);
```

`Autoloader::convertClassNameToFileName()` is the function that's used when none is given, which adds `.php`.
