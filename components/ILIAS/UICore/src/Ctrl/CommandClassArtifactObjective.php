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

namespace ILIAS\UICore\Ctrl;

use ILIAS\Setup\Artifact;
use ILIAS\Setup\Artifact\ArrayArtifact;
use ILIAS\Setup\Artifact\BuildArtifactObjective;

/**
 * Builds the lookup table of {@see ContributedCommandClassResolver}: which
 * command class is created by which contributed {@see CommandClassFactory}.
 *
 * The table maps the lowercased class name to the class name as declared
 * and the class of the factory, so ilCtrl can pass on the lowercased names it
 * works with, while factories receive the real class names.
 *
 * @author Fabian Schmid <fabian@sr.solutions>
 */
class CommandClassArtifactObjective extends BuildArtifactObjective
{
    public const CLASS_NAME = 0;
    public const FACTORY = 1;

    /**
     * @param iterable<CommandClassFactory> $factories
     */
    public function __construct(
        private readonly iterable $factories
    ) {
    }

    public function getArtifactName(): string
    {
        return 'ctrl_command_classes';
    }

    public function build(): Artifact
    {
        $command_classes = [];
        $factory_classes = [];
        foreach ($this->factories as $factory) {
            $factory_class = $factory::class;
            if (isset($factory_classes[$factory_class])) {
                throw new \LogicException("'$factory_class' is contributed more than once.");
            }
            $factory_classes[$factory_class] = true;

            foreach ($factory->getCommandClasses() as $class_name) {
                if (!class_exists($class_name)) {
                    throw new \LogicException("'$factory_class' lists the unknown command class '$class_name'.");
                }
                $class_name = (new \ReflectionClass($class_name))->getName();
                $key = strtolower($class_name);
                if (isset($command_classes[$key])) {
                    throw new \LogicException(
                        "Command class '$class_name' is listed by '$factory_class' and by '"
                        . $command_classes[$key][self::FACTORY] . "'."
                    );
                }
                $command_classes[$key] = [
                    self::CLASS_NAME => $class_name,
                    self::FACTORY => $factory_class,
                ];
            }
        }

        return new ArrayArtifact($command_classes);
    }
}
