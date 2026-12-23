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

class ilStudyProgrammeSettingsRepositoryTest extends \PHPUnit\Framework\TestCase
{
    protected static $created;
    protected ilDBInterface $db;
    protected ilOrgUnitObjectTypePositionSetting $tps;

    protected function setUp(): void
    {
        $this->db = $this->createMock(ilDBInterface::class);
        $this->tps = $this->createMock(ilOrgUnitObjectTypePositionSetting::class);
        $this->tps->method('getActivationDefault')
            ->willReturn(1);
    }

    public function test_init(): ilStudyProgrammeSettingsDBRepository
    {
        $repo = new ilStudyProgrammeSettingsDBRepository(
            $this->db,
            $this->tps
        );
        $this->assertInstanceOf(ilStudyProgrammeSettingsRepository::class, $repo);
        return $repo;
    }

    #[\PHPUnit\Framework\Attributes\Depends('test_init')]
    public function testPRGRepoEditAndUpdate(ilStudyProgrammeSettingsDBRepository $repo)
    {
        $this->markTestSkipped('Failed for some unknown reason.');

        $repo = new ilStudyProgrammeSettingsDBRepository(
            $this->db,
            $this->tps
        );
        $set = $repo->createFor(-1);
        $this->assertEquals($set->getTypeSettings()->getTypeId(), ilStudyProgrammeSettings::DEFAULT_SUBTYPE);
        $this->assertEquals($set->getAssessmentSettings()->getStatus(), ilStudyProgrammeSettings::STATUS_DRAFT);
        $this->assertEquals($set->getLPMode(), ilStudyProgrammeSettings::MODE_UNDEFINED);
        $this->assertEquals($set->getAssessmentSettings()->getPoints(), ilStudyProgrammeSettings::DEFAULT_POINTS);
        $this->assertEquals($set->getDeadlineSettings()->getDeadlinePeriod(), 0);
        $this->assertNull($set->getDeadlineSettings()->getDeadlineDate());
        $this->assertEquals($set->getValidityOfQualificationSettings()->getQualificationPeriod(), ilStudyProgrammeSettings::NO_VALIDITY_OF_QUALIFICATION_PERIOD);
        $this->assertNull($set->getValidityOfQualificationSettings()->getQualificationDate());
        $this->assertEquals($set->getValidityOfQualificationSettings()->getRestartPeriod(), ilStudyProgrammeSettings::NO_RESTART);

        $repo = new ilStudyProgrammeSettingsDBRepository(
            $this->db,
            $this->tps
        );
        ilStudyProgrammeSettingsDBRepository::clearCache();
        $set = $repo->get(-1);
        $this->assertEquals($set->getSubtypeId(), ilStudyProgrammeSettings::DEFAULT_SUBTYPE);
        $this->assertEquals($set->getAssessmentSettings()->getStatus(), ilStudyProgrammeSettings::STATUS_DRAFT);
        $this->assertEquals($set->getLPMode(), ilStudyProgrammeSettings::MODE_UNDEFINED);
        $this->assertEquals($set->getPoints(), ilStudyProgrammeSettings::DEFAULT_POINTS);
        $this->assertEquals($set->getDeadlinePeriod(), 0);
        $this->assertNull($set->getDeadlineDate());
        $this->assertEquals($set->getValidityOfQualificationPeriod(), ilStudyProgrammeSettings::NO_VALIDITY_OF_QUALIFICATION_PERIOD);
        $this->assertNull($set->getValidityOfQualificationDate());
        $this->assertEquals($set->getRestartPeriod(), ilStudyProgrammeSettings::NO_RESTART);

        $set->setSubtypeId(123)
            ->setStatus(ilStudyProgrammeSettings::STATUS_ACTIVE)
            ->setLPMode(ilStudyProgrammeSettings::MODE_POINTS)
            ->setPoints(10)
            ->setDeadlinePeriod(10)
            ->setValidityOfQualificationPeriod(20)
            ->setRestartPeriod(30);
        $repo->update($set);
        ilStudyProgrammeSettingsDBRepository::clearCache();
        $set = $repo->get(-1);
        $this->assertEquals($set->getSubtypeId(), 123);
        $this->assertEquals($set->getStatus(), ilStudyProgrammeSettings::STATUS_ACTIVE);
        $this->assertEquals($set->getLPMode(), ilStudyProgrammeSettings::MODE_POINTS);
        $this->assertEquals($set->getPoints(), 10);
        $this->assertEquals($set->getDeadlinePeriod(), 10);
        $this->assertNull($set->getDeadlineDate());
        $this->assertEquals($set->getValidityOfQualificationPeriod(), 20);
        $this->assertNull($set->getValidityOfQualificationDate());
        $this->assertEquals($set->getRestartPeriod(), 30);

        $set->setSubtypeId(123)
            ->setDeadlineDate(new DateTime())
            ->setValidityOfQualificationDate(DateTime::createFromFormat('Ymd', '20200101'))
            ->setRestartPeriod(ilStudyProgrammeSettings::NO_RESTART);
        $repo->update($set);
        ilStudyProgrammeSettingsDBRepository::clearCache();
        $set = $repo->get(-1);
        $this->assertEquals($set->getDeadlinePeriod(), 0);
        $this->assertEquals($set->getDeadlineDate()->format('Ymd'), (new DateTime())->format('Ymd'));
        $this->assertEquals($set->getValidityOfQualificationDate()->format('Ymd'), '20200101');
        $this->assertEquals($set->getValidityOfQualificationPeriod(), ilStudyProgrammeSettings::NO_VALIDITY_OF_QUALIFICATION_PERIOD);
        $this->assertEquals($set->getRestartPeriod(), ilStudyProgrammeSettings::NO_RESTART);

        $repo = new ilStudyProgrammeSettingsDBRepository(
            $this->db,
            $this->tps
        );
        ilStudyProgrammeSettingsDBRepository::clearCache();
        $set = $repo->get(-1);
        $this->assertEquals($set->getSubtypeId(), 123);
        $this->assertEquals($set->getStatus(), ilStudyProgrammeSettings::STATUS_ACTIVE);
        $this->assertEquals($set->getLPMode(), ilStudyProgrammeSettings::MODE_POINTS);
        $this->assertEquals($set->getPoints(), 10);
    }

    #[\PHPUnit\Framework\Attributes\Depends('testPRGRepoEditAndUpdate')]
    public function testPRGRepoDelete()
    {
        $this->expectException(\LogicException::class);
        $repo = new ilStudyProgrammeSettingsDBRepository(
            $this->db,
            $this->tps
        );
        $set = $repo->get(-1);
        $this->assertEquals($set->getSubtypeId(), 123);
        $this->assertEquals($set->getStatus(), ilStudyProgrammeSettings::STATUS_ACTIVE);
        $this->assertEquals($set->getLPMode(), ilStudyProgrammeSettings::MODE_POINTS);
        $this->assertEquals($set->getPoints(), 10);
        $repo->delete($set);
        $repo->get(-1);
    }

    public static function restartPeriodProvider(): array
    {
        return [
            'no restart' => [null, ilStudyProgrammeSettings::NO_RESTART],
            'restart one day before expiry' => [1, 1]
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('restartPeriodProvider')]
    public function testPRGRepoStoresRestartPeriod(?int $restart_period, int $expected): void
    {
        $settings = new ilStudyProgrammeSettings(
            47477,
            new ilStudyProgrammeTypeSettings(ilStudyProgrammeSettings::DEFAULT_SUBTYPE),
            new ilStudyProgrammeAssessmentSettings(
                ilStudyProgrammeSettings::DEFAULT_POINTS,
                ilStudyProgrammeSettings::STATUS_ACTIVE
            ),
            new ilStudyProgrammeDeadlineSettings(null, null),
            new ilStudyProgrammeValidityOfAchievedQualificationSettings(2, null, $restart_period, false),
            new ilStudyProgrammeAutoMailSettings(false, null, null)
        );
        $settings = $settings
            ->setLPMode(ilStudyProgrammeSettings::MODE_UNDEFINED)
            ->setLastChange(new DateTime());

        $this->db->method('query')->willReturn($this->createMock(ilDBStatement::class));
        $this->db->method('fetchAssoc')->willReturn(['obj_id' => 47477]);

        $stored = null;
        $this->db
            ->expects($this->once())
            ->method('update')
            ->willReturnCallback(function (string $table, array $values) use (&$stored): int {
                $stored = $values['vq_restart_period'][1];
                return 1;
            });

        (new ilStudyProgrammeSettingsDBRepository($this->db, $this->tps))->update($settings);
        ilStudyProgrammeSettingsDBRepository::clearCache();

        $this->assertSame($expected, $stored);
    }

    public function testPRGRepoReassignmentIgnoresProgrammesWithoutRestartPeriod(): void
    {
        $this->db
            ->expects($this->once())
            ->method('query')
            ->with($this->stringEndsWith(' AND vq_restart_period > 0'))
            ->willReturn($this->createMock(ilDBStatement::class));

        $repo = new ilStudyProgrammeSettingsDBRepository($this->db, $this->tps);
        $this->assertSame([], $repo->getProgrammeIdsWithReassignmentForExpiringValidity());
    }
}
