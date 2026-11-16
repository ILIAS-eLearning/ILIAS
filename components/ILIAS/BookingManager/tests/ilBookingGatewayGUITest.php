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

use ILIAS\DI\Container;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ilBookingGatewayPoolFilterProbe extends ilBookingGatewayGUI
{
    public function __construct(
        ilAccessHandler $access,
        array $assigned_ref_ids
    ) {
        $this->access = $access;
        $this->current_settings = new ilObjBookingServiceSettings(1, $assigned_ref_ids);
    }

    public function filter(array $ref_ids): array
    {
        return $this->filterAssignablePoolRefIds($ref_ids);
    }
}

class ilBookingGatewayGUITest extends TestCase
{
    private const READABLE_POOL = 10;
    private const UNREADABLE_POOL = 11;
    private const READABLE_CATEGORY = 12;
    private const READABLE_REF_IDS = [self::READABLE_POOL, self::READABLE_CATEGORY];

    private ?Container $previous_dic = null;

    protected function setUp(): void
    {
        global $DIC;

        $this->previous_dic = $DIC;

        $types = [
            self::READABLE_POOL => "book",
            self::UNREADABLE_POOL => "book",
            self::READABLE_CATEGORY => "cat",
        ];
        $cache = $this->createStub(ilObjectDataCache::class);
        $cache->method("lookupObjId")->willReturnCallback(static fn(int $ref_id): int => $ref_id);
        $cache->method("lookupType")->willReturnCallback(static fn(int $obj_id): string => $types[$obj_id] ?? "");

        $DIC = new Container();
        $DIC["ilObjDataCache"] = $cache;
        $GLOBALS["DIC"] = $DIC;
    }

    protected function tearDown(): void
    {
        global $DIC;

        $DIC = $this->previous_dic;
        $GLOBALS["DIC"] = $DIC;
    }

    public static function providePoolSelections(): array
    {
        return [
            "new readable pool" => [[], [self::READABLE_POOL], [self::READABLE_POOL]],
            "new pool without read" => [[], [self::UNREADABLE_POOL], []],
            "assigned pool without read" => [
                [(string) self::UNREADABLE_POOL],
                [self::UNREADABLE_POOL, self::READABLE_POOL],
                [self::UNREADABLE_POOL, self::READABLE_POOL]
            ],
            "readable object that is no pool" => [[], [self::READABLE_CATEGORY], []],
            "no ref id" => [[], [0], []],
        ];
    }

    #[DataProvider('providePoolSelections')]
    public function testSaveKeepsOnlyAssignedOrReadablePools(
        array $assigned_ref_ids,
        array $submitted_ref_ids,
        array $expected
    ): void {
        $access = $this->createStub(ilAccessHandler::class);
        $access->method("checkAccess")->willReturnCallback(
            static fn(string $permission, string $cmd, int $ref_id): bool => $permission === "read"
                && in_array($ref_id, self::READABLE_REF_IDS, true)
        );

        $gateway = new ilBookingGatewayPoolFilterProbe($access, $assigned_ref_ids);

        $this->assertSame($expected, $gateway->filter($submitted_ref_ids));
    }
}
