# Usage

## Contents
- [Loading classes from a list of folders](#loading-classes-from-a-list-of-folders)
- [The folders are checked when it's created](#the-folders-are-checked-when-its-created)
- [Class names must be unique](#class-names-must-be-unique)
- [A file must declare the class it's named for](#a-file-must-declare-the-class-its-named-for)
- [Files named some other way](#files-named-some-other-way)
- [Unregistering it](#unregistering-it)
- [Exceptions](#exceptions)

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

## The folders are checked when it's created
Each folder must exist, be a folder, and be listed only once, or an `InvalidFolderException` is thrown, naming the
folder. That's checked when the autoloader is created, so a mistyped path is found straight away, rather than its
classes silently never being found. A folder counts as listed twice however it's written, e.g. `libs` and `libs/`, or
a symlink to it.

```php
<?php
// Throws InvalidFolderException
$autoloader = new Autoloader(['/no/such/folder']);
```

A relative path is resolved against the current working directory when the autoloader is created, so changing
directory later (e.g. with `chdir()`) doesn't change where it looks. Using `__DIR__`, as above, avoids depending on
the working directory at all.

## Class names must be unique
Every folder is checked, even once the class's file has been found. If its file is in more than one of them, a
`ClassInSeveralFoldersException` is thrown, naming both files, rather than loading whichever was found first, and
neither is loaded. Rename one of the classes, or take one of the folders out of the list.

## A file must declare the class it's named for
If a class's file is found and loaded, but doesn't declare the class, a `ClassNotDeclaredException` is thrown, naming
the file. For example, `models/Invoice.php` declaring `class Invoce` (a typo), or a class that was renamed without
renaming its file. Without this, PHP would only say the class wasn't found, even though its file is there. Interfaces,
traits and enums are loaded the same way as classes.

## Files named some other way
To load classes from files named some other way, pass a function that's given the class's name and returns the name
of its file, relative to the folders. It must return a string, or loading the class throws an
`InvalidConversionResultException`.

```php
<?php
use Programster\Autoloader\Autoloader;

$convertToFilename = function (string $className): string {
    return "{$className}.class.php";
};

$autoloader = new Autoloader([__DIR__ . '/libs'], $convertToFilename);
```

`Autoloader::convertClassNameToFileName()` is the function that's used when none is given, which adds `.php`.

## Unregistering it
To stop the autoloader loading classes, e.g. in a test, call `unregister()`. Classes it has already loaded stay loaded.

```php
<?php
$autoloader = new Autoloader([__DIR__ . '/fixtures']);
$autoloader->unregister();
```

## Exceptions
Every exception it throws extends `Programster\Autoloader\Exceptions\AutoloaderException`, so they can all be caught
together.

| Exception | Thrown when |
|---|---|
| `InvalidFolderException` | it's created with no folders, or a folder that isn't a string, doesn't exist, isn't a folder, or is already in the list. |
| `ClassInSeveralFoldersException` | a class's file is in more than one of its folders. |
| `ClassNotDeclaredException` | a class's file is loaded, but doesn't declare the class. |
| `InvalidConversionResultException` | the conversion function doesn't return a string. |
