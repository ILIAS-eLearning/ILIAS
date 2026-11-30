<?php

/**
 * This file is part of ILIAS, a powerful learning management system
 * published by ILIAS open source e-Learning e.V.
 *
 * ILIAS is licensed with the GPL-3.0,
 * see https://www.gnu.org/licenses/gpl-3.0.en.html
 * You should have received a copy of said license along with the
 * source code, too.
 *
 * If this is not the case or you just want to try ILIAS, you'll find
 * us at:
 * https://www.ilias.de
 * https://github.com/ILIAS-eLearning
 *
 *********************************************************************/

declare(strict_types=1);

use ILIAS\Language\ComponentTranslation\CustomizingLanguageFileDirectory;
use ILIAS\Language\ComponentTranslation\LanguageFileDirectory;
use ILIAS\Language\ComponentTranslation\LanguageFileDirectoryManager;
use ILIAS\Language\ComponentTranslation\MigratedLanguageFilePaths;
use ILIAS\Language\ComponentTranslation\ShippedTranslationsBuild;
use ILIAS\Language\Setup\ShippedLanguageFilesBuiltObjective;
use ILIAS\Language\Setup\ShippedLanguageFilesCompiledObjective;
use ILIAS\Setup\AdminInteraction;
use ILIAS\Setup\Environment;
use ILIAS\Setup\UnachievableException;
use PHPUnit\Framework\TestCase;

/**
 * ShippedLanguageFilesBuiltObjective (precondition of `setup install`/`update`) only checks the build made by
 * ShippedLanguageFilesCompiledObjective (`setup build`): it never writes into the artifact directory, aborts
 * without an intact build and warns about an outdated one.
 */
class ShippedLanguageFilesBuiltObjectiveTest extends TestCase
{
    use RestoresProcessState;

    private string $root;

    protected function setUp(): void
    {
        // never the build of the installation, see MigratedPoFixture::resetRuntime()
        MigratedPoFixture::resetRuntime();
        $this->root = sys_get_temp_dir() . '/ilias_shipped_check_' . bin2hex(random_bytes(6));
        mkdir($this->root, 0775, true);
    }

    protected function tearDown(): void
    {
        MigratedPoFixture::removeDirectory($this->root);
    }

    /**
     * @param array<string, string> $entries identifier => value
     */
    private function writeShippedPo(string $module, string $lang_key, array $entries): void
    {
        MigratedPoFixture::writePo(
            $this->root . '/' . $module . '/' . $module . '_' . $lang_key . '.po',
            MigratedPoFixture::catalog($module, $entries)
        );
    }

    private function directoryManager(LanguageFileDirectory ...$directories): LanguageFileDirectoryManager
    {
        return new LanguageFileDirectoryManager(new CustomizingLanguageFileDirectory(), ...$directories);
    }

    /**
     * @param list<string> $messages filled with every message inform() receives
     */
    private function environment(array &$messages): Environment
    {
        $messages = [];
        $io = $this->createStub(AdminInteraction::class);
        $io->method('inform')->willReturnCallback(function (string $message) use (&$messages): void {
            $messages[] = $message;
        });
        $environment = $this->createStub(Environment::class);
        $environment->method('getResource')->willReturn($io);

        return $environment;
    }

    private function build(LanguageFileDirectoryManager $manager): void
    {
        $messages = [];
        (new ShippedLanguageFilesCompiledObjective($manager, $this->root))->achieve($this->environment($messages));
    }

    /**
     * @param list<string> $messages
     */
    private function check(LanguageFileDirectoryManager $manager, array &$messages): void
    {
        (new ShippedLanguageFilesBuiltObjective($manager, $this->root))->achieve($this->environment($messages));
    }

    /**
     * @return array<string, array{0: int|false, 1: int|false}> every path below the artifact directory => mtime, size
     */
    private function artifactState(): array
    {
        $directory = MigratedLanguageFilePaths::shippedArtifactDirectory($this->root);
        if (!is_dir($directory)) {
            return [];
        }
        $state = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($iterator as $path => $info) {
            $state[$path] = [@filemtime($path), $info->isFile() ? @filesize($path) : 0];
        }
        ksort($state);

        return $state;
    }

    public function testAbortsWithoutABuildAndWritesNothing(): void
    {
        $this->writeShippedPo('itest', 'de', ['greeting' => 'Hallo']);
        $manager = $this->directoryManager(MigratedPoFixture::directory('itest', 'itest/'));

        try {
            $messages = [];
            $this->check($manager, $messages);
            $this->fail('expected an UnachievableException');
        } catch (UnachievableException $e) {
            $this->assertStringContainsString('php cli/setup.php build', $e->getMessage());
        }
        $this->assertDirectoryDoesNotExist(MigratedLanguageFilePaths::shippedArtifactDirectory($this->root));
    }

    public function testACurrentBuildPassesWithoutWritingAnything(): void
    {
        $this->writeShippedPo('itest', 'de', ['greeting' => 'Hallo']);
        $manager = $this->directoryManager(MigratedPoFixture::directory('itest', 'itest/'));
        $this->build($manager);
        $lock = MigratedLanguageFilePaths::shippedArtifactDirectory($this->root) . '/build.lock';
        @unlink($lock);
        $before = $this->artifactState();

        $messages = [];
        $this->check($manager, $messages);

        $this->assertSame([], $messages);
        $this->assertFileDoesNotExist($lock, 'no lock is taken');
        $this->assertSame($before, $this->artifactState());
    }

    public function testAnOutdatedBuildIsOnlyWarnedAbout(): void
    {
        $this->writeShippedPo('itest', 'de', ['greeting' => 'Hallo']);
        $manager = $this->directoryManager(MigratedPoFixture::directory('itest', 'itest/'));
        $this->build($manager);
        $artifact_directory = MigratedLanguageFilePaths::shippedArtifactDirectory($this->root);
        $served = ShippedTranslationsBuild::readPointer($artifact_directory)['build'] ?? null;
        $this->writeShippedPo('itest', 'de', ['greeting' => 'Hallo geändert']);
        $before = $this->artifactState();

        $messages = [];
        $this->check($manager, $messages);

        $this->assertCount(1, $messages);
        $this->assertStringContainsString('WARNING: ', $messages[0]);
        $this->assertStringContainsString('outdated', $messages[0]);
        $this->assertSame($served, ShippedTranslationsBuild::readPointer($artifact_directory)['build'] ?? null);
        $this->assertSame($before, $this->artifactState());
    }

    public function testADamagedBuildAborts(): void
    {
        $this->writeShippedPo('itest', 'de', ['greeting' => 'Hallo']);
        $manager = $this->directoryManager(MigratedPoFixture::directory('itest', 'itest/'));
        $this->build($manager);
        $artifact_directory = MigratedLanguageFilePaths::shippedArtifactDirectory($this->root);
        $build = ShippedTranslationsBuild::readPointer($artifact_directory)['build'];
        $mo = MigratedLanguageFilePaths::buildMoFile(MigratedLanguageFilePaths::buildDirectory($artifact_directory, $build), 'itest', 'de');
        file_put_contents($mo, 'damaged');

        $this->expectException(UnachievableException::class);
        $this->expectExceptionMessage('damaged');
        $messages = [];
        $this->check($manager, $messages);
    }

    public function testRequiresTheGettextExtension(): void
    {
        // read by the message of the condition only
        if (!defined('ILIAS_VERSION_NUMERIC')) {
            define('ILIAS_VERSION_NUMERIC', '12.0');
        }
        $preconditions = (new ShippedLanguageFilesBuiltObjective($this->directoryManager(), $this->root))
            ->getPreconditions($this->createStub(Environment::class));

        $this->assertCount(1, $preconditions);
        $this->assertInstanceOf(\ILIAS\Setup\Condition\PHPExtensionLoadedCondition::class, $preconditions[0]);
        $this->assertSame(
            (new \ILIAS\Setup\Condition\PHPExtensionLoadedCondition('gettext'))->getHash(),
            $preconditions[0]->getHash()
        );
    }

    public function testPassesWithoutAMigratedModule(): void
    {
        $messages = [];
        $this->check($this->directoryManager(), $messages);

        $this->assertSame([], $messages);
        $this->assertDirectoryDoesNotExist(MigratedLanguageFilePaths::shippedArtifactDirectory($this->root));
    }
}
