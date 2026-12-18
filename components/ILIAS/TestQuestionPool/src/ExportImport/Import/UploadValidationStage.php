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

use ILIAS\Filesystem\Stream\Streams;
use ILIAS\Filesystem\Util\Archive\Archives;
use ILIAS\Filesystem\Util\Archive\UnzipOptions;
use ILIAS\Language\Language;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Import\ImportStage;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Import\ImportSession;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Import\StageResult;
use Psr\Log\LoggerInterface;

/**
 * First stage of the question pool import pipeline. Receives the uploaded file path from the context, extracts ZIP
 * archives, locates the manifest/XML files, and validates the basic structure before advancing.
 */
class UploadValidationStage implements ImportStage
{
    private const string IMPORT_TEMP_DIR = CLIENT_DATA_DIR . DIRECTORY_SEPARATOR . 'temp';

    public function __construct(
        private readonly Archives $archives,
        private readonly Language $lng,
        private readonly LoggerInterface $log,
        private readonly string $component
    ) {
    }

    public function getIdentifier(): string
    {
        return 'upload_and_validate';
    }

    public function getLabel(): ?string
    {
        return $this->lng->txt('upload');
    }

    public function getDescription(): ?string
    {
        return '';
    }

    public function process(ImportSession $session): StageResult
    {
        if (
            !$session->hasFileToImport()
            || !is_file($session->fileToImport())
            || !str_ends_with(strtolower($session->fileToImport()), '.zip')
        ) {
            $this->log->error("Invalid import file: {$session->fileToImport()}");
            return StageResult::error($session, $this->lng->txt('obj_import_file_error'));
        }

        $subdir = basename($session->fileToImport(), '.zip');
        $import_base_dir = self::IMPORT_TEMP_DIR . DIRECTORY_SEPARATOR . $subdir;

        $options = (new UnzipOptions())->withZipOutputPath(self::IMPORT_TEMP_DIR);
        $handle = fopen($session->fileToImport(), 'r');
        $unzip = $this->archives->unzip(Streams::ofResource($handle), $options);
        $unzip->extract();

        $manifest_file = $import_base_dir . DIRECTORY_SEPARATOR . 'manifest.xml';
        if (!is_file($manifest_file)) {
            return $this->processLegacyExportWithoutManifest($session, $import_base_dir);
        }

        $manifest = new \ilManifestParser($manifest_file);
        $export_file = array_find(
            $manifest->getExportFiles(),
            fn(array $file): bool => $file['component'] === $this->component
        );

        if ($export_file === null) {
            $this->log->error("No export file found for component: {$this->component}");
            return StageResult::error($session, $this->lng->txt('obj_import_file_error'));
        }

        $component_import_file = $import_base_dir . DIRECTORY_SEPARATOR . $export_file['path'];

        return StageResult::completedSuccessfully(
            $session
                ->withComponentImportFile($component_import_file)
                ->withImportBaseDir($import_base_dir)
                ->withInstallId((int) $manifest->getInstallId())
        );
    }

    /**
     * Question exports of ILIAS 11 and earlier (e.g. "Export" of selected questions) only contain the legacy
     * question pool XML and QTI files, but no manifest. The install id is taken from the export file name
     * (`<timestamp>__<install_id>__qpl_<obj_id>`).
     *
     * @deprecated This method is only used for legacy imports and will be removed with further ILIAS versions.
     */
    private function processLegacyExportWithoutManifest(ImportSession $session, string $import_base_dir): StageResult
    {
        $import_name = basename($import_base_dir);
        $xml_file = $import_base_dir . DIRECTORY_SEPARATOR . "{$import_name}.xml";
        $qti_file = $import_base_dir . DIRECTORY_SEPARATOR . str_replace('_qpl_', '_qti_', $import_name) . '.xml';

        if (
            !preg_match('/^\d+__(\d+)__qpl_\d+$/', $import_name, $matches)
            || !is_file($xml_file)
            || !is_file($qti_file)
        ) {
            $this->log->error("Neither a manifest nor a legacy export found in: {$import_base_dir}");
            return StageResult::error($session, $this->lng->txt('obj_import_file_error'));
        }

        return StageResult::completedSuccessfully(
            $session
                ->withImportBaseDir($import_base_dir)
                ->withInstallId((int) $matches[1])
        );
    }
}
