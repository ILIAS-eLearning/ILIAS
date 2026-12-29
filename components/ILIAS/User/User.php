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

use ILIAS\User\Setup\Agent;
use ILIAS\User\Settings\UserSettings;
use ILIAS\User\Settings\User\Settings as SettingsOfUser;
use ILIAS\User\Profile\Fields\Custom\Type as CustomProfileFieldType;
use ILIAS\User\Profile\Fields\Custom\Text as CustomTypeText;
use ILIAS\User\Profile\Fields\Custom\TextArea as CustomTypeTextArea;
use ILIAS\User\Profile\Fields\Custom\Select as CustomTypeSelect;
use ILIAS\User\Profile\ChangeListeners\UserFieldAttributesChangeListener;
use ILIAS\Setup\Agent as SetupAgent;
use ILIAS\Language\ComponentTranslation\LanguageFileDirectory;
use ILIAS\Language\ComponentTranslation\ComponentLanguageFileDirectory;

class User implements Component\Component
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
        $contribute[SetupAgent::class] = fn(): Agent =>
            new Agent(
                $seek[UserSettings::class],
                $seek[CustomProfileFieldType::class],
                $seek[UserFieldAttributesChangeListener::class]
            );
        $contribute[UserSettings::class] = fn(): SettingsOfUser =>
            new SettingsOfUser();
        $contribute[CustomProfileFieldType::class] = fn(): CustomTypeText =>
            new CustomTypeText();
        $contribute[CustomProfileFieldType::class] = fn(): CustomTypeTextArea =>
            new CustomTypeTextArea();
        $contribute[CustomProfileFieldType::class] = fn(): CustomTypeSelect =>
            new CustomTypeSelect();
        $contribute[\ILIAS\StaticURL\Handler\Handler::class] = static fn(): \ILIAS\User\StaticURLHandler =>
            new \ILIAS\User\StaticURLHandler();
        $contribute[LanguageFileDirectory::class] = fn(): ComponentLanguageFileDirectory => new ComponentLanguageFileDirectory(
            $this,
            'usr'
        );
        $contribute[LanguageFileDirectory::class] = fn(): ComponentLanguageFileDirectory => new ComponentLanguageFileDirectory(
            $this,
            'user'
        );
    }
}
