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

namespace ILIAS\Authentication\Infrastructure;

/**
 * Reads the auth session when a query runs, not when components are built.
 *
 * The session is created during legacy initialisation, after the component
 * graph has already been constructed. PHP 8.3 cannot build a lazy proxy, so
 * this subclass forwards the queries KeyValueStorage needs.
 */
final class DeferredAuthSession extends \ilAuthSession
{
    public function __construct()
    {
    }

    public function isFullyAuthenticated(): bool
    {
        return $this->session()->isFullyAuthenticated();
    }

    public function isAnonymouslyAuthenticated(): bool
    {
        return $this->session()->isAnonymouslyAuthenticated();
    }

    public function getUserId(): int
    {
        return $this->session()->getUserId();
    }

    private function session(): \ilAuthSession
    {
        global $DIC;

        $session = $DIC['ilAuthSession'] ?? null;
        if (!$session instanceof \ilAuthSession || $session instanceof self) {
            throw new \RuntimeException('The ILIAS authentication session is not available.');
        }

        return $session;
    }
}
