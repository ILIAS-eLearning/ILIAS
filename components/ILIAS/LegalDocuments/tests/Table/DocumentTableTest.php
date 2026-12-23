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

namespace ILIAS\LegalDocuments\test\Table;

use ilCtrl;
use ILIAS\Data\DateFormat\DateFormat;
use ILIAS\Data\Factory;
use ILIAS\UI\Component\Table\Action\Factory as ActionFactory;
use ILIAS\UI\Component\Table\Action\Multi;
use ILIAS\UI\Component\Table\Action\Single;
use ILIAS\UI\Component\Table\Column\Date;
use ILIAS\UI\Component\Table\Column\Factory as ColumnFactory;
use ILIAS\UI\Component\Table\Column\Text;
use ILIAS\UI\Component\Table\Factory as TableFactory;
use ILIAS\UI\Component\Table\Ordering;
use ILIAS\UI\URLBuilder;
use ILIAS\LegalDocuments\EditLinks;
use ILIAS\UI\Component\Component;
use ILIAS\UI\Factory as UIFactory;
use ILIAS\LegalDocuments\Value\CriterionContent;
use ILIAS\LegalDocuments\Value\Criterion;
use ILIAS\LegalDocuments\Value\Document;
use ILIAS\LegalDocuments\TableSelection;
use ILIAS\LegalDocuments\TableConfig;
use ILIAS\LegalDocuments\test\ContainerMock;
use ILIAS\LegalDocuments\Table\DocumentModal;
use ILIAS\LegalDocuments\ConsumerToolbox\UI;
use ILIAS\LegalDocuments\Repository\DocumentRepository;
use ILIAS\UI\Renderer;
use ilLegalDocumentsAdministrationGUI;
use ilObjUser;
use PHPUnit\Framework\TestCase;
use ILIAS\LegalDocuments\Table\DocumentTable;
use DateTimeImmutable;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UriInterface;

require_once __DIR__ . '/../ContainerMock.php';

class DocumentTableTest extends TestCase
{
    use ContainerMock;

    public function testConstruct(): void
    {
        $uri = $this->stub(UriInterface::class);
        $uri->method('__toString')->willReturn('http://myIlias/ilias.php?baseClass=iladministrationgui&cmdNode=2g.qo.gq&cmdClass=ilLegalDocumentsAdministrationGUI&cmd=documents&ref_id=50');

        $request = $this->stub(ServerRequestInterface::class);
        $request->method("getUri")->willReturn($uri);

        $this->assertInstanceOf(DocumentTable::class, new DocumentTable(
            $this->fail(...),
            $this->stub(DocumentRepository::class),
            $this->stub(UI::class),
            $this->stub(DocumentModal::class),
            $this->stub(ilLegalDocumentsAdministrationGUI::class),
            null,
            $request,
            new Factory(),
            $this->stub(ilCtrl::class),
            $this->stub(Renderer::class),
            $this->stubTree(ilObjUser::class, ['getTimeZone' => 'europe/berlin'])
        ));
    }

    public function testTableActionUsesGivenHttpPath(): void
    {
        $uri = $this->stub(UriInterface::class);
        $uri->method('__toString')->willReturn('http://myIlias/ilias.php?baseClass=iladministrationgui&cmdNode=2g.qo.gq&cmdClass=ilLegalDocumentsAdministrationGUI&cmd=documents&ref_id=50');

        $request = $this->stub(ServerRequestInterface::class);
        $request->method('getUri')->willReturn($uri);

        $ctrl = $this->mock(ilCtrl::class);
        $ctrl->expects($this->exactly(4))->method('getLinkTarget')->willReturn('ilias.php');

        $action_urls = [];
        $action_factory = $this->stub(ActionFactory::class);
        $record_url = function (string $title, URLBuilder $url_builder) use (&$action_urls): void {
            $action_urls[] = (string) $url_builder->buildURI();
        };
        $single = $this->stub(Single::class);
        $multi = $this->stub(Multi::class);
        $action_factory->method('single')->willReturnCallback(
            function (string $title, URLBuilder $url_builder) use ($record_url, $single) {
                $record_url($title, $url_builder);

                return $single;
            }
        );
        $action_factory->method('multi')->willReturnCallback(
            function (string $title, URLBuilder $url_builder) use ($record_url, $multi) {
                $record_url($title, $url_builder);

                return $multi;
            }
        );

        $table_factory = $this->stub(TableFactory::class);
        $ordering = $this->stub(Ordering::class);
        $ordering->method('withId')->willReturn($ordering);
        $ordering->method('withRequest')->willReturn($ordering);
        $ordering->method('withActions')->willReturn($ordering);
        $table_factory->method('ordering')->willReturn($ordering);
        $table_factory->method('column')->willReturn($this->stubTree(ColumnFactory::class, [
            'text' => $this->stub(Text::class),
            'date' => $this->stub(Date::class),
        ]));
        $table_factory->method('action')->willReturn($action_factory);

        $ui_factory = $this->stub(UIFactory::class);
        $ui_factory->method('table')->willReturn($table_factory);

        $ui = $this->stub(UI::class);
        $ui->method('create')->willReturn($ui_factory);
        $ui->method('txt')->willReturnArgument(0);

        $user = $this->stubTree(ilObjUser::class, [
            'getTimeZone' => 'europe/berlin',
            'getTimeFormat' => '0',
            'getDateFormat' => $this->stub(DateFormat::class),
        ]);

        new DocumentTable(
            $this->fail(...),
            $this->stub(DocumentRepository::class),
            $ui,
            $this->stub(DocumentModal::class),
            $this->stub(ilLegalDocumentsAdministrationGUI::class),
            $this->stub(EditLinks::class),
            $request,
            new Factory(),
            $ctrl,
            $this->stub(Renderer::class),
            $user,
            'http://localhost'
        );

        $this->assertCount(4, $action_urls);
        foreach ($action_urls as $action_url) {
            $this->assertStringStartsWith('http://localhost/ilias.php', $action_url);
        }
    }

    public function testCriterionName(): void
    {
        $uri = $this->stub(UriInterface::class);
        $uri->method('__toString')->willReturn('http://myIlias/ilias.php?baseClass=iladministrationgui&cmdNode=2g.qo.gq&cmdClass=ilLegalDocumentsAdministrationGUI&cmd=documents&ref_id=50');

        $request = $this->stub(ServerRequestInterface::class);
        $request->method("getUri")->willReturn($uri);

        $content = $this->stub(CriterionContent::class);
        $component = $this->stub(Component::class);

        $instance = new DocumentTable(
            function (CriterionContent $c) use ($content, $component) {
                $this->assertSame($content, $c);
                return $component;
            },
            $this->stub(DocumentRepository::class),
            $this->stub(UI::class),
            $this->stub(DocumentModal::class),
            $this->stub(ilLegalDocumentsAdministrationGUI::class),
            null,
            $request,
            new Factory(),
            $this->stub(ilCtrl::class),
            $this->stub(Renderer::class),
            $this->stubTree(ilObjUser::class, ['getTimeZone' => 'europe/berlin'])
        );

        $this->assertSame(
            $component,
            $instance->criterionName($this->stubTree(Criterion::class, ['content' => $content]))
        );
    }
}
