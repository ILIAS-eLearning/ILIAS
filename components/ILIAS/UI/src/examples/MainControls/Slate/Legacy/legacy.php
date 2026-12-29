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

namespace ILIAS\UI\examples\MainControls\Slate\Legacy;

/**
 * ---
 * description: >
 *   Pressing the slate reveals any legacy component.
 *
 * expected output: >
 *   ILIAS shows the rendered Component.
 *   ILIAS shows one button with a glyph and description that triggers the slate to open and close.
 *   The slate contains a legacy component with some html content.
 * ---
 */
function legacy()
{
    global $DIC;
    $f = $DIC->ui()->factory();
    $renderer = $DIC->ui()->renderer();

    $icon = $f->symbol()->glyph()->comment();
    $contents = $f->legacy()->content("some <i>html</i>.");

    $slate = $f->maincontrols()->slate()->legacy('legacy_example', $icon, $contents);

    $triggerer = $f->button()->bulky(
        $slate->getSymbol(),
        $slate->getName(),
        '#'
    )
    ->withOnClick($slate->getToggleSignal());

    return $renderer->render([
        $triggerer,
        $slate
    ]);
}
