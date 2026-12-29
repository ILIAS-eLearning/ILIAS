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

namespace ILIAS\Container\Content\ItemBlock;

use ILIAS\Container\Content\DataService;
use ILIAS\Container\Content\BlockSequence;
use ILIAS\Container\Content\BlockSequencePart;
use ILIAS\Container\Content\ItemSetManager;
use ILIAS\Container\Content;
use ILIAS\Container\InternalDomainService;
use ILIAS\COPage\PC\Resources\ResourcesManager;

/**
 * Generates concrete blocks with items
 * for the view
 * @author Alexander Killing <killing@leifos.de>
 */
class ItemBlockSequenceGenerator
{
    protected array $omit_ref_ids = [];
    protected ?string $lang = null;
    protected ResourcesManager $copage_resources;
    protected bool $include_empty_blocks;
    protected Content\ModeManager $mode_manager;
    protected \ilAccessHandler $access;
    protected int $block_limit;
    protected DataService $data_service;
    protected BlockSequence $block_sequence;
    protected ItemSetManager $item_set_manager;
    protected InternalDomainService $domain_service;
    protected \ilContainer $container;
    protected ?ItemBlockSequence $sequence = null;
    protected bool $has_other_block = false;
    /** @var int[] */
    protected array $accumulated_ref_ids = [];
    /** @var array<int, int[]> */
    protected static array $object_group_ref_ids = [];
    /** @var int[] */
    protected array $all_object_group_item_ref_ids = [];
    protected array $all_ref_ids = [];

    protected \ilLOTestAssignments $test_assignments;

    public function __construct(
        DataService $data_service,
        InternalDomainService $domain_service,
        ResourcesManager $copage_resources,
        \ilContainer $container,
        BlockSequence $block_sequence,
        ItemSetManager $item_set_manager,
        bool $include_empty_blocks = true,
        ?string $lang = null,
        array $omit_ref_ids = []
    ) {
        $this->access = $domain_service->access();
        $this->data_service = $data_service;
        $this->domain_service = $domain_service;
        $this->copage_resources = $copage_resources;
        $this->block_sequence = $block_sequence;
        $this->item_set_manager = $item_set_manager;
        $this->container = $container;
        $this->mode_manager = $this->domain_service->content()->mode($container);
        $this->include_empty_blocks = $include_empty_blocks;
        $this->block_limit = 0;
        $this->lang = $lang;
        if (!$this->mode_manager->isActiveItemOrdering()) {
            $this->block_limit = (int) \ilContainer::_lookupContainerSetting($container->getId(), "block_limit");
        }
        $this->test_assignments = \ilLOTestAssignments::getInstance($this->container->getId());
        $this->omit_ref_ids = $omit_ref_ids;
    }

    public function setOmitRefIds(array $omit_ref_ids): void
    {
        $this->omit_ref_ids = $omit_ref_ids;
    }

    public function getSequence(): ItemBlockSequence
    {
        if (is_null($this->sequence)) {
            $this->preloadSessionandObjectGroupItemData();
            $item_blocks = [];
            $sorted_blocks = [];

            // get blocks from block sequence parts (object groups, by type, objective)
            foreach ($this->block_sequence->getParts() as $part) {
                foreach ($this->getBlocksForPart($part) as $block) {
                    $item_blocks[$block->getId()] = $block;
                }
            }

            // get blocks of page, put them to the start
            $embedded_ids = $this->getPageEmbeddedBlockIds();
            $embedded_occurrences = [];
            $other_is_page_embedded = false;
            foreach ($embedded_ids as $id) {
                $occurrence = $embedded_occurrences[$id] ?? 0;
                $embedded_occurrences[$id] = $occurrence + 1;
                $render_id = $id . ($occurrence > 0 ? "_page_" . $occurrence : "");
                if (isset($item_blocks[$id])) {
                    $item_blocks[$id]->setRenderId($render_id);
                    $item_blocks[$id]->setPageEmbedded(true);
                    $sorted_blocks[] = $item_blocks[$id];
                    unset($item_blocks[$id]);
                } elseif (!is_numeric($id)) {
                    // add item blocks of page, even if originally not in the block set
                    if ($id === "_other") {
                        $this->has_other_block = true;
                        $other_is_page_embedded = true;
                    } else {
                        $ref_ids = $this->item_set_manager->getRefIdsOfType($id);
                        $this->accumulateRefIds($ref_ids);
                        $block_items = $this->determineBlockItems($ref_ids, true);
                        // we remove this check to prevent [list-cat] stuff from appearing in the list
                        // this will output a message (is empty) in editing mode and
                        // remove the block (empty string) in presentation mode
                        if ($this->include_empty_blocks || count($block_items->getRefIds()) > 0) {
                            $block = $this->data_service->itemBlock(
                                $id,
                                $this->data_service->typeBlock($id),
                                $block_items->getRefIds(),
                                $block_items->getLimitExhausted()
                            );
                            $block->setRenderId($render_id);
                            $block->setPageEmbedded(true);
                            $sorted_blocks[] = $block;
                        }
                    }
                } else {
                    // e.g. deleted object group
                    //throw new \ilException("Missing object group data.");
                }
            }

            // get other block
            $other_block = $this->getOtherBlock();
            if (!is_null($other_block)) {
                if ($other_is_page_embedded) {
                    $other_block->setPageEmbedded(true);
                }
                $item_blocks["_other"] = $other_block;
            }

            // manual sorting
            $pos = 10;
            $sorting = \ilContainerSorting::_getInstance($this->container->getId());
            foreach ($sorting->getBlockPositions() as $id) {
                if (isset($item_blocks[$id])) {
                    $item_blocks[$id]->setPosition($pos);
                    $sorted_blocks[] = $item_blocks[$id];
                    unset($item_blocks[$id]);
                    $pos += 10;
                }
            }

            // rest in order of base block sequence
            foreach ($item_blocks as $block) {
                $block->setPosition($pos);
                $sorted_blocks[] = $block;
                $pos += 10;
            }
            $this->sequence = new ItemBlockSequence($sorted_blocks);
        }
        return $this->sequence;
    }

    protected function preloadSessionandObjectGroupItemData(): void
    {
        foreach ($this->block_sequence->getParts() as $part) {
            // SessionBlock
            if ($part instanceof Content\SessionBlock) {
                /*
                $ref_ids = $this->item_set_manager->getRefIdsOfType("sess");
                $block_items = $this->determineBlockItems($ref_ids);
                if (count($block_items->getRefIds()) > 0) {
                    yield $this->data_service->itemBlock(
                        "sess",
                        $this->data_service->sessionBlock(),
                        $block_items->getRefIds(),
                        $block_items->getLimitExhausted()
                    );
                }*/
            }
            // ObjectGroupBlock
            if ($part instanceof Content\ObjectGroupBlock) {
                $item_ref_ids = $this->getObjectGroupItemRefIds($part->getRefId());
                $this->all_object_group_item_ref_ids = array_unique(array_merge($this->all_object_group_item_ref_ids, $item_ref_ids));
            }
            // ObjectGroupBlocks
            if ($part instanceof Content\ObjectGroupBlocks) {
                foreach ($this->item_set_manager->getRefIdsOfType("obgr") as $object_group_ref_id) {
                    $item_ref_ids = $this->getObjectGroupItemRefIds($object_group_ref_id);
                    $this->all_object_group_item_ref_ids = array_unique(array_merge($this->all_object_group_item_ref_ids, $item_ref_ids));
                }
            }
        }
    }

    /**
     * @return ItemBlock[]
     */
    protected function getBlocksForPart(BlockSequencePart $part): \Iterator
    {
        // TypeBlocks
        if ($part instanceof Content\TypeBlocks) {
            foreach ($this->getGroupedObjTypes() as $type) {
                $ref_ids = $this->item_set_manager->getRefIdsOfType($type);
                $this->accumulateRefIds($ref_ids);
                $block_items = $this->determineBlockItems($ref_ids, true);
                if ($type !== "obgr" && count($block_items->getRefIds()) > 0) {
                    yield $this->data_service->itemBlock(
                        $type,
                        $this->data_service->typeBlock($type),
                        $block_items->getRefIds(),
                        $block_items->getLimitExhausted()
                    );
                }
            }
        }
        // TypeBlock
        if ($part instanceof Content\TypeBlock) {
            $ref_ids = $this->item_set_manager->getRefIdsOfType($part->getType());
            $this->accumulateRefIds($ref_ids);
            $block_items = $this->determineBlockItems($ref_ids, true);
            if (count($block_items->getRefIds()) > 0) {
                yield $this->data_service->itemBlock(
                    $part->getType(),
                    $this->data_service->typeBlock($part->getType()),
                    $block_items->getRefIds(),
                    $block_items->getLimitExhausted()
                );
            }
        }
        // SessionBlock
        if ($part instanceof Content\SessionBlock) {
            $ref_ids = $this->item_set_manager->getRefIdsOfType("sess");
            $this->accumulateRefIds($ref_ids);
            $block_items = $this->determineBlockItems($ref_ids);
            if (count($block_items->getRefIds()) > 0) {
                yield $this->data_service->itemBlock(
                    "sess",
                    $this->data_service->sessionBlock(),
                    $block_items->getRefIds(),
                    $block_items->getLimitExhausted()
                );
            }
        }
        // ObjectGroupBlock
        if ($part instanceof Content\ObjectGroupBlock) {
            $block = $this->getObjectGroupBlock($part->getRefId());
            if (!is_null($block)) {
                yield $block;
            }
        }
        // ObjectivesBlock
        if ($part instanceof Content\ObjectivesBlock) {
            // in admin mode, we do not include the objectives block
            // -> all items will be presented in object group/other block
            if (!$this->mode_manager->isAdminMode()) {
                $objective_ids = \ilCourseObjective::_getObjectiveIds($this->container->getId(), true);
                $ref_ids = [];
                foreach ($objective_ids as $objective_id) {
                    foreach (\ilObjectActivation::getItemsByObjective((int) $objective_id) as $data) {
                        $ref_ids[] = (int) $data["ref_id"];
                    }

                    // assigned tests -> accumulated ref ids to hide from other
                    $test_ref_ids = [];
                    $test_ref_ids[] = $this->test_assignments->getTestByObjective($objective_id, \ilLOSettings::TYPE_TEST_INITIAL);
                    $test_ref_ids[] = $this->test_assignments->getTestByObjective($objective_id, \ilLOSettings::TYPE_TEST_QUALIFIED);
                    $this->accumulateRefIds(array_filter($test_ref_ids, static function ($i) {
                        return $i > 0;
                    }));
                }
                $this->accumulateRefIds($ref_ids);
                yield $this->data_service->itemBlock(
                    "_lobj",
                    $part,
                    $ref_ids,
                    false,
                    $objective_ids
                );
            }
        }
        // ObjectGroupBlocks
        if ($part instanceof Content\ObjectGroupBlocks) {
            foreach ($this->item_set_manager->getRefIdsOfType("obgr") as $object_group_ref_id) {
                $block = $this->getObjectGroupBlock($object_group_ref_id);
                if (!is_null($block)) {
                    yield $block;
                }
            }
        }
        // ObjectGroupBlocks
        if ($part instanceof Content\OtherBlock) {
            $this->has_other_block = true;
        }
    }

    protected function determineBlockItems(
        array $ref_ids,
        $filter_session_and_object_group_items = false,
        bool $prevent_duplicats = false
    ): BlockItemsInfo {
        $exhausted = false;
        $accessible_ref_ids = [];
        foreach ($ref_ids as $ref_id) {
            if ($prevent_duplicats && in_array($ref_id, $this->all_ref_ids)) {
                continue;
            }
            if (\ilObject::_lookupType(\ilObject::_lookupObjId($ref_id)) === "obgr") {
                continue;
            }
            $this->all_ref_ids[] = $ref_id;
            if ($exhausted) {
                break;
            }
            if ($this->access->checkAccess('visible', '', $ref_id)) {
                if ($this->block_limit > 0 && count($accessible_ref_ids) >= $this->block_limit) {
                    $exhausted = true;
                } elseif (!$filter_session_and_object_group_items || !in_array($ref_id, $this->all_object_group_item_ref_ids)) {
                    if (!in_array($ref_id, $this->omit_ref_ids)) {
                        $accessible_ref_ids[] = $ref_id;
                    }
                }
            }
        }
        return $this->data_service->blockItemsInfo(
            $accessible_ref_ids,
            $exhausted
        );
    }

    protected function accumulateRefIds(array $ref_ids): void
    {
        foreach ($ref_ids as $ref_id) {
            $this->accumulated_ref_ids[$ref_id] = $ref_id;
        }
    }

    protected function getOtherBlock(): ?ItemBlock
    {
        if (!$this->has_other_block) {
            return null;
        }

        $remaining_ref_ids = array_filter(
            $this->item_set_manager->getAllRefIds(),
            fn($i): bool => (!isset($this->accumulated_ref_ids[$i]) && !$this->item_set_manager->isSideBlockItem($i))
        );
        $block_items = $this->determineBlockItems($remaining_ref_ids, true, true);
        // we remove this check to prevent [list-_other] stuff from appearing in the list
        // this will output a message (is empty) in editing mode and
        // remove the block (empty string) in presentation mode
        if ($this->include_empty_blocks || count($block_items->getRefIds()) > 0) {
            return $this->data_service->itemBlock(
                "_other",
                $this->data_service->otherBlock(),
                $block_items->getRefIds(),
                $block_items->getLimitExhausted()
            );
        }
        return null;
    }

    /**
     * Get grouped repository object types
     * @todo from ilContainerContentGUI; remove
     */
    protected function getGroupedObjTypes(): \Iterator
    {
        foreach (\ilObjectDefinition::getGroupedRepositoryObjectTypes($this->container->getType()) as $key => $type) {
            yield $key;
        }
    }

    protected function getObjectGroupItemRefIds(int $object_group_ref_id): array
    {
        if (!isset(self::$object_group_ref_ids[$object_group_ref_id])) {
            $items = \ilContainerSorting::_getInstance(
                $this->container->getId()
            )->sortSubItems('obgr', \ilObject::_lookupObjId($object_group_ref_id), \ilObjectActivation::getItemsByObjectGroup($object_group_ref_id));

            self::$object_group_ref_ids[$object_group_ref_id] = array_map(static function ($i) {
                return (int) $i["child"];
            }, $items);
        }
        return self::$object_group_ref_ids[$object_group_ref_id];
    }

    protected function getObjectGroupBlock(int $object_group_ref_id): ?ItemBlock
    {
        $ref_ids = $this->getObjectGroupItemRefIds($object_group_ref_id);
        $this->accumulateRefIds($ref_ids);
        $block_items = $this->determineBlockItems($ref_ids);
        // #16493
        if (!$this->access->checkAccess("visible", "", $object_group_ref_id) ||
            !$this->access->checkAccess("read", "", $object_group_ref_id)) {
            return null;
        }
        // otherwise empty object groups will simply "vanish" from the repository
        if (count($block_items->getRefIds()) > 0 || $this->access->checkAccess('write', '', $object_group_ref_id)) {
            return $this->data_service->itemBlock(
                (string) $object_group_ref_id,
                $this->data_service->objectGroupBlock($object_group_ref_id),
                $block_items->getRefIds(),
                $block_items->getLimitExhausted()
            );
        }
        return null;
    }

    /**
     * @todo determinePageEmbeddedBlocks from ilContainerContent GUI, remove
     */
    public function getPageEmbeddedBlockIds(): array
    {
        $page = $this->domain_service->page(
            $this->container,
            $this->lang
        );
        $dom = $page->getDom();

        $ids = [];

        if ($dom) {
            $ids = $this->copage_resources->getResourceIds($dom);
        }

        return $ids;
    }
}
