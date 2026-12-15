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
use PHPUnit\Framework\Attributes\DataProvider;

class ilChatroomUserTest extends ilChatroomAbstractTestBase
{
    protected Stub&ilObjUser $il_user;
    protected ilChatroomUser $user;

    public function testGetUserIdIfNotAnonymous(): void
    {
        $user_id = 6;

        $this->mockIlUser()->expects($this->once())->method('getId')->willReturn($user_id);
        $this->mockIlUser()->expects($this->once())->method('isAnonymous')->willReturn(false);

        $this->assertSame($user_id, $this->user->getUserId());
    }

    public function testGetUserIdFromSessionIfAnonymous(): void
    {
        $user_id = 6;
        $room_id = 99;

        $this->mockIlUser()->expects($this->once())->method('getId')->willReturn($user_id);
        $this->mockIlUser()->expects($this->once())->method('isAnonymous')->willReturn(true);

        $this->chatroom->method('getRoomId')->willReturn($room_id);

        $session = [
            $room_id => [
                'user_id' => $user_id,
            ],
        ];
        ilSession::set('chat', $session);

        $this->assertSame($user_id, $this->user->getUserId());
    }

    public function testGetUserIdRandomGeneratedIfAnonymous(): void
    {
        $this->mockIlUser()->expects($this->once())->method('getId')->willReturn(0);
        $this->mockIlUser()->expects($this->once())->method('isAnonymous')->willReturn(true);

        $this->chatroom->method('getRoomId')->willReturn(99);

        $this->assertNotNull($this->user->getUserId());
    }

    #[DataProvider('usernameDataProvider')]
    public function testSetUsername(string $username, string $expected): void
    {
        $this->user->setUsername($username);
        $this->assertSame($expected, $this->user->getUsername());
    }

    public function testGetUsernameFromSession(): void
    {
        $username = 'username';
        $room_id = 99;

        ilSession::set('chat', [
            $room_id => [
                'username' => $username,
            ],
        ]);

        $this->chatroom->method('getRoomId')->willReturn(99);

        $this->assertSame($username, $this->user->getUsername());
    }

    /**
     * @todo if required session value is not set, there will be a warning.
     *       Need to check if required value isset.
     */
    public function testGetUsernameFromIlObjUser(): void
    {
        $username = 'login';
        $room_id = 99;
        ilSession::set('chat', [
            $room_id => [
                'username' => '',
            ],
        ]);

        $this->mockIlUser()->expects($this->once())->method('getPublicName')->willReturn($username);
        $this->chatroom->method('getRoomId')->willReturn($room_id);

        $this->assertSame($username, $this->user->getUsername());
    }

    public function testBuildAnonymousName(): void
    {
        $this->chatroom->method('getSetting')->willReturn('#_anonymous');

        $first_name = $this->user->buildAnonymousName();
        $second_name = $this->user->buildAnonymousName();

        $this->assertNotEquals($first_name, $second_name);
    }

    public function testBuildLogin(): void
    {
        $username = 'username';
        $this->mockIlUser()->expects($this->once())->method('getLogin')->willReturn($username);

        $this->assertSame($username, $this->user->buildLogin());
    }

    public function testBuildFullname(): void
    {
        $fullname = 'John Doe';
        $this->mockIlUser()->expects($this->once())->method('getPublicName')->willReturn($fullname);

        $this->assertSame($fullname, $this->user->buildFullname());
    }

    public function testBuildShortname(): void
    {
        $firstname = 'John';
        $lastname = 'Doe';
        $this->mockIlUser()->expects($this->once())->method('getFirstname')->willReturn($firstname);
        $this->mockIlUser()->expects($this->once())->method('getLastname')->willReturn($lastname);

        $this->assertSame('J. Doe', $this->user->buildShortname());
    }

    public function testGetChatNameSuggestionsIfAnonymous(): void
    {
        $this->il_user->method('isAnonymous')->willReturn(true);
        $this->chatroom->method('getSetting')->willReturn('#_anonymous');

        $first = $this->user->getChatNameSuggestions();
        $second = $this->user->getChatNameSuggestions();

        $this->assertNotEquals($first, $second);
    }

    public function testGetChatNameSuggestionsIfNotAnonymous(): void
    {
        $user = $this->mockIlUser();
        $user->method('isAnonymous')->willReturn(false);
        $user->expects($this->once())->method('getFirstname')->willReturn('John');
        $user->expects($this->once())->method('getLastname')->willReturn('Doe');
        $user->expects($this->once())->method('getPublicName')->willReturn('John Doe');
        $user->expects($this->once())->method('getLogin')->willReturn('jdoe');
        $this->chatroom->method('getSetting')->willReturn('#_anonymous');

        $suggestions = $this->user->getChatNameSuggestions();

        $this->assertSame('John Doe', $suggestions['fullname']);
        $this->assertSame('J. Doe', $suggestions['shortname']);
        $this->assertSame('jdoe', $suggestions['login']);
    }

    public static function usernameDataProvider(): array
    {
        return [
            ['username', 'username'],
            ['>username<', '&gt;username&lt;'],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->il_user = $this->ilObjUserStub();
        $this->chatroom = $this->getStubBuilder(ilChatroom::class)->disableOriginalConstructor()->onlyMethods(
            ['getRoomId', 'getSetting']
        )->getStub();

        $this->user = new ilChatroomUser($this->il_user, $this->chatroom);
    }

    private function mockIlUser(): ilObjUser&MockObject
    {
        if (!$this->il_user instanceof MockObject) {
            $this->il_user = $this->ilObjUserMock();
            $this->user = new ilChatroomUser($this->il_user, $this->chatroom);
        }

        return $this->il_user;
    }

    private function ilObjUserStub(): Stub&ilObjUser
    {
        return $this->getStubBuilder(ilObjUser::class)->disableOriginalConstructor()->onlyMethods(
            ['getId', 'isAnonymous', 'getLogin', 'getPublicName', 'getFirstname', 'getLastname']
        )->getStub();
    }

    private function ilObjUserMock(): ilObjUser&MockObject
    {
        return $this->getMockBuilder(ilObjUser::class)->disableOriginalConstructor()->onlyMethods(
            ['getId', 'isAnonymous', 'getLogin', 'getPublicName', 'getFirstname', 'getLastname']
        )->getMock();
    }
}
