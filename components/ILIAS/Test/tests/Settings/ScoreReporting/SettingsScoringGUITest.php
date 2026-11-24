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

use Psr\Http\Message\ServerRequestInterface;
use ILIAS\Test\Settings\ScoreReporting\SettingsScoringGUI;
use ILIAS\Test\Settings\ScoreReporting\ScoreSettingsRepository;

/**
 * Class SettingsScoringGUITest
 * @author Marvin Beym <mbeym@databay.de>
 * @author Nils Haagen <nhaagen@concepts-and-training.de>
 */
class SettingsScoringGUITest extends ilTestBaseTestCase
{
    use UITestHelper;

    protected function getUIComponents(): array
    {
        return [
            $this->factory(),
            $this->renderer(),
            $this->createMock(ServerRequestInterface::class),
            $this->getMockBuilder(\ILIAS\Refinery\Factory::class)->disableOriginalConstructor()->getMock(),
            $this->mainTemplate(),
            $this->createMock(ilTabsGUI::class)
        ];
    }


    public function testScoringResultsGUIConstruct(): void
    {
        $objTestGui_mock = $this->getMockBuilder(ilObjTestGUI::class)->disableOriginalConstructor()->onlyMethods(['getObject'])->getMock();
        $objTestGui_mock->expects(
            $this->any()
        )->method('getObject')->willReturn(
            $this->getTestObjMock()
        );

        [$ui_factory, $ui_renderer, $request, $refinery, $main_template, $tabs_gui] = $this->getUIComponents();

        $testObj = new SettingsScoringGUI(
            $this->createMock(ilCtrl::class),
            $this->createMock(ilAccessHandler::class),
            $this->getMockBuilder(ilLanguage::class)->disableOriginalConstructor()->getMock(),
            $this->getMockBuilder(ilTree::class)->disableOriginalConstructor()->getMock(),
            $this->createMock(ilDBInterface::class),
            $this->createMock(ilComponentRepository::class),
            $objTestGui_mock,
            $main_template,
            $tabs_gui,
            $this->createMock(\ILIAS\Test\Logging\TestLogger::class),
            $this->createMock(ScoreSettingsRepository::class),
            -123,
            $ui_factory,
            $ui_renderer,
            $refinery,
            $request,
            $this->getMockBuilder(ilObjUser::class)->disableOriginalConstructor()->getMock(),
            $this->createMock(\ILIAS\Test\Results\Data\Repository::class),
        );

        $this->assertInstanceOf(SettingsScoringGUI::class, $testObj);
    }
}
