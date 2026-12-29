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

use ILIAS\Component\Component;
use ILIAS\Component\Resource\PublicAsset;
use ILIAS\Component\Resource\ComponentJS;
use ILIAS\HTTP\GlobalHttpState;
use ILIAS\HTTP\Services;
use ILIAS\HTTP\Request\RequestFactory;
use ILIAS\HTTP\Request\RequestFactoryImpl;
use ILIAS\HTTP\Response\ResponseFactoryImpl;
use ILIAS\HTTP\Cookies\CookieJarFactoryImpl;
use ILIAS\HTTP\Response\Sender\DefaultResponseSenderStrategy;
use ILIAS\HTTP\Duration\DurationFactory;
use ILIAS\HTTP\Duration\Increment\IncrementFactory;
use ILIAS\HTTP\Response\ResponseFactory;
use ILIAS\HTTP\Cookies\CookieJarFactory;
use ILIAS\HTTP\Cookies\CookieFactory;
use ILIAS\HTTP\Cookies\CookieFactoryImpl;
use ILIAS\HTTP\Response\Sender\ResponseSenderStrategy;
use ILIAS\HTTP\Request\HeaderSettings;
use ILIAS\HTTP\Request\HeaderSettingsFromIni;
use ILIAS\Environment\Configuration\Installation\IliasIni;
use ILIAS\HTTP\Path\HttpPathProvider;
use ILIAS\HTTP\Path\CascadingHttpPathProvider;
use ILIAS\HTTP\Path\RequestHttpPathProvider;
use ILIAS\HTTP\Path\ArtifactHttpPathProvider;
use ILIAS\HTTP\Path\IniHttpPathProvider;
use ILIAS\HTTP\Message\MessageFactory;
use ILIAS\HTTP\Message\MessageFactoryImpl;

class HTTP implements Component
{
    public function init(
        array|\ArrayAccess &$define,
        array|\ArrayAccess &$implement,
        array|\ArrayAccess &$use,
        array|\ArrayAccess &$contribute,
        array|\ArrayAccess &$seek,
        array|\ArrayAccess &$provide,
        array|\ArrayAccess &$pull,
        array|\ArrayAccess &$internal,
    ): void {
        $define[] = RequestFactory::class;
        $define[] = ResponseFactory::class;
        $define[] = CookieJarFactory::class;
        $define[] = CookieFactory::class;
        $define[] = GlobalHttpState::class;
        $define[] = HeaderSettings::class;
        $define[] = HttpPathProvider::class;
        $define[] = MessageFactory::class;

        $implement[HeaderSettings::class] = static fn(): HeaderSettingsFromIni => new HeaderSettingsFromIni(
            $use[IliasIni::class]
        );

        // the request knows the path best, the artifact written by the setup and
        // ilias.ini.php serve where there is no request, e.g. in cron jobs
        $implement[HttpPathProvider::class] = static fn(): CascadingHttpPathProvider => new CascadingHttpPathProvider(
            new RequestHttpPathProvider(),
            new ArtifactHttpPathProvider(),
            new IniHttpPathProvider($use[IliasIni::class])
        );

        // REQUEST FACTORY
        $implement[RequestFactory::class] = static fn(): RequestFactoryImpl => new RequestFactoryImpl(
            $use[HeaderSettings::class]
        );

        // RESPONSE FACTORY
        $implement[ResponseFactory::class] = static fn(): ResponseFactoryImpl => new ResponseFactoryImpl();

        // COOKIE FACTORY
        $implement[CookieFactory::class] = static fn(): CookieFactoryImpl => new CookieFactoryImpl();

        // MESSAGE FACTORY
        $implement[MessageFactory::class] = static fn(): MessageFactoryImpl => new MessageFactoryImpl();

        // COOKIE JAR FACTORY
        $implement[CookieJarFactory::class] = static fn(): CookieJarFactoryImpl => new CookieJarFactoryImpl();

        // RESPONSE SENDER STRATEGY
        $internal[ResponseSenderStrategy::class] = static fn(
        ): DefaultResponseSenderStrategy => new DefaultResponseSenderStrategy();

        $internal[DurationFactory::class] = static fn(): DurationFactory => new DurationFactory(
            new IncrementFactory()
        );

        // GLOBAL HTTP STATE / SERVICE
        $implement[GlobalHttpState::class] = static fn(): Services => new Services(
            $use[RequestFactory::class],
            $use[ResponseFactory::class],
            $use[CookieJarFactory::class],
            $internal[ResponseSenderStrategy::class],
            $internal[DurationFactory::class],
            $use[CookieFactory::class],
            $use[MessageFactory::class]
        );

        // postMessage channel for pages talking to content of another origin, see README
        $contribute[PublicAsset::class] = fn(): ComponentJS => new ComponentJS($this, "js/postmessage/dist/postmessage-channel.js");
    }
}
