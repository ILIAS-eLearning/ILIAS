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

namespace ILIAS\Tests\Authentication\Infrastructure;

use ILIAS\Authentication\Infrastructure\DeferredAuthSession;
use PHPUnit\Framework\TestCase;

class DeferredAuthSessionTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($GLOBALS['DIC']);
    }

    public function testQueriesTheSessionWhenAMethodIsCalled(): void
    {
        $session = $this->createMock(\ilAuthSession::class);
        $session->expects($this->once())->method('isFullyAuthenticated')->willReturn(true);
        $session->expects($this->once())->method('getUserId')->willReturn(42);
        $GLOBALS['DIC'] = new \ArrayObject(['ilAuthSession' => $session]);

        $deferred = new DeferredAuthSession();

        self::assertTrue($deferred->isFullyAuthenticated());
        self::assertSame(42, $deferred->getUserId());
    }

    public function testRejectsAMissingSession(): void
    {
        $GLOBALS['DIC'] = new \ArrayObject();
        $deferred = new DeferredAuthSession();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('The ILIAS authentication session is not available.');

        $deferred->isAnonymouslyAuthenticated();
    }
}
