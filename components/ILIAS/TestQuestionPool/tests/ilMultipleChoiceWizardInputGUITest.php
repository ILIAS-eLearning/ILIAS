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
class ilMultipleChoiceWizardInputGUITest extends assBaseTestCase
{
    protected $backupGlobals = false;

    private ilMultipleChoiceWizardInputGUI $object;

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

        $this->object = new ilMultipleChoiceWizardInputGUI();
    }

    public function testConstruct(): void
    {
        $this->assertInstanceOf(ilMultipleChoiceWizardInputGUI::class, $this->object);
    }

    public function testSetValueResolvesAnImageHashToTheStoredImage(): void
    {
        $this->object->setQuestionObject($this->buildQuestionWithAnswerImage('stored.png'));

        $this->object->setValue([
            'answer' => ['Answer A'],
            'imagenamehash' => [0 => md5('stored.png')],
            'points' => [0 => '1'],
            'points_unchecked' => [0 => '0']
        ]);

        $this->assertSame('stored.png', $this->object->getValues()[0]->getImage());
    }

    public function testSetValueWithAnUnknownImageHashKeepsTheAnswerWithoutImage(): void
    {
        $this->object->setQuestionObject($this->buildQuestionWithAnswerImage('stored.png'));

        $this->object->setValue([
            'answer' => ['Answer A'],
            'imagenamehash' => [0 => md5('../../../../other.php')],
            'points' => [0 => '1'],
            'points_unchecked' => [0 => '0']
        ]);

        $this->assertSame('Answer A', $this->object->getValues()[0]->getAnswertext());
        $this->assertNull($this->object->getValues()[0]->getImage());
    }

    private function buildQuestionWithAnswerImage(string $image): assMultipleChoice
    {
        $answer = new ASS_AnswerMultipleResponseImage('Answer A', 1.0, 0, 1);
        $answer->setImage($image);
        $question = $this->createMock(assMultipleChoice::class);
        $question->method('getAnswers')->willReturn([$answer]);
        return $question;
    }
}
