<?php

namespace Slub\DigasFeManagement\Slots;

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

use In2code\Femanager\Domain\Service\SendMailService;
use In2code\Femanager\Utility\HashUtility;
use In2code\Femanager\Utility\StringUtility;
use Slub\DigasFeManagement\Domain\Model\User;
use Slub\DigasFeManagement\Domain\Repository\UserRepository;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\CMS\Extbase\Mvc\RequestInterface;
use TYPO3\CMS\Extbase\Persistence\Exception\IllegalObjectTypeException;
use TYPO3\CMS\Extbase\Persistence\Exception\UnknownObjectException;

class AfterPasswordChange
{
    /**
     * @var UserRepository $userRepository
     */
    protected $userRepository;

    /**
     * typoscript settings from femanager
     * @var array $settings
     */
    protected $settings = [];

    /**
     * config from femanager
     * @var array $config
     */
    protected $config = [];

    /**
     * @var SendMailService $sendMailService
     */
    protected $sendMailService;

    /**
     * @var ConfigurationManagerInterface
     */
    protected $configurationManager;

    public function __construct(
        UserRepository $userRepository,
        ConfigurationManagerInterface $configurationManager,
        SendMailService $sendMailService
    ) {
        $this->userRepository = $userRepository;
        $this->configurationManager = $configurationManager;
        $this->sendMailService = $sendMailService;
    }

    /**
     *
     * @param $changePassword
     * @param $passwordPasswordController
     * @return void
     */
    public function createUserNotifyMail($changePassword, $passwordPasswordController)
    {
        $userId = (int) GeneralUtility::makeInstance(Context::class)
            ->getPropertyFromAspect('frontend.user', 'id', 0);
        if ($userId <= 0) {
            return;
        }

        $userToUpdate = $this->userRepository->findByUid($userId);
        if (!$userToUpdate instanceof User) {
            return;
        }

        //check if confirmation mail was already sent
        if (!$userToUpdate->getPwChangedOnConfirmation()) {

            // get settings for femanager mail service
            $this->settings = $this->configurationManager->getConfiguration(
                ConfigurationManagerInterface::CONFIGURATION_TYPE_SETTINGS, 'femanager') ?? [];

            // get config for femanager mail service
            $this->config = $this->configurationManager->getConfiguration(
                ConfigurationManagerInterface::CONFIGURATION_TYPE_FULL_TYPOSCRIPT)['plugin.']['tx_femanager.']['settings.'] ?? [];

            //send mail service from fe Manger
            $this->sendMail($userToUpdate, $passwordPasswordController->getRequest());

            //confirm, password was changed
            $userToUpdate->setPwChangedOnConfirmation(true);

            try {
                //update user
                $this->userRepository->update($userToUpdate);
            } catch (UnknownObjectException $e) {
                throw new UnknownObjectException('User could not be updated. ' . $e->getMessage());
            } catch (IllegalObjectTypeException $e) {
                throw new IllegalObjectTypeException('User could not be updated. ' . $e->getMessage());
            }
        }
    }

    /**
     * send mail service from femanager
     * as found in In2code\Femanager\Controller\AbstractController, line 222ff
     *
     * @param User|null $user
     * @param RequestInterface|null $request
     */
    public function sendMail(?User $user = null, ?RequestInterface $request = null): void
    {
        if (!empty($this->settings) && !empty($this->config) && $user) {
            $variables = ['user' => $user, 'settings' => $this->settings, 'hash' => HashUtility::createHashForUser($user)];

            $this->sendMailService->send(
                'createUserNotifyAfterPwChange',
                StringUtility::makeEmailArray($user->getEmail(), $user->getFirstName() . ' ' . $user->getLastName()),
                StringUtility::makeEmailArray(
                    $this->settings['new']['email']['createUserNotifyAfterPwChange']['sender']['email']['value'],
                    $this->settings['new']['email']['createUserNotifyAfterPwChange']['sender']['name']['value']
                ),
                'Profile creation',
                $variables,
                $this->config['new.']['email.']['createUserNotifyAfterPwChange.'],
                $request
            );
        }
    }
}
