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
use PHPUnit\Framework\MockObject\InvocationMocker;

class ilForumTopicTest extends TestCase
{
    private ?Container $dic = null;
    private (MockObject&ilDBInterface)|null $database = null;
    private (MockObject&ilObjUser)|null $user = null;

    public function testConstruct(): void
    {
        $id = 78;

        $value_as_object = new stdClass();

        $value_as_object->thr_top_fk = 8;
        $value_as_object->thr_display_user_id = 8;
        $value_as_object->thr_usr_alias = '';
        $value_as_object->thr_subject = '';
        $value_as_object->thr_date = '';
        $value_as_object->thr_update = '';
        $value_as_object->import_name = '';
        $value_as_object->thr_num_posts = 8;
        $value_as_object->thr_last_post = '';
        $value_as_object->visits = 8;
        $value_as_object->is_sticky = false;
        $value_as_object->is_closed = false;
        $value_as_object->frm_obj_id = 8;
        $value_as_object->avg_rating = 9;
        $value_as_object->thr_author_id = 8;

        $mock_statement = $this->createMock(ilDBStatement::class);
        $mock_statement->expects(self::once())
                      ->method('fetchRow')
                      ->with(ilDBConstants::FETCHMODE_OBJECT)
                      ->willReturn($value_as_object);

        $this->withIgnoredQuery(
            $this->database()->expects(self::once())->method('queryF'),
            ['integer'],
            [$id]
        )->willReturn($mock_statement);

        $instance = new ilForumTopic($id);

        $this->assertInstanceOf(ilForumTopic::class, $instance);
    }

    public function testAssignData(): void
    {
        $data = [
            'thr_pk' => '',
            'thr_top_fk' => '',
            'thr_subject' => '',
            'thr_display_user_id' => '',
            'thr_usr_alias' => '',
            'thr_last_post' => '',
            'thr_date' => '',
            'thr_update' => '',
            'visits' => '',
            'import_name' => '',
            'is_sticky' => '',
            'is_closed' => '',
            'avg_rating' => '',
            'thr_author_id' => '',

            'num_posts' => '',
            'num_unread_posts' => '',
            'usr_notification_is_enabled' => '',
        ];

        $instance = new ilForumTopic();
        $instance->assignData($data);

        $this->assertSame(0, $instance->getId());
        $this->assertSame(0, $instance->getForumId());
        $this->assertSame('', $instance->getSubject());
        $this->assertSame(0, $instance->getDisplayUserId());
        $this->assertSame('', $instance->getUserAlias());
        $this->assertSame('', $instance->getLastPostString());
        $this->assertSame('', $instance->getCreateDate());
        $this->assertSame('', $instance->getChangeDate());
        $this->assertSame(0, $instance->getVisits());
        $this->assertSame('', $instance->getImportName());
        $this->assertFalse($instance->isSticky());
        $this->assertFalse($instance->isClosed());
        $this->assertSame(0.0, $instance->getAverageRating());
        $this->assertSame(0, $instance->getThrAuthorId());

        $this->assertSame(0, $instance->getNumPosts());
        $this->assertSame(0, $instance->getNumUnreadPosts());
        $this->assertFalse($instance->isUserNotificationEnabled());
    }

    public function testInsert(): void
    {
        $this->database();
        $instance = new ilForumTopic();
        $next_id = 8;
        $instance->setId(9);
        $instance->setForumId(10);
        $instance->setSubject('aa');
        $instance->setDisplayUserId(188);
        $instance->setUserAlias('jl');
        $instance->setNumPosts(86);
        $instance->setLastPostString('ahssh');
        $instance->setCreateDate('some date');
        $instance->setImportName('xaii');
        $instance->setSticky(true);
        $instance->setClosed(true);
        $instance->setAverageRating(78);
        $instance->setThrAuthorId(8890);

        $this->database()->expects(self::once())->method('nextId')->with('frm_threads')->willReturn($next_id);

        $this->database()->expects(self::once())->method('insert')->with(
            'frm_threads',
            [
                'thr_pk' => ['integer', $next_id],
                'thr_top_fk' => ['integer', 10],
                'thr_subject' => ['text', 'aa'],
                'thr_display_user_id' => ['integer', 188],
                'thr_usr_alias' => ['text', 'jl'],
                'thr_num_posts' => ['integer', 86],
                'thr_last_post' => ['text', 'ahssh'],
                'thr_date' => ['timestamp', 'some date'],
                'thr_update' => ['timestamp', null],
                'import_name' => ['text', 'xaii'],
                'is_sticky' => ['integer', 1],
                'is_closed' => ['integer', 1],
                'avg_rating' => ['text', 78],
                'thr_author_id' => ['integer', 8890],
            ]
        );

        $this->assertTrue($instance->insert());
    }

    public function testInsertFalse(): void
    {
        $this->database();
        $instance = new ilForumTopic();
        $this->database()->expects(self::never())->method('nextId');
        $this->database()->expects(self::never())->method('insert');
        $instance->setForumId(0);
        $this->assertFalse($instance->insert());
    }

    public function testUpdate(): void
    {
        $this->database();
        $instance = new ilForumTopic();
        $instance->setId(8);
        $instance->setForumId(789);
        $instance->setSubject('abc');
        $instance->setNumPosts(67);
        $instance->setLastPostString('hej');
        $instance->setAverageRating(27);

        $this->withIgnoredQuery(
            $this->database()->expects(self::once())->method('manipulateF'),
            ['integer', 'text', 'timestamp', 'integer', 'text', 'text', 'integer'],
            [
                789,
                'abc',
                date('Y-m-d H:i:s'),
                67,
                'hej',
                '27',
                8,
            ]
        )->willReturn(0);
        $this->assertTrue($instance->update());
    }

    public function testUpdateFalse(): void
    {
        $this->database();
        $instance = new ilForumTopic();
        $this->database()->expects(self::never())->method('manipulateF');
        $instance->setForumId(0);
        $this->assertFalse($instance->update());
    }

    public function testReload(): void
    {
        $mock_statement = $this->createMock(ilDBStatement::class);
        $mock_statement->expects(self::once())->method('fetchRow')->willReturn(null);
        $this->database()->expects(self::once())->method('queryF')->willReturn($mock_statement);
        $instance = new ilForumTopic();
        $instance->setId(89);
        $instance->reload();
    }

    public function testGetPostRootId(): void
    {
        $id = 909;
        $std_object = new stdClass();
        $std_object->pos_fk = 5678;
        $mock_statement = $this->createStub(ilDBStatement::class);
        $this->database()->expects(self::once())->method('queryF')->with(
            'SELECT pos_fk FROM frm_posts_tree WHERE thr_fk = %s AND parent_pos = %s AND depth = %s ORDER BY rgt DESC',
            ['integer', 'integer', 'integer'],
            [$id, 0, 1]
        )->willReturn($mock_statement);
        $this->database()->expects(self::once())->method('fetchObject')->with($mock_statement)->willReturn($std_object);

        $instance = new ilForumTopic();
        $instance->setId($id);
        $this->assertSame($std_object->pos_fk, $instance->getPostRootId());
    }

    public function testGetPostRootIdFailed(): void
    {
        $id = 909;
        $mock_statement = $this->createStub(ilDBStatement::class);
        $this->database()->expects(self::once())->method('queryF')->with(
            'SELECT pos_fk FROM frm_posts_tree WHERE thr_fk = %s AND parent_pos = %s AND depth = %s ORDER BY rgt DESC',
            ['integer', 'integer', 'integer'],
            [$id, 0, 1]
        )->willReturn($mock_statement);
        $this->database()->expects(self::once())->method('fetchObject')->with($mock_statement)->willReturn(null);

        $instance = new ilForumTopic();
        $instance->setId($id);
        $this->assertSame(0, $instance->getPostRootId());
    }

    public function testCountPosts(): void
    {
        $id = 789;
        $mock_statement = $this->createStub(ilDBStatement::class);
        $this->withIgnoredQuery(
            $this->database()->expects(self::once())->method('queryF'),
            ['integer'],
            [$id]
        )->willReturn($mock_statement);
        $this->database()->expects(self::once())->method('fetchAssoc')->with($mock_statement)->willReturn(['cnt' => 678]);

        $instance = new ilForumTopic();
        $instance->setId($id);
        $this->assertSame(678, $instance->countPosts(true));
    }

    public function testCountPostsFailed(): void
    {
        $id = 789;
        $mock_statement = $this->createStub(ilDBStatement::class);
        $this->withIgnoredQuery(
            $this->database()->expects(self::once())->method('queryF'),
            ['integer'],
            [$id]
        )->willReturn($mock_statement);
        $this->database()->expects(self::once())->method('fetchAssoc')->with($mock_statement)->willReturn(null);

        $instance = new ilForumTopic();
        $instance->setId($id);
        $this->assertSame(0, $instance->countPosts(true));
    }

    public function testCountActivePosts(): void
    {
        $id = 789;
        $user_id = 354;
        $this->user()->expects(self::once())->method('getId')->willReturn($user_id);
        $mock_statement = $this->createStub(ilDBStatement::class);
        $this->withIgnoredQuery(
            $this->database()->expects(self::once())->method('queryF'),
            ['integer', 'integer', 'integer', 'integer'],
            ['1', '0', $user_id, $id]
        )->willReturn($mock_statement);
        $this->database()->expects(self::once())->method('fetchAssoc')->with($mock_statement)->willReturn(['cnt' => 79]);

        $instance = new ilForumTopic();
        $instance->setId($id);
        $this->assertSame(79, $instance->countActivePosts(true));
    }

    public function testCountActivePostsFailed(): void
    {
        $id = 789;
        $user_id = 354;
        $this->user()->expects(self::once())->method('getId')->willReturn($user_id);
        $mock_statement = $this->createStub(ilDBStatement::class);
        $this->withIgnoredQuery(
            $this->database()->expects(self::once())->method('queryF'),
            ['integer', 'integer', 'integer', 'integer'],
            ['1', '0', $user_id, $id]
        )->willReturn($mock_statement);
        $this->database()->expects(self::once())->method('fetchAssoc')->with($mock_statement)->willReturn(null);

        $instance = new ilForumTopic();
        $instance->setId($id);
        $this->assertSame(0, $instance->countActivePosts(true));
    }

    public function testGetAllPostIds(): void
    {
        $first_row = new stdClass();
        $first_row->pos_pk = 89;
        $id = 284;
        $mock_statement = $this->createMock(ilDBStatement::class);
        $mock_statement->expects(self::exactly(2))
                      ->method('fetchRow')
                      ->with(ilDBConstants::FETCHMODE_OBJECT)
                      ->willReturnOnConsecutiveCalls($first_row, null);
        $this->database()->expects(self::once())->method('queryF')->with(
            'SELECT pos_pk FROM frm_posts WHERE pos_thr_fk = %s',
            ['integer'],
            [$id]
        )->willReturn($mock_statement);

        $instance = new ilForumTopic();
        $instance->setId($id);
        $this->assertSame([$first_row->pos_pk => $first_row->pos_pk], $instance->getAllPostIds());
    }

    public function testIsNotificationEnabled(): void
    {
        $id = 723;
        $user_id = 639;

        $this->database();
        $instance = new ilForumTopic();
        $instance->setId($id);

        $mock_statement = $this->createStub(ilDBStatement::class);
        $this->database()->expects(self::once())->method('queryF')->with(
            'SELECT COUNT(notification_id) cnt FROM frm_notification WHERE user_id = %s AND thread_id = %s',
            ['integer', 'integer'],
            [$user_id, $id]
        )->willReturn($mock_statement);
        $this->database()->expects(self::once())->method('fetchAssoc')->with($mock_statement)->willReturn(['cnt' => 46]);

        $this->assertTrue($instance->isNotificationEnabled($user_id));
    }

    public function testIsNotificationEnabledNoResult(): void
    {
        $id = 723;
        $user_id = 639;

        $this->database();
        $instance = new ilForumTopic();
        $instance->setId($id);

        $mock_statement = $this->createStub(ilDBStatement::class);
        $this->database()->expects(self::once())->method('queryF')->with(
            'SELECT COUNT(notification_id) cnt FROM frm_notification WHERE user_id = %s AND thread_id = %s',
            ['integer', 'integer'],
            [$user_id, $id]
        )->willReturn($mock_statement);
        $this->database()->expects(self::once())->method('fetchAssoc')->with($mock_statement)->willReturn(null);

        $this->assertFalse($instance->isNotificationEnabled($user_id));
    }

    public function testIsNotificationEnabledInvalidIds(): void
    {
        $id = 723;
        $user_id = 0;

        $this->database();
        $instance = new ilForumTopic();
        $instance->setId($id);

        $this->database()->expects(self::never())->method('queryF');
        $this->database()->expects(self::never())->method('fetchAssoc');

        $this->assertFalse($instance->isNotificationEnabled($user_id));
    }

    public function testEnableNotification(): void
    {
        $next_id = 3847;
        $id = 3739;
        $user_id = 8283;

        $mock_statement = $this->createStub(ilDBStatement::class);
        $this->database()->expects(self::once())->method('nextId')->with('frm_notification')->willReturn($next_id);
        $this->database()->expects(self::once())->method('queryF')->willReturn($mock_statement);
        $this->withIgnoredQuery(
            $this->database()->expects(self::once())->method('manipulateF'),
            ['integer', 'integer', 'integer'],
            [$next_id, $user_id, $id]
        )->willReturn(0);
        $this->database()->expects(self::once())->method('fetchAssoc')->with($mock_statement)->willReturn(['cnt' => 0]);

        $instance = new ilForumTopic();
        $instance->setId($id);
        $instance->enableNotification($user_id);
    }

    public function testDisableNotification(): void
    {
        $id = 384;
        $user_id = 48475;

        $this->database()->expects(self::once())->method('manipulateF')->with(
            'DELETE FROM frm_notification WHERE user_id = %s AND thread_id = %s',
            ['integer', 'integer'],
            [$user_id, $id]
        );

        $instance = new ilForumTopic();
        $instance->setId($id);
        $instance->disableNotification($user_id);
    }

    public function testMakeSticky(): void
    {
        $id = 1929;

        $this->database()->expects(self::once())->method('manipulateF')->with(
            'UPDATE frm_threads SET is_sticky = %s WHERE thr_pk = %s',
            ['integer', 'integer'],
            [1, $id]
        );

        $instance = new ilForumTopic();
        $instance->setId($id);
        $this->assertTrue($instance->makeSticky());
    }

    public function testMakeStickyFailed(): void
    {
        $this->database()->expects(self::never())->method('manipulateF');

        $instance = new ilForumTopic();
        $this->assertFalse($instance->makeSticky());
    }

    public function testUnmakeSticky(): void
    {
        $id = 1929;

        $this->database()->expects(self::once())->method('manipulateF')->with(
            'UPDATE frm_threads SET is_sticky = %s WHERE thr_pk = %s',
            ['integer', 'integer'],
            [0, $id]
        );

        $instance = new ilForumTopic();
        $instance->setId($id);
        $instance->setSticky(true);
        $this->assertTrue($instance->unmakeSticky());
    }

    public function testUnmakeStickyFalse(): void
    {
        $id = 1929;

        $this->database()->expects(self::never())->method('manipulateF');

        $instance = new ilForumTopic();
        $instance->setId($id);
        $this->assertFalse($instance->unmakeSticky());
    }

    public function testClose(): void
    {
        $id = 1929;

        $this->database()->expects(self::once())->method('manipulateF')->with(
            'UPDATE frm_threads SET is_closed = %s WHERE thr_pk = %s',
            ['integer', 'integer'],
            [1, $id]
        );

        $instance = new ilForumTopic();
        $instance->setId($id);
        $instance->setClosed(false);
        $instance->close();
    }

    public function testReopen(): void
    {
        $id = 1929;

        $this->database()->expects(self::once())->method('manipulateF')->with(
            'UPDATE frm_threads SET is_closed = %s WHERE thr_pk = %s',
            ['integer', 'integer'],
            [0, $id]
        );

        $instance = new ilForumTopic();
        $instance->setId($id);
        $instance->setClosed(true);
        $instance->reopen();
    }

    protected function setUp(): void
    {
        global $DIC;

        $this->dic = is_object($DIC) ? clone $DIC : $DIC;

        $DIC = new Container();
        $DIC['ilDB'] = $this->createStub(ilDBInterface::class);
        $DIC['ilUser'] = $this->createStub(ilObjUser::class);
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

    protected function tearDown(): void
    {
        global $DIC;

        $DIC = $this->dic;

        parent::tearDown();
    }

    private function withIgnoredQuery(InvocationMocker $mock, array ...$expected): InvocationMocker
    {
        return $mock->willReturnCallback(function ($ignored, ...$actual) use ($expected): void {
            $this->assertSame($expected, $actual);
        });
    }
}
