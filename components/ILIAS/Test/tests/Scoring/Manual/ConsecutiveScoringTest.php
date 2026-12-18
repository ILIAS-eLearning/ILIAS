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

use ILIAS\Language\Language;
use ILIAS\Test\Logging\TestLogger;
use ILIAS\Test\Participants\Participant;
use ILIAS\Test\Participants\ParticipantRepository;
use ILIAS\Test\Participants\User;
use ILIAS\Test\Scoring\Manual\ConsecutiveScoring;
use ILIAS\Test\Scoring\Manual\Positions;
use ILIAS\Test\Scoring\Manual\TestScoring;
use ILIAS\Test\TestManScoringDoneHelper;

class ConsecutiveScoringTest extends ilTestBaseTestCase
{
    private function getScoring(User $user, bool $anonymous = false): ConsecutiveScoring
    {
        $object = $this->createStub(ilObjTest::class);
        $object->method('getAnonOnlyParticipantIds')->willReturn([]);
        $object->method('getAnonymity')->willReturn($anonymous);
        $object->method('getId')->willReturn(99);
        $object->method('getUserData')->willReturn([]);

        $participant = $this->createStub(Participant::class);
        $participant->method('getUser')->willReturn($user);
        $participant_repository = $this->createStub(ParticipantRepository::class);
        $participant_repository->method('getParticipantByActiveId')->willReturn($participant);

        $lng = $this->createStub(Language::class);
        $lng->method('txt')->willReturnArgument(0);

        return new ConsecutiveScoring(
            new Positions([], [1 => 0], []),
            $object,
            $this->createStub(ilTestShuffler::class),
            $this->createStub(TestLogger::class),
            $this->createStub(TestScoring::class),
            $this->createStub(TestManScoringDoneHelper::class),
            $this->createStub(ilObjUser::class),
            $participant_repository,
            $lng
        );
    }

    public function testParticipantNamesWithExistingUser(): void
    {
        $scoring = $this->getScoring(new User(6, 'root', 'root', 'user'));
        $this->assertSame([1 => 'root user [root]'], $scoring->getParticipantNames());
    }

    public function testParticipantNamesWithDeletedUser(): void
    {
        $scoring = $this->getScoring(new User(196505));
        $this->assertSame([1 => 'user_deleted'], $scoring->getParticipantNames());
    }

    public function testParticipantNamesForImportedAnonymousUser(): void
    {
        $scoring = $this->getScoring(new User(ANONYMOUS_USER_ID, 'anonymous', '', '', '', 'Imported Participant'));
        $this->assertSame([1 => 'Imported Participant (imported)'], $scoring->getParticipantNames());
    }

    public function testParticipantNamesOnAnonymousTestUseExamId(): void
    {
        $scoring = $this->getScoring(new User(6, 'root', 'root', 'user'), true);
        $this->assertSame([1 => 'I_T99_A1_P0'], $scoring->getParticipantNames());
    }
}
