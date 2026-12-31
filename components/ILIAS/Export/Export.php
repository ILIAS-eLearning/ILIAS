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

use ilExportSetupAgent;
use ILIAS\Export\HTML;
use ILIAS\Refinery\Factory as RefineryFactory;
use ILIAS\Setup\Agent as SetupAgent;
use ILIAS\Language\ComponentTranslation\LanguageFileDirectory;
use ILIAS\Language\ComponentTranslation\ComponentLanguageFileDirectory;

class Export implements Component\Component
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
        $contribute[SetupAgent::class] = fn(): ilExportSetupAgent => new ilExportSetupAgent($pull[RefineryFactory::class]);
        $contribute[SetupAgent::class] = fn(): HTML\Setup\Agent => new HTML\Setup\Agent($pull[RefineryFactory::class]);
        $contribute[\ILIAS\StaticURL\Handler\Handler::class] = static fn(): \ILIAS\Export\ExportHandler\PublicAccess\Link\Handler =>
            new \ILIAS\Export\ExportHandler\PublicAccess\Link\Handler();
        $contribute[LanguageFileDirectory::class] = fn(): ComponentLanguageFileDirectory => new ComponentLanguageFileDirectory(
            $this,
            'export'
        );
        $contribute[LanguageFileDirectory::class] = fn(): ComponentLanguageFileDirectory => new ComponentLanguageFileDirectory(
            $this,
            'exp'
        );
    }
}
