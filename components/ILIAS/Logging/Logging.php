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

class Logging implements Component\Component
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
        $define[] = Logging\Logger\LoggerFactoryInterface::class;
        $define[] = Logging\Logger\DefaultConfigLoggerFactoryInterface::class;
        $define[] = Logging\Config\ConfigInterface::class;

        $internal[Logging\Config\Basic\ConfigInterface::class] = static fn(): Logging\Config\Basic\Config =>
            new Logging\Config\Basic\Config(
                new Logging\Config\Basic\IniReader(
                    $use[Environment\Configuration\Installation\IliasIni::class]
                )
            );
        $internal[Logging\Config\ByComponent\ConfigInterface::class] = static fn(): Logging\Config\ByComponent\Config =>
            new Logging\Config\ByComponent\Config(
                new Logging\Config\ByComponent\DBRepository(
                    $pull[Database\Connection::class]
                ),
                $internal[Logging\Config\Basic\ConfigInterface::class]
            );
        $internal[Logging\Logger\LevelFetcher\LevelFetcherFactory::class] = static fn(): Logging\Logger\LevelFetcher\LevelFetcherFactory =>
            new Logging\Logger\LevelFetcher\LevelFetcherFactory();
        $internal[Logging\Logger\LazyInternalFactoryInterface::class] = static fn(): Logging\Logger\LazyInternalFactory =>
            new Logging\Logger\LazyInternalFactory(
                new Logging\Logger\Monolog\Factory(),
                $internal[Logging\Config\Basic\ConfigInterface::class],
                $seek[Logging\Logger\Monolog\Handler\ProviderInterface::class]
            );

        $implement[Logging\Logger\LoggerFactoryInterface::class] = static fn(): Logging\Logger\LoggerFactory =>
            new Logging\Logger\LoggerFactory(
                $internal[Logging\Logger\LazyInternalFactoryInterface::class],
                $internal[Logging\Config\ByComponent\ConfigInterface::class],
                $internal[Logging\Logger\LevelFetcher\LevelFetcherFactory::class]
            );
        $implement[Logging\Logger\DefaultConfigLoggerFactoryInterface::class] = static fn(): Logging\Logger\DefaultConfigLoggerFactory =>
            new Logging\Logger\DefaultConfigLoggerFactory(
                $internal[Logging\Logger\LazyInternalFactoryInterface::class],
                $internal[Logging\Config\Basic\ConfigInterface::class],
                $internal[Logging\Logger\LevelFetcher\LevelFetcherFactory::class]
            );
        $implement[Logging\Config\ConfigInterface::class] = static fn(): Logging\Config\Config =>
            new Logging\Config\Config(
                $internal[Logging\Config\Basic\ConfigInterface::class],
                $internal[Logging\Config\ByComponent\ConfigInterface::class]
            );

        $contribute[Logging\Logger\Monolog\Handler\ProviderInterface::class] = static fn(): Logging\Logger\Monolog\Handler\StandardFileHandlerProvider =>
        new Logging\Logger\Monolog\Handler\StandardFileHandlerProvider(
            $internal[Logging\Config\Basic\ConfigInterface::class]
        );

        $contribute[Setup\Agent::class] = static fn(): Logging\Setup\Agent =>
            new Logging\Setup\Agent(
                $pull[Refinery\Factory::class]
            );
        $contribute[LanguageFileDirectory::class] = fn(): ComponentLanguageFileDirectory => new ComponentLanguageFileDirectory(
            $this,
            'logging'
        );
        $contribute[LanguageFileDirectory::class] = fn(): ComponentLanguageFileDirectory => new ComponentLanguageFileDirectory(
            $this,
            'log'
        );
    }
}
