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

use ILIAS\DI\UIServices;
use ILIAS\UI\Component\Button\Factory as ButtonFactory;
use ILIAS\UI\Component\Button\Shy;
use ILIAS\UI\Component\Modal\RoundTrip;
use ILIAS\UI\Component\Signal;
use ILIAS\UI\Factory as UIFactory;
use PHPUnit\Framework\TestCase;

class ilObjObjectGroupListGUITest extends TestCase
{
    /**
     * Mantis 0049084: users with write permission on the object group, but without
     * any create permission in the parent container, do not get a modal.
     */
    public function testCreateAndAssignCommandIsOmittedWithoutModal(): void
    {
        $this->assertSame([], $this->getActionsAfterInsertCommand(null));
    }

    public function testCreateAndAssignCommandOpensModal(): void
    {
        $signal = $this->createStub(Signal::class);
        $modal = $this->createStub(RoundTrip::class);
        $modal->method('getShowSignal')->willReturn($signal);

        $button = $this->createMock(Shy::class);
        $button->expects($this->once())->method('withOnClick')->with($signal)->willReturnSelf();

        $this->assertSame([$button], $this->getActionsAfterInsertCommand($modal, $button));
    }

    private function getActionsAfterInsertCommand(?RoundTrip $modal, ?Shy $button = null): array
    {
        $button_factory = $this->createStub(ButtonFactory::class);
        $button_factory->method('shy')->willReturn($button ?? $this->createStub(Shy::class));
        $ui_factory = $this->createStub(UIFactory::class);
        $ui_factory->method('button')->willReturn($button_factory);
        $ui = $this->createStub(UIServices::class);
        $ui->method('factory')->willReturn($ui_factory);

        $list_gui = new ReflectionClass(ilObjObjectGroupListGUI::class)->newInstanceWithoutConstructor();
        $this->setProperty($list_gui, ilObjObjectGroupListGUI::class, 'add_new_object_modal', $modal);
        $this->setProperty($list_gui, ilObjectListGUI::class, 'ui', $ui);
        $this->setProperty($list_gui, ilObjectListGUI::class, 'lng', $this->createStub(ilLanguage::class));
        $this->setProperty($list_gui, ilObjectListGUI::class, 'current_actions', []);

        $list_gui->insertCommand('#', '', '', '', 'addOrAssignObject');

        return new ReflectionProperty(ilObjectListGUI::class, 'current_actions')->getValue($list_gui);
    }

    private function setProperty(object $object, string $class, string $name, mixed $value): void
    {
        new ReflectionProperty($class, $name)->setValue($object, $value);
    }
}
