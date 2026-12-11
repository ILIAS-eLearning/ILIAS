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

namespace ILIAS\News\Domain;

use DateTimeImmutable;
use ILIAS\News\Data\NewsContext;
use ilBlockSetting;

/**
 * Reads the "show news after" date of courses and groups from the news block settings.
 */
class BlockNewsStartDateSettings implements NewsStartDateSettings
{
    private const SUPPORTED_OBJECT_TYPES = ['grp', 'crs'];

    public function lookup(NewsContext $context): ?DateTimeImmutable
    {
        if (!in_array($context->getObjType(), self::SUPPORTED_OBJECT_TYPES, true)) {
            return null;
        }

        $obj_id = $context->getObjId();
        if ($obj_id === null || !$this->isShowNewsAfterEnabled($obj_id)) {
            return null;
        }

        $start_date = ilBlockSetting::_lookup('news', 'hide_news_date', 0, $obj_id);
        if ($start_date === null || $start_date === '') {
            return null;
        }

        return new DateTimeImmutable($start_date);
    }

    private function isShowNewsAfterEnabled(int $obj_id): bool
    {
        $hide_news_per_date = ilBlockSetting::_lookup('news', 'hide_news_per_date', 0, $obj_id);

        return $hide_news_per_date !== null && $hide_news_per_date !== '';
    }
}
