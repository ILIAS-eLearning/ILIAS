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

/**
 * Class ilTestCtrlForwarder
 *
 * @author    Björn Heyser <info@bjoernheyser.de>
 * @version    $Id$
 *
 * @package    Modules/Test
 */
class ilAssQuestionPageCommandForwarder
{
    private \ILIAS\TestQuestionPool\QuestionInfoService $questioninfo;

    protected ?ilObjTest $testObj;

    protected \ILIAS\Test\InternalRequestService $testrequest;

    protected ilCtrl $ctrl;

    protected ilLanguage $lng;

    protected ilAccess $access;

    protected ilGlobalTemplateInterface $main_template;

    public function __construct()
    {
        global $DIC;
        $this->ctrl = $DIC->ctrl();
        $this->lng = $DIC->language();
        $this->access = $DIC->access();
        $this->main_template = $DIC->ui()->mainTemplate();
    }

    public function getTestObj(): ?ilObjTest
    {
        return $this->testObj;
    }

    public function setTestObj(ilObjTest $testObj): void
    {
        $this->testObj = $testObj;
    }

    public function forward(): void
    {
        /* @var ILIAS\DI\Container $DIC */
        global $DIC;
        $ctrl = $DIC->ctrl();
        $main_template = $DIC->ui()->mainTemplate();
        $lng = $DIC->language();
        $this->questioninfo = $DIC->testQuestionPool()->questionInfo();

        $this->testrequest = $DIC->test()->internal()->request();

        //echo $_REQUEST['prev_qid'];
        if ($this->testrequest->raw('prev_qid')) {
            $ctrl->setParameter($this, 'prev_qid', $this->testrequest->raw('prev_qid'));
        }

        $main_template->setCurrentBlock("ContentStyle");
        $main_template->setVariable(
            "LOCATION_CONTENT_STYLESHEET",
            ilObjStyleSheet::getContentStylePath(0)
        );
        $main_template->parseCurrentBlock();

        // syntax style
        $main_template->setCurrentBlock("SyntaxStyle");
        $main_template->setVariable(
            "LOCATION_SYNTAX_STYLESHEET",
            ilObjStyleSheet::getSyntaxStylePath()
        );
        $main_template->parseCurrentBlock();

        $question_id = $this->testrequest->getQuestionId();
        if (!$this->getTestObj()->checkQuestionParent($question_id)) {
            $this->redirectAfterQuestionNotFound();
            return;
        }

        $q_gui = assQuestion::instantiateQuestionGUI($question_id);

        $q_gui->setRenderPurpose(assQuestionGUI::RENDER_PURPOSE_PREVIEW);
        $q_gui->setQuestionTabs();
        $q_gui->outAdditionalOutput();
        $q_gui->object->setObjId($this->getTestObj()->getId());
        $question = &$q_gui->object;

        if ($ctrl->getCmd() === 'edit' && $this->questioninfo->isInActiveTest($question_id)) {
            $main_template->setOnScreenMessage('failure', $lng->txt("question_is_part_of_running_test"));
            $ctrl->redirectByClass('ilAssQuestionPreviewGUI', ilAssQuestionPreviewGUI::CMD_SHOW);
        }

        $ctrl->saveParameter($this, "q_id");
        $lng->loadLanguageModule("content");
        $ctrl->setReturnByClass("ilAssQuestionPageGUI", "view");
        $ctrl->setReturnByClass("ilObjTestGUI", "questions");
        $page_gui = new ilAssQuestionPageGUI($question_id);

        $page_gui->setEditPreview(true);
        $cmd = $ctrl->getCmd();
        if ($cmd === '') {
            $ctrl->setCmdClass(get_class($page_gui));
            $cmd = 'preview';
            $ctrl->setCmd($cmd);
        }

        if (in_array($cmd, ['preview', 'view'], true)) {
            $page_gui->setEnableEditing(false);
        }

        $page_gui->setQuestionHTML(array($q_gui->object->getId() => $q_gui->getPreview(true)));
        $page_gui->setTemplateTargetVar("ADM_CONTENT");
        $page_gui->setOutputMode($this->getTestObj()->evalTotalPersons() == 0 ? "edit" : 'preview');
        $page_gui->setHeader($question->getTitleForHTMLOutput());
        $page_gui->setPresentationTitle($question->getTitleForHTMLOutput() . ' [' . $lng->txt('question_id_short') . ': ' . $question->getId() . ']');

        $html = $ctrl->forwardCommand($page_gui);
        $main_template->setContent($html);
    }

    private function redirectAfterQuestionNotFound(): void
    {
        $this->main_template->setOnScreenMessage(
            ilGlobalTemplateInterface::MESSAGE_TYPE_FAILURE,
            $this->lng->txt('obj_not_found'),
            true
        );
        $this->ctrl->redirectByClass(
            ilObjTestGUI::class,
            $this->access->checkAccess('write', '', $this->testrequest->getRefId()) ? 'questions' : 'infoScreen'
        );
    }
}
