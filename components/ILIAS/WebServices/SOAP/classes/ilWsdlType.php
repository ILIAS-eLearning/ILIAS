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
 * Interface ilWsdlType
 */
interface ilWsdlType
{
    public function getName(): string;

    public function getTypeClass(): string;

    public function getPhpType(): string;

    public function getCompositor(): string;

    public function getRestrictionBase(): string;

    public function getElements(): array;

    public function getAttributes(): array;

    public function getArrayType(): string;
}
