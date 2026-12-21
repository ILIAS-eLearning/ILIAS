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

/**
* Unit tests
*
* @author Matheus Zych <mzych@databay.de>
*
* @ingroup components\ILIASTestQuestionPool
*
* This test was automatically generated.
*/
class ilKprimChoiceWizardInputGUITest extends assBaseTestCase
{
    protected $backupGlobals = false;

    private ilKprimChoiceWizardInputGUI $object;

    protected function setUp(): void
    {
        parent::setUp();

        $this->addGlobal_uiFactory();
        $this->addGlobal_uiRenderer();
        $this->addGlobal_uiUploadLimitResolver();
        $this->setGlobalVariable(
            'refinery',
            new \ILIAS\Refinery\Factory(new \ILIAS\Data\Factory(), $this->createMock(ilLanguage::class))
        );

        $this->object = new ilKprimChoiceWizardInputGUI();
    }

    public function testConstruct(): void
    {
        $this->assertInstanceOf(ilKprimChoiceWizardInputGUI::class, $this->object);
    }

    public function testSetValueTakesTheImageOnlyFromTheImageHash(): void
    {
        $this->object->setQuestionObject($this->buildQuestionWithAnswerImage('stored.png'));

        $this->object->setValue([
            'answer' => ['Answer A', 'Answer B'],
            'imagenamehash' => [0 => md5('stored.png')],
            'imagename' => [0 => 'injected.php', 1 => 'injected.php']
        ]);

        $this->assertSame('stored.png', $this->object->getValues()[0]->getImageFile());
        $this->assertNull($this->object->getValues()[1]->getImageFile());
    }

    public function testSetValueWithAnUnknownImageHashKeepsTheAnswerWithoutImage(): void
    {
        $this->object->setQuestionObject($this->buildQuestionWithAnswerImage('stored.png'));

        $this->object->setValue([
            'answer' => ['Answer A'],
            'imagenamehash' => [0 => md5('../../../../other.php')]
        ]);

        $this->assertSame('Answer A', $this->object->getValues()[0]->getAnswertext());
        $this->assertNull($this->object->getValues()[0]->getImageFile());
    }

    private function buildQuestionWithAnswerImage(string $image): assKprimChoice
    {
        $answer = new ilAssKprimChoiceAnswer();
        $answer->setImageFile($image);
        $question = $this->createMock(assKprimChoice::class);
        $question->method('getAnswers')->willReturn([$answer]);
        return $question;
    }
}
