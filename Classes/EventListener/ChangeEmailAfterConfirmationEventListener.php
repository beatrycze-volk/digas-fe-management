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

use In2code\Femanager\Event\FinalCreateEvent;
use In2code\Femanager\Utility\UserUtility;
use Psr\Http\Message\ServerRequestInterface;
use Slub\DigasFeManagement\Domain\Model\User;
use Slub\DigasFeManagement\Domain\Repository\UserRepository;
use TYPO3\CMS\Extbase\Persistence\Generic\PersistenceManager;
use TYPO3\CMS\Frontend\Authentication\FrontendUserAuthentication;

class ChangeEmailAfterConfirmationEventListener
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly PersistenceManager $persistenceManager
    ) {
    }

    public function __invoke(FinalCreateEvent $event): void
    {
        $temporaryUser = $event->getUser();
        if (!$temporaryUser instanceof User || $temporaryUser->getOldAccount() <= 0) {
            return;
        }

        $originalUser = $this->userRepository->findByUid($temporaryUser->getOldAccount());
        if (!$originalUser instanceof User) {
            throw new \UnexpectedValueException(
                'The original frontend user for the confirmed e-mail change could not be found.',
                1776844061
            );
        }

        $originalUser->setEmail($temporaryUser->getEmail());
        $originalUser->setUsername($temporaryUser->getUsername());
        $this->userRepository->update($originalUser);
        $this->persistenceManager->persistAll();

        $this->userRepository->remove($temporaryUser);
        $this->persistenceManager->persistAll();

        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        if ($request instanceof ServerRequestInterface) {
            $frontendUser = $request->getAttribute('frontend.user');
            if ($frontendUser instanceof FrontendUserAuthentication) {
                UserUtility::login($originalUser);
                $frontendUser->setAndSaveSessionData('temp_fe_typo_user', true);
            }
        }
    }
}
