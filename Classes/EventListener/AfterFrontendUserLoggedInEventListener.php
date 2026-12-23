<?php

namespace Slub\DigasFeManagement\EventListener;

/***************************************************************
 *  Copyright notice
 *
 *  (c) 2026 SLUB Dresden <typo3@slub-dresden.de>
 *  All rights reserved.
 *
 *  This script is part of the TYPO3 project. The TYPO3 project is
 *  free software; you can redistribute it and/or modify it under
 *  the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 3 of the License,
 *  or (at your option) any later version.
 ***************************************************************/

use Slub\DigasFeManagement\Service\InactiveMessageTstampUpdater;
use TYPO3\CMS\Core\Authentication\Event\AfterUserLoggedInEvent;
use TYPO3\CMS\Frontend\Authentication\FrontendUserAuthentication;

class AfterFrontendUserLoggedInEventListener
{
    public function __construct(
        private readonly InactiveMessageTstampUpdater $inactiveMessageTstampUpdater
    ) {
    }

    public function __invoke(AfterUserLoggedInEvent $event): void
    {
        $user = $event->getUser();
        if (!$user instanceof FrontendUserAuthentication) {
            return;
        }

        $this->inactiveMessageTstampUpdater->unsetForUserId((int)($user->user['uid'] ?? 0));
    }
}
