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

namespace ILIAS\ResourceStorage\Flavours;

use ILIAS\ResourceStorage\Flavour\Engine\GDEngine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PHPMemoryLimitTest extends TestCase
{
    private string|false $memory_limit = false;

    protected function setUp(): void
    {
        $this->memory_limit = ini_get('memory_limit');
    }

    protected function tearDown(): void
    {
        if ($this->memory_limit !== false) {
            ini_set('memory_limit', $this->memory_limit);
        }
    }

    public static function memoryLimitProvider(): array
    {
        return [
            'unlimited' => ['-1', PHP_INT_MAX],
            'bytes' => ['4294967296', 4294967296],
            'kilobytes' => ['4194304K', 4294967296],
            'megabytes upper case' => ['4096M', 4294967296],
            'megabytes lower case' => ['4096m', 4294967296],
            'gigabytes upper case' => ['4G', 4294967296],
            'gigabytes lower case' => ['4g', 4294967296],
        ];
    }

    #[DataProvider('memoryLimitProvider')]
    public function testSizeLimitInBytes(string $memory_limit, int $expected): void
    {
        if (ini_set('memory_limit', $memory_limit) === false) {
            $this->markTestSkipped("memory_limit $memory_limit cannot be set");
        }
        $this->assertSame($expected, (new GDEngine())->getSizeLimitInBytes());
    }
}
