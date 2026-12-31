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

/**
 * Abstract internal link db bridge
 * @author  Stefan Meyer <meyer@leifos.com>
 * @ingroup ServicesADT
 */
class ilADTInternalLinkDBBridge extends ilADTDBBridge
{
    /**
     * check valid type
     */
    protected function isValidADT(ilADT $a_adt): bool
    {
        return $a_adt instanceof ilADTInternalLink;
    }

    /**
     * read record
     */
    public function readRecord(array $a_row): void
    {
        $this->getADT()->setTargetRefId((int) $a_row[$this->getElementId()]);
    }

    /**
     * prepare insert
     */
    public function prepareInsert(array &$a_fields): void
    {
        $a_fields[$this->getElementId()] = ["integer", $this->getADT()->getTargetRefId()];
    }
}
