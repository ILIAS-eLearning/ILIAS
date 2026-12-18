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

namespace ILIAS\News\Tests\Domain;

use ILIAS\News\Data\NewsContext;
use ILIAS\News\Domain\NewsStartDateResolver;
use ILIAS\News\Tests\Domain\Fixture\ArrayNewsStartDateSettings;
use PHPUnit\Framework\TestCase;

class NewsStartDateResolverTest extends TestCase
{
    private const GROUP_START = '2026-05-15 00:00:00';
    private const EARLIER_START = '2026-03-01 00:00:00';
    private const LATER_START = '2026-06-01 00:00:00';

    public function testNoStartDateIsResolvedWithoutSettings(): void
    {
        $resolver = $this->resolverFor([]);
        $contexts = [$this->group(), $this->forumInGroup()];

        $start_dates = $resolver->resolve($contexts);

        $this->assertSame([], $start_dates);
    }

    public function testStartDateAppliesToTheGroupItself(): void
    {
        $resolver = $this->resolverFor([100 => self::GROUP_START]);
        $contexts = [$this->group()];

        $start_dates = $resolver->resolve($contexts);

        $this->assertSame([1000], array_keys($start_dates));
        $this->assertSame(self::GROUP_START, $start_dates[1000]->format('Y-m-d H:i:s'));
    }

    public function testStartDateOfGroupAppliesToAggregatedForum(): void
    {
        $resolver = $this->resolverFor([100 => self::GROUP_START]);
        $contexts = [$this->group(), $this->forumInGroup()];

        $start_dates = $resolver->resolve($contexts);

        $this->assertEqualsCanonicalizing([1000, 1001], array_keys($start_dates));
        $this->assertSame(self::GROUP_START, $start_dates[1001]->format('Y-m-d H:i:s'));
    }

    public function testStartDateOfCourseAppliesToObjectsBelowNestedFolder(): void
    {
        $course = new NewsContext(200, 2000, 'crs');
        $folder = new NewsContext(201, 2001, 'fold', 200, 1);
        $forum = new NewsContext(202, 2002, 'frm', 201, 2);
        $resolver = $this->resolverFor([200 => self::GROUP_START]);
        $contexts = [$course, $folder, $forum];

        $start_dates = $resolver->resolve($contexts);

        $this->assertEqualsCanonicalizing([2000, 2001, 2002], array_keys($start_dates));
    }

    public function testStartDateIsAppliedIndependentlyOfContextOrder(): void
    {
        $resolver = $this->resolverFor([100 => self::GROUP_START]);
        $contexts = [$this->forumInGroup(), $this->group()];

        $start_dates = $resolver->resolve($contexts);

        $this->assertEqualsCanonicalizing([1000, 1001], array_keys($start_dates));
    }

    public function testSiblingGroupWithoutStartDateIsNotAffected(): void
    {
        $other_group = new NewsContext(300, 3000, 'grp');
        $other_forum = new NewsContext(301, 3001, 'frm', 300, 1);
        $resolver = $this->resolverFor([100 => self::GROUP_START]);
        $contexts = [
            $this->group(),
            $this->forumInGroup(),
            $other_group,
            $other_forum,
        ];

        $start_dates = $resolver->resolve($contexts);

        $this->assertEqualsCanonicalizing([1000, 1001], array_keys($start_dates));
    }

    public function testObjectWithoutAggregatedParentKeepsNoStartDate(): void
    {
        $favourite_forum = new NewsContext(400, 4000, 'frm');
        $resolver = $this->resolverFor([100 => self::GROUP_START]);
        $contexts = [$favourite_forum];

        $start_dates = $resolver->resolve($contexts);

        $this->assertSame([], $start_dates);
    }

    public function testLatestStartDateWinsForNestedContainers(): void
    {
        $course = new NewsContext(200, 2000, 'crs');
        $group = new NewsContext(201, 2001, 'grp', 200, 1);
        $forum = new NewsContext(202, 2002, 'frm', 201, 2);
        $resolver = $this->resolverFor([
            200 => self::EARLIER_START,
            201 => self::LATER_START,
        ]);
        $contexts = [$course, $group, $forum];

        $start_dates = $resolver->resolve($contexts);

        $this->assertSame(self::EARLIER_START, $start_dates[2000]->format('Y-m-d H:i:s'));
        $this->assertSame(self::LATER_START, $start_dates[2001]->format('Y-m-d H:i:s'));
        $this->assertSame(self::LATER_START, $start_dates[2002]->format('Y-m-d H:i:s'));
    }

    public function testEarlierStartDateOfNestedContainerDoesNotWeakenParentStartDate(): void
    {
        $course = new NewsContext(200, 2000, 'crs');
        $group = new NewsContext(201, 2001, 'grp', 200, 1);
        $resolver = $this->resolverFor([
            200 => self::LATER_START,
            201 => self::EARLIER_START,
        ]);
        $contexts = [$course, $group];

        $start_dates = $resolver->resolve($contexts);

        $this->assertSame(self::LATER_START, $start_dates[2001]->format('Y-m-d H:i:s'));
    }

    public function testContextWithMultipleReferencesUsesLatestStartDate(): void
    {
        $first_reference = new NewsContext(500, 5000, 'frm', 100, 1);
        $second_reference = new NewsContext(501, 5000, 'frm', 300, 1);
        $other_group = new NewsContext(300, 3000, 'grp');
        $resolver = $this->resolverFor([
            100 => self::EARLIER_START,
            300 => self::LATER_START,
        ]);
        $contexts = [
            $this->group(),
            $other_group,
            $first_reference,
            $second_reference,
        ];

        $start_dates = $resolver->resolve($contexts);

        $this->assertSame(self::LATER_START, $start_dates[5000]->format('Y-m-d H:i:s'));
    }

    public function testCyclicParentReferencesDoNotLoopForever(): void
    {
        $first = new NewsContext(600, 6000, 'fold', 601, 1);
        $second = new NewsContext(601, 6001, 'fold', 600, 1);
        $resolver = $this->resolverFor([600 => self::GROUP_START]);
        $contexts = [$first, $second];

        $start_dates = $resolver->resolve($contexts);

        $this->assertEqualsCanonicalizing([6000, 6001], array_keys($start_dates));
    }

    /**
     * @param array<int, string> $start_dates_by_ref_id
     */
    private function resolverFor(array $start_dates_by_ref_id): NewsStartDateResolver
    {
        return new NewsStartDateResolver(new ArrayNewsStartDateSettings($start_dates_by_ref_id));
    }

    private function group(): NewsContext
    {
        return new NewsContext(100, 1000, 'grp');
    }

    private function forumInGroup(): NewsContext
    {
        return new NewsContext(101, 1001, 'frm', 100, 1);
    }
}
