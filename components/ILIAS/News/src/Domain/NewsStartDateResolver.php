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
use UnexpectedValueException;

/**
 * Resolves the effective "show news after" date for every aggregated news context. A start date
 * configured on a course or group applies to the context itself and to everything aggregated below it.
 */
class NewsStartDateResolver
{
    public function __construct(private readonly NewsStartDateSettings $settings)
    {
    }

    /**
     * @param NewsContext[] $contexts
     * @return array<int, DateTimeImmutable> Effective start dates indexed by object id
     */
    public function resolve(array $contexts): array
    {
        $contexts_by_ref_id = [];
        $own_start_dates = [];
        foreach ($contexts as $context) {
            $contexts_by_ref_id[$context->getRefId()] = $context;
            $own_start_dates[$context->getRefId()] = $this->settings->lookup($context);
        }

        $start_dates = [];
        foreach ($contexts as $context) {
            $start_date = $this->latestStartDateInAncestry($context, $contexts_by_ref_id, $own_start_dates);
            if ($start_date === null) {
                continue;
            }

            $obj_id = $context->getObjId();
            if ($obj_id === null) {
                throw new UnexpectedValueException('Context object id is null');
            }

            $start_dates[$obj_id] = isset($start_dates[$obj_id])
                ? max($start_dates[$obj_id], $start_date)
                : $start_date;
        }

        return $start_dates;
    }

    /**
     * @param array<int, NewsContext> $contexts_by_ref_id
     * @param array<int, DateTimeImmutable|null> $own_start_dates
     */
    private function latestStartDateInAncestry(
        NewsContext $context,
        array $contexts_by_ref_id,
        array $own_start_dates
    ): ?DateTimeImmutable {
        $latest = null;
        $visited_ref_ids = [];
        $current = $context;

        while ($current !== null && !isset($visited_ref_ids[$current->getRefId()])) {
            $visited_ref_ids[$current->getRefId()] = true;
            $own_start_date = $own_start_dates[$current->getRefId()] ?? null;

            if (
                $own_start_date !== null
                && ($latest === null || $own_start_date > $latest)
            ) {
                $latest = $own_start_date;
            }

            $parent_ref_id = $current->getParentRefId();
            $current = $parent_ref_id === null ? null : ($contexts_by_ref_id[$parent_ref_id] ?? null);
        }

        return $latest;
    }
}
