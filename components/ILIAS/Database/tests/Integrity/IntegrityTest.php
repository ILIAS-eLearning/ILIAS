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

namespace ILIAS\Tests\Services\Database\Integrity;

use PHPUnit\Framework\TestCase;
use ILIAS\Database\Integrity\Integrity;
use ILIAS\Database\Integrity\Definition;
use ILIAS\Database\Integrity\Result;
use ILIAS\Database\Integrity\Association;
use ILIAS\Database\Integrity\Field;
use ilDBInterface;
use ilDBStatement;

class IntegrityTest extends TestCase
{
    public function testConstruct(): void
    {
        $db = $this->getStubBuilder(ilDBInterface::class)->getStub();
        $integrity = new Integrity($db);
        $this->assertInstanceOf(Integrity::class, $integrity);
    }

    public function testCheck(): void
    {
        $statement = $this->getStubBuilder(ilDBStatement::class)->getStub();

        $db = $this->getMockBuilder(ilDBInterface::class)->getMock();
        $db->expects($this->once())->method('query')->willReturn($statement);
        $db->expects($this->once())->method('fetchAssoc')->with($statement)->willReturn(['violations' => '17']);

        $field = $this->getStubBuilder(Field::class)->disableOriginalConstructor()->getStub();
        $field->method('fieldName')->willReturn('hej');

        $reference_field = $this->getStubBuilder(Field::class)->disableOriginalConstructor()->getStub();
        $reference_field->method('fieldName')->willReturn('ho');

        $association = $this->getStubBuilder(Association::class)->disableOriginalConstructor()->getStub();
        $association->method('field')->willReturn($field);
        $association->method('referenceField')->willReturn($reference_field);

        $definition = $this->getMockBuilder(Definition::class)->disableOriginalConstructor()->getMock();
        $definition->expects($this->once())->method('associations')->willReturn([$association]);
        $definition->expects($this->once())->method('tableName')->willReturn('table_a');
        $definition->expects($this->once())->method('referenceTableName')->willReturn('table_b');
        $definition->method('ignoreValues')->willReturn(['Some SQL.']);

        $integrity = new Integrity($db);

        $result = $integrity->check($definition);
        $this->assertInstanceOf(Result::class, $result);
        $this->assertSame(17, $result->violations());
    }
}
