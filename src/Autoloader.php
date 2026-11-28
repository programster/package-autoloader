<?php

/**
 * This class automatically includes classes based on the name of the class.
 * It alleviates the need of having a require_once() statement every time you want to
 * include a certain class.
 *
 * WARNING: Autoloading is not available if using PHP in CLI INTERACTIVE mode, however using on CLI
 * scripts is fine.
 */
namespace Programster\Autoloader;

use Closure;
use Exception;

class Autoloader
{
    /** @var string[] */
    private array $m_classDirs;
    private Closure $m_conversionFunction;


    /**
     * Create the autoloader, and register it with spl_autoload_register(), so it's used straight away.
     *
     * @param string[] $classDirs - all the folder paths to look in for classes.
     *
     * @param Closure|null $conversionFunction - (optional) provide an anonymous function to convert a given class
     * name to the filename that it can be loaded from. If not provided then the class name followed by ".php" is
     * assumed (see convertClassNameToFileName()).
     *
     * @return void
     */
    public function __construct(array $classDirs, Closure|null $conversionFunction = null)
    {
        $this->m_classDirs = $classDirs;

        # If a conversion function has not been specified, then use our own default.
        if ($conversionFunction === null)
        {
            $conversionFunction = function (string $className): string {
                return Autoloader::convertClassNameToFileName($className);
            };
        }

        $this->m_conversionFunction = $conversionFunction;

        // Specify extensions that may be loaded
        spl_autoload_extensions('.php, .class.php');
        spl_autoload_register([$this, 'loaderCallback']);
    }


    /**
     * Callback function that is passed to the spl_autoload_register. This function is run whenever
     * php is trying to find a class to load. This needs to be public for the spl_auto_loader
     * but is not meant to be called from the outside by the programmers.
     *
     * @param string $className - the name of the class that we are trying to automatically load.
     *
     * @return void
     *
     * @throws Exception - if the conversion function doesn't return a string.
     * @throws Exception - if we found two possible places where the class can be loaded.
     */
    public function loaderCallback(string $className) : void
    {
        $found = false;
        $filename = ($this->m_conversionFunction)($className);

        if (!is_string($filename))
        {
            $type = get_debug_type($filename);
            throw new Exception("The conversion function must return a string, but returned {$type} for {$className}.");
        }

        foreach ($this->m_classDirs as $potentialFolder)
        {
            $absoluteFilePath = $potentialFolder . "/" . $filename;

            if (file_exists($absoluteFilePath))
            {
                # Check that we haven't already managed to find a match, in which case throw an error
                if ($found)
                {
                    $errorMessage = 'Auto loader found two classes with the same name. ' .
                                    'Please manually specify, rather than rely on auto loader';
                    throw new Exception($errorMessage);
                }

                require_once($absoluteFilePath);
                $found = true;

                # do NOT break here as we want to check for and prevent potential 'class collisions'
            }
        }
    }


    /**
     * Given a class name, this function will convert it to the relevant filename.
     * @param string $className - the specified class that we are going to convert to a filename.
     * @return string - the name of the file that the class should be defined in.
     */
    public static function convertClassNameToFileName(string $className) : string
    {
        return "{$className}.php";
    }
}
