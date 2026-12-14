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

namespace ILIAS\Tests\Database;

use ILIAS\Database\LazyConnection;
use PHPUnit\Framework\TestCase;

class LazyConnectionTest extends TestCase
{
    public function testTheDatabaseIsResolvedOnTheFirstCall(): void
    {
        $resolved = 0;
        $database = $this->createMock(\ilDBInterface::class);
        $database->expects($this->once())
            ->method('quote')
            ->with('value', \ilDBConstants::T_TEXT)
            ->willReturn("'value'");

        $connection = new LazyConnection(function () use (&$resolved, $database): \ilDBInterface {
            $resolved++;

            return $database;
        });

        self::assertSame(0, $resolved);
        self::assertSame("'value'", $connection->quote('value', \ilDBConstants::T_TEXT));
        self::assertSame(1, $resolved);
    }

    public function testActualLazyness(): void
    {
        $creations = 0;
        $c = new LazyConnection(function () use (&$creations) {
            $creations++;
            return $this->createStub(\ilDBInterface::class);
        });

        $c->quote('foo', \ilDBConstants::T_TEXT);
        $c->query('bar');

        self::assertSame(1, $creations);
    }
}
