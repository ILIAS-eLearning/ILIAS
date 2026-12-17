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

namespace ILIAS\UI\examples\Table\Column\Number;

use ILIAS\UI\Implementation\Component\Table as T;
use ILIAS\UI\Component\Table as I;
use ILIAS\Data\Range;
use ILIAS\Data\Order;

/**
 * ---
 * expected output: >
 *   ILIAS shows the rendered Component.
 *   - ILIAS shows a Data Table with four columns.
 *   - The first column contains numbers without decimals, the second column contains numbers with two decimals, the third column contains numbers with a unit before the number and the fourth column contains numbers with a unit after the number.
 *   - View Controls are not functional. Sorting by table header is not given or not funcional.
 * ---
 */
function base()
{
    global $DIC;
    $f = $DIC['ui.factory'];
    $r = $DIC['ui.renderer'];

    $dummy_records = [123, 45.66, 78.9876];

    $columns = [
        'n1' => $f->table()->column()->number("some number"),
        'n2' => $f->table()->column()->number("with decimals")
            ->withDecimals(2),
        'n3' => $f->table()->column()->number("with unit before")
            ->withUnit('€', I\Column\Number::UNIT_POSITION_FORE),
        'n4' => $f->table()->column()->number("with unit after")
            ->withDecimals(2)
            ->withUnit('Eur', I\Column\Number::UNIT_POSITION_AFT),
    ];

    $data_retrieval = new class ($dummy_records) implements I\DataRetrieval {
        protected array $records;

        public function __construct(array $dummy_records)
        {
            $this->records = $dummy_records;
        }

        public function getRows(
            I\DataRowBuilder $row_builder,
            array $visible_column_ids,
            Range $range,
            Order $order,
            mixed $additional_viewcontrol_data,
            mixed $filter_data,
            mixed $additional_parameters
        ): \Generator {
            foreach ($this->records as $number) {
                $row_id = '';
                for ($i = 1; $i < 5; $i++) {
                    $record['n' . $i] = $number;
                }
                yield $row_builder->buildDataRow($row_id, $record);
            }
        }

        public function getTotalRowCount(
            mixed $additional_viewcontrol_data,
            mixed $filter_data,
            mixed $additional_parameters
        ): ?int {
            return count($this->records);
        }
    };

    $table = $f->table()->data($data_retrieval, 'Number Columns', $columns)
        ->withRequest($DIC->http()->request());
    return $r->render($table);
}
