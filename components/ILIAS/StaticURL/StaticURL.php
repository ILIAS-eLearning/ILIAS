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

use ILIAS\AccessControl\PublicInterface\Access;
use ILIAS\Component\Component;
use ILIAS\Setup\Agent;
use ILIAS\StaticURL\SetupAgent;
use ILIAS\Refinery\Factory;
use ILIAS\Component\Resource\PublicAsset;
use ILIAS\Component\Resource\Endpoint;
use ILIAS\StaticURL\StaticURLServices;
use ILIAS\StaticURL\Services;
use ILIAS\StaticURL\Context;
use ILIAS\StaticURL\StaticURLConfig;
use ILIAS\StaticURL\Handler\HandlerService;
use ILIAS\StaticURL\Handler\Handler;
use ILIAS\StaticURL\Handler\LegacyGotoHandler;
use ILIAS\StaticURL\Shortlinks\Handler as ShortlinksHandler;
use ILIAS\StaticURL\Request\BundledRequestBuilder;
use ILIAS\StaticURL\Builder\StandardURIBuilder;
use ILIAS\StaticURL\Builder\URIBuilder;
use ILIAS\StaticURL\Session\SessionStore;
use ILIAS\StaticURL\Session\ILIASSessionStore;
use ILIAS\StaticURL\Legacy\CtrlProxy;
use ILIAS\StaticURL\Legacy\LanguageProxy;
use ILIAS\StaticURL\Legacy\MainTemplateProxy;
use ILIAS\StaticURL\Legacy\RepositoryTreeProxy;
use ILIAS\StaticURL\Legacy\SettingsProxy;
use ILIAS\StaticURL\Legacy\UserProxy;
use ILIAS\HTTP\GlobalHttpState;
use ILIAS\Language\ComponentTranslation\LanguageFileDirectory;
use ILIAS\Language\ComponentTranslation\ComponentLanguageFileDirectory;

class StaticURL implements Component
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
        $define[] = StaticURLServices::class;
        $define[] = URIBuilder::class;

        $contribute[Agent::class] = static fn(): SetupAgent =>
            new SetupAgent(
                $pull[Factory::class]
            );

        $contribute[PublicAsset::class] = fn(): Endpoint =>
            new Endpoint($this, "goto.php");


        $internal[StaticURLConfig::class] = static fn(): StaticURLConfig =>
            new StaticURLConfig();

        $internal[StandardURIBuilder::class] = static fn(): StandardURIBuilder =>
            new StandardURIBuilder($internal[StaticURLConfig::class]);

        // Everything the legacy container still owns is named by its own proxy.
        $internal[UserProxy::class] = static fn(): UserProxy => new UserProxy();
        $internal[RepositoryTreeProxy::class] = static fn(): RepositoryTreeProxy => new RepositoryTreeProxy();
        $internal[LanguageProxy::class] = static fn(): LanguageProxy => new LanguageProxy();
        $internal[MainTemplateProxy::class] = static fn(): MainTemplateProxy => new MainTemplateProxy();
        $internal[CtrlProxy::class] = static fn(): CtrlProxy => new CtrlProxy();
        $internal[SettingsProxy::class] = static fn(): SettingsProxy => new SettingsProxy();

        $internal[Context::class] = static fn(): Context =>
            new Context(
                $use[GlobalHttpState::class],
                $pull[Factory::class],
                $use[Access::class],
                $internal[StandardURIBuilder::class],
                $internal[UserProxy::class],
                $internal[RepositoryTreeProxy::class],
                $internal[LanguageProxy::class],
                $internal[MainTemplateProxy::class],
                $internal[CtrlProxy::class],
                $internal[SettingsProxy::class],
            );

        $contribute[Handler::class] = static fn(): LegacyGotoHandler => new LegacyGotoHandler();
        $contribute[Handler::class] = static fn(): ShortlinksHandler => new ShortlinksHandler();

        $internal[HandlerService::class] = static fn(): HandlerService =>
            new HandlerService(
                new BundledRequestBuilder(),
                $internal[Context::class],
                $seek[Handler::class],
                new ILIASSessionStore()
            );

        $implement[URIBuilder::class] = static fn() =>
            $internal[StandardURIBuilder::class];

        $implement[StaticURLServices::class] = static fn(): Services =>
            new Services(
                $internal[HandlerService::class],
                $use[URIBuilder::class],
                $internal[Context::class]
            );
        $contribute[LanguageFileDirectory::class] = fn(): ComponentLanguageFileDirectory => new ComponentLanguageFileDirectory(
            $this,
            'stus'
        );
    }
}
