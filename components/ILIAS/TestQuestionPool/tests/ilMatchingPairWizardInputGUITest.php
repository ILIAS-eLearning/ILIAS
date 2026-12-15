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

use ILIAS\Data\Factory as DataFactory;
use ILIAS\Refinery\Factory as Refinery;

/**
* Unit tests
*
* @author Matheus Zych <mzych@databay.de>
*
* @ingroup components\ILIASTestQuestionPool
*
* This test was automatically generated.
*/
class ilMatchingPairWizardInputGUITest extends assBaseTestCase
{
    protected $backupGlobals = false;

    private ilMatchingPairWizardInputGUI $object;

    protected function setUp(): void
    {
        parent::setUp();

        $this->addGlobal_uiFactory();
        $this->addGlobal_uiRenderer();

        $lng_mock = $this->createMock(ilLanguage::class);
        $lng_mock->method('txt')->willReturnArgument(0);
        $this->setGlobalVariable('lng', $lng_mock);
        $this->setGlobalVariable('refinery', new Refinery(new DataFactory(), $lng_mock));

        $this->object = new ilMatchingPairWizardInputGUI();
    }

    public function testConstruct(): void
    {
        $this->assertInstanceOf(ilMatchingPairWizardInputGUI::class, $this->object);
    }

    public function testCheckInputRejectsDuplicateTermDefinitionPairs(): void
    {
        $object = new ilMatchingPairWizardInputGUIForTest();
        $object->setRequired(true);
        $object->setPostVar('pairs');
        $object->setTestRaw([
            'pairs' => [
                'term' => [1, 1],
                'definition' => [1, 1],
                'points' => [3, 1],
            ],
        ]);

        $this->assertFalse($object->checkInput());
        $this->assertSame('duplicate_matching_values_selected', $object->getAlert());
    }

    public function testCheckInputAcceptsUniqueTermDefinitionPairs(): void
    {
        $object = new ilMatchingPairWizardInputGUIForTest();
        $object->setRequired(true);
        $object->setPostVar('pairs');
        $object->setTestRaw([
            'pairs' => [
                'term' => [1, 2],
                'definition' => [1, 2],
                'points' => [3, 2],
            ],
        ]);

        $this->assertTrue($object->checkInput());
    }

    public function testCheckInputRejectsUnselectedPairRow(): void
    {
        $object = new ilMatchingPairWizardInputGUIForTest();
        $object->setRequired(true);
        $object->setPostVar('pairs');
        $object->setTestRaw([
            'pairs' => [
                'term' => [1, 1],
                'definition' => [1, 0],
                'points' => [3, 1],
            ],
        ]);

        $this->assertFalse($object->checkInput());
        $this->assertSame('msg_input_is_required', $object->getAlert());
    }
}

class ilMatchingPairWizardInputGUIForTest extends ilMatchingPairWizardInputGUI
{
    private array $test_raw = [];

    public function setTestRaw(array $test_raw): void
    {
        $this->test_raw = $test_raw;
    }

    protected function raw($key)
    {
        return $this->test_raw[$key] ?? null;
    }
}
