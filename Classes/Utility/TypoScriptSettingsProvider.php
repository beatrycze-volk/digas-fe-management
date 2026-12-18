<?php

namespace Slub\DigasFeManagement\Utility;

use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\RootlineUtility;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;

final readonly class TypoScriptSettingsProvider
{
    public function __construct(
        private SiteFinder $siteFinder,
    ) {}

    public function getFeManagerSettings(): array
    {
        $settingsBySite = [];
        foreach ($this->siteFinder->getAllSites() as $site) {
            $settings = $this->getSettingsForSite($site);
            if (!empty($settings['pids.']['feUsers'])) {
                $settingsBySite[$site->getIdentifier()] = $settings;
            }
        }

        if ($settingsBySite === []) {
            return [];
        }

        $uniqueSettings = array_unique(array_map(
            static fn (array $settings): string => serialize($settings),
            $settingsBySite
        ));
        if (count($uniqueSettings) > 1) {
            throw new \RuntimeException(
                'Scheduler commands require identical femanager TypoScript settings for all configured sites.',
                1734512461
            );
        }

        return array_values($settingsBySite)[0];
    }

    private function getSettingsForSite(Site $site): array
    {
        if (!class_exists(\TYPO3\CMS\Core\TypoScript\FrontendTypoScriptFactory::class)) {
            $typoScriptConfiguration = GeneralUtility::makeInstance(ConfigurationManagerInterface::class)->getConfiguration(
                ConfigurationManagerInterface::CONFIGURATION_TYPE_FULL_TYPOSCRIPT
            );
            return $typoScriptConfiguration['plugin.']['tx_femanager.']['settings.'] ?? [];
        }

        $settings = $this->getSettingsForPage($site, $site->getRootPageId());
        $loginPageId = (int)($settings['pids.']['loginPage'] ?? 0);
        if ($loginPageId > 0 && $loginPageId !== $site->getRootPageId()) {
            $settings = $this->getSettingsForPage($site, $loginPageId) ?: $settings;
        }

        return $settings;
    }

    private function getSettingsForPage(Site $site, int $pageId): array
    {
        $rootLine = GeneralUtility::makeInstance(RootlineUtility::class, $pageId)->get();
        if ($rootLine === []) {
            return [];
        }

        $pageRecord = GeneralUtility::makeInstance(PageRepository::class)->getPage($pageId);
        if ($pageRecord === []) {
            return [];
        }

        $request = (new ServerRequest($site->getBase()))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_FE)
            ->withAttribute('site', $site)
            ->withAttribute('language', $site->getDefaultLanguage())
            ->withAttribute('routing', new PageArguments($pageId, '0', []));

        $fullRootLine = $rootLine;
        ksort($fullRootLine);

        $conditionMatcherVariables = [
            'request' => $request,
            'pageId' => $pageId,
            'page' => $pageRecord,
            'fullRootLine' => $fullRootLine,
            'localRootLine' => $fullRootLine,
            'site' => $site,
            'siteLanguage' => $site->getDefaultLanguage(),
            'tsfe' => null,
        ];
        $sysTemplateRepository = GeneralUtility::makeInstance(\TYPO3\CMS\Core\TypoScript\IncludeTree\SysTemplateRepository::class);
        $sysTemplateRows = $sysTemplateRepository->getSysTemplateRowsByRootline($rootLine, $request);
        $typoScriptCache = null;
        $frontendTypoScriptFactory = GeneralUtility::makeInstance(\TYPO3\CMS\Core\TypoScript\FrontendTypoScriptFactory::class);
        $frontendTypoScript = $frontendTypoScriptFactory->createSettingsAndSetupConditions(
            $site,
            $sysTemplateRows,
            $conditionMatcherVariables,
            $typoScriptCache
        );
        $frontendTypoScript = $frontendTypoScriptFactory->createSetupConfigOrFullSetup(
            true,
            $frontendTypoScript,
            $site,
            $sysTemplateRows,
            $conditionMatcherVariables,
            '0',
            $typoScriptCache,
            $request
        );

        return $frontendTypoScript->getSetupArray()['plugin.']['tx_femanager.']['settings.'] ?? [];
    }
}
