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
    // Export state assumes that only one package is created per request.
    protected static array $package_exported_style_ids = [];
    protected static array $package_effective_usages = [];
    protected static ?\WeakMap $package_import_assignments = null;

    /** Returns whether the style ID should be exported and records it as exported. */
    public static function shouldExportStyle(int $style_id, array &$exported_style_ids): bool
    {
        if ($style_id <= 0) {
            return false;
        }
        if (isset($exported_style_ids[$style_id])) {
            return false;
        }

        $exported_style_ids[$style_id] = true;
        return true;
    }

    /** Returns whether this style is new to the current export package. */
    public function shouldExportStyleInPackage(int $style_id): bool
    {
        return self::shouldExportStyle($style_id, self::$package_exported_style_ids);
    }

    /** Records that an object effectively uses a style in the export package. */
    public function registerEffectiveUsage(int $style_id, int $object_id): void
    {
        self::$package_effective_usages[$style_id][$object_id] = true;
    }

    /** Returns effective style usages recorded for the export package. */
    public function getEffectiveUsages(): array
    {
        return self::$package_effective_usages;
    }

    /** Merges stored and effective usage records for the styles being exported. */
    public static function mergeUsageRecords(array $usage_records, array $effective_usages, array $style_ids): array
    {
        $style_ids = array_fill_keys(array_map('intval', $style_ids), true);
        $records = [];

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

    /** Assigns a style to an imported object, cloning it when another object already uses it. */
    public function assignStyleToObject(
        object $import_mapping,
        int $source_style_id,
        int $source_obj_id,
        int $imported_style_id,
        int $imported_obj_id,
        callable $clone_style
    ): ?int {
        self::$package_import_assignments ??= new \WeakMap();
        $assignments = self::$package_import_assignments[$import_mapping] ?? [
            "style_for_source_style" => [],
            "resolved_usages" => []
        ];
        $usage_key = $source_style_id . ":" . $source_obj_id;
        if (isset($assignments["resolved_usages"][$usage_key])) {
            return null;
        }

        if (!isset($assignments["style_for_source_style"][$source_style_id])) {
            $target_style_id = $imported_style_id;
        } else {
            $target_style_id = $clone_style($assignments["style_for_source_style"][$source_style_id]);
        }

        if ($target_style_id <= 0) {
            return null;
        }

        $assignments["style_for_source_style"][$source_style_id] = $target_style_id;
        $assignments["resolved_usages"][$usage_key] = [
            "obj_id" => $imported_obj_id,
            "style_id" => $target_style_id
        ];
        self::$package_import_assignments[$import_mapping] = $assignments;

        return $target_style_id;
    }
}
