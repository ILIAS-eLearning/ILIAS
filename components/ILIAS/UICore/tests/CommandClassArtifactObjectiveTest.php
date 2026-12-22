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

use PHPUnit\Framework\TestCase;
use ILIAS\UICore\Ctrl\CommandClassFactory;
use ILIAS\UICore\Ctrl\CommandClassArtifactObjective;

/**
 * @author Fabian Schmid <fabian@sr.solutions>
 */
final class CommandClassArtifactObjectiveTest extends TestCase
{
    public function testTableMapsLowercasedNamesToDeclaredNamesAndFactories(): void
    {
        $factory = $this->createStub(CommandClassFactory::class);
        $factory->method('getCommandClasses')->willReturn(['\\arrayobject']);

        $table = $this->build([$factory]);

        $this->assertSame(
            [
                'arrayobject' => [
                    CommandClassArtifactObjective::CLASS_NAME => ArrayObject::class,
                    CommandClassArtifactObjective::FACTORY => $factory::class,
                ],
            ],
            $table
        );
    }

    public function testClassListedTwiceFails(): void
    {
        $factory_one = $this->createStub(CommandClassFactory::class);
        $factory_one->method('getCommandClasses')->willReturn([ArrayObject::class]);
        $factory_two = new class () implements CommandClassFactory {
            public function getCommandClasses(): array
            {
                return ['\\' . ArrayObject::class];
            }

            public function create(ilCtrlInterface $ctrl, string $class_name, mixed ...$arguments): object
            {
                return new ArrayObject();
            }
        };

        $this->expectException(LogicException::class);
        $this->build([$factory_one, $factory_two]);
    }

    public function testFactoryContributedTwiceFails(): void
    {
        $factory = $this->createStub(CommandClassFactory::class);
        $factory->method('getCommandClasses')->willReturn([]);

        $this->expectException(LogicException::class);
        $this->build([$factory, clone $factory]);
    }

    public function testUnknownClassFails(): void
    {
        $factory = $this->createStub(CommandClassFactory::class);
        $factory->method('getCommandClasses')->willReturn(['ilUnknownCommandClassGUI']);

        $this->expectException(LogicException::class);
        $this->build([$factory]);
    }

    private function build(array $factories): array
    {
        $file = tempnam(sys_get_temp_dir(), 'ctrl_command_classes');
        try {
            file_put_contents($file, (new CommandClassArtifactObjective($factories))->build()->serialize());
            return require $file;
        } finally {
            unlink($file);
        }
    }
}
