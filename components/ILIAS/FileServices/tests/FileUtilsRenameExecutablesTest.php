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

use ILIAS\DI\Container;
use PHPUnit\Framework\TestCase;

/**
 * @see https://mantis.ilias.de/view.php?id=48945
 */
final class FileUtilsRenameExecutablesTest extends TestCase
{
    private ?Container $dic_backup = null;
    private string $directory;

    protected function setUp(): void
    {
        global $DIC;
        $this->dic_backup = is_object($DIC) ? clone $DIC : null;
        $DIC = new Container();

        if (!defined('SUFFIX_REPL_DEFAULT')) {
            define('SUFFIX_REPL_DEFAULT', 'php,php3,php4,inc,lang,phtml,htaccess');
        }
        if (!defined('SUFFIX_REPL_ADDITIONAL')) {
            define('SUFFIX_REPL_ADDITIONAL', 'exe');
        }

        $this->directory = sys_get_temp_dir() . '/' . uniqid('rename_executables_', true);
        mkdir($this->directory . '/sub', 0777, true);
        foreach (['index.html', 'negative.exe', 'sub/prohibited.TXT', 'script.php'] as $file) {
            touch($this->directory . '/' . $file);
        }
    }

    protected function tearDown(): void
    {
        global $DIC;
        $DIC = $this->dic_backup;

        array_map('unlink', array_merge(glob($this->directory . '/sub/*'), glob($this->directory . '/*.*')));
        rmdir($this->directory . '/sub');
        rmdir($this->directory);
    }

    public function testBypassLiftsTheNegativeListButNotTheProhibitedSuffixes(): void
    {
        $this->renameExecutables(true);

        $this->assertFileExists($this->directory . '/index.html');
        $this->assertFileExists($this->directory . '/negative.exe');
        $this->assertFileExists($this->directory . '/sub/prohibited.sec');
        $this->assertFileExists($this->directory . '/script.sec');
    }

    public function testBothListsApplyWithoutBypass(): void
    {
        $this->renameExecutables(false);

        $this->assertFileExists($this->directory . '/index.html');
        $this->assertFileExists($this->directory . '/negative.sec');
        $this->assertFileExists($this->directory . '/sub/prohibited.sec');
        $this->assertFileExists($this->directory . '/script.sec');
    }

    public function testBypassIsNotRememberedBeforeAccessControlIsAvailable(): void
    {
        global $DIC;
        $settings = (new ReflectionClass(ilFileServicesSettings::class))->newInstanceWithoutConstructor();
        (new ReflectionProperty($settings, 'file_admin_ref_id'))->setValue($settings, 1);

        $this->assertFalse($settings->isByPassAllowedForCurrentUser());

        $rbac_system = $this->createMock(ilRbacSystem::class);
        $rbac_system->expects($this->once())->method('checkAccess')->willReturn(true);
        $DIC['rbacsystem'] = $rbac_system;

        $this->assertTrue($settings->isByPassAllowedForCurrentUser());
        $this->assertTrue($settings->isByPassAllowedForCurrentUser());
    }

    private function renameExecutables(bool $bypass): void
    {
        global $DIC;
        $settings = $this->createMock(ilFileServicesSettings::class);
        $settings->method('getWhiteListNegative')->willReturn(['exe']);
        $settings->method('getProhibited')->willReturn(['txt']);
        $settings->method('isByPassAllowedForCurrentUser')->willReturn($bypass);
        (new ReflectionProperty(Container::class, 'file_service_settings'))->setValue($DIC, $settings);

        ilFileUtils::renameExecutables($this->directory);
    }
}
