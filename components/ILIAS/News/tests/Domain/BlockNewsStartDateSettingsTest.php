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

namespace ILIAS\News\Tests\Domain;

use ILIAS\News\Data\NewsContext;
use ILIAS\News\Domain\BlockNewsStartDateSettings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BlockNewsStartDateSettingsTest extends TestCase
{
    /**
     * @return array<string, array{0: string}>
     */
    public static function objectTypesWithoutStartDateSetting(): array
    {
        return [
            'forum' => ['frm'],
            'folder' => ['fold'],
            'category' => ['cat'],
            'wiki' => ['wiki'],
        ];
    }

    #[DataProvider('objectTypesWithoutStartDateSetting')]
    public function testObjectTypesOtherThanCourseAndGroupHaveNoOwnStartDate(string $object_type): void
    {
        $settings = new BlockNewsStartDateSettings();
        $news_context = new NewsContext(10, 100, $object_type);

        $start_date = $settings->lookup($news_context);

        $this->assertNull($start_date);
    }
}
