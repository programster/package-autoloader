<?php

/*
 * Tests for Autoloader. These are run by testing/main.php, which provides $smoke.
 *
 * Each test writes the class files it needs into folders of its own, under a temporary folder, with a class name of its
 * own, so no test can load another's class. Each autoloader is unregistered again when its test ends, so it can't
 * affect the tests after it.
 */

use Programster\Autoloader\Autoloader;
use Programster\Autoloader\Testing\SmokeTest;

/** @var SmokeTest $smoke */

$temporaryRoot = sys_get_temp_dir() . '/autoloader-tests-' . bin2hex(random_bytes(8));
mkdir($temporaryRoot);

# Create a folder under the temporary folder, called $name, holding a file for each class, named the class's name
# followed by $extension. Returns the folder's path.
$createClassFolder = function (string $name, string $extension, string ...$classNames) use ($temporaryRoot): string {
    $folder = "{$temporaryRoot}/{$name}";
    mkdir($folder);

    foreach ($classNames as $className)
    {
        file_put_contents("{$folder}/{$className}{$extension}", "<?php\n\nclass {$className}\n{\n}\n");
    }

    return $folder;
};

$unregister = function (Autoloader $autoloader): void {
    spl_autoload_unregister([$autoloader, 'loaderCallback']);
};


$testLoadsFromAnyFolder = function () use ($createClassFolder, $unregister): void {
    $first = $createClassFolder('loads-first', '.php');
    $second = $createClassFolder('loads-second', '.php', 'AutoloaderTestLoads');
    $autoloader = new Autoloader([$first, $second]);

    try
    {
        assert(class_exists('AutoloaderTestLoads'), "The class in the second folder wasn't loaded.");
    }
    finally
    {
        $unregister($autoloader);
    }
};

$smoke->run("autoloader: loads a class from whichever of its folders it's in", $testLoadsFromAnyFolder);


$testMissingClass = function () use ($createClassFolder, $unregister): void {
    $folder = $createClassFolder('missing', '.php', 'AutoloaderTestOther');
    $autoloader = new Autoloader([$folder]);

    try
    {
        assert(!class_exists('AutoloaderTestMissing'), "A class that isn't in any folder was found.");
    }
    finally
    {
        $unregister($autoloader);
    }
};

$smoke->run("autoloader: a class in none of its folders isn't found", $testMissingClass);


$testCallbackLoads = function () use ($createClassFolder, $unregister): void {
    $folder = $createClassFolder('callback', '.php', 'AutoloaderTestCallback');
    $autoloader = new Autoloader([$folder]);

    try
    {
        $autoloader->loaderCallback('AutoloaderTestCallback');
        assert(class_exists('AutoloaderTestCallback', false), "loaderCallback() didn't load the class.");
    }
    finally
    {
        $unregister($autoloader);
    }
};

$smoke->run("autoloader: loaderCallback() loads the class, when it's called directly", $testCallbackLoads);


$testClashThrows = function () use ($createClassFolder, $unregister): void {
    $first = $createClassFolder('clash-first', '.php', 'AutoloaderTestClash');
    $second = $createClassFolder('clash-second', '.php', 'AutoloaderTestClash');
    $autoloader = new Autoloader([$first, $second]);

    $loadClash = function (): void {
        class_exists('AutoloaderTestClash');
    };

    try
    {
        SmokeTest::expectException(Exception::class, $loadClash, "found two classes with the same name");
    }
    finally
    {
        $unregister($autoloader);
    }
};

$smoke->run("autoloader: a class in two of its folders throws", $testClashThrows);


$testConversionFunction = function () use ($createClassFolder, $unregister): void {
    $folder = $createClassFolder('conversion', '.inc', 'AutoloaderTestConverted');

    $convert = function (string $className): string {
        return "{$className}.inc";
    };

    $autoloader = new Autoloader([$folder], $convert);

    try
    {
        assert(class_exists('AutoloaderTestConverted'), "The conversion function's file wasn't loaded.");
    }
    finally
    {
        $unregister($autoloader);
    }
};

$smoke->run("autoloader: uses the conversion function it's given, to find a class's file", $testConversionFunction);


$testBadConversionThrows = function () use ($createClassFolder, $unregister): void {
    $folder = $createClassFolder('bad-conversion', '.php');

    $convert = function (string $className): ?string {
        return null;
    };

    $autoloader = new Autoloader([$folder], $convert);

    $load = function () use ($autoloader): void {
        $autoloader->loaderCallback('AutoloaderTestBadConversion');
    };

    try
    {
        SmokeTest::expectException(Exception::class, $load, "must return a string, but returned null");
    }
    finally
    {
        $unregister($autoloader);
    }
};

$smoke->run("autoloader: a conversion function that doesn't return a string throws", $testBadConversionThrows);


$testDefaultFilename = function (): void {
    SmokeTest::assertSame('MyClass.php', Autoloader::convertClassNameToFileName('MyClass'), "the filename");
};

$smoke->run("autoloader: convertClassNameToFileName() adds .php", $testDefaultFilename);


# Remove the temporary folders.
$removeTree = function (string $path) use (&$removeTree): void {
    if (is_dir($path))
    {
        foreach (scandir($path) ?: [] as $entry)
        {
            if ($entry !== '.' && $entry !== '..')
            {
                $removeTree("{$path}/{$entry}");
            }
        }

        rmdir($path);
    }
    else
    {
        unlink($path);
    }
};

$removeTree($temporaryRoot);
