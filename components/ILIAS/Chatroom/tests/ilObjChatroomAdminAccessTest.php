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

use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\MockObject\Stub;

class ilObjChatroomAdminAccessTest extends ilChatroomAbstractTestBase
{
    protected ilObjChatroomAdminAccess $admin_access;
    protected Stub&ilRbacSystem $rbac;

    public function testCommandDefitionFullfilsExpectations(): void
    {
        $expected = [
            ['permission' => 'read', 'cmd' => 'view', 'lang_var' => 'enter', 'default' => true],
            ['permission' => 'write', 'cmd' => 'edit', 'lang_var' => 'edit'],
            ['permission' => 'write', 'cmd' => 'versions', 'lang_var' => 'versions'],
        ];

        $commands = $this->admin_access::_getCommands();

        $this->assertIsArray($commands);
        $this->assertSame($expected, $commands);
    }

    public function testGotoCheckFails(): void
    {
        $this->mockRbac()->expects($this->once())
            ->method('checkAccess')
            ->with(
                $this->equalTo('visible'),
                $this->equalTo('1')
            )->willReturn(false);

        $this->assertFalse($this->admin_access::_checkGoto(''));
        $this->assertFalse($this->admin_access::_checkGoto('chtr'));
        $this->assertFalse($this->admin_access::_checkGoto('chtr_'));
        $this->assertFalse($this->admin_access::_checkGoto('chtr_'));
        $this->assertFalse($this->admin_access::_checkGoto('chtr_test'));
        $this->assertFalse($this->admin_access::_checkGoto('chtr_1'));
    }

    public function testGotoCheckSucceeds(): void
    {
        $this->mockRbac()->expects($this->once())
            ->method('checkAccess')
            ->with(
                $this->equalTo('visible'),
                $this->equalTo('5')
            )->willReturn(true);

        $this->assertTrue($this->admin_access::_checkGoto('chtr_5'));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->rbac = $this->getStubBuilder(ilRbacSystem::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['checkAccess'])
            ->getStub();
        $this->setGlobalVariable('rbacsystem', $this->rbac);

        $this->admin_access = new ilObjChatroomAdminAccess();
    }

    private function mockRbac(): ilRbacSystem&MockObject
    {
        if (!$this->rbac instanceof MockObject) {
            $this->rbac = $this->getMockBuilder(ilRbacSystem::class)
                ->disableOriginalConstructor()
                ->onlyMethods(['checkAccess'])
                ->getMock();
            $this->setGlobalVariable('rbacsystem', $this->rbac);
        }

        return $this->rbac;
    }
}
