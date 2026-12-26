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
 * Interface ilCtrlContextInterface holds the current ilCtrl context
 * information.
 *
 * @author Thibeau Fuhrer <thf@studer-raimann.ch>
 * @noinspection AutoloadingIssuesInspection
 */
interface ilCtrlContextInterface
{
    /**
     * Returns whether this context is asynchronous or not.
     */
    public function isAsync(): bool;

    /**
     * Returns where the request of this context was redirected from.
     */
    public function getRedirectSource(): ?string;

    /**
     * Returns the path of this context.
     */
    public function getPath(): ilCtrlPathInterface;

    /**
     * Sets the command mode of the current context.
     *
     * @param string $mode
     */
    public function setCmdMode(string $mode): ilCtrlContextInterface;

    /**
     * Returns the command mode of the current context.
     */
    public function getCmdMode(): ?string;

    /**
     * Sets the baseclass of the current context.
     *
     * @param string $base_class
     */
    public function setBaseClass(string $base_class): ilCtrlContextInterface;

    /**
     * Returns the baseclass the current context.
     */
    public function getBaseClass(): ?string;

    /**
     * Sets the target script of this context (usually ilias.php).
     *
     * @param string $target_script
     */
    public function setTargetScript(string $target_script): ilCtrlContextInterface;

    /**
     * Returns the target script of this context.
     */
    public function getTargetScript(): string;

    /**
     * Sets the current contexts command class.
     *
     * @param string|null $cmd_class
     */
    public function setCmdClass(?string $cmd_class): ilCtrlContextInterface;

    /**
     * Returns the command class of this context.
     */
    public function getCmdClass(): ?string;

    /**
     * Sets the command which the current command- or baseclass
     * should perform.
     *
     * @param string|null $cmd
     */
    public function setCmd(?string $cmd): self;

    /**
     * Returns the command which the current command- or baseclass
     * should perform.
     */
    public function getCmd(): ?string;

    /**
     * Sets the object type of the current context.
     *
     * @param string $obj_type
     */
    public function setObjType(string $obj_type): ilCtrlContextInterface;

    /**
     * Returns the object type of the current context.
     */
    public function getObjType(): ?string;

    /**
     * Sets the object id of the current context.
     *
     * @param int $obj_id
     */
    public function setObjId(int $obj_id): ilCtrlContextInterface;

    /**
     * Returns the object id of the current context.
     */
    public function getObjId(): ?int;
}
