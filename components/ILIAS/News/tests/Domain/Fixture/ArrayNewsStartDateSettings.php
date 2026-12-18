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

namespace ILIAS\News\Tests\Domain\Fixture;

use DateTimeImmutable;
use ILIAS\News\Data\NewsContext;
use ILIAS\News\Domain\NewsStartDateSettings;

/**
 * Serves start dates from an array indexed by the ref id of the context.
 */
class ArrayNewsStartDateSettings implements NewsStartDateSettings
{
    /**
     * @param array<int, string> $start_dates_by_ref_id
     */
    public function __construct(private readonly array $start_dates_by_ref_id)
    {
    }

    public function lookup(NewsContext $context): ?DateTimeImmutable
    {
        $start_date = $this->start_dates_by_ref_id[$context->getRefId()] ?? null;

        return $start_date === null ? null : new DateTimeImmutable($start_date);
    }
}
