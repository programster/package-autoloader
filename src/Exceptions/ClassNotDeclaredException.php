<?php

namespace Programster\Autoloader\Exceptions;

/**
 * Thrown when the autoloader loads a class's file, but the file doesn't declare that class, e.g. because of a typo in
 * the class's name, or a class that was renamed without renaming its file.
 */
final class ClassNotDeclaredException extends AutoloaderException
{
}
