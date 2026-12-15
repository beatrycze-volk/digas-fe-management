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

use Psr\Http\Message\ServerRequestInterface;
use Slub\DigasFeManagement\Domain\Model\User;
use Slub\DigasFeManagement\Domain\Repository\UserRepository;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Persistence\Exception\IllegalObjectTypeException;
use TYPO3\CMS\Extbase\Persistence\Exception\UnknownObjectException;
use TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager;
use TYPO3\CMS\Frontend\Authentication\FrontendUserAuthentication;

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
     * check if user has changed e-mail/username on login
     *
     * @param array $params
     * @return mixed
     */
    public function checkChangedUsername(&$params)
    {
        $this->initUserRepository();
        if (!$this->user instanceof User) {
            return $params['content'];
        }

        //
        // detect if user is "temporary" and therefore linked to another account
        // that has requested to changed username / email
        //
        if ($this->user->getOldAccount() > 0) {
            //test if user exists
            /** @var User $userToChange */
            $userToChange = $this->userRepository->findByUid($this->user->getOldAccount());
            if ($userToChange instanceof User) {

                //set new values to existing user record
                $userToChange->setEmail($this->user->getEmail());
                $userToChange->setUsername($this->user->getUsername());

                //update existing user in database
                try {
                    $this->userRepository->update($userToChange);
                    $this->persistenceManager->persistAll();

                    //delete temporary user (currently logged in)
                    $this->userRepository->remove($this->user);
                    $this->persistenceManager->persistAll();

                    //login existing user with new username / email
                    $this->loginUser($userToChange);
                } catch (UnknownObjectException $e) {
                    throw new UnknownObjectException('User could not be updated. ' . $e->getMessage());
                } catch (IllegalObjectTypeException $e) {
                    throw new IllegalObjectTypeException('User could not be updated. ' . $e->getMessage());
                }
            }
        }

        return $params['content'];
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

    /**
     * login user by id
     *
     * @param User $user
     *
     * @return void
     */
    public function loginUser(User $user): void
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        if (!($request instanceof ServerRequestInterface)) {
            return;
        }

        $feUser = $request->getAttribute('frontend.user');
        if (!($feUser instanceof FrontendUserAuthentication)) {
            return;
        }

        $feUser->checkPid = false;
        $feUser->createUserSession(['uid' => $user->getUid()]);
        $feUser->start($request);
        $feUser->fetchGroupData($request);
        $feUser->enforceNewSessionId();
        $feUser->setAndSaveSessionData('temp_fe_typo_user', TRUE);
    }
}
