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

use ILIAS\Export\ExportHandler\Consumer\ExportConfig\Collection as ExportConfigCollection;

class TestQuestionPoolExportConfigTest extends assBaseTestCase
{
    public function testQuestionIdsDefaultToNull(): void
    {
        $this->assertNull((new ilTestQuestionPoolExportConfig())->getQuestionIds());
    }

    public function testCollectionResolvesConfigByComponent(): void
    {
        $config = new ilTestQuestionPoolExportConfig();
        $config->setQuestionIds([5, 7]);
        $collection = (new ExportConfigCollection())->withElement($config);

        $resolved = $collection->getElementByComponent('components/ILIAS/TestQuestionPool');

        $this->assertSame($config, $resolved);
        $this->assertSame([5, 7], $resolved->getQuestionIds());
    }
}
