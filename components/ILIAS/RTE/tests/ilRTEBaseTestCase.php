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

use ILIAS\DI\Container;
use ILIAS\HTTP\Agent\AgentDetermination;
use PHPUnit\Framework\TestCase;
use ILIAS\HTTP\Services as HttpServiceImpl;

/**
 * Class ilRTEBaseTestCase
 * @author Jephte Abijuru <jephte.abijuru@minervis.com>
 */
abstract class ilRTEBaseTestCase extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['DIC'] = new Container();
        $this->setMocks();

        parent::setUp();
    }

    /**
     * @param string $name
     * @param mixed $value
     */
    protected function setGlobalVariable(string $name, $value): void
    {
        global $DIC;

        $GLOBALS[$name] = $value;

        unset($DIC[$name]);
        $DIC[$name] = static function ($c) use ($name) {
            return $GLOBALS[$name];
        };
    }

    protected function setMocks(): void
    {
        $template = $this->createStub(ilGlobalTemplateInterface::class);
        $this->setGlobalVariable('tpl', $template);

        $lng = $this
            ->getStubBuilder(ilLanguage::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['txt', 'getInstalledLanguages', 'loadLanguageModule'])
            ->getStub();
        $this->setGlobalVariable('lng', $lng);

        $this->setGlobalVariable(
            'ilCtrl',
            $this->getStubBuilder(ilCtrlInterface::class)->disableOriginalConstructor()->getStub()
        );

        $this->setGlobalVariable(
            'ilClientIniFile',
            $this->getStubBuilder(ilIniFile::class)->disableOriginalConstructor()->getStub()
        );

        $this->setGlobalVariable(
            'ilUser',
            $this->getStubBuilder(ilObjUser::class)->disableOriginalConstructor()->getStub()
        );

        $http = $this
            ->getStubBuilder(HttpServiceImpl::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['agent'])
            ->getStub();
        $http
            ->method('agent')
            ->willReturn(new AgentDetermination());
        $this->setGlobalVariable('http', $http);
    }
}
