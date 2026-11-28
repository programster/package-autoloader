# Upgrading

## 2.0.0 (unreleased)
- **Requires PHP 8.2 or later**, as PHP 8.1 has reached the end of its life. PHP 8.2 to 8.6 are supported, and tested.

- **`loaderCallback()` now returns `void`**, rather than `true` if it loaded the class, as `spl_autoload_register()`
  ignores what it returns. If you call it yourself and use the result, check `class_exists($className, false)` after
  calling it instead.

- **A conversion function that doesn't return a string now throws an `Exception`** when a class is loaded, saying
  what it returned, rather than PHP failing to `require` the folder's path.

- The class has moved to `src/Autoloader.php`. Its namespace (`Programster\Autoloader`) is unchanged, so nothing needs
  changing if it's installed with Composer.

## 1.0.3
- The package is now `programster/autoloader`, in the `Programster\Autoloader` namespace.

- Requires PHP 8.1 or later, and fixes the conversion function on PHP 8.4.
