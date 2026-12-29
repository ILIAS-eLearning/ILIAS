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

class Authentication implements Component\Component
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
        $define[] = Authentication\Domain\AuthenticatedUser::class;

        $implement[Authentication\Domain\AuthenticatedUser::class] = static fn(): Authentication\Infrastructure\SessionAuthenticatedUser =>
            new Authentication\Infrastructure\SessionAuthenticatedUser(
                new \ReflectionClass(\ilAuthSession::class)->newLazyProxy(
                    static fn(): \ilAuthSession => $GLOBALS['DIC']['ilAuthSession']
                )
            );

        $define[] = Authentication\Domain\AuthenticatedSubjectResolver::class;

        $implement[Authentication\Domain\AuthenticatedSubjectResolver::class] = static fn(): Authentication\KeyValueStorage\SessionAuthenticatedSubjectResolver =>
            new Authentication\KeyValueStorage\SessionAuthenticatedSubjectResolver(
                $use[Authentication\Domain\AuthenticatedUser::class],
                $internal[Authentication\KeyValueStorage\AuthenticatedUserSubjectProvider::class]
            );

        $internal[Authentication\KeyValueStorage\AuthenticatedUserSubjectProvider::class] = static fn(): Authentication\KeyValueStorage\AuthenticatedUserSubjectProvider =>
            new Authentication\KeyValueStorage\AuthenticatedUserSubjectProvider();
        $contribute[KeyValueStorage\Subject\SubjectProvider::class] = static fn() =>
            $internal[Authentication\KeyValueStorage\AuthenticatedUserSubjectProvider::class];

        $implement[KeyValueStorage\SessionRepository::class] = static fn(): Authentication\KeyValueStorage\SessionRepository =>
            new Authentication\KeyValueStorage\SessionRepository();

        $contribute[\ILIAS\Setup\Agent::class] = static fn(): \ilAuthenticationSetupAgent =>
            new \ilAuthenticationSetupAgent(
                $pull[\ILIAS\Refinery\Factory::class]
            );

        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\Endpoint =>
            new Component\Resource\Endpoint($this, 'sessioncheck.php');
        $contribute[Component\Resource\PublicAsset::class] = fn(): Component\Resource\ComponentJS =>
            new Component\Resource\ComponentJS($this, 'js/dist/SessionReminder.min.js');
        $contribute[User\Settings\UserSettings::class] = fn(): Authentication\UserSettings\Settings =>
            new Authentication\UserSettings\Settings();
        $contribute[\ILIAS\StaticURL\Handler\Handler::class] = static fn(): \ILIAS\Authentication\StaticUrlHandler =>
            new \ILIAS\Authentication\StaticUrlHandler();
        $contribute[LanguageFileDirectory::class] = fn(): ComponentLanguageFileDirectory => new ComponentLanguageFileDirectory(
            $this,
            'auth'
        );
    }
}
