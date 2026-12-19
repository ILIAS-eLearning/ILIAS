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

namespace ILIAS\UICore\Ctrl;

/**
 * Creates a new instance of a command class, using the contributed
 * {@see CommandClassFactory} for it if there is one.
 *
 * ilCtrl uses this for base classes. Generic dispatchers, which create
 * command classes they do not know at development time (e.g. object GUIs
 * in the repository, the administration or the workspace), receive it
 * explicitly. The variadic arguments are a compatibility adapter for the
 * positional constructor arguments these dispatchers pass today, not a
 * contract for new code: a component creating its own command classes
 * SHOULD use its own factory with named and typed creation methods instead.
 *
 * @author Fabian Schmid <fabian@sr.solutions>
 */
interface CommandClassResolver
{
    /**
     * @template T of object
     * @param class-string<T> $class_name
     * @return T
     * @throws \LogicException if a factory returns an instance of another class.
     */
    public function create(\ilCtrlInterface $ctrl, string $class_name, mixed ...$arguments): object;
}
