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

class Notifications implements Component\Component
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
        $contribute[\ILIAS\Setup\Agent::class] = static fn(): \ilNotificationsSetupAgent =>
            new \ilNotificationsSetupAgent(
                $pull[\ILIAS\Refinery\Factory::class],
                $seek[\ILIAS\Notifications\Interfaces\PushProviderInterface::class]
            );
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\ComponentJS =>
            new Component\Resource\ComponentJS($this, "notifications.js");
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\ComponentJS =>
            new Component\Resource\ComponentJS($this, "js/dist/BrowserNotifications.min.js");
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\ComponentJS =>
            new Component\Resource\ComponentJS($this, "push-subscription.js");
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\ComponentCSS =>
            new Component\Resource\ComponentCSS($this, "osd.css");
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\OfComponent =>
            new Component\Resource\OfComponent($this, "receive.mp3", "assets/sounds");
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\OfComponent =>
            new Component\Resource\OfComponent($this, "receive.ogg", "assets/sounds");
        $contribute[LanguageFileDirectory::class] = fn(): ComponentLanguageFileDirectory => new ComponentLanguageFileDirectory(
            $this,
            'notifications_adm'
        );
        $contribute[LanguageFileDirectory::class] = fn(): ComponentLanguageFileDirectory => new ComponentLanguageFileDirectory(
            $this,
            'noti'
        );
    }
}
