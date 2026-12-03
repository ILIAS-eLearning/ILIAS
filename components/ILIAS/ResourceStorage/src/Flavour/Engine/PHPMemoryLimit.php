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

namespace ILIAS\ResourceStorage\Flavour\Engine;

/**
 * @author Fabian Schmid <fabian@sr.solutions>
 * @internal
 */
trait PHPMemoryLimit
{
    public function getSizeLimitInBytes(): int
    {
        // ini_parse_quantity() also understands lower case units ("512m"), "-1" stands for no limit
        $memory_limit = ini_parse_quantity((string) ini_get('memory_limit'));
        return $memory_limit < 0 ? PHP_INT_MAX : $memory_limit;
    }
}
