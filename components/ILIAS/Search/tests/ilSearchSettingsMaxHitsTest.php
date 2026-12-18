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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ilSearchSettingsMaxHitsTest extends TestCase
{
    public function testSetMaxHitsKeepsPositiveValues(): void
    {
        $settings = $this->newSettings();

        $settings->setMaxHits(5);

        $this->assertSame(5, $settings->getMaxHits());
    }

    #[DataProvider('maxHitsBelowOneProvider')]
    public function testSetMaxHitsBelowOneUsesDefault(int $max_hits): void
    {
        $settings = $this->newSettings();

        $settings->setMaxHits($max_hits);

        $this->assertSame(ilSearchSettings::DEFAULT_MAX_HITS, $settings->getMaxHits());
    }

    public static function maxHitsBelowOneProvider(): array
    {
        return [
            'zero' => [0],
            'negative' => [-1],
        ];
    }

    private function newSettings(): ilSearchSettings
    {
        return new class () extends ilSearchSettings {
            public function __construct()
            {
            }
        };
    }
}
