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

/**
 * @deprecated 12 This component will be removed with ILIAS 12
 */
class Form implements Component\Component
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
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\ComponentJS =>
            new Component\Resource\ComponentJS($this, "ServiceFormWizardInput.js");
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\ComponentJS =>
            new Component\Resource\ComponentJS($this, "filewizard.js");
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\ComponentJS =>
            new Component\Resource\ComponentJS($this, "ServiceFormHierarchyForm.js");
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\ComponentJS =>
            new Component\Resource\ComponentJS($this, "ServiceFormImageFileCapture.js");
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\ComponentJS =>
            new Component\Resource\ComponentJS($this, "Form.js");
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\ComponentJS =>
            new Component\Resource\ComponentJS($this, "ServiceFormMulti.js");
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\ComponentJS =>
            new Component\Resource\ComponentJS($this, "textwizard.js");
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\ComponentJS =>
            new Component\Resource\ComponentJS($this, "autocomplete/dist/legacyAutocomplete.js");
        $contribute[LanguageFileDirectory::class] = fn(): ComponentLanguageFileDirectory => new ComponentLanguageFileDirectory(
            $this,
            'form'
        );
    }
}
