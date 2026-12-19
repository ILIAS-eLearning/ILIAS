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
 * Creates the command classes of a component with the dependencies the
 * component bootstrap wired for it. Components contribute an implementation,
 * ilCtrl and the generic object dispatchers then create the listed classes
 * through it instead of calling their constructor directly. Classes which are
 * not listed by any factory are still created with `new`, so command classes
 * can be moved over one by one.
 *
 * Which factory creates which class is determined at build time (see
 * {@see CommandClassArtifactObjective}): changes of {@see getCommandClasses()}
 * require a rebuild of the artifacts (`composer du`). A command class may be
 * listed by one factory only, and a factory may be contributed only once.
 *
 * Implementations are created at build time and whenever the resolver is
 * set up: their constructor MUST NOT do more than storing the given
 * dependencies.
 *
 * This is an interim step: today's command classes receive request
 * information such as the ref_id through their constructor, which is not
 * available in the bootstrap. Therefore the creation is deferred to the
 * moment the command class is needed. Once requests are mapped to methods
 * through a central request handling and routing, this information is meant
 * to be passed to the methods directly, and this factory will mostly be left
 * with passing on the dependencies of the bootstrap.
 *
 * @author Fabian Schmid <fabian@sr.solutions>
 */
interface CommandClassFactory
{
    /**
     * Lists the command classes this factory creates. A listed class MUST be
     * created by the factory itself: a factory MUST NOT list classes it only
     * passes on to `new $class_name(...$arguments)` in a generic fallback,
     * since this would hide the class from the resolver without changing how
     * it is created.
     *
     * @return class-string[] use `::class`, the names are checked at build time.
     */
    public function getCommandClasses(): array;

    /**
     * @param \ilCtrlInterface $ctrl       the instance which requests the command class,
     *                                     so it can be passed on without the bootstrap
     *                                     knowing about ilCtrl.
     * @param class-string     $class_name always one of {@see getCommandClasses()}, exactly
     *                                     as declared, so implementations can rely on
     *                                     `match ($class_name) { Foo::class => ... }`.
     * @param mixed            ...$arguments the runtime arguments a caller would have
     *                                     passed to the constructor, e.g. the ref_id
     *                                     of an object. This mirrors the constructors
     *                                     of today's object GUIs and only exists for
     *                                     the generic dispatchers which create them
     *                                     (see {@see CommandClassResolver}).
     * @return object an instance of $class_name, which is checked by the resolver.
     */
    public function create(\ilCtrlInterface $ctrl, string $class_name, mixed ...$arguments): object;
}
