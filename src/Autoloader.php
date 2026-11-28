<?php

/**
 * This class automatically includes classes based on the name of the class.
 * It alleviates the need of having a require_once() statement every time you want to
 * include a certain class.
 */
namespace Programster\Autoloader;

use Closure;
use Programster\Autoloader\Exceptions\ClassInSeveralFoldersException;
use Programster\Autoloader\Exceptions\ClassNotDeclaredException;
use Programster\Autoloader\Exceptions\InvalidConversionResultException;
use Programster\Autoloader\Exceptions\InvalidFolderException;

final readonly class Autoloader
{
    /** @var string[] - the absolute paths of the folders to look in, with any symlinks resolved. */
    private array $m_folders;
    private Closure $m_conversionFunction;
    # The callback registered with spl_autoload_register(), kept so that unregister() can remove the same one.
    private Closure $m_loader;


    /**
     * Create the autoloader, and register it with spl_autoload_register(), so it's used straight away.
     *
     * @param string[] $folders - the paths of the folders to look in for classes. Each must exist, and be listed only
     * once. A relative path is resolved against the current working directory now, rather than when a class is
     * loaded, so changing directory later doesn't change where it looks.
     *
     * @param Closure|null $conversionFunction - (optional) an anonymous function that's given a class's name, and
     * returns the name of the file to load it from, relative to the folders. If not provided, the class name followed
     * by ".php" is used (see convertClassNameToFileName()).
     *
     * @throws InvalidFolderException - if no folders are given, or one isn't a string, doesn't exist, isn't a folder,
     * or is the same folder as another in the list.
     */
    public function __construct(array $folders, Closure|null $conversionFunction = null)
    {
        $this->m_folders = self::resolveFolders($folders);

        if ($conversionFunction === null)
        {
            $this->m_conversionFunction = Autoloader::convertClassNameToFileName(...);
        }
        else
        {
            $this->m_conversionFunction = $conversionFunction;
        }

        $this->m_loader = $this->loadClass(...);
        spl_autoload_register($this->m_loader);
    }


    /**
     * Stop this autoloader from being used to load classes. Classes it has already loaded stay loaded.
     * @return void
     */
    public function unregister(): void
    {
        spl_autoload_unregister($this->m_loader);
    }


    /**
     * Given a class name, this function will convert it to the relevant filename.
     * @param string $className - the specified class that we are going to convert to a filename.
     * @return string - the name of the file that the class should be defined in.
     */
    public static function convertClassNameToFileName(string $className): string
    {
        return "{$className}.php";
    }


    /**
     * Resolve the folders to absolute paths, checking that each is a folder that exists, and is only listed once.
     *
     * @param array<mixed> $folders - the folders the autoloader was given.
     *
     * @return string[] - the folders' absolute paths, with any symlinks resolved.
     *
     * @throws InvalidFolderException - if there are no folders, or one isn't a string, doesn't exist, isn't a
     * folder, or is the same folder as another in the list.
     */
    private static function resolveFolders(array $folders): array
    {
        if (count($folders) === 0)
        {
            throw new InvalidFolderException("The autoloader was given no folders to look in for classes.");
        }

        # The path each folder was given as, by its resolved path, to say which two clash.
        $givenPathsByResolvedPath = [];

        foreach ($folders as $folder)
        {
            if (!is_string($folder))
            {
                $type = get_debug_type($folder);
                throw new InvalidFolderException("Each folder must be a string path, but one is {$type}.");
            }

            $resolvedPath = realpath($folder);

            if ($resolvedPath === false)
            {
                throw new InvalidFolderException("The folder {$folder} doesn't exist.");
            }

            if (!is_dir($resolvedPath))
            {
                throw new InvalidFolderException("{$folder} isn't a folder.");
            }

            if (isset($givenPathsByResolvedPath[$resolvedPath]))
            {
                $firstPath = $givenPathsByResolvedPath[$resolvedPath];

                throw new InvalidFolderException(
                    "{$folder} is the same folder as {$firstPath}, which is already in the list, so every class in it "
                    . "would be found twice. Remove one of them."
                );
            }

            $givenPathsByResolvedPath[$resolvedPath] = $folder;
        }

        return array_map('strval', array_keys($givenPathsByResolvedPath));
    }


    /**
     * Load a class, if its file is in one of the folders. This is the callback registered with
     * spl_autoload_register(), which PHP calls whenever a class is used that hasn't been loaded yet.
     *
     * @param string $className - the name of the class to load.
     *
     * @return void
     *
     * @throws InvalidConversionResultException - if the conversion function doesn't return a string.
     * @throws ClassInSeveralFoldersException - if the class's file is in more than one of the folders.
     * @throws ClassNotDeclaredException - if the class's file is loaded, but doesn't declare it.
     */
    private function loadClass(string $className): void
    {
        $filename = ($this->m_conversionFunction)($className);

        if (!is_string($filename))
        {
            $type = get_debug_type($filename);

            throw new InvalidConversionResultException(
                "The conversion function must return a string, but returned {$type} for {$className}."
            );
        }

        # Every folder is checked, even once the file has been found, so a class in two of them is refused, rather
        # than loading whichever happens to be listed first.
        $matchingPaths = [];

        foreach ($this->m_folders as $folder)
        {
            $path = "{$folder}/{$filename}";

            if (is_file($path))
            {
                $matchingPaths[] = $path;
            }
        }

        if (count($matchingPaths) > 1)
        {
            $paths = implode(' and ', $matchingPaths);

            throw new ClassInSeveralFoldersException(
                "The file for the class {$className} is in more than one folder ({$paths}), so it can't tell which "
                . "to load. Rename one of the classes, or remove one of the folders from the list."
            );
        }

        if (count($matchingPaths) === 1)
        {
            require_once($matchingPaths[0]);

            # Without this, a file that declares the wrong class (e.g. a typo in its name, or a class renamed without
            # its file) would only give PHP's "class not found", which doesn't say the file was found and loaded.
            $isDeclared = (
                   class_exists($className, false)
                || interface_exists($className, false)
                || trait_exists($className, false)
                || enum_exists($className, false)
            );

            if (!$isDeclared)
            {
                throw new ClassNotDeclaredException(
                    "{$matchingPaths[0]} was loaded for the class {$className}, but doesn't declare it. Check the "
                    . "name of the class in the file matches the file's name."
                );
            }
        }
    }
}
