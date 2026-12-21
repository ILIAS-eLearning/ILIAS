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

namespace ILIAS\Test\Tests\ExportImport;

use ILIAS\Test\ExportImport\ResultsExportExcel;
use ILIAS\TestQuestionPool\Questions\GeneralQuestionPropertiesRepository;

class ResultsExportExcelTest extends \ilTestBaseTestCase
{
    public function testConstruct(): void
    {
        $excel_export = new ResultsExportExcel(
            $this->createMock(\ilLanguage::class),
            $this->createMock(\ilObjUser::class),
            $this->getTestObjMock(),
            $this->createMock(GeneralQuestionPropertiesRepository::class),
        );
        $this->assertInstanceOf(ResultsExportExcel::class, $excel_export);
    }

    /**
     * @dataProvider filenameProvider
     */
    public function testFilenameForTempFileContainsNoPathSeparators(string $filename, string $expected): void
    {
        $excel_export = new ResultsExportExcel(
            $this->createMock(\ilLanguage::class),
            $this->createMock(\ilObjUser::class),
            $this->getTestObjMock(),
            $this->createMock(GeneralQuestionPropertiesRepository::class),
            $filename
        );

        $result = self::callMethod($excel_export, 'getFilenameForTempFile');

        $this->assertSame($expected, $result);
        $this->assertStringNotContainsString('/', $result);
        $this->assertStringNotContainsString('\\', $result);
    }

    public static function filenameProvider(): array
    {
        return [
            'plain title' => ['Test_Results', 'Test_Results'],
            'slash in title' => [
                'Sonderzeichen /_Bewerteter Durchlauf_Ergebnisse',
                'Sonderzeichen __Bewerteter Durchlauf_Ergebnisse'
            ],
            'backslash in title' => ['A\\B_Results', 'A_B_Results'],
            'multiple separators' => ['A/B/C', 'A_B_C'],
            'null byte' => ["A\0B", 'A_B'],
        ];
    }
}
