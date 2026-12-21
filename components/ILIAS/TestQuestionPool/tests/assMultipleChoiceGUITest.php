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

use ILIAS\TestQuestionPool\QuestionPoolDIC;
use ILIAS\TestQuestionPool\RequestDataCollector;

/**
* Unit tests for single choice questions
*
* @author Helmut Schottmüller <ilias@aurealis.de>
* @version $Id: assMultipleChoiceTest.php 35946 2012-08-02 21:48:44Z mbecker $
*
*
* @ingroup ServicesTree
*/
class assMultipleChoiceGUITest extends assBaseTestCase
{
    protected $backupGlobals = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setGlobalVariable('ilLog', $this->createMock(ilLogger::class));

        $ilCtrl_mock = $this->getMockBuilder(ilCtrl::class)
                            ->disableOriginalConstructor()
                            ->getMock();
        $ilCtrl_mock->method('saveParameter');
        $ilCtrl_mock->method('saveParameterByClass');
        $this->setGlobalVariable('ilCtrl', $ilCtrl_mock);

        $lng_mock = $this->getMockBuilder(ilLanguage::class)
                         ->disableOriginalConstructor()
                         ->onlyMethods(['txt'])
                         ->getMock();
        $lng_mock->method('txt')->will($this->returnValue('Test'));
        $this->setGlobalVariable('lng', $lng_mock);

        $this->setGlobalVariable('ilias', $this->getIliasMock());
        $this->setGlobalVariable('ilDB', $this->getDatabaseMock());
    }

    public function test_instantiateObject_shouldReturnInstance(): void
    {
        $instance = new assMultipleChoiceGUI();

        $this->assertInstanceOf(assMultipleChoiceGUI::class, $instance);
    }

    public function testSwitchToMultilineAnswersWithoutImagesIsSaved(): void
    {
        $tpl = $this->createMock(ilGlobalPageTemplate::class);
        $tpl->expects($this->never())->method('setOnScreenMessage');
        $this->setGlobalVariable('tpl', $tpl);

        $gui = $this->buildGuiWithRequest(['types' => '1', 'thumb_size' => '150', 'choice' => ['answer' => ['Answer A']]]);
        $gui->writeQuestionSpecificPostData($this->createMock(ilPropertyFormGUI::class));

        $this->assertFalse($gui->getObject()->isSingleline());
    }

    public function testSwitchToMultilineAnswersWithImagesKeepsSinglelineAnswers(): void
    {
        $tpl = $this->createMock(ilGlobalPageTemplate::class);
        $tpl->expects($this->once())
            ->method('setOnScreenMessage')
            ->with('info', 'Test', true);
        $this->setGlobalVariable('tpl', $tpl);

        $gui = $this->buildGuiWithRequest([
            'types' => '1',
            'thumb_size' => '150',
            'choice' => [
                'answer' => ['Answer A'],
                'imagenamehash' => [0 => md5('image.png')]
            ]
        ]);
        $gui->writeQuestionSpecificPostData($this->createMock(ilPropertyFormGUI::class));

        $this->assertTrue($gui->getObject()->isSingleline());
    }

    public function testSavingAnswersWithAnUnknownImageHashKeepsTheAnswerWithoutImage(): void
    {
        $gui = $this->buildGuiWithRequest([
            'choice' => [
                'answer' => ['Answer A'],
                'points' => ['1'], 'points_unchecked' => ['0'], 'answer_id' => ['-1'],
                'imagenamehash' => [0 => md5('../../../../other.php')]
            ]
        ]);
        $gui->setObject($this->buildQuestionWithoutHtmlPurification());
        $gui->getObject()->setIsSingleline(true);

        $gui->writeAnswerSpecificPostData($this->createMock(ilPropertyFormGUI::class));

        $answers = $gui->getObject()->getAnswers();
        $this->assertCount(1, $answers);
        $this->assertSame('Answer A', $answers[0]->getAnswertext());
        $this->assertNull($answers[0]->getImage());
    }

    private function buildQuestionWithoutHtmlPurification(): assMultipleChoice
    {
        $purifier = $this->createMock(ilHtmlPurifierInterface::class);
        $purifier->method('purify')->willReturnArgument(0);
        $question = $this->getMockBuilder(assMultipleChoice::class)
            ->onlyMethods(['getHtmlQuestionContentPurifier'])
            ->getMock();
        $question->method('getHtmlQuestionContentPurifier')->willReturn($purifier);
        return $question;
    }

    private function buildGuiWithRequest(array $post): assMultipleChoiceGUI
    {
        $request = $this->createMock(RequestDataCollector::class);
        $request->method('int')->willReturnCallback(
            static fn(string $key): int => (int) ($post[$key] ?? 0)
        );
        $request->method('string')->willReturnCallback(
            static fn(string $key): string => (string) ($post[$key] ?? '')
        );
        $request->method('bool')->willReturn(false);
        $request->method('raw')->willReturnCallback(
            static fn(string $key): mixed => $post[$key] ?? null
        );

        QuestionPoolDIC::$dic = null;
        QuestionPoolDIC::dic()['request_data_collector'] = static fn(): RequestDataCollector => $request;

        return new assMultipleChoiceGUI();
    }

    protected function tearDown(): void
    {
        QuestionPoolDIC::$dic = null;
        parent::tearDown();
    }
}
