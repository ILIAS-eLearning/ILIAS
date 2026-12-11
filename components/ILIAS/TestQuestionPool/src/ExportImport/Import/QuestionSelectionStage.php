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
use ILIAS\TestQuestionPool\ExportImport\Foundation\Import\StageResult;
use ILIAS\TestQuestionPool\ExportImport\Foundation\Serialize\XmlDeserializer;
use ILIAS\UI\Component\Input\Container\Form\Form;
use ILIAS\UI\Component\Panel\Standard as StandardPanel;
use ILIAS\UI\Factory as UIFactory;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;

/**
 * Second stage of the question pool import process. It displays the list of questions found in the imported file and
 * allows the user to select the questions to import.
 */
class QuestionSelectionStage implements ImportStage
{
    private array $old_export_question_types = [
        'ORDERING QUESTION' => \ilQTIItem::QT_ORDERING,
        'KPRIM CHOICE QUESTION' => \ilQTIItem::QT_KPRIM_CHOICE,
        'LONG MENU QUESTION' => \ilQTIItem::QT_LONG_MENU,
        'SINGLE CHOICE QUESTION' => \ilQTIItem::QT_MULTIPLE_CHOICE_SR,
        'MULTIPLE CHOICE QUESTION' => \ilQTIItem::QT_MULTIPLE_CHOICE_MR,
        'MATCHING QUESTION' => \ilQTIItem::QT_MATCHING,
        'CLOZE QUESTION' => \ilQTIItem::QT_CLOZE,
        'IMAGE MAP QUESTION' => \ilQTIItem::QT_IMAGEMAP,
        'TEXT QUESTION' => \ilQTIItem::QT_TEXT,
        'NUMERIC QUESTION' => \ilQTIItem::QT_NUMERIC,
        'TEXTSUBSET QUESTION' => \ilQTIItem::QT_TEXTSUBSET
    ];

    public function __construct(
        private readonly Language $lng,
        private readonly LoggerInterface $log,
        private readonly \ilComponentFactory $component_factory,
        private readonly UIFactory $ui_factory,
        private readonly ServerRequestInterface $request,
        private readonly string $form_action,
        private readonly string $title,
    ) {
    }

    public function getIdentifier(): string
    {
        return 'question_selection';
    }

    public function getLabel(): ?string
    {
        return $this->lng->txt('qpl_import_step_select');
    }

    public function getDescription(): ?string
    {
        return '';
    }

    public function process(ImportSession $session): StageResult
    {
        $question_ids = $this->readSubmittedQuestionIds($session);
        if ($question_ids !== null) {
            return StageResult::completedSuccessfully(
                $this->withSelectedQuestionIds($session, $question_ids)
            );
        }

        return $this->requestQuestionSelection($session);
    }

    /**
     * @return list<int|string>|null null if no valid selection has been submitted yet
     */
    private function readSubmittedQuestionIds(ImportSession $session): ?array
    {
        $selectable_question_ids = $session->selectableQuestionIds();
        if ($selectable_question_ids === []) {
            return null;
        }

        $data = $this->buildSelectQuestionsForm(
            array_combine(
                $selectable_question_ids,
                array_map('strval', $selectable_question_ids)
            )
        )->withRequest($this->request)->getData();

        if (
            !is_array($data)
            || !isset($data['selected_questions'])
            || !is_array($data['selected_questions'])
        ) {
            return null;
        }

        return $data['selected_questions'];
    }

    /**
     * @param list<int|string> $selected_question_ids
     */
    private function withSelectedQuestionIds(ImportSession $session, array $selected_question_ids): ImportSession
    {
        if ($session->isLegacyImport()) {
            return $session->withSelectedQuestionIdsLegacy(array_map('strval', $selected_question_ids));
        }

        return $session->withSelectedQuestionIds(array_map('intval', $selected_question_ids));
    }

    private function requestQuestionSelection(ImportSession $session): StageResult
    {
        $options = $session->isLegacyImport()
            ? $this->readQuestionsFromQTI($session)
            : $this->readQuestions($session);

        if ($options === []) {
            $this->log->error('No questions found in import file');
            return StageResult::error($session, $this->lng->txt('qpl_import_no_items'));
        }

        return StageResult::requiresUserInteraction(
            $session->withSelectableQuestionIds(array_keys($options)),
            [$this->buildSelectQuestionsPanel($options)]
        );
    }

    /**
     * @return array<int|string, string> question id => label
     */
    private function readQuestions(ImportSession $session): array
    {
        $options = [];

        $deserializer = XmlDeserializer::fromFile($session->componentImportFile());

        $deserializer->addHandler(
            'questions',
            function (array $questions) use (&$options): void {
                foreach ($questions as $question) {
                    if (!isset($question['title']) || !isset($question['type'])) {
                        continue;
                    }

                    $raw_id = $question['id'];
                    $id = is_array($raw_id) ? (string) ($raw_id['id'] ?? '') : (string) $raw_id;
                    $options[$id] = "{$question['title']} ({$this->getLabelForQuestionType($question['type'])})";
                }
            }
        );
        $deserializer->process();

        return $options;
    }

    /**
     * @return array<string, string> QTI item ident => label
     *
     * @deprecated This method is only used for legacy imports and will be removed with further ILIAS versions.
     */
    private function readQuestionsFromQTI(ImportSession $session): array
    {
        $parser = new \ilQTIParser(
            $session->importBaseDir(),
            $session->legacyQtiFile(),
            \ilQTIParser::IL_MO_VERIFY_QTI,
            0
        );
        $parser->startParsing();

        $options = [];
        foreach ($parser->getFoundItems() as $item) {
            $options[$item['ident']] = "{$item['title']} ({$this->getLabelForQuestionType($item['type'])})";
        }

        return $options;
    }

    /**
     * @param array<int|string, string> $options
     */
    private function buildSelectQuestionsPanel(array $options): StandardPanel
    {
        return $this->ui_factory->panel()->standard(
            $this->title,
            [
                $this->ui_factory->legacy()->content($this->lng->txt('qpl_import_verify_found_questions')),
                $this->buildSelectQuestionsForm($options)
            ]
        );
    }

    /**
     * @param array<int|string, string> $options
     */
    private function buildSelectQuestionsForm(array $options): Form
    {
        $input = $this->ui_factory->input()->field()->multiSelect(
            $this->lng->txt('questions'),
            $options
        )->withValue(array_keys($options));

        return $this->ui_factory->input()->container()->form()->standard(
            $this->form_action,
            ['selected_questions' => $input]
        )->withSubmitLabel($this->lng->txt('import'));
    }

    private function getLabelForQuestionType(string $type): string
    {
        if ($this->lng->exists($type)) {
            return $this->lng->txt($type);
        }

        /**
         * @todo Remove with ILIAS 12: This is here for backward compatibility.
         * As we support the import of a previous version this should go with
         * ILIAS 11, but being generous: ILIAS 12 it is.
         */
        if (array_key_exists($type, $this->old_export_question_types)) {
            return $this->lng->txt($this->old_export_question_types[$type]);
        }
        return $this->getLabelForPluginQuestionTypes($type);
    }

    private function getLabelForPluginQuestionTypes(string $type): string
    {
        foreach ($this->component_factory->getActivePluginsInSlot('qst') as $plugin) {
            if ($plugin->getQuestionType() === $type) {
                return $plugin->getQuestionTypeTranslation();
            }
        }
        return $type;
    }
}
