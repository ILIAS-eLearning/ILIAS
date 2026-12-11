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

namespace ILIAS\TestQuestionPool\ExportImport\Import;

use ILIAS\Data\Factory as DataFactory;
use ILIAS\Data\ReferenceId;
use ILIAS\Data\UUID\Factory;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Serialize\Deserializer;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Normalize\Transformations;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Import\ImportSession;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Normalize\Envelopes\Id;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Normalize\Processors\IdMappingProcessor;
use ILIAS\TestQuestionPool\ExportImport\TransformationsBuilder;
use TestQuestionPool\ExportImport\Normalize\Processors\CollectQuestionImages;
use Psr\Log\LoggerInterface;

/**
 * Orchestrates denormalization and persistence of a question pool import.
 */
class QuestionPoolImporter
{
    public function __construct(
        private readonly TransformationsBuilder $builder,
        private readonly LoggerInterface $log,
        private readonly DataFactory $data_factory,
        private readonly QuestionsImporter $questions_importer,
        private readonly SkillAssignmentsImporter $skill_importer,
    ) {
    }

    /**
     * Import a question pool from a deserializer instance. It will import the question pool object, questions and skill
     * assignments into the database.
     */
    public function import(
        Deserializer $deserializer,
        \ilImportMapping $mapping,
        ReferenceId $parent_id,
        ImportSession $session
    ): ImportSession {
        $images_collector = new CollectQuestionImages(new Factory(), $this->data_factory->objId(0));
        $transformations = $this->builder->forImport(
            null,
            new IdMappingProcessor($mapping, 'components/ILIAS/TestQuestionPool', $this->log),
            $images_collector
        );

        $deserializer->addHandler(
            'general',
            function (array $objects) use ($transformations, $mapping, $parent_id, &$session): void {
                $normalized = array_pop($objects);
                $pool_obj_id = $session->hasTargetPoolObjId()
                    ? $this->mapToTargetPool($normalized, $transformations, $mapping, $session->targetPoolObjId())
                    : $this->importQuestionPool($normalized, $transformations, $mapping, $parent_id);
                $session = $session->withPoolObjId($pool_obj_id);
            }
        );

        $deserializer->addHandler(
            'questions',
            function (array $questions) use ($transformations, $mapping, $session): void {
                foreach ($questions as $question) {
                    $this->questions_importer->importQuestion(
                        $question,
                        $transformations,
                        $mapping,
                        $session->selectedQuestionIds()
                    );
                }
            }
        );

        $deserializer->addHandler(
            'skill_assignments',
            function (array $assignments) use ($transformations, $mapping, &$session): void {
                $result = $this->skill_importer->import(
                    $assignments,
                    $session->installId(),
                    $transformations,
                    $mapping,
                );
                $session = $session->withSkillAssignments($result);
            }
        );

        $deserializer->process();

        $this->questions_importer->importQuestionImages(
            $session->poolObjId(),
            $mapping,
            $session,
            $images_collector
        );

        return $session;
    }

    /**
     * Finalize the import after all dependencies have been imported.
     * It will replace the old question ids with the new question ids in the question pages.
     */
    public function finalize(\ilImportMapping $mapping): void
    {
        $this->questions_importer->finalizeQuestionPages($mapping);
    }

    private function importQuestionPool(
        array $normalized,
        Transformations $transformations,
        \ilImportMapping $mapping,
        ReferenceId $parent_id
    ): int {
        $pool_object = $transformations->denormalize($normalized, \ilObjQuestionPool::class);
        $old_pool_id = $pool_object->getId();

        $pool_object->setTitle($pool_object->getTitle());
        $new_pool_id = $pool_object->create(true);
        $pool_object->getObjectProperties()->storePropertyIsOnline(
            $pool_object->getObjectProperties()->getPropertyIsOnline()->withOffline()
        );
        $pool_object->saveToDb();

        $pool_object->createReference();
        $pool_object->putInTree($parent_id->toInt());
        $pool_object->setPermissions($parent_id->toInt());

        $this->mapPool($mapping, $old_pool_id, $new_pool_id);
        $mapping->addMapping('components/ILIAS/MetaData', 'md', "{$old_pool_id}:0:qpl", "{$new_pool_id}:0:qpl");

        return $new_pool_id;
    }

    private function mapToTargetPool(
        array $normalized,
        Transformations $transformations,
        \ilImportMapping $mapping,
        int $target_pool_id
    ): int {
        $this->mapPool(
            $mapping,
            $this->readPoolObjectId($normalized, $transformations),
            $target_pool_id
        );

        return $target_pool_id;
    }

    private function mapPool(\ilImportMapping $mapping, int $old_pool_id, int $new_pool_id): void
    {
        $mapping->addMapping('components/ILIAS/TestQuestionPool', 'qpl', (string) $old_pool_id, (string) $new_pool_id);
        $mapping->addMapping('components/ILIAS/TestQuestionPool', 'object', (string) $old_pool_id, (string) $new_pool_id);
    }

    /**
     * Unpacks the id envelope directly, because denormalizing it would report the unmapped id as unresolved.s
     */
    private function readPoolObjectId(array $normalized, Transformations $transformations): int
    {
        $obj_id = Id::pack($normalized['obj_id'], $transformations)->getId();
        if (!is_int($obj_id)) {
            throw new \RuntimeException('Question pool export has no object id');
        }

        return $obj_id;
    }
}
