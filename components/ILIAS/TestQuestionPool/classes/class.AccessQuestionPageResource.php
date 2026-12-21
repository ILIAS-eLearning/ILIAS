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

use ILIAS\COPage\Page\PageManagerInterface;

class AccessQuestionPageResource
{
    private const FILE_USAGE_TYPES = [
        'qpl:pg',
        'qfbg:pg',
        'qfbs:pg',
        'qht:pg',
    ];

    public function __construct(
        private readonly ilDBInterface $db,
        private readonly PageManagerInterface $page_manager
    ) {
    }

    public function questionBelongsToParent(int $question_id, int $parent_obj_id): bool
    {
        if ($question_id < 1 || $parent_obj_id < 1) {
            return false;
        }

        $row = $this->db->fetchAssoc($this->db->queryF(
            'SELECT COUNT(question_id) cnt FROM qpl_questions WHERE question_id = %s AND obj_fi = %s',
            [ilDBConstants::T_INTEGER, ilDBConstants::T_INTEGER],
            [$question_id, $parent_obj_id]
        ));

        return ($row['cnt'] ?? 0) > 0;
    }

    public function isMediaObjectUsedByQuestion(int $mob_id, int $question_id): bool
    {
        if ($mob_id < 1 || $question_id < 1) {
            return false;
        }

        return
            $this->isMediaObjectUsedByPage('qpl', $question_id, $mob_id)
            || $this->isMediaObjectUsedOnQuestionHtml($mob_id, $question_id);
    }

    public function isMediaObjectUsedByPage(string $parent_type, int $page_id, int $mob_id): bool
    {
        if ($mob_id < 1 || $page_id < 1 || $parent_type === '') {
            return false;
        }

        $usage_type = "{$parent_type}:pg";

        $row = $this->db->fetchAssoc($this->db->queryF(
            'SELECT COUNT(id) cnt FROM mob_usage WHERE id = %s AND usage_hist_nr = %s AND usage_type = %s AND usage_id = %s',
            [ilDBConstants::T_INTEGER, ilDBConstants::T_INTEGER, ilDBConstants::T_TEXT, ilDBConstants::T_INTEGER],
            [$mob_id, 0, $usage_type, $page_id]
        ));

        return ($row['cnt'] ?? 0) > 0;
    }

    private function isMediaObjectUsedOnQuestionHtml(int $mob_id, int $question_id): bool
    {
        $row = $this->db->fetchAssoc($this->db->queryF(
            'SELECT COUNT(id) cnt FROM mob_usage WHERE id = %s AND usage_hist_nr = %s AND usage_type = %s AND usage_id = %s',
            [ilDBConstants::T_INTEGER, ilDBConstants::T_INTEGER, ilDBConstants::T_TEXT, ilDBConstants::T_INTEGER],
            [$mob_id, 0, 'qpl:html', $question_id]
        ));

        return ($row['cnt'] ?? 0) > 0;
    }

    public function isFileLinkedToQuestionOfParent(int $file_id, int $parent_obj_id): bool
    {
        if ($file_id < 1 || $parent_obj_id < 1) {
            return false;
        }

        $result = $this->db->queryF(
            'SELECT usage_type, usage_id FROM file_usage WHERE id = %s AND usage_hist_nr = %s',
            [ilDBConstants::T_INTEGER, ilDBConstants::T_INTEGER],
            [$file_id, 0]
        );

        while ($row = $this->db->fetchAssoc($result)) {
            if (!in_array($row['usage_type'], self::FILE_USAGE_TYPES, true)) {
                continue;
            }

            $question_id = $this->resolveQuestionIdFromFileUsage(
                (string) $row['usage_type'],
                (int) $row['usage_id']
            );

            if ($question_id !== null && $this->questionBelongsToParent($question_id, $parent_obj_id)) {
                return true;
            }
        }

        return false;
    }

    private function resolveQuestionIdFromFileUsage(string $usage_type, int $usage_id): ?int
    {
        if ($usage_type === 'qpl:pg') {
            return $usage_id > 0 ? $usage_id : null;
        }

        $type_parts = explode(':', $usage_type);
        if (count($type_parts) !== 2 || $type_parts[1] !== 'pg') {
            return null;
        }

        $parent_id = $this->page_manager->lookupParentId($usage_id, $type_parts[0]);

        return $parent_id > 0 ? $parent_id : null;
    }
}
