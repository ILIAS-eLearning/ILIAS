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

namespace ILIAS\GlobalScreen\ScreenContext;

use ILIAS\Data\ReferenceId;
use ILIAS\GlobalScreen\ScreenContext\AdditionalData\Collection;

/**
 * Interface ScreenContext
 * @author Fabian Schmid <fs@studer-raimann.ch>
 */
interface ScreenContext
{
    public function getUniqueContextIdentifier(): string;

    public function hasReferenceId(): bool;

    public function getReferenceId(): ReferenceId;

    /**
     * @param ReferenceId $reference_id
     */
    public function withReferenceId(ReferenceId $reference_id): ScreenContext;

    /**
     * @param Collection $collection
     */
    public function withAdditionalData(Collection $collection): ScreenContext;

    /**
     * @param string $key
     * @param        $value
     */
    public function addAdditionalData(string $key, $value): ScreenContext;

    public function getAdditionalData(): Collection;
}
