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

namespace ILIAS\ContentPage;

use ilContentPagePage;
use ILIAS\ContentPage\PageMetrics\Command\GetPageMetricsCommand;
use ILIAS\ContentPage\PageMetrics\Command\StorePageMetricsCommand;
use ILIAS\ContentPage\PageMetrics\CouldNotFindPageMetrics;
use ILIAS\ContentPage\PageMetrics\Entity\PageMetrics;
use ILIAS\ContentPage\PageMetrics\Event\PageUpdatedEvent;
use ILIAS\ContentPage\PageMetrics\PageMetricsRepository;
use ILIAS\ContentPage\PageMetrics\PageMetricsRepositoryImp;
use ILIAS\ContentPage\PageMetrics\PageMetricsService;
use ILIAS\ContentPage\PageMetrics\ValueObject\PageReadingTime;
use PHPUnit\Framework\TestCase;
use ilDBInterface;

class PageMetricsTest extends TestCase
{
    public function testRepositoryThrowsExceptionWhenPageMetricsShouldBeRetrievedButNoPageMetricsExist(): void
    {
        $this->expectException(CouldNotFindPageMetrics::class);

        $database = $this->createStub(ilDBInterface::class);
        $database->method('fetchAssoc')->willReturn(null);

        $repo = new PageMetricsRepositoryImp($database);
        $repo->findBy(1, 1, 'de');
    }

    public function testPageMetricsCouldBeRetrievedFromRepository(): void
    {
        $reading_time_in_minutes = 4711;
        $language = 'en';
        $page_id = 1337;
        $content_page_id = 1337;

        $database = $this->createStub(ilDBInterface::class);
        $database->method('fetchAssoc')->willReturn(
            [
                'content_page_id' => $content_page_id,
                'page_id' => $page_id,
                'lang' => $language,
                'reading_time' => $reading_time_in_minutes
            ]
        );

        $repo = new PageMetricsRepositoryImp($database);
        $page_metrics = $repo->findBy($content_page_id, $page_id, $language);

        $this->assertSame($reading_time_in_minutes, $page_metrics->readingTime()->minutes());
        $this->assertSame($language, $page_metrics->language());
        $this->assertSame($content_page_id, $page_metrics->contentPageId());
        $this->assertSame($page_id, $page_metrics->pageId());
    }

    public function testPropertiesAreAccessedWhenStoringPageMetrics(): void
    {
        $database = $this->createStub(ilDBInterface::class);

        $page_metrics = $this->getMockBuilder(PageMetrics::class)->disableOriginalConstructor()->getMock();
        $page_metrics->expects($this->once())->method('contentPageId');
        $page_metrics->expects($this->once())->method('pageId');
        $page_metrics->expects($this->once())->method('language');
        $page_metrics->expects($this->once())->method('readingTime');

        $repo = new PageMetricsRepositoryImp($database);
        $repo->store($page_metrics);
    }

    public function testPropertiesAreAccessedWhenDeletingPageMetrics(): void
    {
        $database = $this->createStub(ilDBInterface::class);

        $page_metrics = $this->getMockBuilder(PageMetrics::class)->disableOriginalConstructor()->getMock();
        $page_metrics->expects($this->once())->method('contentPageId');
        $page_metrics->expects($this->once())->method('pageId');
        $page_metrics->expects($this->once())->method('language');

        $repo = new PageMetricsRepositoryImp($database);
        $repo->delete($page_metrics);
    }

    public function testCommandsWorkAsExpected(): void
    {
        $get_page_metrics = new GetPageMetricsCommand(1337, 'de');
        $this->assertSame('de', $get_page_metrics->getLanguage());
        $this->assertSame(1337, $get_page_metrics->getContentPageId());

        $store_page_metrics = new StorePageMetricsCommand(1337, 'de');
        $this->assertSame('de', $store_page_metrics->getLanguage());
        $this->assertSame(1337, $store_page_metrics->getContentPageId());
    }

    public function testEventsWorkAsExpected(): void
    {
        $page = $this->createStub(ilContentPagePage::class);

        $page_updated = new PageUpdatedEvent($page);
        $this->assertSame($page, $page_updated->page());
    }

    public function testPageMetricsCanBeRetrievedFromService(): void
    {
        $reading_time_in_minutes = 4711;
        $language = 'fr';
        $page_id = 1337;
        $content_page_id = 1337;

        $reading_time = new PageReadingTime($reading_time_in_minutes);

        $page_metrics = $this->createStub(PageMetrics::class);
        $page_metrics->method('contentPageId')->willReturn($content_page_id);
        $page_metrics->method('pageId')->willReturn($page_id);
        $page_metrics->method('language')->willReturn($language);
        $page_metrics->method('readingTime')->willReturn($reading_time);

        $repo = $this->getMockBuilder(PageMetricsRepository::class)->getMock();
        $repo->expects($this->once())->method('findBy')->with($content_page_id, $page_id, $language)->willReturn($page_metrics);

        $service = new PageMetricsService(
            $repo,
            new \ILIAS\Refinery\Factory(
                new \ILIAS\Data\Factory(),
                $this->createStub(\ilLanguage::class),
            )
        );

        $received_page_metrics = $service->get(new GetPageMetricsCommand($content_page_id, $language));
        $this->assertSame($page_metrics, $received_page_metrics);
    }
}
