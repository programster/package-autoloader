# Upgrading

## 2.0.0 (unreleased)
- **Requires PHP 8.2 or later**, as PHP 8.1 has reached the end of its life. PHP 8.2 to 8.6 are supported, and tested.

- **The folders are checked when the autoloader is created.** It throws an `InvalidFolderException` if it's given no
  folders, or one that isn't a string, doesn't exist, isn't a folder, or is the same folder as another in the list
  (e.g. `libs` and `libs/`). Before, a missing folder was silently ignored, and a folder listed twice made every class
  in it throw a clash. Remove any folders that don't exist, and any duplicates.

- **Relative folders are resolved when the autoloader is created**, rather than each time a class is loaded, so
  changing directory later no longer changes where it looks.

- **`loaderCallback()` is no longer public**, as it was only meant to be called by `spl_autoload_register()`. To stop
  the autoloader loading classes, call the new `unregister()` method, rather than
  `spl_autoload_unregister([$autoloader, 'loaderCallback'])`.

- **It throws its own exceptions**, which all extend `AutoloaderException`, rather than a plain `Exception`:
  `ClassInSeveralFoldersException` when a class's file is in more than one folder (and now neither file is loaded,
  rather than the first one), and `InvalidConversionResultException` when the conversion function doesn't return a
  string (before, PHP failed to `require` the folder's path). Code that catches `Exception` still catches them.

- **A file that doesn't declare the class it's named for now throws a `ClassNotDeclaredException`**, naming the file,
  rather than PHP saying the class wasn't found.

- **It no longer calls `spl_autoload_extensions()`**, which changed a setting for the whole of PHP, and had no effect on
  this autoloader. If anything relied on PHP's own `spl_autoload()` loading `.class.php` files, call
  `spl_autoload_extensions('.php,.class.php')` yourself.

- **`Autoloader` is now a `final readonly` class**, so it can't be extended. If you extended it, wrap it instead.

- **A folder named like a class's file is no longer loaded as if it were the file.**

- The class has moved to `src/Autoloader.php`. Its namespace (`Programster\Autoloader`) is unchanged, so nothing needs
  changing if it's installed with Composer.

## 1.0.3
- The package is now `programster/autoloader`, in the `Programster\Autoloader` namespace.

- Requires PHP 8.1 or later, and fixes the conversion function on PHP 8.4.
