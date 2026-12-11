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

namespace ILIAS\TestQuestionPool\ExportImport\Export;

use ILIAS\Data\ObjectId;
use ILIAS\TestQuestionPool\ExportImport\Normalize\Envelopes\Feedback;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Normalize\Envelopes\Id;
use ILIAS\TestQuestionPool\Questions\GeneralQuestionProperties;

class QuestionDataReader
{
    public function __construct(private readonly \ilDBInterface $db)
    {
    }

    /**
     * @param array<int, GeneralQuestionProperties> $question_properties
     * @return \Generator<\assQuestion>
     */
    public function questionObjects(array $question_properties): \Generator
    {
        foreach ($question_properties as $question) {
            yield \assQuestion::instantiateQuestion($question->getQuestionId());
        }
    }

    /**
     * @return array{
     *     categories: list<\assFormulaQuestionUnitCategory>,
     *     base_units: list<\assFormulaQuestionUnit>,
     *     units: list<\assFormulaQuestionUnit>
     * }
     */
    public function unitsAndCategories(int $question_id): array
    {
        $repository = new \ilUnitConfigurationRepository($question_id);
        $data = [
            'categories' => [],
            'base_units' => [],
            'units' => [],
        ];

        foreach ($repository->getCategorizedUnits() as $item) {
            if ($item instanceof \assFormulaQuestionUnitCategory) {
                $data['categories'][] = $item;
            }

            if (!($item instanceof \assFormulaQuestionUnit)) {
                continue;
            }

            if ($item->getBaseUnit() === 0 || $item->getBaseUnit() === $item->getId()) {
                $data['base_units'][] = $item;
            } else {
                $data['units'][] = $item;
            }
        }

        return $data;
    }

    public function feedback(\assQuestion $question): Feedback
    {
        return new Feedback(
            new Id($question->getId(), 'question'),
            $question->feedbackOBJ->getGenericFeedbackExportPresentation($question->getId(), false),
            $question->feedbackOBJ->getGenericFeedbackExportPresentation($question->getId(), true),
            $this->loadSpecificFeedback($question),
        );
    }

    /**
     * @param array<int, GeneralQuestionProperties> $questions
     * @return list<\ilAssQuestionSkillAssignment>
     */
    public function skillAssignments(ObjectId $parent_id, array $questions): array
    {
        $skill_assignments = new \ilAssQuestionSkillAssignmentList($this->db);
        $skill_assignments->setParentObjId($parent_id->toInt());
        $skill_assignments->loadFromDb();
        $skill_assignments->loadAdditionalSkillData();

        $assignments = [];
        foreach ($questions as $question) {
            $assignments = array_merge(
                $assignments,
                $skill_assignments->getAssignmentsByQuestionId($question->getQuestionId())
            );
        }

        return $assignments;
    }

    /**
     * @return array<int, array{answer_index: int, question_index: int, feedback: string}>
     */
    private function loadSpecificFeedback(\assQuestion $question): array
    {
        if (!$this->hasSpecificFeedback($question)) {
            return [];
        }

        $feedback = [];

        // Cloze question type specific feedback uses the identifier list to load the answer-specific feedback.
        if ($question->feedbackOBJ instanceof \ilAssClozeTestFeedback) {
            $feedback_list = new \ilAssSpecificFeedbackIdentifierList();
            $feedback_list->load($question->getId());

            foreach ($feedback_list as $identifier) {
                $feedback[$identifier->getAnswerIndex()] = [
                    'answer_index' => $identifier->getAnswerIndex(),
                    'question_index' => $identifier->getQuestionIndex(),
                    'feedback' => $question->feedbackOBJ->getSpecificAnswerFeedbackExportPresentation(
                        $question->getId(),
                        $identifier->getQuestionIndex(),
                        $identifier->getAnswerIndex()
                    ),
                ];
            }

            return $feedback;
        }

        // Other question types with multiple answer options share the same approach
        foreach (array_keys($question->feedbackOBJ->getAnswerOptionsByAnswerIndex()) as $answer_index) {
            $feedback[$answer_index] = [
                'answer_index' => $answer_index,
                'question_index' => 0,
                'feedback' => $question->feedbackOBJ->getSpecificAnswerFeedbackExportPresentation(
                    $question->getId(),
                    0,
                    $answer_index
                ),
            ];
        }
        return $feedback;
    }

    /**
     * @phpstan-assert-if-true \ilAssMultiOptionQuestionFeedback $question->feedbackOBJ
     */
    private function hasSpecificFeedback(\assQuestion $question): bool
    {
        return $question->feedbackOBJ instanceof \ilAssMultiOptionQuestionFeedback
            && $question->feedbackOBJ->isSpecificAnswerFeedbackAvailable($question->getId());
    }
}
