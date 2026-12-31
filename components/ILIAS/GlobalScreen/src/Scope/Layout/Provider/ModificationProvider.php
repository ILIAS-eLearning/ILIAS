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

namespace ILIAS\GlobalScreen\Scope\Layout\Provider;

use ILIAS\GlobalScreen\Provider\Provider;
use ILIAS\GlobalScreen\Scope\Layout\Factory\BreadCrumbsModification;
use ILIAS\GlobalScreen\Scope\Layout\Factory\ContentModification;
use ILIAS\GlobalScreen\Scope\Layout\Factory\FooterModification;
use ILIAS\GlobalScreen\Scope\Layout\Factory\LogoModification;
use ILIAS\GlobalScreen\Scope\Layout\Factory\MainBarModification;
use ILIAS\GlobalScreen\Scope\Layout\Factory\MetaBarModification;
use ILIAS\GlobalScreen\Scope\Layout\Factory\PageBuilderModification;
use ILIAS\GlobalScreen\ScreenContext\ScreenContextAwareProvider;
use ILIAS\GlobalScreen\ScreenContext\Stack\CalledContexts;
use ILIAS\GlobalScreen\Scope\Layout\Factory\TitleModification;
use ILIAS\GlobalScreen\Scope\Layout\Factory\ShortTitleModification;
use ILIAS\GlobalScreen\Scope\Layout\Factory\ViewTitleModification;

/**
 * Interface ModificationProvider
 * @author Fabian Schmid <fs@studer-raimann.ch>
 */
interface ModificationProvider extends Provider, ScreenContextAwareProvider
{
    /**
     * @return ContentModification
     */
    public function getContentModification(CalledContexts $screen_context_stack): ?ContentModification;

    public function getLogoModification(CalledContexts $screen_context_stack): ?LogoModification;

    public function getResponsiveLogoModification(CalledContexts $screen_context_stack): ?LogoModification;

    public function getMainBarModification(CalledContexts $screen_context_stack): ?MainBarModification;

    public function getMetaBarModification(CalledContexts $screen_context_stack): ?MetaBarModification;

    public function getBreadCrumbsModification(CalledContexts $screen_context_stack): ?BreadCrumbsModification;

    public function getFooterModification(CalledContexts $screen_context_stack): ?FooterModification;

    public function getPageBuilderDecorator(CalledContexts $screen_context_stack): ?PageBuilderModification;

    public function getTitleModification(CalledContexts $screen_context_stack): ?TitleModification;

    public function getShortTitleModification(CalledContexts $screen_context_stack): ?ShortTitleModification;

    public function getViewTitleModification(CalledContexts $screen_context_stack): ?ViewTitleModification;
}
