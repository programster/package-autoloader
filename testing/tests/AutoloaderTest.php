<?php

/*
 * Tests for Autoloader. These are run by testing/main.php, which provides $smoke.
 *
 * Each test writes the class files it needs into folders of its own, under a temporary folder, with a class name of its
 * own, so no test can load another's class. Each autoloader is unregistered again when its test ends, so it can't
 * affect the tests after it.
 */

use Programster\Autoloader\Autoloader;
use Programster\Autoloader\Exceptions\AutoloaderException;
use Programster\Autoloader\Exceptions\ClassInSeveralFoldersException;
use Programster\Autoloader\Exceptions\ClassNotDeclaredException;
use Programster\Autoloader\Exceptions\InvalidConversionResultException;
use Programster\Autoloader\Exceptions\InvalidFolderException;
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


$testLoadsFromAnyFolder = function () use ($createClassFolder): void {
    $first = $createClassFolder('loads-first', '.php');
    $second = $createClassFolder('loads-second', '.php', 'AutoloaderTestLoads');
    $autoloader = new Autoloader([$first, $second]);

    try
    {
        assert(class_exists('AutoloaderTestLoads'), "The class in the second folder wasn't loaded.");
    }
    finally
    {
        $autoloader->unregister();
    }
};

$smoke->run("autoloader: loads a class from whichever of its folders it's in", $testLoadsFromAnyFolder);


$testMissingClass = function () use ($createClassFolder): void {
    $folder = $createClassFolder('missing', '.php', 'AutoloaderTestOther');
    $autoloader = new Autoloader([$folder]);

    try
    {
        assert(!class_exists('AutoloaderTestMissing'), "A class that isn't in any folder was found.");
    }
    finally
    {
        $autoloader->unregister();
    }
};

$smoke->run("autoloader: a class in none of its folders isn't found", $testMissingClass);


$testClashThrows = function () use ($createClassFolder): void {
    $first = $createClassFolder('clash-first', '.php', 'AutoloaderTestClash');
    $second = $createClassFolder('clash-second', '.php', 'AutoloaderTestClash');
    $autoloader = new Autoloader([$first, $second]);

    $loadClash = function (): void {
        class_exists('AutoloaderTestClash');
    };

    try
    {
        SmokeTest::expectException(ClassInSeveralFoldersException::class, $loadClash, "clash-second");
        assert(!class_exists('AutoloaderTestClash', false), "One of the clashing files was loaded anyway.");
    }
    finally
    {
        $autoloader->unregister();
    }
};

$smoke->run("autoloader: a class in two of its folders throws, without loading either", $testClashThrows);


$testConversionFunction = function () use ($createClassFolder): void {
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
        $autoloader->unregister();
    }
};

$smoke->run("autoloader: uses the conversion function it's given, to find a class's file", $testConversionFunction);


$testBadConversionThrows = function () use ($createClassFolder): void {
    $folder = $createClassFolder('bad-conversion', '.php');

    $convert = function (string $className): ?string {
        return null;
    };

    $autoloader = new Autoloader([$folder], $convert);

    $load = function (): void {
        class_exists('AutoloaderTestBadConversion');
    };

    try
    {
        SmokeTest::expectException(InvalidConversionResultException::class, $load, "returned null");
    }
    finally
    {
        $autoloader->unregister();
    }
};

$smoke->run("autoloader: a conversion function that doesn't return a string throws", $testBadConversionThrows);


$testWrongClassInFile = function () use ($createClassFolder): void {
    # The file is named for one class, but declares another (a typo).
    $folder = $createClassFolder('wrong-class', '.php');
    file_put_contents("{$folder}/AutoloaderTestInvoice.php", "<?php\n\nclass AutoloaderTestInvoce\n{\n}\n");
    $autoloader = new Autoloader([$folder]);

    $load = function (): void {
        class_exists('AutoloaderTestInvoice');
    };

    try
    {
        $expectedMessage = "AutoloaderTestInvoice.php was loaded for the class AutoloaderTestInvoice, but doesn't";
        SmokeTest::expectException(ClassNotDeclaredException::class, $load, $expectedMessage);
    }
    finally
    {
        $autoloader->unregister();
    }
};

$smoke->run("autoloader: a file that doesn't declare the class it's named for throws", $testWrongClassInFile);


$testOtherKindsLoad = function () use ($createClassFolder): void {
    # Interfaces, traits and enums are loaded by the autoloader too, so they mustn't be taken for a missing class.
    $folder = $createClassFolder('other-kinds', '.php');
    file_put_contents("{$folder}/AutoloaderTestInterface.php", "<?php\n\ninterface AutoloaderTestInterface\n{\n}\n");
    file_put_contents("{$folder}/AutoloaderTestTrait.php", "<?php\n\ntrait AutoloaderTestTrait\n{\n}\n");
    file_put_contents("{$folder}/AutoloaderTestEnum.php", "<?php\n\nenum AutoloaderTestEnum\n{\n}\n");
    $autoloader = new Autoloader([$folder]);

    try
    {
        assert(interface_exists('AutoloaderTestInterface'), "The interface wasn't loaded.");
        assert(trait_exists('AutoloaderTestTrait'), "The trait wasn't loaded.");
        assert(enum_exists('AutoloaderTestEnum'), "The enum wasn't loaded.");
    }
    finally
    {
        $autoloader->unregister();
    }
};

$smoke->run("autoloader: loads interfaces, traits and enums as well as classes", $testOtherKindsLoad);


$testFolderIsntFile = function () use ($createClassFolder): void {
    # A folder named like a class's file isn't loaded as if it were the file.
    $folder = $createClassFolder('folder-named-like-file', '.php');
    mkdir("{$folder}/AutoloaderTestFolder.php");
    $autoloader = new Autoloader([$folder]);

    try
    {
        assert(!class_exists('AutoloaderTestFolder'), "A folder was taken for the class's file.");
    }
    finally
    {
        $autoloader->unregister();
    }
};

$smoke->run("autoloader: a folder named like a class's file is ignored", $testFolderIsntFile);


$testRelativeFolder = function () use ($createClassFolder, $temporaryRoot): void {
    $createClassFolder('relative', '.php', 'AutoloaderTestRelative');
    $originalDirectory = getcwd();
    assert($originalDirectory !== false);
    chdir($temporaryRoot);
    $autoloader = new Autoloader(['relative']);
    chdir($originalDirectory);

    try
    {
        assert(class_exists('AutoloaderTestRelative'), "The relative folder wasn't used after changing directory.");
    }
    finally
    {
        $autoloader->unregister();
    }
};

$smoke->run("autoloader: a relative folder is resolved when it's created, not when a class loads", $testRelativeFolder);


$testUnregister = function () use ($createClassFolder): void {
    $folder = $createClassFolder('unregister', '.php', 'AutoloaderTestUnregistered');
    $autoloader = new Autoloader([$folder]);
    $autoloader->unregister();
    assert(!class_exists('AutoloaderTestUnregistered'), "An unregistered autoloader still loaded a class.");
};

$smoke->run("autoloader: unregister() stops it loading classes", $testUnregister);


$testPublicMethods = function (): void {
    $getName = function (ReflectionMethod $method): string {
        return $method->getName();
    };

    $publicMethods = (new ReflectionClass(Autoloader::class))->getMethods(ReflectionMethod::IS_PUBLIC);
    $names = array_map($getName, $publicMethods);
    sort($names);
    SmokeTest::assertSame(['__construct', 'convertClassNameToFileName', 'unregister'], $names, "the public methods");
};

$smoke->run("autoloader: its loading callback isn't public", $testPublicMethods);


$testExtensionsUnchanged = function () use ($createClassFolder): void {
    $before = spl_autoload_extensions();
    $autoloader = new Autoloader([$createClassFolder('extensions', '.php')]);
    $autoloader->unregister();
    SmokeTest::assertSame($before, spl_autoload_extensions(), "spl_autoload_extensions()");
};

$smoke->run("autoloader: doesn't change spl_autoload_extensions()", $testExtensionsUnchanged);


$testNoFolders = function (): void {
    $create = function (): void {
        new Autoloader([]);
    };

    SmokeTest::expectException(InvalidFolderException::class, $create, "no folders");
};

$smoke->run("autoloader: no folders throws", $testNoFolders);


$testNonStringFolder = function (): void {
    $create = function (): void {
        new Autoloader([42]);
    };

    SmokeTest::expectException(InvalidFolderException::class, $create, "but one is int");
};

$smoke->run("autoloader: a folder that isn't a string throws", $testNonStringFolder);


$testMissingFolder = function () use ($temporaryRoot): void {
    $create = function () use ($temporaryRoot): void {
        new Autoloader(["{$temporaryRoot}/does-not-exist"]);
    };

    SmokeTest::expectException(InvalidFolderException::class, $create, "does-not-exist doesn't exist");
};

$smoke->run("autoloader: a folder that doesn't exist throws", $testMissingFolder);


$testFileAsFolder = function () use ($temporaryRoot): void {
    $file = "{$temporaryRoot}/not-a-folder.txt";
    file_put_contents($file, "");

    $create = function () use ($file): void {
        new Autoloader([$file]);
    };

    SmokeTest::expectException(InvalidFolderException::class, $create, "isn't a folder");
};

$smoke->run("autoloader: a file in place of a folder throws", $testFileAsFolder);


$testDuplicateFolder = function () use ($createClassFolder): void {
    $folder = $createClassFolder('duplicate', '.php');

    # The same folder, written three ways.
    foreach (["{$folder}", "{$folder}/", "{$folder}/../duplicate"] as $samePath)
    {
        $create = function () use ($folder, $samePath): void {
            new Autoloader([$folder, $samePath]);
        };

        SmokeTest::expectException(InvalidFolderException::class, $create, "is the same folder as");
    }
};

$smoke->run("autoloader: the same folder listed twice throws, however it's written", $testDuplicateFolder);


$testSymlinkedFolder = function () use ($createClassFolder, $temporaryRoot): void {
    $folder = $createClassFolder('symlink-target', '.php');
    $link = "{$temporaryRoot}/symlink";
    symlink($folder, $link);

    $create = function () use ($folder, $link): void {
        new Autoloader([$folder, $link]);
    };

    SmokeTest::expectException(InvalidFolderException::class, $create, "is the same folder as");
};

$smoke->run("autoloader: a folder and a symlink to it throws", $testSymlinkedFolder);


$testBaseException = function (): void {
    $create = function (): void {
        new Autoloader([]);
    };

    SmokeTest::expectException(AutoloaderException::class, $create);
};

$smoke->run("autoloader: its exceptions can all be caught as AutoloaderException", $testBaseException);


$testDefaultFilename = function (): void {
    SmokeTest::assertSame('MyClass.php', Autoloader::convertClassNameToFileName('MyClass'), "the filename");
};

$smoke->run("autoloader: convertClassNameToFileName() adds .php", $testDefaultFilename);


# Remove the temporary folders.
$removeTree = function (string $path) use (&$removeTree): void {
    if (is_dir($path) && !is_link($path))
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
