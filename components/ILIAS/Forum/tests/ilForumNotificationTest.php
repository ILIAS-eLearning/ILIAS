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
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class ilForumNotificationTest extends TestCase
{
    private ?Container $dic = null;
    private (MockObject&ilDBInterface)|null $database = null;
    private (MockObject&ilObjUser)|null $user = null;
    private (MockObject&ilTree)|null $tree = null;

    public function testConstruct(): void
    {
        $this->assertInstanceOf(ilForumNotification::class, new ilForumNotification(938));
    }

    public function testGetterAndSetter(): void
    {
        $instance = new ilForumNotification(940);
        $instance->setNotificationId(1);
        $this->assertSame(1, $instance->getNotificationId());
        $instance->setUserId(2);
        $this->assertSame(2, $instance->getUserId());
        $instance->setForumId(3);
        $this->assertSame(3, $instance->getForumId());
        $instance->setThreadId(4);
        $this->assertSame(4, $instance->getThreadId());
        $instance->setInterestedEvents(5);
        $this->assertSame(5, $instance->getInterestedEvents());
        $instance->setAdminForce(true);
        $this->assertTrue($instance->getAdminForce());
        $instance->setUserToggle(true);
        $this->assertTrue($instance->getUserToggle());
        $instance->setForumRefId(6);
        $this->assertSame(6, $instance->getForumRefId());
        $instance->setUserIdNoti(7);
        $this->assertSame(7, $instance->getUserIdNoti());
    }

    public function testIsAdminForceNotification(): void
    {
        $forum_id = 745;
        $user_id = 271;

        $mock_statement = $this->createStub(ilDBStatement::class);
        $this->database()->expects(self::once())->method('queryF')->with(
            '
			SELECT admin_force_noti FROM frm_notification
			WHERE user_id = %s
			AND frm_id = %s
			AND user_id_noti > %s ',
            ['integer', 'integer', 'integer'],
            [$user_id, $forum_id, 0]
        )->willReturn($mock_statement);
        $this->database()->expects(self::once())->method('fetchAssoc')->with($mock_statement)->willReturn(['admin_force_noti' => '1']);

        $instance = new ilForumNotification(375);
        $instance->setForumId($forum_id);
        $instance->setUserId($user_id);

        $this->assertTrue($instance->isAdminForceNotification());
    }

    public function testIsAdminForceNotificationFailed(): void
    {
        $forum_id = 745;
        $user_id = 271;

        $mock_statement = $this->createStub(ilDBStatement::class);
        $this->database()->expects(self::once())->method('queryF')->with(
            '
			SELECT admin_force_noti FROM frm_notification
			WHERE user_id = %s
			AND frm_id = %s
			AND user_id_noti > %s ',
            ['integer', 'integer', 'integer'],
            [$user_id, $forum_id, 0]
        )->willReturn($mock_statement);
        $this->database()->expects(self::once())->method('fetchAssoc')->with($mock_statement)->willReturn(null);

        $instance = new ilForumNotification(375);
        $instance->setForumId($forum_id);
        $instance->setUserId($user_id);

        $this->assertFalse($instance->isAdminForceNotification());
    }

    public function testIsUserToggleNotification(): void
    {
        $forum_id = 745;
        $user_id = 271;

        $mock_statement = $this->createStub(ilDBStatement::class);
        $this->database()->expects(self::once())->method('queryF')->with(
            '
			SELECT user_toggle_noti FROM frm_notification
			WHERE user_id = %s
			AND frm_id = %s
			AND user_id_noti > %s',
            ['integer', 'integer', 'integer'],
            [$user_id, $forum_id, 0]
        )->willReturn($mock_statement);
        $this->database()->expects(self::once())->method('fetchAssoc')->with($mock_statement)->willReturn(['user_toggle_noti' => '1']);

        $instance = new ilForumNotification(375);
        $instance->setForumId($forum_id);
        $instance->setUserId($user_id);

        $this->assertTrue($instance->isUserToggleNotification());
    }

    public function testIsUserToggleNotificationFailed(): void
    {
        $forum_id = 745;
        $user_id = 271;

        $mock_statement = $this->createStub(ilDBStatement::class);
        $this->database()->expects(self::once())->method('queryF')->with(
            '
			SELECT user_toggle_noti FROM frm_notification
			WHERE user_id = %s
			AND frm_id = %s
			AND user_id_noti > %s',
            ['integer', 'integer', 'integer'],
            [$user_id, $forum_id, 0]
        )->willReturn($mock_statement);
        $this->database()->expects(self::once())->method('fetchAssoc')->with($mock_statement)->willReturn(null);

        $instance = new ilForumNotification(375);
        $instance->setForumId($forum_id);
        $instance->setUserId($user_id);

        $this->assertFalse($instance->isUserToggleNotification());
    }

    public function testInsertAdminForce(): void
    {
        $user_toggle = true;
        $admin_force = false;
        $forum_id = 970;
        $user_id = 530;
        $obj_user_id = 3627;
        $interested_in_events = 15;
        $next_id = 3737;

        $this->user()->expects(self::once())->method('getId')->willReturn($obj_user_id);

        $this->database()->expects(self::once())->method('nextId')->willReturn($next_id);
        $this->database()->expects(self::once())->method('manipulateF')->with(
            '
			INSERT INTO frm_notification
				(notification_id, user_id, frm_id, admin_force_noti, user_toggle_noti, interested_events, user_id_noti)
			VALUES(%s, %s, %s, %s, %s, %s, %s)',
            ['integer', 'integer', 'integer', 'integer', 'integer', 'integer', 'integer'],
            [
                $next_id,
                $user_id,
                $forum_id,
                $admin_force,
                $user_toggle,
                $interested_in_events,
                $obj_user_id
            ]
        );

        $instance = new ilForumNotification(480);
        $instance->setUserId($user_id);
        $instance->setForumId($forum_id);
        $instance->setAdminForce($admin_force);
        $instance->setUserToggle($user_toggle);
        $instance->setInterestedEvents($interested_in_events);

        $instance->insertAdminForce();
    }

    public function testDeleteAdminForce(): void
    {
        $user_id = 739;
        $forum_id = 48849;

        $this->database()->expects(self::once())->method('manipulateF')->with(
            '
			DELETE FROM frm_notification
			WHERE 	user_id = %s
			AND		frm_id = %s
			AND		admin_force_noti = %s
			AND		user_id_noti > %s',
            ['integer', 'integer', 'integer', 'integer'],
            [$user_id, $forum_id, 1, 0]
        );

        $instance = new ilForumNotification(292);
        $instance->setUserId($user_id);
        $instance->setForumId($forum_id);

        $instance->deleteAdminForce();
    }

    public function testDeleteUserToggle(): void
    {
        $forum_id = 3877;
        $user_id = 3839;
        $this->database()->expects(self::once())->method('manipulateF')->with(
            '
			DELETE FROM frm_notification
			WHERE 	user_id = %s
			AND		frm_id = %s
			AND		admin_force_noti = %s
			AND		user_toggle_noti = %s
			AND		user_id_noti > %s',
            ['integer', 'integer', 'integer', 'integer', 'integer'],
            [$user_id, $forum_id, 1, 1, 0]
        );

        $instance = new ilForumNotification(3830);
        $instance->setUserId($user_id);
        $instance->setForumId($forum_id);
        $instance->deleteUserToggle();
    }

    public function testupdateUserToggle(): void
    {
        $user_toggle = true;
        $forum_id = 3877;
        $user_id = 3839;

        $this->database()->expects(self::once())->method('manipulateF')->with(
            'UPDATE frm_notification SET user_toggle_noti = %s WHERE user_id = %s AND frm_id = %s AND admin_force_noti = %s',
            ['integer', 'integer', 'integer', 'integer'],
            [$user_toggle, $user_id, $forum_id, 1]
        );

        $instance = new ilForumNotification(3830);
        $instance->setUserId($user_id);
        $instance->setForumId($forum_id);
        $instance->setUserToggle($user_toggle);
        $instance->updateUserToggle();
    }

    public function testCheckForumsExistsInsert(): void
    {
        $user_id = 927;
        $ref_id = 847;
        $node_data = [
            'child' => $ref_id
        ];
        $sub_tree = [['child' => 3719, 'ref_id' => 3738, 'obj_id' => 182]];
        $path_node = [['child' => $ref_id, 'type' => 'aa']];

        $this->tree()->expects(self::once())->method('getNodeData')->with($ref_id)->willReturn($node_data);
        $this->tree()->expects(self::once())->method('getNodePath')->with($sub_tree[0]['child'], $ref_id)->willReturn($path_node);
        $this->tree()->expects(self::once())->method('getSubTree')->with(
            $node_data,
            true,
            ['frm']
        )->willReturn($sub_tree);

        ilForumNotification::checkForumsExistsInsert($ref_id, $user_id);
    }

    public function testUpdate(): void
    {
        $forum_id = 1122;
        $user_id = 484;
        $events = 848;
        $user_toggle = true;
        $admin_force = false;
        $this->database()->expects(self::once())->method('manipulateF')->with(
            'UPDATE frm_notification SET admin_force_noti = %s, user_toggle_noti = %s, ' .
            'interested_events = %s WHERE user_id = %s AND frm_id = %s',
            ['integer', 'integer', 'integer', 'integer', 'integer'],
            [
                (int) $admin_force,
                (int) $user_toggle,
                $events,
                $user_id,
                $forum_id
            ]
        );

        $instance = new ilForumNotification(8380);
        $instance->setAdminForce($admin_force);
        $instance->setUserToggle($user_toggle);
        $instance->setInterestedEvents($events);
        $instance->setUserId($user_id);
        $instance->setForumId($forum_id);

        $instance->update();
    }

    public function testDeleteNotificationAllUsers(): void
    {
        $forum_id = 490;
        $this->database()->expects(self::once())->method('manipulateF')->with(
            'DELETE FROM frm_notification WHERE frm_id = %s AND user_id_noti > %s',
            ['integer', 'integer'],
            [$forum_id, 0]
        );

        $instance = new ilForumNotification(3490);
        $instance->setForumId($forum_id);

        $instance->deleteNotificationAllUsers();
    }


    public function testRead(): void
    {
        $forum_id = 4859;
        $row = [
            'notification_id' => 789,
            'user_id' => 490,
            'frm_id' => 380,
            'thread_id' => 280,
            'admin_force_noti' => 20,
            'user_toggle_noti' => 90,
            'interested_events' => 8,
            'user_id_noti' => 6,
        ];
        $mock_statement = $this->createStub(ilDBStatement::class);
        $this->database()->expects(self::exactly(2))->method('fetchAssoc')->willReturn(
            $row,
            null
        );
        $this->database()->expects(self::once())->method('queryF')->with(
            'SELECT * FROM frm_notification WHERE frm_id = %s',
            ['integer'],
            [$forum_id]
        )->willReturn($mock_statement);

        $instance = new ilForumNotification(84849);
        $instance->setForumId($forum_id);

        $this->assertSame([
            $row['user_id'] => $row,
        ], $instance->read());
    }

    public function testMergeThreadNotifications(): void
    {
        $src_row = ['user_id' => 47349];
        $mismatch_user_id_row = ['user_id' => 37, 'notification_id' => 48];
        $match_user_id_row = ['user_id' => $src_row['user_id'], 'notification_id' => 380];
        $target_id = 840;
        $src_id = 5749;
        $src_statement = $this->createStub(ilDBStatement::class);
        $target_statement = $this->createStub(ilDBStatement::class);
        $consecutive_query_string = [
            'SELECT notification_id, user_id FROM frm_notification WHERE frm_id = %s AND  thread_id = %s ORDER BY user_id ASC',
            'SELECT DISTINCT user_id FROM frm_notification WHERE frm_id = %s AND  thread_id = %s ORDER BY user_id ASC'
        ];
        $consecutive_query_value = [[0, $src_id], [0, $target_id]];
        $this->database()->expects(self::exactly(2))->method('queryF')->with(
            $this->callback(function ($value) use (&$consecutive_query_string) {
                $this->assertSame(array_shift($consecutive_query_string), $value);
                return true;
            }),
            $this->identicalTo(['integer', 'integer']),
            $this->callback(function ($value) use (&$consecutive_query_value) {
                $this->assertSame(array_shift($consecutive_query_value), $value);
                return true;
            })
        )->willReturnOnConsecutiveCalls($src_statement, $target_statement);

        $consecutive_fetch = [
            $target_statement,
            $target_statement,
            $src_statement,
            $src_statement,
            $src_statement
        ];
        $this->database()->expects(self::exactly(5))
                       ->method('fetchAssoc')
                       ->with(
                           $this->callback(function ($value) use (&$consecutive_fetch) {
                               $this->assertSame(array_shift($consecutive_fetch), $value);
                               return true;
                           })
                       )
                       ->willReturnOnConsecutiveCalls($src_row, null, $match_user_id_row, $mismatch_user_id_row, null);

        $this->database()->expects(self::once())->method('manipulateF')->with(
            'DELETE FROM frm_notification WHERE notification_id = %s',
            ['integer'],
            [$match_user_id_row['notification_id']]
        );

        $this->database()->expects(self::once())->method('update')->with(
            'frm_notification',
            ['thread_id' => ['integer', $target_id]],
            ['thread_id' => ['integer', $src_id]]
        );

        ilForumNotification::mergeThreadNotifications($src_id, $target_id);
    }

    public function testExistsNotification(): void
    {
        $admin_force = false;
        $forum_id = 7332;
        $user_id = 5758;

        $statement = $this->createStub(ilDBStatement::class);
        $this->database()->expects(self::once())->method('queryF')->with(
            'SELECT user_id FROM frm_notification WHERE user_id = %s AND frm_id = %s AND admin_force_noti = %s',
            ['integer', 'integer', 'integer'],
            [$user_id, $forum_id, (int) $admin_force]
        )->willReturn($statement);

        $this->database()->expects(self::once())->method('numRows')->with($statement)->willReturn(8);

        $instance = new ilForumNotification(434);
        $instance->setForumId($forum_id);
        $instance->setUserId($user_id);

        $this->assertTrue($instance->existsNotification());
    }

    protected function setUp(): void
    {
        global $DIC;

        $this->dic = is_object($DIC) ? clone $DIC : $DIC;

        $DIC = new Container();
        $DIC['ilDB'] = $this->createStub(ilDBInterface::class);
        $DIC['ilUser'] = $this->createStub(ilObjUser::class);
        $DIC['ilObjDataCache'] = $this->createStub(ilObjectDataCache::class);
        $DIC['tree'] = $this->createStub(ilTree::class);
    }

    private function database(): MockObject&ilDBInterface
    {
        if ($this->database === null) {
            global $DIC;

            $this->database = $this->createMock(ilDBInterface::class);
            $DIC['ilDB'] = $this->database;
        }

        return $this->database;
    }

    private function user(): MockObject&ilObjUser
    {
        if ($this->user === null) {
            global $DIC;

            $this->user = $this->createMock(ilObjUser::class);
            $DIC['ilUser'] = $this->user;
        }

        return $this->user;
    }

    private function tree(): MockObject&ilTree
    {
        if ($this->tree === null) {
            global $DIC;

            $this->tree = $this->createMock(ilTree::class);
            $DIC['tree'] = $this->tree;
        }

        return $this->tree;
    }

    protected function tearDown(): void
    {
        global $DIC;

        $DIC = $this->dic;

        parent::tearDown();
    }
}
