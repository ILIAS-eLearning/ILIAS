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

class ilNewsDBUpdateSteps implements ilDatabaseUpdateSteps
{
    protected ilDBInterface $db;

    public function prepare(ilDBInterface $db): void
    {
        $this->db = $db;
    }

    public function step_1(): void
    {
        if (!$this->db->indexExistsByFields('il_news_item', ['context_obj_type'])) {
            $this->db->addIndex('il_news_item', ['context_obj_type'], 'i3');
        }
    }

    public function step_2(): void
    {
        $table_name = 'il_news_item';
        $column_name = 'title';

        if (!$this->db->tableColumnExists($table_name, $column_name)) {
            return;
        }

        $this->db->modifyTableColumn(
            $table_name,
            $column_name,
            [
                'type' => ilDBConstants::T_TEXT,
                'length' => 255,
                'notnull' => false,
            ],
        );
    }
}
