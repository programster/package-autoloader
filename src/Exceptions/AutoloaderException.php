<?php

namespace Programster\Autoloader\Exceptions;

use Exception;

/**
 * The base class of every exception the autoloader throws, so they can all be caught together.
 */
abstract class AutoloaderException extends Exception
{
}
