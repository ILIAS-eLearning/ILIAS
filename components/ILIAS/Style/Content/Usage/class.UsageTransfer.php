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

namespace ILIAS\Style\Content\Usage;

class UsageTransfer
{
    protected array $effective_usages = [];
    protected array $imported_styles = [];
    protected array $assigned_styles = [];

    /** Uses the selected style if it is effective at any of the object's references. */
    public static function resolveSelectedExportStyle(
        int $selected_style_id,
        int $fallback_style_id,
        array $reference_ids,
        callable $effective_style_for_reference
    ): int {
        if ($selected_style_id > 0 && $selected_style_id !== $fallback_style_id) {
            foreach ($reference_ids as $reference_id) {
                if ($effective_style_for_reference((int) $reference_id) === $selected_style_id) {
                    return $selected_style_id;
                }
            }
        }
        return $fallback_style_id;
    }

    /** Records the effective style usage for the current object being exported. */
    public function registerEffectiveUsage(int $style_id, int $object_id): void
    {
        $this->effective_usages = [$style_id => [$object_id => true]];
    }

    /** Returns the current effective style usage. */
    public function getEffectiveUsages(): array
    {
        return $this->effective_usages;
    }

    /** Clears the effective usage before starting another export. */
    public function clearEffectiveUsage(): void
    {
        $this->effective_usages = [];
    }

    /** Selects effective object usage or stored usages for a direct style export. */
    public static function mergeUsageRecords(array $usage_records, array $effective_usages, array $style_ids): array
    {
        $style_ids = array_fill_keys(array_map('intval', $style_ids), true);
        $records = [];

        if ($effective_usages !== []) {
            $usage_records = [];
        }

        foreach ($usage_records as $record) {
            $obj_id = (int) ($record["ObjId"] ?? $record["obj_id"] ?? 0);
            $style_id = (int) ($record["StyleId"] ?? $record["style_id"] ?? 0);
            if ($obj_id > 0 && $style_id > 0 && isset($style_ids[$style_id])) {
                $records[$style_id . ":" . $obj_id] = [
                    "ObjId" => $obj_id,
                    "StyleId" => $style_id
                ];
            }
        }

        foreach ($effective_usages as $style_id => $object_ids) {
            $style_id = (int) $style_id;
            if (!isset($style_ids[$style_id])) {
                continue;
            }
            foreach ($object_ids as $obj_id => $enabled) {
                $obj_id = (int) $obj_id;
                if ($enabled && $obj_id > 0) {
                    $records[$style_id . ":" . $obj_id] = [
                        "ObjId" => $obj_id,
                        "StyleId" => $style_id
                    ];
                }
            }
        }

        return array_values($records);
    }

    /** Checks whether both mapped object and style IDs are valid import targets. */
    public static function hasImportTargets(int $object_id, int $style_id): bool
    {
        return $object_id > 0 && $style_id > 0;
    }

    /** Records a style definition imported by this dataset. */
    public function registerImportedStyle(int $source_style_id, int $imported_style_id): void
    {
        $this->imported_styles[$source_style_id] = $imported_style_id;
    }

    /** Returns the style imported by this dataset, not a sibling archive. */
    public function getImportedStyle(int $source_style_id): int
    {
        return $this->imported_styles[$source_style_id] ?? 0;
    }

    /** Claims an imported style for one object, allowing repeated identical usages. */
    public function claimImportedStyle(int $style_id, int $object_id): bool
    {
        if (isset($this->assigned_styles[$style_id]) && $this->assigned_styles[$style_id] !== $object_id) {
            return false;
        }
        $this->assigned_styles[$style_id] = $object_id;
        return true;
    }
}
