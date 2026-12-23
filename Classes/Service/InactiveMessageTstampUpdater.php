<?php

namespace Slub\DigasFeManagement\Service;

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

use Slub\DigasFeManagement\Domain\Model\User;
use Slub\DigasFeManagement\Domain\Repository\UserRepository;
use TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager;

class InactiveMessageTstampUpdater
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly PersistenceManager $persistenceManager
    ) {
    }

    public function unsetForUserId(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        $user = $this->userRepository->findByUid($userId);
        if (!$user instanceof User || $user->getInactivemessageTstamp() === null) {
            return;
        }

        $user->setInactivemessageTstamp(null);
        $this->userRepository->update($user);
        $this->persistenceManager->persistAll();
    }
}
