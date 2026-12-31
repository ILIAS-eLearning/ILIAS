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

namespace ILIAS;

use ILIAS\Language\ComponentTranslation\LanguageFileDirectory;
use ILIAS\Language\ComponentTranslation\ComponentLanguageFileDirectory;

class Component implements Component\Component
{
    public function init(
        array | \ArrayAccess &$define,
        array | \ArrayAccess &$implement,
        array | \ArrayAccess &$use,
        array | \ArrayAccess &$contribute,
        array | \ArrayAccess &$seek,
        array | \ArrayAccess &$provide,
        array | \ArrayAccess &$pull,
        array | \ArrayAccess &$internal,
    ): void {
        $define[] = Component\Activities\Repository::class;

        $implement[Component\Activities\Repository::class] = static fn(): Component\Activities\StaticRepository =>
            new Component\Activities\StaticRepository(
                $seek[Component\Activities\Activity::class]
            );

        $contribute[Component\EntryPoint::class] = static fn(): Component\EntryPoint\HelloWorld => new Component\EntryPoint\HelloWorld("Component/HelloWorld");
        $contribute[Component\EntryPoint::class] = static fn(): Component\Activities\ListActivitiesEntryPoint =>
            new Component\Activities\ListActivitiesEntryPoint(
                $use[Component\Activities\Repository::class]
            );

        $contribute[\ILIAS\Setup\Agent::class] = static fn(): \ilComponentsSetupAgent =>
            new \ilComponentsSetupAgent(
                $internal[Component\Resource\PublicAssetManager::class],
                $seek[Component\Resource\PublicAsset::class]
            );

        $internal[Component\Resource\PublicAssetManager::class] = static fn(): Component\Resource\PublicAssetManager =>
            new Component\Resource\PublicAssetManager();
        $contribute[LanguageFileDirectory::class] = fn(): ComponentLanguageFileDirectory => new ComponentLanguageFileDirectory(
            $this,
            'cmps'
        );
    }
}
