<?php

namespace Programster\Autoloader\Exceptions;

/**
 * Thrown when the autoloader's conversion function doesn't return a string for a class's file name.
 */
final class InvalidConversionResultException extends AutoloaderException
{
}
