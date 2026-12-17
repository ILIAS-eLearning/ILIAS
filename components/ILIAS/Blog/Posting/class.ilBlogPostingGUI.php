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

use ILIAS\Blog\StandardGUIRequest;
use ILIAS\Repository\Profile\ProfileGUI;
use ILIAS\MetaData\Services\ServicesInterface as LOMServices;
use ILIAS\Blog\Posting\PostingManager;
use ILIAS\Blog\InternalDomainService;
use ILIAS\Blog\InternalGUIService;
use ILIAS\Blog\ReadingTime\ReadingTimeManager;

/**
 * Class ilBlogPosting GUI class
 * @author Jörg Lützenkirchen <luetzenkirchen@leifos.com>
 * @ilCtrl_Calls ilBlogPostingGUI: ilPageEditorGUI, ilEditClipboardGUI
 * @ilCtrl_Calls ilBlogPostingGUI: ilRatingGUI, ILIAS\User\Profile\PublicProfileGUI, ilPageObjectGUI, ilCommentGUI
 */
class ilBlogPostingGUI extends ilPageObjectGUI
{
    protected InternalDomainService $domain;
    protected InternalGUIService $blog_gui;
    protected ProfileGUI $profile_gui;
    protected \ILIAS\Notes\Service $notes;
    protected ReadingTimeManager $reading_time_manager;
    protected StandardGUIRequest $blog_request;
    protected ilTabsGUI $tabs;
    protected ilLocatorGUI $locator;
    protected ilSetting $settings;
    protected LOMServices $lom_services;
    protected ilToolbarGUI $toolbar;
    protected int $node_id;
    protected PostingManager $posting_manager;
    protected \ILIAS\COPage\Page\PageManagerInterface $page_manager;
    protected ?object $access_handler = null;
    protected bool $enable_public_notes = false;
    protected bool $may_contribute = false;
    protected bool $fetchall = false;
    protected int $blpg = 0;
    protected string $term = "";
    public bool $add_date = false;

    public function __construct(
        int $a_node_id,
        ?object $a_access_handler = null,
        int $a_id = 0,
        int $a_old_nr = 0,
        bool $a_enable_public_notes = true,
        bool $a_may_contribute = true,
        int $a_style_sheet_id = 0
    ) {
        global $DIC;

        $service = $DIC->blog()->internal();
        $this->domain = $service->domain();
        $this->blog_gui = $DIC->blog()->internal()->gui();

        $this->tabs = $this->blog_gui->tabs();
        $this->locator = $this->blog_gui->locator();
        $this->settings = $this->domain->settings();
        $this->user = $this->domain->user();
        $tpl = $this->blog_gui->ui()->mainTemplate();
        $lng = $this->domain->lng();
        $this->blog_request = $this->blog_gui->standardRequest();
        $this->lom_services = $DIC->learningObjectMetadata();

        $lng->loadLanguageModule("blog");

        $this->node_id = $a_node_id;
        $this->access_handler = $a_access_handler;
        $this->enable_public_notes = $a_enable_public_notes;

        parent::__construct("blp", $a_id, $a_old_nr);

        // needed for notification
        $this->getBlogPosting()->setBlogNodeId($this->node_id, $this->isInWorkspace());
        $this->getBlogPosting()->getPageConfig()->setEditLockSupport(!$this->isInWorkspace());

        // #11151
        $this->may_contribute = $a_may_contribute;
        $this->setEnableEditing($a_may_contribute);

        // content style

        $tpl->setCurrentBlock("SyntaxStyle");
        $tpl->setVariable(
            "LOCATION_SYNTAX_STYLESHEET",
            ilObjStyleSheet::getSyntaxStylePath()
        );
        $tpl->parseCurrentBlock();

        // needed for editor
        $this->setStyleId($a_style_sheet_id);

        $this->blpg = $this->blog_request->getBlogPage();
        $this->fetchall = $this->blog_request->getFetchAll();
        $this->term = $this->blog_request->getTerm();

        $this->reading_time_manager = new ReadingTimeManager();
        $this->notes = $DIC->notes();
        $this->profile_gui = $DIC->blog()->internal()->gui()->profile();
        $this->posting_manager = $DIC->blog()->internal()->domain()->posting();
        $this->page_manager = $this->domain->pageManager();
        $this->toolbar = $DIC->toolbar();
    }

    public function executeCommand(): string
    {
        $ilCtrl = $this->ctrl;
        $ilLocator = $this->locator;
        $tpl = $this->tpl;

        $next_class = $ilCtrl->getNextClass($this);

        $posting = $this->getBlogPosting();
        $ilCtrl->setParameter($this, "blpg", $posting->getId());

        switch ($next_class) {
            case "ilcommentgui":
                // $this->getTabs();
                // $ilTabs->setTabActive("pg");
                return $this->previewFullscreen();

            default:
                if ($ilCtrl->getCmd() === "deactivatePageToList") {
                    $this->tpl->setOnScreenMessage('success', $this->lng->txt("blog_draft_info"), true);
                } elseif ($ilCtrl->getCmd() === "activatePageToList") {
                    $this->tpl->setOnScreenMessage('success', $this->lng->txt("blog_new_posting_info"), true);
                }
                $this->setPresentationTitle($posting->getTitle());

                $tpl->setTitle(ilObject::_lookupTitle($this->getBlogPosting()->getBlogId()) . ": " . // #15017
                    $posting->getTitle());
                $tpl->setTitleIcon(
                    ilUtil::getImagePath("standard/icon_blog.svg"),
                    $this->lng->txt("obj_blog")
                ); // #12879

                $ilLocator->addItem(
                    $posting->getTitle(),
                    $ilCtrl->getLinkTarget($this, "preview")
                );
                return parent::executeCommand();
        }
    }

    public function setBlogPosting(ilBlogPosting $a_posting): void
    {
        $this->setPageObject($a_posting);
    }

    public function getBlogPosting(): ilBlogPosting
    {
        /** @var ilBlogPosting $bp */
        $bp = $this->getPageObject();
        return $bp;
    }

    protected function checkAccess(string $a_cmd): bool
    {
        if ($a_cmd === "contribute") {
            return $this->may_contribute;
        }
        return $this->access_handler->checkAccess($a_cmd, "", $this->node_id);
    }

    public function preview(
        ?string $a_mode = null
    ): string {
        $ilCtrl = $this->ctrl;
        $tpl = $this->tpl;
        $ilSetting = $this->settings;

        $toolbar = $this->toolbar;
        $append = "";

        $this->getBlogPosting()->increaseViewCnt();

        $wtpl = new ilTemplate(
            "tpl.blog_page_view_main_column.html",
            true,
            true,
            "components/ILIAS/Blog"
        );

        // page commands
        if (!$a_mode) {
            if (!$this->getEnableEditing()) {
                $this->ctrl->redirect($this, "previewFullscreen");
            }
        } else {
            $callback = array($this, "observeNoteAction");

            // notes

            $may_delete_comments = ($this->checkAccess("contribute") &&
                $ilSetting->get("comments_del_tutor", '1'));

            //$wtpl->setVariable("TOOLBAR", $toolbar->getHTML());

            $wtpl->setVariable("NOTES", $this->getNotesHTML(
                $this->getBlogPosting(),
                false,
                $this->enable_public_notes,
                $may_delete_comments,
                $callback,
                false,
                !$this->isInWorkspace()
            ));
        }
        // permanent link
        $ref_id = $this->isInWorkspace()
            ? 0
            : $this->node_id;
        $wsp_id = $this->isInWorkspace()
            ? $this->node_id
            : 0;
        $this->blog_gui->permanentLink($ref_id, $wsp_id)->setPermanentLink($this->blpg);

        $wtpl->setVariable("PAGE", parent::preview());

        $tpl->setLoginTargetPar("blog_" . $this->node_id . $append);

        $ilCtrl->setParameter($this, "blpg", $this->getBlogPosting()->getId());

        return $wtpl->get();
    }


    /**
     * Needed for portfolio/blog handling
     */
    public function previewFullscreen(): string
    {
        $this->add_date = true;
        return $this->preview("fullscreen");
    }

    public function showPage(
        string $a_title = ""
    ): string {
        $this->setTemplateOutput(false);

        $this->setPresentationTitle("");
        if (!$this->getAbstractOnly() && !$this->showPageHeading()) {
            if ($a_title !== "") {
                $this->setPresentationTitle($a_title);
            } else {
                $this->setPresentationTitle($this->getBlogPosting()->getTitle());
            }
        }
        $this->getBlogPosting()->increaseViewCnt();
        return parent::showPage();
    }

    /**
     * Is current page part of personal workspace blog?
     */
    protected function isInWorkspace(): bool
    {
        $class = '';
        if (is_object($this->access_handler)) {
            $class = get_class($this->access_handler);
        }

        return (bool) stristr($class, "workspace");
    }

    /**
     * Finalizing output processing
     */
    public function postOutputProcessing(
        string $a_output
    ): string {
        // #8626/#9370
        if ($this->showPageHeading()) {
            $a_output = $this->getPageHeading() . $a_output;
        }

        return $a_output;
    }

    protected function showPageHeading(): bool
    {
        if (!$this->getAbstractOnly() && $this->add_date) {
            return true;
        }

        return false;
    }

    /**
     * Get page heading
     * see also https://docu.ilias.de/goto_docu_wiki_wpage_5793_1357.html
     * the presentation heading has a defined layout, title is not from page content
     */
    protected function getPageHeading(): string
    {
        $author = "";
        if (!$this->isInWorkspace()) {
            $authors = array();
            $author_id = $this->getBlogPosting()->getAuthor();
            if ($author_id) {
                $authors[] = $this->profile_gui->getNamePresentation($author_id);
            }

            foreach ($this->page_manager->getPageContributors("blp", $this->getBlogPosting()->getId()) as $editor) {
                if ($editor["user_id"] != $author_id) {
                    $authors[] = $this->profile_gui->getNamePresentation($editor["user_id"]);
                }
            }

            if ($authors) {
                $author = implode(", ", $authors) . " - ";
            }
        }
        $rel = ilDatePresentation::useRelativeDates();
        ilDatePresentation::setUseRelativeDates(true);
        $tpl = new ilTemplate("tpl.posting_head.html", true, true, "components/ILIAS/Blog");

        // reading time
        $reading_time = $this->reading_time_manager->getReadingTime(
            $this->getBlogPosting()->getParentId(),
            $this->getBlogPosting()->getId()
        );
        if (!is_null($reading_time)) {
            $this->lng->loadLanguageModule("copg");
            $tpl->setCurrentBlock("reading_time");
            $tpl->setVariable(
                "READING_TIME",
                $this->lng->txt("copg_est_reading_time") . ": " .
                sprintf($this->lng->txt("copg_x_minutes"), $reading_time)
            );
            $tpl->parseCurrentBlock();
        }

        $tpl->setVariable("TITLE", $this->getBlogPosting()->getTitle());
        $tpl->setVariable(
            "DATETIME",
            $author . ilDatePresentation::formatDate($this->getBlogPosting()->getCreated())
        );
        ilDatePresentation::setUseRelativeDates($rel);
        return $tpl->get();
    }

    public function getTabs(string $a_activate = ""): void
    {
        $ilCtrl = $this->ctrl;

        $ilCtrl->setParameterByClass("ilobjbloggui", "blpg", $this->getBlogPosting()->getId());

        parent::getTabs($a_activate);
    }

    public function deleteBlogPostingConfirmationScreen(): void
    {
        $tpl = $this->tpl;
        $ilCtrl = $this->ctrl;
        $lng = $this->lng;

        if ($this->checkAccess("write") || $this->checkAccess("contribute")) {
            $confirmation_gui = new ilConfirmationGUI();
            $confirmation_gui->setFormAction($ilCtrl->getFormAction($this));
            $confirmation_gui->setHeaderText($lng->txt("blog_posting_deletion_confirmation"));
            $confirmation_gui->setCancel($lng->txt("cancel"), "cancelBlogPostingDeletion");
            $confirmation_gui->setConfirm($lng->txt("delete"), "confirmBlogPostingDeletion");

            $dtpl = new ilTemplate(
                "tpl.blog_posting_deletion_confirmation.html",
                true,
                true,
                "components/ILIAS/Blog"
            );

            $dtpl->setVariable("PAGE_TITLE", $this->getBlogPosting()->getTitle());

            // notes/comments
            $cnt_note_users = $this->notes->domain()->getUserCount(
                $this->getBlogPosting()->getParentId(),
                $this->getBlogPosting()->getId(),
                "blp"
            );
            $dtpl->setVariable(
                "TXT_NUMBER_USERS_NOTES_OR_COMMENTS",
                $lng->txt("blog_number_users_notes_or_comments")
            );
            $dtpl->setVariable("TXT_NR_NOTES_COMMENTS", $cnt_note_users);

            $confirmation_gui->addItem("", "", $dtpl->get());

            $tpl->setContent($confirmation_gui->getHTML());
        }
    }

    public function cancelBlogPostingDeletion(): void
    {
        $ilCtrl = $this->ctrl;

        $ilCtrl->setParameterByClass("ilobjbloggui", "blpg", ""); // #14363
        $ilCtrl->redirectByClass("ilobjbloggui", "render");
    }

    public function confirmBlogPostingDeletion(): void
    {
        $ilCtrl = $this->ctrl;
        $lng = $this->lng;

        if ($this->checkAccess("write") || $this->checkAccess("contribute")) {
            // delete all md keywords
            $this->lom_services->deleteAll(
                $this->getBlogPosting()->getBlogId(),
                $this->getBlogPosting()->getId(),
                "blp"
            );

            $this->getBlogPosting()->delete();
            $this->tpl->setOnScreenMessage('success', $lng->txt("blog_posting_deleted"), true);
        }

        $ilCtrl->setParameterByClass("ilobjbloggui", "blpg", ""); // #14363
        $ilCtrl->redirectByClass(
            [
                ilObjBlogGUI::class,
                \ILIAS\Blog\Editing\EditingGUI::class,
            ],
            ""
        );
    }

    public function editTitle(?ilPropertyFormGUI $a_form = null): void
    {
        $tpl = $this->tpl;
        $ilTabs = $this->tabs;

        $ilTabs->clearTargets();
        $ilTabs->setBackTarget($this->lng->txt("back"), $this->ctrl->getLinkTargetByClass("ilobjblogGUI"));

        $ilTabs->activateTab("edit");

        if (!$a_form) {
            $a_form = $this->initTitleForm();
        }

        $tpl->setContent($a_form->getHTML());
    }

    public function updateTitle(): void
    {
        $lng = $this->lng;

        $form = $this->initTitleForm();
        if ($form->checkInput()) {
            if ($this->checkAccess("write") || $this->checkAccess("contribute")) {
                $page = $this->getPageObject();
                $page->setTitle($form->getInput("title"));
                $page->update();
                $this->domain->news()->handle($page, true);

                $this->tpl->setOnScreenMessage('success', $lng->txt("settings_saved"), true);
                //$ilCtrl->redirect($this, "preview");
                $this->ctrl->redirectByClass("ilObjBlogGUI", "");
            }
        }

        $form->setValuesByPost();
        $this->editTitle($form);
    }

    public function initTitleForm(): ilPropertyFormGUI
    {
        $lng = $this->lng;
        $ilCtrl = $this->ctrl;

        $form = new ilPropertyFormGUI();
        $form->setFormAction($ilCtrl->getFormAction($this));
        $form->setTitle($lng->txt('blog_rename_posting'));

        $title = new ilTextInputGUI($lng->txt("title"), "title");
        $title->setRequired(true);
        $form->addItem($title);

        $title->setValue($this->getPageObject()->getTitle());

        $form->addCommandButton('updateTitle', $lng->txt('save'));
        $form->addCommandButton('cancelEdit', $lng->txt('cancel'));

        return $form;
    }

    public function editDate(?ilPropertyFormGUI $a_form = null): void
    {
        $tpl = $this->tpl;
        $ilTabs = $this->tabs;

        $ilTabs->clearTargets();
        $ilTabs->setBackTarget($this->lng->txt("back"), $this->ctrl->getLinkTargetByClass("ilobjblogGUI"));

        $ilTabs->activateTab("edit");

        if (!$a_form) {
            $a_form = $this->initDateForm();
        }

        $tpl->setContent($a_form->getHTML());
    }

    public function updateDate(): void
    {
        $lng = $this->lng;

        $form = $this->initDateForm();
        if ($form->checkInput()) {
            if ($this->checkAccess("write") || $this->checkAccess("contribute")) {
                $dt = $form->getItemByPostVar("date");
                $dt = $dt->getDate();

                $page = $this->getPageObject();
                $page->setCreated($dt);
                $page->update();

                $this->tpl->setOnScreenMessage('success', $lng->txt("settings_saved"), true);
                //$ilCtrl->redirect($this, "preview");
                $this->ctrl->redirectByClass("ilObjBlogGUI", "");
            }
        }

        $form->setValuesByPost();
        $this->editTitle($form);
    }

    public function initDateForm(): ilPropertyFormGUI
    {
        $lng = $this->lng;
        $ilCtrl = $this->ctrl;

        $form = new ilPropertyFormGUI();
        $form->setFormAction($ilCtrl->getFormAction($this));
        $form->setTitle($lng->txt('blog_edit_date'));

        $date = new ilDateTimeInputGUI($lng->txt("date"), "date");
        $date->setRequired(true);
        $date->setShowTime(true);
        $date->setInfo($lng->txt('blog_edit_date_info'));
        $form->addItem($date);

        $date->setDate($this->getPageObject()->getCreated());

        $form->addCommandButton('updateDate', $lng->txt('save'));
        $form->addCommandButton('cancelEdit', $lng->txt('cancel'));

        return $form;
    }

    protected function cancelEdit(): void
    {
        $this->ctrl->redirectByClass("ilObjBlogGUI", "");
    }

    public function observeNoteAction(
        int $a_blog_id,
        int $a_posting_id,
        string $a_type,
        string $a_action,
        int $a_note_id
    ): void {
        // #10040 - get note text
        $note = $this->notes->domain()->getById($a_note_id);
        $text = $note->getText();
        $this->domain->notification()->sendNotification("comment", $this->isInWorkspace(), $this->node_id, $a_posting_id, $text);
    }

    public function getActivationCaptions(): array
    {
        $lng = $this->lng;

        return array("deactivatePage" => $lng->txt("blog_toggle_draft"),
                "activatePage" => $lng->txt("blog_toggle_final"));
    }

    public function deactivatePageToList(): void
    {
        $this->deactivatePage(true);
    }

    public function deactivatePage(bool $a_to_list = false): void
    {
        if ($this->checkAccess("write") || $this->checkAccess("contribute")) {
            $this->getBlogPosting()->unpublish();
        }

        if (!$a_to_list) {
            $this->ctrl->redirect($this, "edit");
        } else {
            $this->ctrl->setParameterByClass("ilobjbloggui", "blpg", "");
            $this->ctrl->redirectByClass(
                [
                    ilObjBlogGUI::class,
                    \ILIAS\Blog\Editing\EditingGUI::class,
                ],
                ""
            );
        }
    }

    public function activatePageToList(): void
    {
        $this->activatePage(true);
    }

    public function activatePage(bool $a_to_list = false): void
    {
        // send notifications
        $this->domain->notification()->sendNotification("new", $this->isInWorkspace(), $this->node_id, $this->getBlogPosting()->getId());

        if ($this->checkAccess("write") || $this->checkAccess("contribute")) {
            $this->getBlogPosting()->setActive(true);
            $this->getBlogPosting()->update(true, false);
        }
        if (!$a_to_list) {
            $this->ctrl->redirect($this, "edit");
        } else {
            $this->ctrl->setParameterByClass("ilobjbloggui", "blpg", "");
            $this->ctrl->redirectByClass(
                [
                    ilObjBlogGUI::class,
                    \ILIAS\Blog\Editing\EditingGUI::class,
                ],
                ""
            );
        }
    }

    /**
     * Diplay the keywords form
     */
    public function editKeywords(): void
    {
        $renderer = $this->blog_gui->ui()->renderer();

        $ilTabs = $this->tabs;
        $tpl = $this->tpl;

        $ilTabs->clearTargets();
        $ilTabs->setBackTarget($this->lng->txt("back"), $this->ctrl->getLinkTargetByClass("ilobjblogGUI"));

        if (!$this->checkAccess("contribute")) {
            return;
        }

        $ilTabs->activateTab("pg");

        $tpl->setContent($renderer->render($this->initKeywordsForm()));
    }

    /**
     * @throws ilCtrlException
     */
    protected function initKeywordsForm(): \ILIAS\UI\Component\Input\Container\Form\Standard
    {
        $ui_factory = $this->blog_gui->ui()->factory();

        $keywords = $this->posting_manager->getKeywords(
            $this->getBlogPosting()->getBlogId(),
            $this->getBlogPosting()->getId()
        );

        // other keywords in blog
        $other = array();
        foreach ($this->posting_manager->getAllByBlog($this->getBlogPosting()->getBlogId(), 0) as $posting) {
            $pid = $posting->getId();
            if ($pid !== $this->getBlogPosting()->getId()) {
                $other = array_merge(
                    $other,
                    $this->posting_manager->getKeywords($this->getBlogPosting()->getBlogId(), $pid)
                );
            }
        }
        // #17414
        $other = array_unique($other);
        sort($other, SORT_LOCALE_STRING);

        $input_tag = $ui_factory->input()->field()->tag($this->lng->txt("blog_keywords"), $other, $this->lng->txt("blog_keyword_enter"))->withUserCreatedTagsAllowed(true);
        if (count($keywords) > 0) {
            $input_tag = $input_tag->withValue($keywords);
        }

        $this->ctrl->setParameter(
            $this,
            'tags',
            'tags_processing'
        );

        $section = $ui_factory->input()->field()->section([$input_tag], $this->lng->txt("blog_edit_keywords"), "");

        $form_action = $this->ctrl->getFormAction($this, "saveKeywordsForm");
        return $ui_factory->input()->container()->form()->standard($form_action, ["tags" => $section]);
    }

    protected function getParentObjId(): int
    {
        if ($this->node_id) {
            if ($this->isInWorkspace()) {
                return $this->access_handler->getTree()->lookupObjectId($this->node_id);
            }

            return ilObject::_lookupObjId($this->node_id);
        }
        return 0;
    }

    public function saveKeywordsForm(): void
    {
        $request = $this->blog_gui->http()->request();
        $form = $this->initKeywordsForm();

        if ($request->getMethod() === "POST"
            && $request->getQueryParams()['tags'] == 'tags_processing') {
            $form = $form->withRequest($request);
            $result = $form->getData();
            //TODO identify the input instead of use 0
            $keywords = $result["tags"][0];

            if ($this->checkAccess("write") || $this->checkAccess("contribute")) {
                if (is_array($keywords)) {
                    $this->getBlogPosting()->updateKeywords($keywords);
                } else {
                    $this->getBlogPosting()->updateKeywords([]);
                }
            }

            $this->ctrl->setParameterByClass(ilObjBlogGUI::class, "blpg", "");
            $this->ctrl->redirectByClass("ilObjBlogGUI", "");
        }
    }

    /**
     * Get first text paragraph of page
     */
    public function getSnippet(
        bool $a_truncate = false,
        int $a_truncate_length = 500,
        string $a_truncate_sign = "...",
        bool $a_include_picture = false,
        int $a_picture_width = 144,
        int $a_picture_height = 144,
        ?string $a_export_directory = null
    ): string {
        // scan the full page for media objects
        $img = "";
        if ($a_include_picture) {
            $img = $this->getFirstMediaObjectAsTag($a_picture_width, $a_picture_height, $a_export_directory);
        }

        $this->setRawPageContent(true);
        $this->setAbstractOnly(true);

        // #8627: export won't work - should we set offline mode?
        $this->setFileDownloadLink(".");
        $this->setFullscreenLink(".");
        $this->setSourcecodeDownloadScript(".");
        $this->setProfileBackUrl(".");

        // render without title
        $page = $this->showPage();

        if ($a_truncate) {
            $page = ilPageObject::truncateHTML($page, $a_truncate_length, $a_truncate_sign);
        }

        if ($img) {
            $page = '<div>' . $img . $page . '</div><div style="clear:both;"></div>';
        }

        return $page;
    }

    protected function getFirstMediaObjectAsTag(
        int $a_width = 144,
        int $a_height = 144,
        ?string $a_export_directory = null
    ): string {
        $this->obj->buildDom();
        $mob_ids = $this->obj->collectMediaObjects();
        if ($mob_ids) {
            foreach ($mob_ids as $mob_id) {
                $mob_obj = new ilObjMediaObject((int) $mob_id);
                $mob_item = $mob_obj->getMediaItem("Standard");
                if (stripos($mob_item->getFormat(), "image") !== false) {
                    if ($mob_item->getFormat() === "image/svg+xml") {
                        $location = $mob_obj->getStandardSrc();
                        return '<img' .
                            ' src="' . $location . '"' .
                            ' style="max-width: ' . $a_width . 'px; height: auto;"' .
                            ' class="ilBlogListItemSnippetPreviewImage ilFloatLeft noMirror"' .
                            ' />';
                    }
                    $mob_size = $mob_item->getOriginalSize();
                    if (is_null($mob_size)) {
                        continue;
                    }
                    if ($mob_size["width"] >= $a_width ||
                        $mob_size["height"] >= $a_height) {
                        if (!$a_export_directory) {
                            $mob_dir = ilObjMediaObject::_getDirectory($mob_obj->getId());
                        } else {
                            // see ilCOPageHTMLExport::exportHTMLMOB()
                            $mob_dir = "./mobs/mm_" . $mob_obj->getId();
                        }
                        $mob_res = $this->parseImage(
                            $mob_size["width"],
                            $mob_size["height"],
                            $a_width,
                            $a_height
                        );


                        $location = $mob_obj->getStandardSrc();

                        return '<img' .
                            ' src="' . $location . '"' .
                            ' width="' . $mob_res[0] . '"' .
                            ' height="' . $mob_res[1] . '"' .
                            ' class="ilBlogListItemSnippetPreviewImage ilFloatLeft noMirror"' .
                            ' />';
                    }
                }
            }
        }
        return "";
    }

    protected function parseImage(
        int $src_width,
        int $src_height,
        int $tgt_width,
        int $tgt_height
    ): array {
        $ratio_width = $ratio_height = 1;
        if ($src_width > $tgt_width) {
            $ratio_width = $tgt_width / $src_width;
        }
        if ($src_height > $tgt_height) {
            $ratio_height = $tgt_height / $src_height;
        }
        $shrink_ratio = min($ratio_width, $ratio_height);

        return array(
            (int) round($src_width * $shrink_ratio),
            (int) round($src_height * $shrink_ratio)
        );
    }

    public function getDisabledText(): string
    {
        return $this->lng->txt("blog_draft_text");
    }

    public function getCommentsHTMLExport(): string
    {
        return $this->getNotesHTML(
            $this->getBlogPosting(),
            false,
            $this->enable_public_notes,
            false,
            null,
            true,
            !$this->isInWorkspace()
        );
    }

    protected function showEditToolbar(): void
    {
    }

    public function finishEditing(): void
    {
        $this->ctrl->setParameterByClass("ilobjbloggui", "bmn", "");
        $this->ctrl->redirectByClass(
            [
                ilObjBlogGUI::class,
                \ILIAS\Blog\Editing\EditingGUI::class
            ],
            ""
        );
    }
}
