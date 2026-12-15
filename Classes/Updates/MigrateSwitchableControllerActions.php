<?php

declare(strict_types=1);

namespace Slub\DigasFeManagement\Updates;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Install\Updates\UpgradeWizardInterface;

final class MigrateSwitchableControllerActions implements UpgradeWizardInterface
{
    private const TABLE_NAME = 'tt_content';

    private const LEGACY_VIEWS = [
        'digasfemanagement_search' => [
            'Search->list;Search->save;Search->delete;Search->create;' => 'list',
            'Search->save;Search->list;Search->delete;Search->create;' => 'save',
        ],
        'digasfemanagement_administration' => [
            'Administration->list;Administration->show;Administration->editUser;Administration->deactivateUser;Administration->updateUser;' => 'list',
            'Invitation->new;Invitation->create;Invitation->edit;Invitation->update;Invitation->delete;Invitation->status;' => 'createUser',
        ],
        'digasfemanagement_statistic' => [
            'Statistic->view;' => 'view',
            'Statistic->administration;' => 'administration',
            'Statistic->viewSingle;' => 'viewSingle',
        ],
    ];

    public function getTitle(): string
    {
        return 'Migrate legacy DiGA.Sax plugin views';
    }

    public function getDescription(): string
    {
        return 'Moves legacy switchableControllerActions values in DiGA.Sax content elements to settings.view so the configured plugin view continues to run.';
    }

    public function getPrerequisites(): array
    {
        return [];
    }

    public function updateNecessary(): bool
    {
        foreach ($this->getRecordsToMigrate() as $record) {
            if ($this->migrateFlexForm((string)$record['pi_flexform'], (string)$record['list_type']) !== null) {
                return true;
            }
        }

        return false;
    }

    public function executeUpdate(): bool
    {
        $connection = $this->getConnectionPool()->getConnectionForTable(self::TABLE_NAME);

        foreach ($this->getRecordsToMigrate() as $record) {
            $flexForm = $this->migrateFlexForm((string)$record['pi_flexform'], (string)$record['list_type']);
            if ($flexForm === null) {
                continue;
            }

            $connection->update(
                self::TABLE_NAME,
                ['pi_flexform' => $flexForm],
                ['uid' => (int)$record['uid']]
            );
        }

        return true;
    }

    private function getRecordsToMigrate(): array
    {
        $queryBuilder = $this->getConnectionPool()->getQueryBuilderForTable(self::TABLE_NAME);

        return $queryBuilder
            ->select('uid', 'list_type', 'pi_flexform')
            ->from(self::TABLE_NAME)
            ->where(
                $queryBuilder->expr()->in(
                    'list_type',
                    $queryBuilder->createNamedParameter(array_keys(self::LEGACY_VIEWS), Connection::PARAM_STR_ARRAY)
                ),
                $queryBuilder->expr()->like(
                    'pi_flexform',
                    $queryBuilder->createNamedParameter('%switchableControllerActions%')
                )
            )
            ->executeQuery()
            ->fetchAllAssociative();
    }

    private function migrateFlexForm(string $xml, string $plugin): ?string
    {
        $flexFormData = GeneralUtility::xml2array($xml);
        if (!is_array($flexFormData) || !isset($flexFormData['data']) || !is_array($flexFormData['data'])) {
            return null;
        }

        $migrated = false;
        foreach ($flexFormData['data'] as &$sheet) {
            if (!isset($sheet['lDEF']) || !is_array($sheet['lDEF'])) {
                continue;
            }
            foreach ($sheet['lDEF'] as &$language) {
                if (!is_array($language)) {
                    continue;
                }
                $legacySetting = $language['switchableControllerActions'] ?? null;
                if (!is_array($legacySetting)) {
                    continue;
                }

                $legacyValue = $legacySetting['vDEF'] ?? null;
                if (!is_string($legacyValue)) {
                    continue;
                }

                $view = self::LEGACY_VIEWS[$plugin][$legacyValue] ?? null;
                if ($view === null) {
                    continue;
                }

                $settingsView = $language['settings.view'] ?? [];
                if (!is_array($settingsView)) {
                    continue;
                }

                $currentView = $settingsView['vDEF'] ?? '';
                if (!is_string($currentView) || $currentView === '') {
                    $settingsView['vDEF'] = $view;
                    $language['settings.view'] = $settingsView;
                }

                unset($language['switchableControllerActions']);
                $migrated = true;
            }
            unset($language);
        }
        unset($sheet);

        return $migrated ? GeneralUtility::array2xml($flexFormData, '', 0, 'T3FlexForms') : null;
    }

    private function getConnectionPool(): ConnectionPool
    {
        return GeneralUtility::makeInstance(ConnectionPool::class);
    }
}
