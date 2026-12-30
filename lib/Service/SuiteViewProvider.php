<?php

declare(strict_types=1);

namespace OCA\BrStunden\Service;

use OCP\IL10N;
use OCP\IUser;

/** Nur kontobezogene Sichtbarkeit, ohne das Laden einzelner Fachdaten. */
final class SuiteViewProvider
{
    public function __construct(
        private AuthorizationService $access,
        private IL10N $l10n,
    )
    {
    }

    /** @return array{visible:bool,sections:list<array{label:string,controls:list<string>}>,complete:bool} */
    public function view(IUser $target, bool $includeControls): array
    {
        $uid = $target->getUID();
        $sections = [];
        $visible = $this->access->isMember($uid);
        if ($visible && $includeControls)
        {
            $rights = $this->access->permissionsFor($uid);
            $actions = [];
            if ($rights[CapabilitySettingsService::OVERVIEW_READ] || $rights[CapabilitySettingsService::OVERVIEW_READ_OWN])
            {
                $actions[] = $this->l10n->t('Jahresübersicht');
            }
            if ($rights[CapabilitySettingsService::ENTRY_MANAGE_OWN])
            {
                $actions[] = $this->l10n->t('Stunden eintragen oder korrigieren');
            }
            if ($rights[CapabilitySettingsService::ENTRY_MANAGE_FOREIGN])
            {
                $actions[] = $this->l10n->t('Fremden Eintrag korrigieren');
            }
            if ($rights[CapabilitySettingsService::PAYROLL_EXPORT_OWN])
            {
                $actions[] = $this->l10n->t('Eigene PDF-Abrechnung');
            }
            if ($rights[CapabilitySettingsService::PAYROLL_EXPORT_FOREIGN])
            {
                $actions[] = $this->l10n->t('Fremde PDF-Abrechnung');
            }
            if ($rights[CapabilitySettingsService::REMINDER_DASHBOARD])
            {
                $actions[] = $this->l10n->t('Erinnerungen');
            }
            $sections[] = ['label' => $this->l10n->t('BR-Stunden'), 'controls' => $actions];
            $sections[] = [
                'label' => $this->l10n->t('Einstellungen'),
                'controls' => [$this->l10n->t('Meine Adresse')],
            ];
        }

        return [
            'visible' => $visible,
            'sections' => $sections,
            'complete' => !$visible || !$includeControls,
        ];
    }
}
