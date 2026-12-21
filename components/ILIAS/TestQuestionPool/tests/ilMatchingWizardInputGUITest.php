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
class ilMatchingWizardInputGUITest extends assBaseTestCase
{
    protected $backupGlobals = false;

    private ilMatchingWizardInputGUI $object;

    protected function setUp(): void
    {
        parent::setUp();

        $this->addGlobal_uiFactory();
        $this->addGlobal_uiRenderer();
        $this->addGlobal_uiUploadLimitResolver();
        $lng = $this->createMock(ilLanguage::class);
        $lng->method('txt')->willReturnArgument(0);
        $this->setGlobalVariable('lng', $lng);
        $this->setGlobalVariable('refinery', new \ILIAS\Refinery\Factory(new \ILIAS\Data\Factory(), $lng));

        $this->object = new ilMatchingWizardInputGUI(
            ilMatchingWizardInputGUI::TYPE_DEFINITIONS,
            'definitions'
        );
        $this->object->setRequired(true);
    }

    protected function tearDown(): void
    {
        unset($_FILES['definitions']);
        parent::tearDown();
    }

    public function testConstruct(): void
    {
        $this->assertInstanceOf(ilMatchingWizardInputGUI::class, $this->object);
    }

    public function testCheckInputAcceptsARowWithoutTextThatHasAStoredImage(): void
    {
        $this->object->setQuestionObject($this->buildQuestionWithDefinitionImage(11, 'stored.png'));
        $this->submitRowsWithoutUploads([11, 22], ['', 'Definition B']);

        $this->assertTrue($this->object->checkInput());
    }

    public function testCheckInputRejectsARowWithoutTextAndWithoutImage(): void
    {
        $this->object->setQuestionObject($this->buildQuestionWithDefinitionImage(11, 'stored.png'));
        $this->submitRowsWithoutUploads([11, 22], ['Definition A', '']);

        $this->assertFalse($this->object->checkInput());
        $this->assertSame('msg_input_is_required', $this->object->getAlert());
    }

    private function submitRowsWithoutUploads(array $identifiers, array $answers): void
    {
        $this->object->setRequestParam('definitions', [
            'identifier' => $identifiers,
            'answer' => $answers
        ]);
        $no_files = array_fill(0, count($answers), '');
        // @phpstan-ignore ilias.superglobalWrite.v13 (ilMatchingWizardInputGUI::checkInput() reads the uploads from $_FILES, not from the HTTP service)
        $_FILES['definitions'] = [
            'name' => ['image' => $no_files],
            'tmp_name' => ['image' => $no_files],
            'error' => ['image' => array_fill(0, count($answers), UPLOAD_ERR_NO_FILE)]
        ];
    }

    private function buildQuestionWithDefinitionImage(int $identifier, string $image): assMatchingQuestion
    {
        $question = $this->createMock(assMatchingQuestion::class);
        $question->method('getDefinitionWithIdentifier')->willReturnCallback(
            static fn($requested): ?assAnswerMatchingDefinition => (int) $requested === $identifier
                ? new assAnswerMatchingDefinition('', $image, $identifier)
                : new assAnswerMatchingDefinition('', '', (int) $requested)
        );
        return $question;
    }
}
