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

use ILIAS\COPage\Page\PageManagerInterface;

/**
 * Importer class for blog
 *
 * @author Jörg Lützenkirchen <luetzenkirchen@leifos.com>
 */
class ilBlogImporter extends ilXmlImporter
{
    protected \ILIAS\Blog\InternalService $blog_service;
    protected PageManagerInterface $page_manager;
    protected ilBlogDataSet $ds;
    protected \ILIAS\Style\Content\DomainService $content_style_domain;

    public function __construct()
    {
        parent::__construct();
        global $DIC;
        $this->page_manager = $DIC->copage()->internal()->domain()->page();
        $this->content_style_domain = $DIC
            ->contentStyle()
            ->domain();
        $this->blog_service = $DIC->blog()->internal();
    }

    public function init(): void
    {
        $this->ds = new ilBlogDataSet();
        $this->ds->setDSPrefix("ds");
        $cop_config = $this->getImport()->getConfig("components/ILIAS/COPage");
        $cop_config->setUpdateIfExists(true);
    }

    public function importXmlRepresentation(
        string $a_entity,
        string $a_id,
        string $a_xml,
        ilImportMapping $a_mapping
    ): void {
        $this->ds->setImportDirectory($this->getImportDirectory());
        $parser = new ilDataSetImportParser(
            $a_entity,
            $this->getSchemaVersion(),
            $a_xml,
            $this->ds,
            $a_mapping
        );
    }

    public function finalProcessing(
        ilImportMapping $a_mapping
    ): void {
        $blp_map = $a_mapping->getMappingsOfEntity("components/ILIAS/COPage", "pg");
        foreach ($blp_map as $blp_id) {
            $blp_id = (int) substr($blp_id, 4);
            $blog_id = $this->blog_service->domain()->posting()->lookupBlogId($blp_id);
            $this->page_manager->writeParentId("blp", $blp_id, (int) $blog_id);
        }

        $sty_map = $a_mapping->getMappingsOfEntity("components/ILIAS/Style", "sty");
        $source_blog_ids = array_flip($a_mapping->getMappingsOfEntity("components/ILIAS/Blog", "blog"));
        foreach ($sty_map as $old_sty_id => $new_sty_id) {
            if (is_array(ilBlogDataSet::$style_map[$old_sty_id] ?? false)) {
                foreach (ilBlogDataSet::$style_map[$old_sty_id] as $blog_id) {
                    $source_blog_id = $source_blog_ids[$blog_id] ?? null;
                    if (
                        ilObjStyleSheet::lookupObjectStyle((int) $blog_id) > 0 ||
                        ($source_blog_id !== null && (int) $a_mapping->getMapping(
                            "components/ILIAS/Style",
                            "source_usage",
                            (string) $source_blog_id
                        ) > 0)
                    ) {
                        continue;
                    }
                    $this->content_style_domain
                        ->styleForObjId($blog_id)
                        ->updateStyleId((int) $new_sty_id);
                }
            }
        }
    }
}
