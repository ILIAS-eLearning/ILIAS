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

use ILIAS\Export\ExportHandler\Consumer\ExportConfig\BasicHandler as ExportConfig;

/**
 * Export configuration for question pools
 */
class ilTestQuestionPoolExportConfig extends ExportConfig
{
    /** @var list<int>|null */
    private ?array $question_ids = null;

    /**
     * @param list<int>|null $question_ids Restricts the export to these questions. Null exports every question of the pool.
     */
    public function setQuestionIds(?array $question_ids): void
    {
        $this->question_ids = $question_ids;
    }

    /**
     * @return list<int>|null
     */
    public function getQuestionIds(): ?array
    {
        return $this->question_ids;
    }
}
