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

namespace ILIAS\GlobalScreen\Scope\Layout\Provider\PagePart;

use ILIAS\UI\Component\Breadcrumbs\Breadcrumbs;
use ILIAS\UI\Component\Image\Image;
use ILIAS\UI\Component\Legacy\Content;
use ILIAS\UI\Component\MainControls\Footer;
use ILIAS\UI\Component\MainControls\MainBar;
use ILIAS\UI\Component\MainControls\MetaBar;
use ILIAS\UI\Component\MainControls\SystemInfo;
use ILIAS\UI\Component\Toast\Container as TContainer;

/**
 * Interface PagePartProvider
 * @author Fabian Schmid <fs@studer-raimann.ch>
 */
interface PagePartProvider
{
    public function getContent(): ?Content;

    public function getMetaBar(): ?MetaBar;

    public function getMainBar(): ?MainBar;

    public function getBreadCrumbs(): ?Breadcrumbs;

    public function getLogo(): ?Image;

    public function getResponsiveLogo(): ?Image;

    public function getFaviconPath(): string;

    /**
     * @return SystemInfo[]
     */
    public function getSystemInfos(): array;

    public function getFooter(): ?Footer;

    public function getTitle(): string;

    public function getShortTitle(): string;

    public function getViewTitle(): string;

    public function getToastContainer(): ?TContainer;
}
