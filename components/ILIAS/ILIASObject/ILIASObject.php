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
use ILIAS\ILIASObject\Definition\ObjectType;
use ILIAS\ILIASObject\Definition\ObjectTypeSource;
use ILIAS\ILIASObject\Definition\ObjectGroup;
use ILIAS\ILIASObject\Definition\ObjectTypeRegistry;

class ILIASObject implements Component\Component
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
        $provide[ObjectTypeRegistry::class] = static fn(): ObjectTypeRegistry =>
            new ObjectTypeRegistry(
                $seek[ObjectType::class],
                $seek[ObjectTypeSource::class],
                $seek[ObjectGroup::class]
            );

        $contribute[\ILIAS\Setup\Agent::class] = static fn() =>
            new \ILIAS\ILIASObject\Setup\Agent(
                $pull[\ILIAS\Refinery\Factory::class],
                $seek[ObjectType::class]
            );
        $contribute[Component\Resource\PublicAsset::class] = fn() =>
            new Component\Resource\ComponentJS($this, 'js/dist/ilContainer.js');
        $contribute[Component\Resource\PublicAsset::class] = fn() =>
            new Component\Resource\ComponentJS($this, 'js/dist/ilCopyRedirection.js');
        $contribute[Component\Resource\PublicAsset::class] = fn() =>
            new Component\Resource\ComponentJS($this, 'js/dist/iliasobject.js');
        $contribute[LanguageFileDirectory::class] = fn() => new ComponentLanguageFileDirectory(
            $this,
            'obj'
        );

        $contribute[ObjectType::class] = static fn(): ObjectType => new ILIASObject\ObjectType\ObjectFolderObjectType();
    }
}
