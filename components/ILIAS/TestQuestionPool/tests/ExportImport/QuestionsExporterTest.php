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

use ILIAS\Export\ExportHandler\I\Consumer\ExportConfig\CollectionInterface as ExportConfig;
use ILIAS\Export\ExportHandler\I\Target\HandlerInterface as ExportTarget;
use ILIAS\Refinery\Factory as Refinery;
use ILIAS\TestQuestionPool\ExportImport\Export\QuestionDataReader;
use ILIAS\TestQuestionPool\ExportImport\Export\QuestionsExporter;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Export\ExportContext;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Normalize\Envelopes\Id;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Normalize\Processors\NormalizeCarry;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Normalize\Transformations;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Queue\Processor;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Queue\Queue;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Serialize\Serializer;
use ILIAS\TestQuestionPool\ExportImport\Normalize\Envelopes\Feedback;

class QuestionsExporterTest extends assBaseTestCase
{
    public function testExportAppendsEveryCollectedQuestionAndRegistersPageDependencies(): void
    {
        $exporter = $this->buildExporter([
            $this->buildQuestion(assSingleChoice::class, 5),
            $this->buildQuestion(assSingleChoice::class, 7),
        ]);
        [$serializer, $appended] = $this->buildSerializer();
        $context = $this->buildContext($serializer, $this->buildTransformations());

        $exporter->export([], $context);

        $this->assertSame(
            [
                ['question', ['id' => 5, 'feedback' => 'normalized']],
                ['question', ['id' => 7, 'feedback' => 'normalized']],
            ],
            $appended->getArrayCopy()
        );
        $this->assertSame(
            [
                [
                    'component' => 'components/ILIAS/COPage',
                    'entity' => 'pg',
                    'ids' => ['qpl:5', 'qpl:7'],
                ]
            ],
            $context->getDependencies()
        );
    }

    public function testExportAddsAdditionalDataOfTheCallback(): void
    {
        $exporter = $this->buildExporter([$this->buildQuestion(assSingleChoice::class, 5)]);
        [$serializer, $appended] = $this->buildSerializer();

        $exporter->export(
            [],
            $this->buildContext($serializer, $this->buildTransformations()),
            static fn(assQuestion $question): array => ['sequence' => $question->getId() + 1]
        );

        $this->assertSame(
            [
                [
                    'question',
                    [
                        'id' => 5,
                        'feedback' => 'normalized',
                        'sequence' => 6
                    ]
                ]
            ],
            $appended->getArrayCopy()
        );
    }

    public function testExportAddsFormulaDataOnlyForFormulaQuestions(): void
    {
        $exporter = $this->buildExporter([
            $this->buildQuestion(assSingleChoice::class, 5),
            $this->buildQuestion(assFormulaQuestion::class, 6),
        ]);
        [$serializer, $appended] = $this->buildSerializer();

        $exporter->export(
            [],
            $this->buildContext($serializer, $this->buildTransformations())
        );

        $exported = $appended->getArrayCopy();
        $this->assertArrayNotHasKey('formula_data', $exported[0][1]);
        $this->assertSame(
            ['categories' => [], 'base_units' => [], 'units' => []],
            $exported[1][1]['formula_data']
        );
    }

    /**
     * @param list<assQuestion> $questions
     */
    private function buildExporter(array $questions): QuestionsExporter
    {
        $reader = $this->createStub(QuestionDataReader::class);
        $reader->method('questionObjects')->willReturnCallback(
            static function () use ($questions): Generator {
                yield from $questions;
            }
        );
        $reader->method('feedback')->willReturn(new Feedback(new Id(), '', ''));
        $reader->method('unitsAndCategories')->willReturn(
            ['categories' => [], 'base_units' => [], 'units' => []]
        );

        return new QuestionsExporter($reader);
    }

    private function buildTransformations(): Transformations
    {
        $processor = new class () implements Processor {
            public function process(object $carry): void
            {
                if (!($carry instanceof NormalizeCarry)) {
                    return;
                }

                $value = $carry->value();
                $carry->setResult(
                    $value instanceof assQuestion ? ['id' => $value->getId()] : 'normalized'
                );
            }
        };

        return new Transformations(
            $this->createStub(Refinery::class),
            new Queue($processor),
            new Queue()
        );
    }

    private function buildContext(Serializer $serializer, Transformations $transformations): ExportContext
    {
        $context = new ExportContext(
            $this->createStub(ExportTarget::class),
            $this->createStub(ExportConfig::class)
        );
        $context->setSerializer($serializer);
        $context->setTransformations($transformations);

        return $context;
    }

    private function buildQuestion(string $class, int $id): assQuestion
    {
        $question = $this->createStub($class);
        $question->method('getId')->willReturn($id);

        return $question;
    }

    /**
     * @return array{Serializer, ArrayObject}
     */
    private function buildSerializer(): array
    {
        $appended = new ArrayObject();
        $serializer = $this->createStub(Serializer::class);
        $serializer->method('append')->willReturnCallback(
            static function (string $name, array $data) use ($appended): void {
                $appended->append([$name, $data]);
            }
        );

        return [$serializer, $appended];
    }
}
