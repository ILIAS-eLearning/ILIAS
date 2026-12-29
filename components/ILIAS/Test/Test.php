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

class Test implements Component\Component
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
        $contribute[\ILIAS\Setup\Agent::class] = static fn(): \ILIAS\Test\Setup\TestSetupAgent =>
            new \ILIAS\Test\Setup\TestSetupAgent(
                $pull[\ILIAS\Refinery\Factory::class]
            );
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\ComponentJS =>
            new Component\Resource\ComponentJS($this, "ilTestPlayerQuestionEditControl.js");
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\ComponentJS =>
            new Component\Resource\ComponentJS($this, "settings_confirmation.js");
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\ComponentCSS =>
            new Component\Resource\ComponentCSS($this, "test_kiosk_header.css");
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\ComponentCSS =>
                new Component\Resource\ComponentCSS($this, "test_pdf.css");
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\ComponentCSS =>
            new Component\Resource\ComponentCSS($this, "test_print.css");
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\ComponentCSS =>
            new Component\Resource\ComponentCSS($this, "test_print_hide_content.css");
        $contribute[\ILIAS\StaticURL\Handler\Handler::class] = static fn(): \ILIAS\Test\StaticURLHandler =>
            new \ILIAS\Test\StaticURLHandler();
        $contribute[LanguageFileDirectory::class] = fn(): ComponentLanguageFileDirectory => new ComponentLanguageFileDirectory(
            $this,
            'tstv'
        );
        $contribute[LanguageFileDirectory::class] = fn(): ComponentLanguageFileDirectory => new ComponentLanguageFileDirectory(
            $this,
            'assessment'
        );
    }
}
