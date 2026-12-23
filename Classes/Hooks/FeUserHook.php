<?php

namespace Slub\DigasFeManagement\Hooks;

/***************************************************************
 *  Copyright notice
 *
 *  (c) 2020 SLUB Dresden <typo3@slub-dresden.de>
 *  All rights reserved
 *
 *  This script is part of the TYPO3 project. The TYPO3 project is
 *  free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 3 of the License, or
 *  (at your option) any later version.
 *
 *  The GNU General Public License can be found at
 *  http://www.gnu.org/copyleft/gpl.html.
 *
 *  This script is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  This copyright notice MUST APPEAR in all copies of the script!
 ***************************************************************/

use Slub\DigasFeManagement\Domain\Model\User;
use Slub\DigasFeManagement\Domain\Repository\UserRepository;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Persistence\Exception\IllegalObjectTypeException;
use TYPO3\CMS\Extbase\Persistence\Exception\UnknownObjectException;
use TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager;

/**
 * Class FeUserHook
 */
class FeUserHook {

    /**
     * @var ?User $user
     */
    protected ?User $user = null;

    /**
     * @var UserRepository $userRepository
     */
    protected UserRepository $userRepository;

    /**
     * @var PersistenceManager $persistenceManager
     */
    protected PersistenceManager $persistenceManager;

    /**
     * initialize UserRepository
     *
     * @return void
     */
    public function initUserRepository()
    {
        $this->user = null;
        $userId = (int) GeneralUtility::makeInstance(Context::class)
            ->getPropertyFromAspect('frontend.user', 'id', 0);
        if ($userId <= 0) {
            return;
        }

        $this->userRepository = GeneralUtility::makeInstance(UserRepository::class);
        $this->persistenceManager = GeneralUtility::makeInstance(PersistenceManager::class);
        $this->user = $this->userRepository->findByUid($userId);
    }

    /**
     * unset inactivemessage_tstamp on login
     *
     * @return void
     *
     * @throws IllegalObjectTypeException
     * @throws UnknownObjectException
     */
    public function unsetInactiveMessageTstamp()
    {
        $this->initUserRepository();

        //check if inactivemessage_tstamp is set - and reset
        if ($this->user instanceof User && $this->user->getInactivemessageTstamp() !== null) {
            $this->user->setInactivemessageTstamp(NULL);

            //update
            $this->userRepository->update($this->user);

            //persist
            $this->persistenceManager->persistAll();
        }
    }
}
