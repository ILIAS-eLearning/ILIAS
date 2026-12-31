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

namespace ILIAS\Blog;

use ILIAS\COPage;
use ILIAS\Export;
use ILIAS\Blog\Editing\EditingGUI;
use ilPropertyFormGUI;

class BlogPrintViewProviderGUI extends Export\AbstractPrintViewProvider
{
    protected Posting\PostingManager $posting_manager;
    protected \ilLanguage $lng;
    protected ?array $selected_pages = null;
    protected \ilObjBlog $blog;
    protected \ilCtrl $ctrl;
    protected object $access_handler;
    protected int $style_sheet_id = 0;
    protected int $node_id = 0;

    public function __construct(
        \ilLanguage $lng,
        \ilCtrl $ctrl,
        protected int $blog_id,
        int $node_id,
        object $access_handler,
        int $style_id,
        ?array $selected_pages = null
    ) {
        global $DIC;
        $this->lng = $lng;
        $this->ctrl = $ctrl;
        $this->node_id = $node_id;
        $this->access_handler = $access_handler;
        $this->style_sheet_id = $style_id;

        $this->selected_pages = $selected_pages;
        $this->posting_manager = $DIC->blog()->internal()->domain()->posting();
    }

    public function getTemplateInjectors(): array
    {
        $resource_collector = new COPage\ResourcesCollector(
            \ilPageObjectGUI::OFFLINE,
            new \ilBlogPosting()
        );
        $resource_injector = new COPage\ResourcesInjector($resource_collector);

        return [
            function ($tpl) use ($resource_injector): void {
                $resource_injector->inject($tpl);
            }
        ];
    }

    public function getPages(): array
    {
        $print_pages = [];

        $selected_pages = (count($this->selected_pages ?? []) > 0)
            ? $this->selected_pages
            : $this->posting_manager->getAllPostingIds($this->blog_id);

        foreach ($selected_pages as $p_id) {
            $page_gui = new \ilBlogPostingGUI(
                $this->node_id,
                $this->access_handler,
                $p_id,
                0,
                false,
                false,
                $this->style_sheet_id
            );
            $page_gui->setOutputMode($this->getOutputMode());
            $print_pages[] = $page_gui->showPage();
        }

        return $print_pages;
    }

    public function getSelectionForm(): ?ilPropertyFormGUI
    {
        $lng = $this->lng;
        $ilCtrl = $this->ctrl;
        $postings = $this->posting_manager->getAllPostings($this->blog_id);
        $lng->loadLanguageModule("content");
        $lng->loadLanguageModule("blog");
        $form = new \ilPropertyFormGUI();

        //var_dump($pages);
        // selection type
        $radg = new \ilRadioGroupInputGUI($lng->txt("cont_selection"), "sel_type");
        $radg->setValue("page");
        $op1 = new \ilRadioOption($lng->txt("blog_whole_blog")
            . " (" . $lng->txt("blog_postings") . ": " . count($postings) . ")", "wiki");
        $radg->addOption($op1);
        $op2 = new \ilRadioOption($lng->txt("blog_selected_pages"), "selection");
        $radg->addOption($op2);

        $nl = new \ilNestedListInputGUI("", "obj_id");
        $op2->addSubItem($nl);

        foreach ($postings as $p) {
            $nl->addListNode(
                (string) $p->getId(),
                $p->getTitle(),
                "0",
                false,
                false,
                \ilUtil::getImagePath("standard/icon_pg.svg"),
                $lng->txt("blog_posting")
            );
        }

        $form->addItem($radg);

        $form->addCommandButton("printPostings", $lng->txt("blog_show_print_view"));

        $form->setTitle($lng->txt("cont_print_selection"));
        $form->setFormAction(
            $ilCtrl->getFormActionByClass(
                EditingGUI::class,
                "printPostings"
            )
        );

        return $form;
    }
}
