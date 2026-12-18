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

use ILIAS\TestQuestionPool\ExportImport\Foundation\Export\ExportContext;
use ILIAS\TestQuestionPool\Questions\GeneralQuestionProperties;

class QuestionsExporter
{
    public function __construct(private readonly QuestionDataReader $question_data)
    {
    }

    /**
     * Normalizes the given questions and appends them to the serializer of the context. It also registers the
     * dependencies of the questions at the context.
     *
     * @param array<int, GeneralQuestionProperties> $question_properties
     * @param (\Closure(\assQuestion): array<string, mixed>)|null $additional_data_provider Returns additional data to
     *        be exported with a question, e.g. the position of the question in a test.
     */
    public function export(
        array $question_properties,
        ExportContext $context,
        ?\Closure $additional_data_provider = null
    ): void {
        $transformations = $context->transformations();
        $serializer = $context->serializer();

        foreach ($this->question_data->questionObjects($question_properties) as $question) {
            $normalized = [
                ... $transformations->normalize($question),
                'feedback' => $transformations->normalize($this->question_data->feedback($question)),
            ];

            if ($additional_data_provider !== null) {
                $additional_data = $additional_data_provider($question);
                $normalized = [...$normalized, ...$additional_data];
            }

            if ($question instanceof \assFormulaQuestion) {
                $normalized['formula_data'] = $transformations->normalize(
                    $this->question_data->unitsAndCategories($question->getId())
                );
            }

            $serializer->append('question', $normalized);
            $context->addDependency(
                'components/ILIAS/COPage',
                'pg',
                ["qpl:{$question->getId()}"]
            );
        }
    }
}
