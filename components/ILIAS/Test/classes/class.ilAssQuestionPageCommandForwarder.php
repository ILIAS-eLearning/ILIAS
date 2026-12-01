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

use ILIAS\Test\RequestDataCollector;
use ILIAS\Style\Content\Service as ContentStyle;

/**
 * Class ilTestCtrlForwarder
 *
 * @author    Björn Heyser <info@bjoernheyser.de>
 * @version    $Id$
 *
 * @package components\ILIAS/Test
 */
class ilAssQuestionPageCommandForwarder
{
    private int $question_id;

    public function __construct(
        private readonly ilObjTest $test_obj,
        private readonly ilLanguage $lng,
        private readonly ilCtrlInterface $ctrl,
        private readonly ilGlobalTemplateInterface $tpl,
        private readonly ContentStyle $content_style,
        private readonly RequestDataCollector $testrequest
    ) {
        $this->question_id = $this->testrequest->getQuestionId();
    }

    public function forward(): void
    {
        if ($this->testrequest->raw('prev_qid')) {
            $this->ctrl->setParameter($this, 'prev_qid', $this->testrequest->raw('prev_qid'));
        }

        $this->content_style->gui()->addCss(
            $this->tpl,
            $this->test_obj->getRefId()
        );

        // syntax style
        $this->tpl->setCurrentBlock("SyntaxStyle");
        $this->tpl->setVariable(
            "LOCATION_SYNTAX_STYLESHEET",
            ilObjStyleSheet::getSyntaxStylePath()
        );
        $this->tpl->parseCurrentBlock();

        if (!$this->test_obj->checkQuestionParent($this->question_id)) {
            $this->redirectAfterQuestionNotFound();
            return;
        }

        $q_gui = assQuestion::instantiateQuestionGUI($this->question_id);

        $q_gui->setRenderPurpose(assQuestionGUI::RENDER_PURPOSE_PREVIEW);
        $q_gui->setQuestionTabs();
        $question = $q_gui->getObject();
        $question->setObjId($this->test_obj->getId());
        $q_gui->setObject($question);

        if ($this->ctrl->getCmd() === 'edit'
            && $this->test_obj->evalTotalPersons() !== 0) {
            $this->tpl->setOnScreenMessage('failure', $this->lng->txt('question_is_part_of_running_test'), true);
            $this->ctrl->redirectByClass(ilAssQuestionPreviewGUI::class, ilAssQuestionPreviewGUI::CMD_SHOW);
        }

        $this->ctrl->saveParameter($this, 'q_id');
        $this->lng->loadLanguageModule('content');
        $this->ctrl->setReturnByClass(ilAssQuestionPageGUI::class, 'view');
        $this->ctrl->setReturnByClass(ilObjTestGUI::class, ilObjTestGUI::SHOW_QUESTIONS_CMD);
        $page_gui = new ilAssQuestionPageGUI($this->question_id);
        $page_gui->setFileDownloadLink(
            $this->ctrl->getLinkTargetByClass(ilObjTestGUI::class, 'downloadFile')
        );
        $page_gui->setEditPreview(true);
        $cmd = $this->ctrl->getCmd();
        if ($cmd === '') {
            $this->ctrl->setCmdClass(ilAssQuestionPageGUI::class);
            $cmd = 'preview';
            $this->ctrl->setCmd($cmd);
        }

        if (in_array($cmd, ['preview', 'view'], true)) {
            $page_gui->setEnableEditing(false);
        }

        $page_gui->setQuestionHTML([$q_gui->getObject()->getId() => $q_gui->getPreview(true)]);
        $page_gui->setTemplateTargetVar("ADM_CONTENT");
        $page_gui->setOutputMode($this->test_obj->evalTotalPersons() == 0 ? "edit" : 'preview');
        $page_gui->setHeader($question->getTitleForHTMLOutput());
        $page_gui->setPresentationTitle(
            $question->getTitle()
            . ' [' . $this->lng->txt('question_id_short')
            . ': ' . $question->getId() . ']'
        );
        $page_gui->setStyleId(
            $this->content_style
                ->domain()
                ->styleForRefId($this->test_obj->getRefId())
                ->getEffectiveStyleId()
        );

        $html = $this->ctrl->forwardCommand($page_gui);
        $this->tpl->setContent($html);
    }

    private function redirectAfterQuestionNotFound(): void
    {
        global $DIC;
        $access = $DIC->access();

        $this->tpl->setOnScreenMessage(
            ilGlobalTemplateInterface::MESSAGE_TYPE_FAILURE,
            $this->lng->txt('obj_not_found'),
            true
        );
        $this->ctrl->redirectByClass(
            ilObjTestGUI::class,
            $access->checkAccess('write', '', $this->testrequest->getRefId())
                ? ilObjTestGUI::SHOW_QUESTIONS_CMD
                : 'infoScreen'
        );
    }
}
