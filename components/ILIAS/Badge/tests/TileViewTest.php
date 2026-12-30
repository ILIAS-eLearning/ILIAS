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

namespace ILIAS\Badge\test;

use ilCtrl;
use ilObjUser;
use ilLanguage;
use ILIAS\Badge\Tile;
use ILIAS\UI\Renderer;
use ILIAS\DI\Container;
use ILIAS\DI\UIServices;
use ILIAS\HTTP\Services;
use ILIAS\Badge\TileView;
use ILIAS\UI\Factory as UI;
use PHPUnit\Framework\TestCase;
use ILIAS\UI\Component\Deck\Deck;
use ILIAS\Badge\PresentationHeader;
use ILIAS\ResourceStorage\Services as IRSS;
use Psr\Http\Message\ServerRequestInterface;
use ILIAS\UI\Component\ViewControl\Sortation;
use ILIAS\UI\Component\ViewControl\Factory as ViewControl;

class TileViewTest extends TestCase
{
    public function testConstruct(): void
    {
        $container = $this->getMockBuilder(Container::class)->disableOriginalConstructor()->getMock();
        $container->expects($this->once())->method('offsetGet')->with('resource_storage')->willReturn($this->createStub(IRSS::class));
        $tile = $this->createStub(Tile::class);
        $head = $this->createStub(PresentationHeader::class);

        $tile = new TileView($container, 'Some class.', $tile, $head);
        $this->assertInstanceOf(TileView::class, $tile);
    }

    public function testShow(): void
    {
        $request = $this->createStub(ServerRequestInterface::class);
        $request->method('getQueryParams')->willReturn([]);

        $http = $this->createStub(Services::class);
        $http->method('request')->willReturn($request);

        $user = $this->createStub(ilObjUser::class);

        $deck = $this->createStub(Deck::class);

        $sortation = $this->createStub(Sortation::class);
        $sortation->method('withTargetURL')->willReturn($sortation);

        $view_control = $this->createStub(ViewControl::class);
        $view_control->method('sortation')->willReturn($sortation);

        $factory = $this->createStub(UI::class);
        $factory->method('deck')->willReturn($deck);
        $factory->method('viewControl')->willReturn($view_control);

        $renderer = $this->createStub(Renderer::class);
        $renderer->method('render')->willReturn('');

        $ui = $this->createStub(UIServices::class);
        $ui->method('factory')->willReturn($factory);
        $ui->method('renderer')->willReturn($renderer);

        $ctrl = $this->createStub(ilCtrl::class);

        $language = $this->createStub(ilLanguage::class);
        $language->method('txt')->willReturnCallback(static fn (string $name): string => $name);

        $container = $this->getMockBuilder(Container::class)->disableOriginalConstructor()->getMock();
        $container->expects($this->once())->method('offsetGet')->with('resource_storage')->willReturn($this->createStub(IRSS::class));
        $container->method('http')->willReturn($http);
        $container->method('user')->willReturn($user);
        $container->method('ui')->willReturn($ui);
        $container->method('ctrl')->willReturn($ctrl);
        $container->method('language')->willReturn($language);

        $tile = $this->createStub(Tile::class);
        $head = $this->createStub(PresentationHeader::class);

        $assignments_of_user = static fn () => [];
        $tile = new TileView($container, 'Some class.', $tile, $head, $assignments_of_user);

        $this->assertEquals('', $tile->show());
    }
}
