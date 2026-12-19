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

/**
 * @author Fabian Schmid <fabian@sr.solutions>
 */
final class ContributedCommandClassResolver implements CommandClassResolver
{
    /**
     * @var array<string, array{0: class-string, 1: class-string<CommandClassFactory>}>|null
     */
    private ?array $command_classes = null;

    /**
     * @var array<class-string<CommandClassFactory>, CommandClassFactory>|null
     */
    private ?array $factories = null;

    /**
     * @param iterable<CommandClassFactory> $contributed_factories
     * @param \Closure(): array             $command_classes_loader loads the table built by
     *                                                              {@see CommandClassArtifactObjective}.
     */
    public function __construct(
        private readonly iterable $contributed_factories,
        private readonly \Closure $command_classes_loader
    ) {
    }

    public function create(\ilCtrlInterface $ctrl, string $class_name, mixed ...$arguments): object
    {
        $command_class = $this->getCommandClasses()[strtolower(ltrim($class_name, '\\'))] ?? null;
        if ($command_class === null) {
            return new $class_name(...$arguments);
        }

        $class_name = $command_class[CommandClassArtifactObjective::CLASS_NAME];
        $factory = $this->getFactory($command_class[CommandClassArtifactObjective::FACTORY]);
        $instance = $factory->create($ctrl, $class_name, ...$arguments);
        if (!$instance instanceof $class_name) {
            throw new \LogicException(
                $factory::class . " was asked for '$class_name' but returned '" . $instance::class . "'."
            );
        }

        return $instance;
    }

    /**
     * @return array<string, array{0: class-string, 1: class-string<CommandClassFactory>}>
     */
    private function getCommandClasses(): array
    {
        return $this->command_classes ??= ($this->command_classes_loader)();
    }

    private function getFactory(string $factory_class): CommandClassFactory
    {
        if ($this->factories === null) {
            $this->factories = [];
            foreach ($this->contributed_factories as $factory) {
                $this->factories[$factory::class] = $factory;
            }
        }

        return $this->factories[$factory_class] ?? throw new \LogicException(
            "'$factory_class' is not contributed anymore, the artifacts have to be rebuilt (`composer du`)."
        );
    }
}
