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

class ilObjChatroomTest extends ilChatroomAbstractTestBase
{
    protected ilObjChatroom $object;

    public function testPersonalInformationCanBeRetrieved(): void
    {
        $chatroom_user = $this->createIlChatroomUserMock();
        $chatroom_user->expects($this->once())->method('getUserId')->willReturn(6);
        $chatroom_user->expects($this->once())->method('getUsername')->willReturn('username');

        $user_info = $this->object->getPersonalInformation($chatroom_user);

        $this->assertInstanceOf(stdClass::class, $user_info);
        $this->assertSame('username', $user_info->username);
        $this->assertSame(6, $user_info->id);
    }

    public function testPublicRoomObjIdCanBeRetrieved(): void
    {
        $db = $this->createGlobalIlDBMock();

        $db->expects($this->once())->method('fetchAssoc')->willReturn(['object_id' => '6']);

        $this->assertSame(6, $this->object::_getPublicObjId());
    }

    public function testPublicRoomObjIdDefaultValueCanBeRetrieved(): void
    {
        $db = $this->createGlobalIlDBMock();

        $db->expects($this->once())->method('fetchAssoc')->willReturn(null);

        $this->assertSame(0, $this->object::_getPublicObjId());
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->object = (new ReflectionClass(ilObjChatroom::class))->newInstanceWithoutConstructor();
    }
}
