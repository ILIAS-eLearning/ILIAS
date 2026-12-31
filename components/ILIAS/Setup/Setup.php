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

use ILIAS\Component\EntryPoint;

class Setup implements Component\Component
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
        $contribute[EntryPoint::class] = static fn(): \ILIAS\Setup\CLI\App =>
            new \ILIAS\Setup\CLI\App(
                $internal["command.install"],
                $internal["command.update"],
                $internal["command.build"],
                $internal["command.achieve"],
                $internal["command.status"],
                $internal["command.migrate"]
            );

        $contribute[\ILIAS\Setup\Agent::class] = static fn(): \ilCommonSetupAgent =>
            new \ilCommonSetupAgent(
                $pull[\ILIAS\Refinery\Factory::class],
                $pull[\ILIAS\Data\Factory::class]
            );

        $define[] = \ILIAS\Setup\AgentFinder::class;
        $implement[\ILIAS\Setup\AgentFinder::class] = static fn(): \ILIAS\Setup\ImplementationOfAgentFinder =>
                $internal["agent_finder"];

        $contribute[\ILIAS\Component\Activities\Activity::class] = static fn(): \ILIAS\Setup\Activities\GetStatus =>
            new \ILIAS\Setup\Activities\GetStatus();

        $internal["command.install"] = static fn(): \ILIAS\Setup\CLI\InstallCommand =>
            new \ILIAS\Setup\CLI\InstallCommand(
                $internal["agent_finder"],
                $internal["config_reader"],
                $internal["common_preconditions"]
            );
        $internal["command.update"] = static fn(): \ILIAS\Setup\CLI\UpdateCommand =>
            new \ILIAS\Setup\CLI\UpdateCommand(
                $internal["agent_finder"],
                $internal["config_reader"],
                $internal["common_preconditions"]
            );
        $internal["command.build"] = static fn(): \ILIAS\Setup\CLI\BuildCommand =>
            new \ILIAS\Setup\CLI\BuildCommand(
                $internal["agent_finder"]
            );
        $internal["command.achieve"] = static fn(): \ILIAS\Setup\CLI\AchieveCommand =>
            new \ILIAS\Setup\CLI\AchieveCommand(
                $internal["agent_finder"],
                $internal["config_reader"],
                $internal["common_preconditions"],
                $pull[\ILIAS\Refinery\Factory::class],
            );
        $internal["command.status"] = static fn(): \ILIAS\Setup\CLI\StatusCommand =>
            new \ILIAS\Setup\CLI\StatusCommand(
                $internal["agent_finder"]
            );
        $internal["command.migrate"] = static fn(): \ILIAS\Setup\CLI\MigrateCommand =>
            new \ILIAS\Setup\CLI\MigrateCommand(
                $internal["agent_finder"],
                $internal["common_preconditions"]
            );

        $internal["common_preconditions"] = static fn(): array =>
            [
                new \ilOwnRiskConfirmedObjective(),
                new \ilUseRootConfirmed()
            ];

        $internal["agent_finder"] = static fn(): \ILIAS\Setup\ImplementationOfAgentFinder =>
            new \ILIAS\Setup\ImplementationOfAgentFinder(
                $pull[\ILIAS\Refinery\Factory::class],
                $pull[\ILIAS\Data\Factory::class],
                $use[\ILIAS\Language\Language::class],
                $internal["interface_finder"],
                $seek[\ILIAS\Setup\Agent::class]
            );

        $internal["config_reader"] = static fn(): \ILIAS\Setup\CLI\ConfigReader =>
            new \ILIAS\Setup\CLI\ConfigReader();

        $internal["interface_finder"] = static fn(): \ILIAS\Setup\ImplementationOfInterfaceFinder =>
            new \ILIAS\Setup\ImplementationOfInterfaceFinder();
    }
}
