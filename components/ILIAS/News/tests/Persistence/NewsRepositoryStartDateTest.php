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

namespace ILIAS\News\Tests\Persistence;

use DateTimeImmutable;
use ilDBInterface;
use ilDBStatement;
use ILIAS\News\Data\Factory;
use ILIAS\News\Data\NewsContext;
use ILIAS\News\Data\NewsCriteria;
use ILIAS\News\Persistence\NewsRepository;
use PHPUnit\Framework\TestCase;

class NewsRepositoryStartDateTest extends TestCase
{
    private ilDBInterface $db;
    private NewsRepository $repository;

    /** @var list<string> */
    private array $queries = [];

    protected function setUp(): void
    {
        $this->queries = [];
        $this->db = $this->createMock(ilDBInterface::class);
        $this->db->method('in')->willReturn('context_obj_id IN (1000, 1001)');
        $this->db->method('fetchAssoc')->willReturn(null);
        $this->db->method('fetchAll')->willReturn([]);
        $this->db->method('queryF')->willReturnCallback(function (string $query) {
            $this->queries[] = $query;
            return $this->createMock(ilDBStatement::class);
        });
        $this->repository = new NewsRepository($this->db, new Factory());
    }

    public function testBatchQueryExcludesNewsOfGroupAndForumBeforeTheirStartDate(): void
    {
        $this->repository->findByContextsBatch($this->contexts(), $this->criteriaWithStartDates());

        $this->assertCount(1, $this->queries);
        $this->assertExcludesBothObjects($this->queries[0]);
    }

    public function testLazyBatchQueryExcludesNewsOfGroupAndForumBeforeTheirStartDate(): void
    {
        $this->repository->findByContextsBatchLazy($this->contexts(), $this->criteriaWithStartDates());

        $this->assertCount(1, $this->queries);
        $this->assertExcludesBothObjects($this->queries[0]);
    }

    public function testContextFilterIgnoresContextsWhoseNewsAreAllBeforeTheirStartDate(): void
    {
        $this->repository->filterContext($this->contexts(), $this->criteriaWithStartDates());

        $this->assertCount(1, $this->queries);
        $this->assertExcludesBothObjects($this->queries[0]);
    }

    public function testBatchQueryHasNoDateExclusionWithoutStartDates(): void
    {
        $this->repository->findByContextsBatch($this->contexts(), $this->criteriaWithoutStartDates());

        $this->assertStringNotContainsString('NOT IN', $this->queries[0]);
    }

    private function assertExcludesBothObjects(string $query): void
    {
        $this->assertStringContainsString('NOT IN', $query);
        $this->assertMatchesRegularExpression("/context_obj_id = 1000 AND creation_date < '2026-05-15 00:00:00'/", $query);
        $this->assertMatchesRegularExpression("/context_obj_id = 1001 AND creation_date < '2026-05-15 00:00:00'/", $query);
    }

    private function criteriaWithStartDates(): NewsCriteria
    {
        $start_date = new DateTimeImmutable('2026-05-15 00:00:00');

        return $this->criteriaWithoutStartDates()->withStartDates([1000 => $start_date, 1001 => $start_date]);
    }

    private function criteriaWithoutStartDates(): NewsCriteria
    {
        return (new NewsCriteria())->withIncludeReadStatus(false);
    }

    /**
     * @return NewsContext[]
     */
    private function contexts(): array
    {
        return [
            new NewsContext(100, 1000, 'grp'),
            new NewsContext(101, 1001, 'frm', 100, 1),
        ];
    }
}
