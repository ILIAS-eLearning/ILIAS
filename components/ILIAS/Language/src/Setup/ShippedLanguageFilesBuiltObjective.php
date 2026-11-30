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

namespace ILIAS\Language\Setup;

use ILIAS\Language\ComponentTranslation\LanguageFileDirectoryManager;
use ILIAS\Language\ComponentTranslation\PlainLogText;
use ILIAS\Language\ComponentTranslation\ShippedTranslations;
use ILIAS\Language\ComponentTranslation\ShippedTranslationsBuild;
use ILIAS\Setup;

/**
 * Precondition of installing and updating the languages: the shipped language files of the migrated modules are
 * built (`php cli/setup.php build`, see ShippedLanguageFilesCompiledObjective). Only checks, never writes into
 * `artifacts/`: `setup install`/`update` run as the web server user, the build may have been made by another one.
 *
 * Aborted (Setup\UnachievableException) if no intact build is served, a warning if the served build is outdated.
 * Requires the PHP extension "gettext", like the build and the runtime.
 */
final class ShippedLanguageFilesBuiltObjective implements Setup\Objective
{
    public function __construct(
        private readonly LanguageFileDirectoryManager $language_file_directory_manager,
        private readonly string $ilias_absolute_path,
        private readonly ShippedTranslations $shipped_translations = new ShippedTranslations(),
        private readonly ?string $locale_source = null
    ) {
    }

    public function getHash(): string
    {
        $directories = [];
        foreach ($this->language_file_directory_manager->getDirectories() as $directory) {
            $directories[] = $directory->getPath() . '|' . $directory->getPrefix();
        }

        return hash('sha256', self::class . '|' . $this->ilias_absolute_path . '|' . implode(',', $directories));
    }

    public function getLabel(): string
    {
        return 'Check the build of the shipped language files (.po) of the migrated modules in artifacts/language';
    }

    public function isNotable(): bool
    {
        return true;
    }

    /**
     * The runtime serves the build through native gettext: Setup checks the extension like the build does.
     */
    public function getPreconditions(Setup\Environment $environment): array
    {
        return [new Setup\Condition\PHPExtensionLoadedCondition('gettext')];
    }

    public function isApplicable(Setup\Environment $environment): bool
    {
        return true;
    }

    public function achieve(Setup\Environment $environment): Setup\Environment
    {
        [$state, $problem] = (new ShippedTranslationsBuild(
            $this->language_file_directory_manager,
            $this->ilias_absolute_path,
            $this->shipped_translations,
            $this->locale_source
        ))->check();

        if ($state === ShippedTranslationsBuild::CHECK_MISSING) {
            throw new Setup\UnachievableException(
                $problem . ' Run "php cli/setup.php build" first.'
            );
        }
        if ($state === ShippedTranslationsBuild::CHECK_OUTDATED) {
            $io = $environment->getResource(Setup\Environment::RESOURCE_ADMIN_INTERACTION);
            if ($io instanceof Setup\AdminInteraction) {
                $io->inform(PlainLogText::of(
                    'WARNING: ' . $problem . ' Run "php cli/setup.php build" to serve the current language files.'
                ));
            }
        }

        return $environment;
    }
}
