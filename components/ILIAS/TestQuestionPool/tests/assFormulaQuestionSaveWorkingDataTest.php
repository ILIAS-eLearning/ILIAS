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

final class assFormulaQuestionSaveWorkingDataTest extends assBaseTestCase
{
    public function testSavesResultValueAndUnitSubmission(): void
    {
        global $DIC;

        $statement = $this->createMock(ilDBStatement::class);
        $statement->method('numRows')->willReturn(0);

        $database = $DIC['ilDB'];
        $database->method('like')->willReturn('value1 LIKE value');
        $database->method('queryF')->willReturn($statement);

        $question = new class ($database, [
            'result_$r1' => '0.7',
            'result_$r1_unit' => '5929'
        ]) extends assFormulaQuestion {
            private array $solution_submit;
            private array $saved_solutions = [];

            public function __construct(ilDBInterface $database, array $solution_submit)
            {
                $this->db = $database;
                $this->id = 123;
                $this->solution_submit = $solution_submit;
                $this->setProcessLocker(new class () extends ilAssQuestionProcessLocker {
                });
            }

            protected function getSolutionSubmit(): array
            {
                return $this->solution_submit;
            }

            public function saveCurrentSolution(
                int $active_id,
                int $pass,
                $value1,
                $value2,
                bool $authorized = true,
                $tstamp = 0
            ): int {
                $this->saved_solutions[] = [$value1, $value2];
                return 1;
            }

            public function getSavedSolutions(): array
            {
                return $this->saved_solutions;
            }
        };

        $question->saveWorkingData(456, 0);

        $this->assertSame(
            [
                ['$r1', '0.7'],
                ['$r1_unit', '5929']
            ],
            $question->getSavedSolutions()
        );
    }
}
