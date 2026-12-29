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

class Style implements Component\Component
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
        $implement[UI\Implementation\Render\ImagePathResolver::class] = static fn(): \ilImagePathResolver =>
            new \ilImagePathResolver();

        $contribute[\ILIAS\Setup\Agent::class] = static fn(): \ilStyleSetupAgent =>
            new \ilStyleSetupAgent(
                $pull[\ILIAS\Refinery\Factory::class]
            );

        $contribute[\ILIAS\Setup\Agent::class] = static fn(): \ILIAS\Style\Content\Setup\ContentStyleAgent =>
            new \ILIAS\Style\Content\Setup\ContentStyleAgent(
                $pull[\ILIAS\Refinery\Factory::class]
            );

        $contribute[User\Settings\UserSettings::class] = fn(): Style\System\UserSettings\Settings =>
            new Style\System\UserSettings\Settings();
        $contribute[\ILIAS\StaticURL\Handler\Handler::class] = static fn(): \ilKSDocumentationGotoLink =>
            new \ilKSDocumentationGotoLink();
        $contribute[LanguageFileDirectory::class] = fn(): ComponentLanguageFileDirectory => new ComponentLanguageFileDirectory(
            $this,
            'style'
        );
    }
}
