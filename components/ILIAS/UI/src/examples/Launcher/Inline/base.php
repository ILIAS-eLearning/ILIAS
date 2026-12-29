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

namespace ILIAS\UI\examples\Launcher\Inline;

/**
 * ---
 * expected output: >
 *   ILIAS shows the rendered Component.
 *   Base A: 
 *   A Launcher with a glyph and a description labeled 'Start Test' is shown.
 *   Above the Launcher, a context information is given.
 *   The target of the Launcher is the current page, so clicking on the Launcher will reload the page.
 * 
 *   Base B:
 *   A Launcher with a glyph and a description labeled 'Course is locked' is shown. 
 *   The Launcher is disabled and a failure message box with two links is shown above the Launcher.
 *   Both links are not functional – nothing will happen when clicking on them.
 * 
 *   Base C:
 *   A Launcher with a glyph and a description labeled 'Continue Survey' is shown.
 *   A progress meter and an info message box is shown above the Launcher.
 *   The target of the Launcher is the current page, so clicking on the Launcher will reload the page.
 * 
 *   Base D:
 *   A Launcher with a glyph and a description labeled 'Repeat Test' is shown.
 *   A success message box is shown above the Launcher.
 *   The target of the Launcher is the current page, so clicking on the Launcher will reload the page.
 * ---
 */
function base()
{
    global $DIC;
    $ui_factory = $DIC->ui()->factory();
    $data_factory = new \ILIAS\Data\Factory();
    $renderer = $DIC->ui()->renderer();
    $spacer = $ui_factory->divider()->horizontal();

    $url = $data_factory->uri($DIC->http()->request()->getUri()->__toString());

    $target = $data_factory->link('Start Test', $url);
    $launcher = $ui_factory->launcher()
        ->inline($target)
        ->withDescription('<p>You will have <strong>90 minutes to answer all questions.</strong></p><p>Please make sure that you have the time to complete the test and that you will be undisturbed. There is no way for you to pause or re-take this test.</p>');

    $icon = $ui_factory->symbol()->icon()->standard('ps', '', 'large');

    $status_message = $ui_factory->messageBox()->failure("You have to complete all preconditions first.")
        ->withLinks([
            $ui_factory->link()->standard("Do this first", "#"),
            $ui_factory->link()->standard("And this is mandatory, too", "#")
        ]);

    $launcher2 = $launcher
        ->withDescription('<p>This course goes into advanced knowledge for students preparing for the final exam. You should have a firm understanding of the basics before enrolling.</p>')
        ->withButtonLabel('Course is locked', false)
        ->withStatusIcon($icon)
        ->withStatusMessageBox($status_message);

    $target = $data_factory->link('Continue Survey', $url);
    $progressmeter = $ui_factory->chart()->progressMeter()->mini(100, 50, 100);
    $status_message = $ui_factory->messageBox()->info("There are still 8 questions left in the survey.");
    $launcher3 = $ui_factory->launcher()
        ->inline($target)
        ->withStatusIcon($progressmeter)
        ->withStatusMessageBox($status_message)
        ->withDescription('');

    $target = $data_factory->link('Repeat Test', $url);
    $status_message = $ui_factory->messageBox()->success("You have completed this test already. If you want you can try it again.");
    $icon = $ui_factory->symbol()->icon()->standard('task', '', 'large');
    $launcher4 = $ui_factory->launcher()
        ->inline($target)
        ->withStatusIcon($icon)
        ->withStatusMessageBox($status_message);

    return $renderer->render([
            $launcher,
            $spacer,
            $launcher2,
            $spacer,
            $launcher3,
            $spacer,
            $launcher4
    ]);
}
