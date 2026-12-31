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

use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;

/**
 * Class ilObjChatroomAccessTest
 * @author Thomas Joußen <tjoussen@gmx.de>
 */
class ilObjChatroomAccessTest extends ilChatroomAbstractTestBase
{
    protected ilObjChatroomAccess $access;
    protected Stub&ilDBInterface $db;

    public function testCommandDefitionFullfilsExpectations(): void
    {
        $expected = [
            ['permission' => 'read', 'cmd' => 'view', 'lang_var' => 'enter', 'default' => true],
            ['permission' => 'write', 'cmd' => 'settings-general', 'lang_var' => 'settings'],
        ];

        $commands = $this->access::_getCommands();

        $this->assertIsArray($commands);
        $this->assertSame($expected, $commands);
    }

    public function testGotoCheckFails(): void
    {
        $user = $this->getStubBuilder(ilObjUser::class)->disableOriginalConstructor()->onlyMethods(
            ['getId']
        )->getStub();
        $user->method('getId')->willReturn(6);

        $this->setGlobalVariable('ilObjDataCache', $this->createStub(ilObjectDataCache::class));

        $this->setGlobalVariable('ilUser', $user);

        $chatroom_settings = $this->createMock(ilDBStatement::class);
        $chatroom_settings
            ->expects($this->exactly(2))
            ->method('fetchAssoc')
            ->willReturnOnConsecutiveCalls(
                [
                    'keyword' => 'public_room_ref',
                    'value' => '1',
                ],
                null,
            );

        $this->mockDatabase()
            ->expects($this->atLeastOnce())
            ->method('fetchAssoc')
            ->willReturnCallback(static fn(ilDBStatement $statement): ?array => $statement->fetchAssoc());

        $this->mockDatabase()
            ->expects($this->once())
            ->method('query')
            ->with($this->stringContains("FROM settings WHERE module='chatroom'", false))
            ->willReturn($chatroom_settings);
        $this->setGlobalVariable('ilDB', $this->db);

        $rbacsystem = $this->getMockBuilder(ilRbacSystem::class)->disableOriginalConstructor()->onlyMethods(
            ['checkAccess', 'checkAccessOfUser']
        )->getMock();
        $rbacsystem
            ->expects($this->never())
            ->method('checkAccess');
        $rbacsystem
            ->expects($this->atLeastOnce())
            ->method('checkAccessOfUser')
            ->with(
                $this->equalTo(6),
                $this->logicalOr($this->equalTo('read'), $this->equalTo('visible')),
                $this->equalTo('1')
            )->willReturn(false);

        $this->setGlobalVariable('rbacsystem', $rbacsystem);

        $this->assertFalse($this->access::_checkGoto(''));
        $this->assertFalse($this->access::_checkGoto('chtr'));
        $this->assertFalse($this->access::_checkGoto('chtr_'));
        $this->assertFalse($this->access::_checkGoto('chtr_'));
        $this->assertFalse($this->access::_checkGoto('chtr_test'));
        $this->assertFalse($this->access::_checkGoto('chtr_1'));
    }

    public function testGotoCheckSucceeds(): void
    {
        $user = $this->getStubBuilder(ilObjUser::class)->disableOriginalConstructor()->onlyMethods(
            ['getId']
        )->getStub();
        $user->method('getId')->willReturn(6);

        $this->setGlobalVariable('ilObjDataCache', $this->createStub(ilObjectDataCache::class));
        $this->setGlobalVariable('ilUser', $user);

        $chatroom_settings = $this->createMock(ilDBStatement::class);
        $chatroom_settings
            ->expects($this->exactly(2))
            ->method('fetchAssoc')
            ->willReturnOnConsecutiveCalls(
                [
                    'keyword' => 'public_room_ref',
                    'value' => '5',
                ],
                null
            );

        $this->mockDatabase()
            ->expects($this->atLeastOnce())
            ->method('fetchAssoc')
            ->willReturnCallback(static fn(ilDBStatement $statement): ?array => $statement->fetchAssoc());

        $this->mockDatabase()
            ->expects($this->once())
            ->method('query')
            ->with($this->stringContains("FROM settings WHERE module='chatroom'", false))
            ->willReturn($chatroom_settings);
        $this->setGlobalVariable('ilDB', $this->db);

        $rbacsystem = $this->getMockBuilder(ilRbacSystem::class)->disableOriginalConstructor()->onlyMethods(
            ['checkAccess', 'checkAccessOfUser']
        )->getMock();
        $rbacsystem
            ->expects($this->never())
            ->method('checkAccess');
        $rbacsystem
            ->expects($this->atLeastOnce())
            ->method('checkAccessOfUser')
            ->with(
                $this->equalTo(6),
                $this->logicalOr($this->equalTo('read'), $this->equalTo('visible'), $this->equalTo('write')),
                $this->equalTo('5')
            )->willReturn(true);

        $this->setGlobalVariable('rbacsystem', $rbacsystem);

        $this->assertTrue($this->access::_checkGoto('chtr_5'));
    }

    public function testAccessChecksFail(): void
    {
        $user_id = 1;
        $ref_id = 99;
        $obj_id = 6;

        $user = $this->getMockBuilder(ilObjUser::class)->disableOriginalConstructor()->onlyMethods(
            ['getId']
        )->getMock();
        $user->expects($this->once())->method('getId')->willReturn($user_id);

        $this->setGlobalVariable('ilUser', $user);

        $rbacsystem = $this->getMockBuilder(ilRbacSystem::class)->disableOriginalConstructor()->onlyMethods(
            ['checkAccessOfUser']
        )->getMock();
        $rbacsystem->expects($this->once())->method('checkAccessOfUser')->with(
            $this->equalTo($user_id),
            $this->equalTo('write'),
            $this->equalTo($ref_id)
        )->willReturn(false);

        $this->setGlobalVariable('rbacsystem', $rbacsystem);

        $this->assertFalse($this->access->_checkAccess('unused', 'write', $ref_id, $obj_id));
    }

    public function testAccessChecksSucceed(): void
    {
        $user_id = 1;
        $ref_id = 99;
        $obj_id = 6;

        $user = $this->getMockBuilder(ilObjUser::class)->disableOriginalConstructor()->onlyMethods(
            ['getId']
        )->getMock();
        $user->expects($this->once())->method('getId')->willReturn($user_id);

        $this->setGlobalVariable('ilUser', $user);

        $this->db->method('fetchAssoc')->willReturnOnConsecutiveCalls(
            ['keyword' => 'chat_enabled', 'value' => '0'],
            null
        );

        $rbacsystem = $this->getMockBuilder(ilRbacSystem::class)->disableOriginalConstructor()->onlyMethods(
            ['checkAccessOfUser']
        )->getMock();
        $rbacsystem->expects($this->once())->method('checkAccessOfUser')->with(
            $this->equalTo($user_id),
            $this->equalTo('write'),
            $this->equalTo($ref_id)
        )->willReturn(true);

        $this->setGlobalVariable('rbacsystem', $rbacsystem);

        $this->assertTrue($this->access->_checkAccess('unused', 'write', $ref_id, $obj_id));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $settings_reflection = new ReflectionClass(ilSetting::class);
        $cache = $settings_reflection->getProperty('settings_cache');
        $cache->setValue($settings_reflection, []);

        $this->access = new ilObjChatroomAccess();
        $this->db = $this->createStub(ilDBInterface::class);
        $this->db->method('quote')->willReturnCallback(static fn($arg): string => "'" . $arg . "'");
        $this->setGlobalVariable('ilDB', $this->db);
    }

    private function mockDatabase(): ilDBInterface&MockObject
    {
        if (!$this->db instanceof MockObject) {
            $database = $this->createMock(ilDBInterface::class);
            $database->method('quote')->willReturnCallback(static fn($arg): string => "'" . $arg . "'");
            $this->db = $database;
            $this->setGlobalVariable('ilDB', $database);
        }

        return $this->db;
    }
}
