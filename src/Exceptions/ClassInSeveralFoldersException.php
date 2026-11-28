<?php

namespace Programster\Autoloader\Exceptions;

/**
 * Thrown when a class's file is in more than one of the autoloader's folders, so it can't tell which was meant.
 */
final class ClassInSeveralFoldersException extends AutoloaderException
{
}
