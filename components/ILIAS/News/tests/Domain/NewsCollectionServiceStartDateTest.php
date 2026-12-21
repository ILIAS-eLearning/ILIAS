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

use ilObjectDataCache;
use ilObjUser;
use ilRbacSystem;
use ILIAS\News\Data\NewsCollection;
use ILIAS\News\Data\NewsContext;
use ILIAS\News\Data\NewsCriteria;
use ILIAS\News\Domain\NewsCollectionService;
use ILIAS\News\Domain\NewsStartDateResolver;
use ILIAS\News\Domain\UserContextResolver;
use ILIAS\News\Persistence\NewsCache;
use ILIAS\News\Persistence\NewsRepository;
use ILIAS\News\Tests\Domain\Fixture\ArrayNewsStartDateSettings;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class NewsCollectionServiceStartDateTest extends TestCase
{
    private const GROUP_OBJ_ID = 1000;
    private const FORUM_OBJ_ID = 1001;
    private const GROUP_START = '2026-05-15 00:00:00';

    private NewsRepository&MockObject $repository;
    private NewsCache&MockObject $cache;
    private UserContextResolver&MockObject $user_context_resolver;
    private NewsCollectionService $service;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(NewsRepository::class);
        $this->cache = $this->createMock(NewsCache::class);
        $this->user_context_resolver = $this->createMock(UserContextResolver::class);
        $rbac = $this->createMock(ilRbacSystem::class);
        $rbac->method('checkAccess')->willReturn(true);

        $this->cache->method('getAggregatedContexts')->willReturnCallback(
            fn(array $contexts): array => ['hit' => $this->groupWithForum(), 'missing' => []]
        );
        $this->repository->method('filterContext')->willReturnCallback(fn(array $contexts) => $contexts);

        $this->service = new NewsCollectionService(
            $this->repository,
            $this->cache,
            $this->user_context_resolver,
            $this->createMock(ilObjectDataCache::class),
            $rbac,
            new NewsStartDateResolver(new ArrayNewsStartDateSettings([100 => self::GROUP_START]))
        );
    }

    public function testNewsBlockOfGroupFiltersNewsOfGroupAndForumByStartDate(): void
    {
        $this->repository->expects($this->once())
            ->method('findByContextsBatch')
            ->with(
                $this->anything(),
                $this->callback(fn(NewsCriteria $criteria) => $this->hasGroupAndForumStartDate($criteria))
            )
            ->willReturn(new NewsCollection());

        $this->service->getNewsForContext(
            new NewsContext(100, self::GROUP_OBJ_ID, 'grp'),
            new NewsCriteria(),
            6
        );
    }

    public function testLazyNewsBlockOfGroupFiltersNewsOfGroupAndForumByStartDate(): void
    {
        $this->repository->expects($this->once())
            ->method('findByContextsBatchLazy')
            ->with(
                $this->anything(),
                $this->callback(fn(NewsCriteria $criteria) => $this->hasGroupAndForumStartDate($criteria))
            )
            ->willReturn(new NewsCollection());

        $this->service->getNewsForContext(
            new NewsContext(100, self::GROUP_OBJ_ID, 'grp'),
            new NewsCriteria(),
            6,
            true
        );
    }

    public function testDashboardFiltersNewsOfFavouriteGroupAndItsForumByStartDate(): void
    {
        $user = $this->createMock(ilObjUser::class);
        $user->method('getId')->willReturn(6);
        $this->cache->method('getNewsForUser')->willReturn(null);
        $this->user_context_resolver->method('getAccessibleContexts')
            ->willReturn([new NewsContext(100, self::GROUP_OBJ_ID, 'grp')]);
        $this->repository->expects($this->once())
            ->method('findByContextsBatch')
            ->with(
                $this->anything(),
                $this->callback(fn(NewsCriteria $criteria) => $this->hasGroupAndForumStartDate($criteria))
            )
            ->willReturn(new NewsCollection());

        $this->service->getNewsForUser($user, new NewsCriteria());
    }

    private function hasGroupAndForumStartDate(NewsCriteria $criteria): bool
    {
        $start_dates = $criteria->getStartDates();

        return array_keys($start_dates) === [self::GROUP_OBJ_ID, self::FORUM_OBJ_ID]
            && $start_dates[self::FORUM_OBJ_ID]->format('Y-m-d H:i:s') === self::GROUP_START;
    }

    /**
     * @return NewsContext[]
     */
    private function groupWithForum(): array
    {
        return [
            new NewsContext(100, self::GROUP_OBJ_ID, 'grp'),
            new NewsContext(101, self::FORUM_OBJ_ID, 'frm', 100, 1),
        ];
    }
}
