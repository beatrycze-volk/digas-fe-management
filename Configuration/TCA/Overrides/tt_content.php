<?php

/***************************************************************
 *  Copyright notice
 *
 *  (c) 2026 SLUB Dresden <typo3@slub-dresden.de>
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

if (!defined('TYPO3')) {
    die('Access denied.');
}

$extensionName = 'DigasFeManagement';

$excludeList = 'select_key';
$addList = 'pi_flexform';

$flexFormsPathPrefix = 'FILE:EXT:digas_fe_management/Configuration/FlexForms/';

// Plugin "Extend Femanager": disable user
\TYPO3\CMS\Extbase\Utility\ExtensionUtility::registerPlugin(
    $extensionName,
    'Femanagerextended',
    'DiGA.Sax Extend Femanager'
);

// Plugin "Extend Search": save, list, delete
\TYPO3\CMS\Extbase\Utility\ExtensionUtility::registerPlugin(
    $extensionName,
    'Search',
    'DiGA.Sax Extend Search'
);

$plugin = 'digasfemanagement_search';
$GLOBALS['TCA']['tt_content']['types']['list']['subtypes_addlist'][$plugin] = $addList;
\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addPiFlexFormValue(
    $plugin,
    $flexFormsPathPrefix . 'FlexFormSearch.xml'
);


// Plugin Femanager Administration
\TYPO3\CMS\Extbase\Utility\ExtensionUtility::registerPlugin(
    $extensionName,
    'Administration',
    'DiGA.Sax Administration'
);

$plugin = 'digasfemanagement_administration';
$GLOBALS['TCA']['tt_content']['types']['list']['subtypes_excludelist'][$plugin] = $excludeList;
$GLOBALS['TCA']['tt_content']['types']['list']['subtypes_addlist'][$plugin] = $addList;
\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addPiFlexFormValue(
    $plugin,
    $flexFormsPathPrefix . 'FlexFormAdministration.xml'
);

// Plugin Femanager Access Kitodo Documents
\TYPO3\CMS\Extbase\Utility\ExtensionUtility::registerPlugin(
    $extensionName,
    'Access',
    'DiGA.Sax Access Kitodo Documents'
);

// Plugin Femanager User Statistic
\TYPO3\CMS\Extbase\Utility\ExtensionUtility::registerPlugin(
    $extensionName,
    'Statistic',
    'DiGA.Sax Statistic'
);

$plugin = 'digasfemanagement_statistic';
$GLOBALS['TCA']['tt_content']['types']['list']['subtypes_excludelist'][$plugin] = $excludeList;
$GLOBALS['TCA']['tt_content']['types']['list']['subtypes_addlist'][$plugin] = $addList;
\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addPiFlexFormValue(
    $plugin,
    $flexFormsPathPrefix . 'FlexFormStatistic.xml'
);


// Plugin Femanager Basket Kitodo Documents
\TYPO3\CMS\Extbase\Utility\ExtensionUtility::registerPlugin(
    $extensionName,
    'Basket',
    'DiGA.Sax Basket'
);

$plugin = 'digasfemanagement_basket';
$GLOBALS['TCA']['tt_content']['types']['list']['subtypes_addlist'][$plugin] = $addList;
\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addPiFlexFormValue(
    $plugin,
    $flexFormsPathPrefix . 'FlexFormBasket.xml'
);
