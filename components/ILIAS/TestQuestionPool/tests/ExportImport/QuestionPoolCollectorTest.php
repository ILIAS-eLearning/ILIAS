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

use ILIAS\Data\Factory as DataFactory;
use ILIAS\TestQuestionPool\ExportImport\Export\QuestionDataReader;
use ILIAS\TestQuestionPool\ExportImport\Export\QuestionPoolCollector;
use ILIAS\TestQuestionPool\Questions\GeneralQuestionProperties;
use ILIAS\TestQuestionPool\Questions\GeneralQuestionPropertiesRepository;

class QuestionPoolCollectorTest extends assBaseTestCase
{
    public function testQuestionPropertiesWithoutSelectionReturnsEveryQuestion(): void
    {
        $questions = $this->questions([5, 7, 9]);
        $collector = $this->collector($questions, null);

        $this->assertSame($questions, $collector->getQuestionProperties());
    }

    public function testQuestionPropertiesWithSelectionReturnsOnlyThoseQuestions(): void
    {
        $questions = $this->questions([5, 7, 9]);
        $collector = $this->collector($questions, [5, 9]);

        $this->assertSame([5, 9], array_keys($collector->getQuestionProperties()));
    }

    public function testQuestionPropertiesIgnoresIdsThatDoNotBelongToThePool(): void
    {
        $questions = $this->questions([5, 7]);
        $collector = $this->collector($questions, [7, 42]);

        $this->assertSame([7], array_keys($collector->getQuestionProperties()));
    }

    /**
     * @param list<int> $ids
     * @return array<int, GeneralQuestionProperties>
     */
    private function questions(array $ids): array
    {
        $questions = [];
        foreach ($ids as $id) {
            $question = $this->createStub(GeneralQuestionProperties::class);
            $question->method('getQuestionId')->willReturn($id);
            $questions[$id] = $question;
        }

        return $questions;
    }

    /**
     * @param array<int, GeneralQuestionProperties> $questions
     * @param list<int>|null $question_ids
     */
    private function collector(array $questions, ?array $question_ids): QuestionPoolCollector
    {
        $repository = $this->createStub(GeneralQuestionPropertiesRepository::class);
        $repository->method('getForParentObjectId')->willReturn($questions);

        return new QuestionPoolCollector(
            $repository,
            $this->createStub(QuestionDataReader::class),
            (new DataFactory())->objId(12),
            $question_ids
        );
    }
}
