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

use ILIAS\OnScreenChat\Repository\Subscriber;

class SubscriberRepositoryTest extends ilOnScreenChatBaseTestCase
{
    public function testSubscribersCanBeRetrieved(): void
    {
        $user = $this->getStubBuilder(ilObjUser::class)->onlyMethods(['getId'])->disableOriginalConstructor()->getStub();
        $user->method('getId')->willReturn(1);
        $db = $this->createMock(ilDBInterface::class);
        $result = $this->createStub(ilDBStatement::class);

        $consecutive = ['FROM osc_activity', 'FROM osc_messages'];
        $db->expects($this->exactly(2))
            ->method('queryF')
            ->with(
                $this->callback(function ($value) use (&$consecutive) {
                    $this->assertStringContainsString(array_shift($consecutive), $value);
                    return true;
                }),
                $this->isArray(),
                $this->isArray()
            )
            ->willReturn($result);

        $db->expects($this->once())
            ->method('query')
            ->with($this->stringContains('FROM osc_conversation'))
            ->willReturn($result);

        $db->expects($this->exactly(10))->method('fetchAssoc')->with($result)->willReturnOnConsecutiveCalls(
            ['conversation_id' => '1'],
            ['conversation_id' => '2'],
            null,
            ['conversation_id' => '1'],
            ['conversation_id' => '3'],
            null,
            ['participants' => json_encode([['id' => 1], ['id' => 2], ['id' => 3]], JSON_THROW_ON_ERROR)],
            ['participants' => json_encode([['id' => 1], ['id' => 4]], JSON_THROW_ON_ERROR)],
            ['participants' => json_encode([['id' => 1], ['id' => 6]], JSON_THROW_ON_ERROR)],
            null,
        );

        $repository = new class ($db, $user) extends Subscriber {
            public function getDataByUserIds(array $user_ids): array
            {
                $data = [];
                foreach ($user_ids as $user_id) {
                    $data[$user_id] = [
                        'public_name' => 'User ' . $user_id,
                        'profile_image' => 'Image ' . $user_id
                    ];
                }

                return $data;
            }
        };

        $profile_data = $repository->getInitialUserProfileData();
        $this->assertCount(5, $profile_data);
    }
}
