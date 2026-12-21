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

use ILIAS\Language\Language;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Import\ImportStage;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Import\ImportSession;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Import\ImportSessionRepository;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Import\StageResult;
use ILIAS\TestQuestionPool\RequestDataCollector;

/**
 * Final stage of the question pool import process. Imports the question pool object and all its questions and other
 * dependencies using `\ilImport`. It will delegate the import to the `ilTestQuestionPoolImporter` class.
 */
class PersistStage implements ImportStage
{
    public function __construct(
        private readonly Language $lng,
        private readonly RequestDataCollector $request_data_collector,
        private readonly ImportSessionRepository $session
    ) {
    }

    public function getIdentifier(): string
    {
        return 'persist';
    }

    public function getLabel(): ?string
    {
        return $this->lng->txt('qpl_import_step_persist');
    }

    public function getDescription(): ?string
    {
        return '';
    }

    public function process(ImportSession $session): StageResult
    {
        if (
            $session->isLegacyImport()
            && !file_exists($session->importBaseDir() . DIRECTORY_SEPARATOR . 'manifest.xml')
        ) {
            return $this->processLegacyExportWithoutManifest($session);
        }

        $importer = new \ilImport($this->request_data_collector->getRefId());
        if ($session->hasTargetPoolObjId()) {
            $this->keepExistingPool($importer);
        }
        $importer->importObject(
            null,
            $session->fileToImport(),
            basename($session->fileToImport()),
            'qpl',
            'components/ILIAS/TestQuestionPool',
            true,
        );

        return $this->completeWithUpdatedSession();
    }

    private function keepExistingPool(\ilImport $importer): void
    {
        $importer->addSkipImporter('components/ILIAS/ILIASObject');
        $importer->addSkipImporter('components/ILIAS/MetaData');
        $importer->addSkipImporter('components/ILIAS/Taxonomy');
    }

    /**
     * `\ilImport` requires a manifest, so legacy exports without one are passed to the legacy importer directly.
     *
     * @deprecated This method is only used for legacy imports and will be removed with further ILIAS versions.
     */
    private function processLegacyExportWithoutManifest(ImportSession $session): StageResult
    {
        $import_name = basename($session->importBaseDir());
        $old_pool_obj_id = substr($import_name, strrpos($import_name, '_') + 1);

        $mapping = new \ilImportMapping();
        $importer = new \ilTestQuestionPoolLegacyImporter();
        $importer->setInstallId((string) $session->installId());
        $importer->importXmlRepresentation('qpl', $old_pool_obj_id, '', $mapping);
        $importer->finalProcessing($mapping);

        return $this->completeWithUpdatedSession();
    }

    private function completeWithUpdatedSession(): StageResult
    {
        // Context is updated by the QuestionPoolImporter so we need to reload it
        return StageResult::completedSuccessfully($this->session->getSession());
    }
}
