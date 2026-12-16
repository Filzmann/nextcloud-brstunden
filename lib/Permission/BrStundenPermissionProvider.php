<?php

declare(strict_types=1);

namespace OCA\BrStunden\Permission;

use OCA\BrStunden\Service\BrGroupsService;
use OCA\BrStunden\Service\CapabilitySettingsService;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionCondition;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProvider;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProviderDescriptor;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionProviderResult;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionRule;
use OCP\IL10N;

final class BrStundenPermissionProvider implements PermissionProvider {
    public function __construct(private BrStundenPermissionSourceInterface $source, private ?IL10N $l10n = null) {}

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    public function descriptor(): PermissionProviderDescriptor {
        return new PermissionProviderDescriptor('brstunden', 'BR-Stunden', '1.0', ['permissions']);
    }

    public function collect(): PermissionProviderResult {
        $status = $this->source->status();
        if (!$status['complete']) {
            return new PermissionProviderResult([], false, [(string)($status['warning'] ?? $this->t('Der BR-Rollenvertrag ist nicht verfügbar.'))]);
        }
        $groups = $this->source->groupIds();
        $assignments = $this->source->assignments();
        $definitions = [
            [CapabilitySettingsService::OVERVIEW_READ_OWN, $this->t('Stundenübersicht'), $this->t('Eigene Zeile'), $this->t('Nur die eigene Zeile in der Jahresübersicht sehen'), $this->t('Eigene Zeile sehen'), 'own-row', true],
            [CapabilitySettingsService::OVERVIEW_READ, $this->t('Stundenübersicht'), $this->t('Fremde Zeilen'), $this->t('Die Zeilen aller anderen BR-Mitglieder in der Jahresübersicht sehen'), $this->t('Fremde Zeilen sehen'), 'foreign-rows', false],
            [CapabilitySettingsService::ENTRY_MANAGE_OWN, 'Stundeneintrag', $this->t('Eigener Monatswert'), $this->t('Eigene vergangene Monate anlegen, ändern und löschen'), $this->t('Eigenen Eintrag verwalten'), 'own-month', true],
            [CapabilitySettingsService::PAYROLL_EXPORT_OWN, 'Abrechnung', $this->t('Eigene PDF-Abrechnung'), $this->t('Eigene Monatsabrechnung erzeugen'), $this->t('Eigene Abrechnung exportieren'), 'own-payroll', true],
            [CapabilitySettingsService::PAYROLL_EXPORT_FOREIGN, 'Abrechnung', $this->t('Fremde PDF-Abrechnung'), $this->t('Monatsabrechnung eines anderen BR-Mitglieds erzeugen'), $this->t('Fremde Abrechnung exportieren'), 'foreign-payroll', false],
            [CapabilitySettingsService::REMINDER_DASHBOARD, 'Erinnerungen', 'Reminder-Vorschau', $this->t('Fehlende Monatseinträge und Mailstatus lesen'), $this->t('Reminder-Vorschau lesen'), 'all-member-reminders', false],
            [CapabilitySettingsService::ENTRY_MANAGE_FOREIGN, 'Stundeneintrag', $this->t('Fremder Monatswert'), $this->t('Einträge eines anderen BR-Mitglieds korrigieren oder löschen'), $this->t('Fremden Eintrag korrigieren'), 'foreign-month', false],
        ];
        $rules = [];
        foreach ($definitions as [$permission, $type, $name, $detail, $label, $scope, $selfScoped]) {
            $roles = $assignments[$permission] ?? [];
            $effect = $roles === [] ? 'deny' : 'allow';
            $condition = $roles === []
                ? PermissionCondition::authenticated()
                : $this->condition($roles, $groups, $selfScoped);
            $rules[] = new PermissionRule($type, $name, $detail, $permission, $label, $effect, $scope, $condition, 'brstunden:AuthorizationService', 'high');
        }
        return new PermissionProviderResult($rules);
    }

    /** @param list<string> $roles @param array<string,string> $groups */
    private function condition(array $roles, array $groups, bool $selfScoped): PermissionCondition {
        $conditions = [];
        foreach ($roles as $role) {
            // Die Rolle Vorsitz umfasst die Stellvertretung (Stv. wird wie Vorsitz gewertet).
            $roleGroups = $role === BrGroupsService::ROLE_CHAIR
                ? array_filter([$groups[BrGroupsService::ROLE_CHAIR] ?? null, $groups[BrGroupsService::ROLE_DEPUTY] ?? null])
                : (isset($groups[$role]) ? [$groups[$role]] : []);
            foreach ($roleGroups as $groupId) {
                $conditions[] = PermissionCondition::group((string)$groupId);
            }
        }
        $roleCondition = count($conditions) === 1 ? $conditions[0] : PermissionCondition::any($conditions);
        return $selfScoped ? PermissionCondition::all([$roleCondition, PermissionCondition::self()]) : $roleCondition;
    }
}
