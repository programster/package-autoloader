<?php

namespace Programster\Autoloader\Exceptions;

/**
 * Thrown when an autoloader is created with a folder it can't use: one that doesn't exist, isn't a folder, isn't a
 * string, or is already in the list. Also thrown when it's given no folders at all.
 */
final class InvalidFolderException extends AutoloaderException
{
}
