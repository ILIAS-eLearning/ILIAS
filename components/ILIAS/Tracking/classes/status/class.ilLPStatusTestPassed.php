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

use ILIAS\DI\Container;
use ILIAS\Test\Results\Data\Repository;
use ILIAS\Test\Participants\Participant;
use ILIAS\Test\Participants\ParticipantRepository;
use ILIAS\Test\TestDIC;

class ilLPStatusTestPassed extends ilLPStatus
{
    protected const string LNG_TEXT = 'trac_mode_test_passed';
    protected const string LNG_TEXT_INFO = 'trac_mode_test_passed_info';
    protected ilLanguage $lng;

    public static function _getInProgress(int $a_obj_id): array
    {
        $userIds = self::getUserIdsByResultArrayStatus(
            $a_obj_id,
            'in_progress'
        );
        return $userIds;
    }

    public static function _getCompleted(int $a_obj_id): array
    {
        $userIds = self::getUserIdsByResultArrayStatus($a_obj_id, 'passed');
        return $userIds;
    }

    public static function _getNotAttempted(int $a_obj_id): array
    {
        return self::getUserIdsByResultArrayStatus($a_obj_id, 'not_attempted');
    }

    public static function _getFailed(int $a_obj_id): array
    {
        return self::getUserIdsByResultArrayStatus($a_obj_id, 'failed');
    }

    private static function getUserIdsByResultArrayStatus(
        $objId,
        $resultArrayStatus
    ) {
        $status_info = ilLPStatusWrapper::_getStatusInfo($objId);
        $user_ids = [];
        foreach ($status_info['results'] as $user_data) {
            if (isset($user_data[$resultArrayStatus]) && $user_data[$resultArrayStatus]) {
                $user_ids[] = (int) $user_data['user_id'];
            }
        }
        return $user_ids;
    }

    public static function _getStatusInfo(int $a_obj_id): array
    {
        /** @var ParticipantRepository $participant_repository */
        $participant_repository = TestDIC::dic()['participant.repository'];
        $test_id = ilObjTestAccess::_getTestIDFromObjectID($a_obj_id);

        $lp_status = new self($a_obj_id);
        $results = [];

        /** @var Participant $participant */
        foreach ($participant_repository->getParticipants($test_id) as $participant) {
            $user_id = $participant->getUser()->getUserId();
            $status = $lp_status->determineStatus($a_obj_id, $user_id);

            $results[] = [
                'user_id' => $user_id,
                'passed' => ($status === self::LP_STATUS_COMPLETED_NUM),
                'failed' => ($status === self::LP_STATUS_FAILED_NUM),
                'in_progress' => ($status === self::LP_STATUS_IN_PROGRESS_NUM),
                'not_attempted' => ($status === self::LP_STATUS_NOT_ATTEMPTED_NUM)
            ];
        }

        $status_info['results'] = $results;
        return $status_info;
    }

    public function determineStatus(
        int $a_obj_id,
        int $a_usr_id,
        ?object $a_obj = null
    ): int {
        /** @var Repository $test_result_repository */
        $test_result_repository = TestDIC::dic()['results.data.repository'];
        $old_status = ilLPStatus::_lookupStatus($a_obj_id, $a_usr_id, false);
        $status = self::LP_STATUS_NOT_ATTEMPTED_NUM;
        $res = $this->db->query(
            "
			SELECT tst_active.active_id, tst_active.tries, count(tst_sequence.active_fi) " . $this->db->quoteIdentifier(
                "sequences"
            ) . ", tst_active.last_finished_pass,
				CASE WHEN
					(tst_test_settings.nr_of_tries - 1) = tst_active.last_finished_pass
				THEN '1'
				ELSE '0'
				END is_last_pass
			FROM tst_active
			LEFT JOIN tst_sequence
			ON tst_sequence.active_fi = tst_active.active_id
			LEFT JOIN tst_tests
			ON tst_tests.test_id = tst_active.test_fi
			LEFT JOIN tst_test_settings
			ON tst_test_settings.id = tst_tests.settings_id
			WHERE tst_active.user_fi = {$this->db->quote($a_usr_id, "integer")}
			AND tst_active.test_fi = {$this->db->quote(ilObjTestAccess::_getTestIDFromObjectID($a_obj_id), ilDBConstants::T_INTEGER)}
			GROUP BY tst_active.active_id, tst_active.tries, is_last_pass
		"
        );
        if (
            ($rec = $this->db->fetchAssoc($res))
            && $rec['sequences'] > 0
        ) {
            $test_obj = new ilObjTest($a_obj_id, false);
            $is_passed = $test_result_repository->isPassed($a_usr_id, $a_obj_id);

            if ($test_obj->getPassScoring() === ilObjTest::SCORE_LAST_PASS) {
                $is_finished = false;
                if ($rec['last_finished_pass'] !== null && $rec['sequences'] - 1 === $rec['last_finished_pass']) {
                    $is_finished = true;
                }
                $status = $this->determineStatusForScoreLastPassTests(
                    $is_finished,
                    $is_passed
                );
            } elseif ($test_obj->getPassScoring() === ilObjTest::SCORE_BEST_PASS) {
                $status = self::LP_STATUS_IN_PROGRESS_NUM;

                if ($rec['last_finished_pass'] !== null) {
                    $status = $this->determineLpStatus($is_passed);
                }
            }
        }
        if (
            $old_status !== null &&
            $old_status !== self::LP_STATUS_NOT_ATTEMPTED_NUM &&
            $status === self::LP_STATUS_IN_PROGRESS_NUM
        ) {
            return $old_status;
        }
        return $status;
    }

    protected function determineStatusForScoreLastPassTests(
        bool $is_finished,
        bool $passed
    ): int {
        $status = self::LP_STATUS_IN_PROGRESS_NUM;
        if ($is_finished) {
            $status = $this->determineLpStatus($passed);
        }
        return $status;
    }

    protected function determineLpStatus(bool $passed): int
    {
        $status = self::LP_STATUS_FAILED_NUM;
        if ($passed) {
            $status = self::LP_STATUS_COMPLETED_NUM;
        }
        return $status;
    }

    public function determinePercentage(
        int $a_obj_id,
        int $a_usr_id,
        ?object $a_obj = null
    ): int {
        $set = $this->db->query(
            "SELECT tst_result_cache.*, tst_active.user_fi FROM " .
            "tst_result_cache JOIN tst_active ON (tst_active.active_id = tst_result_cache.active_fi)" .
            " JOIN tst_tests ON (tst_tests.test_id = tst_active.test_fi) " .
            " WHERE tst_tests.obj_fi = " . $this->db->quote(
                $a_obj_id,
                "integer"
            ) .
            " AND tst_active.user_fi = " . $this->db->quote(
                $a_usr_id,
                "integer"
            )
        );
        $per = 0;
        if (
            ($rec = $this->db->fetchAssoc($set)) &&
            $rec["max_points"] > 0
        ) {
            $per = (int) min(
                100,
                100 / $rec["max_points"] * $rec["reached_points"]
            );
        }
        return $per;
    }

    public function init(
        Container $DIC
    ): void {
        $this->lng = $DIC->language();
    }

    public function getLPStatusId(): string
    {
        return (string) ilLPObjSettings::LP_MODE_TEST_PASSED;
    }

    public function getLabel(): string
    {
        return $this->lng->txt(self::LNG_TEXT);
    }

    public function getInfo(): string
    {
        return $this->lng->txt(self::LNG_TEXT_INFO);
    }
}
