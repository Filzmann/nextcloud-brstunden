<?php

declare(strict_types=1);

namespace OCA\BrStunden\Settings;

use OCA\BrStunden\AppInfo\Application;
use OCA\BrStunden\Service\BrGroupsService;
use OCA\BrStunden\Service\CapabilitySettingsService;
use OCA\BrStunden\Service\DocumentTemplateSettingsService;
use OCA\BrStunden\Service\BrStundenDemoPackService;
use OCA\BrStunden\Service\LocaleService;
use OCA\BrStunden\Vendor\Filzmann\Shared\Service\BrRoleGroupDetector;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IGroupManager;
use OCP\Settings\ISettings;

final class Admin implements ISettings {
    private BrRoleGroupDetector $detector;

    public function __construct(
        private CapabilitySettingsService $settings,
        private BrGroupsService $groups,
        private DocumentTemplateSettingsService $documentSettings,
        private LocaleService $locale,
        private IGroupManager $groupManager,
        private BrStundenDemoPackService $demoPack,
    ) {
        $this->detector = new BrRoleGroupDetector($groupManager);
    }
    public function getForm(): TemplateResponse {
        $configured = $this->groups->configuredGroups();
        return new TemplateResponse(Application::APP_ID, 'admin', [
            'assignments' => $this->settings->current(),
            'roleSource' => $this->groups->snapshot(),
            'configuredGroups' => $configured,
            'detectedGroups' => $this->detector->detect(),
            'groupOptions' => $this->groupOptions($configured),
            'documentState' => $this->documentSettings->state(),
            'outputLocale' => $this->locale->outputLocale(),
            'configuredLocale' => $this->locale->configuredLocale(),
            'supportedLocales' => LocaleService::SUPPORTED_LOCALES,
            'demoActive' => $this->demoPack->isActive(),
        ]);
    }

    /**
     * Alle Nextcloud-Gruppen als Combobox-Optionen; gespeicherte, aber nicht mehr
     * existierende Gruppen bleiben als deaktivierte Option sichtbar.
     * @param array<string,string> $configured
     * @return list<array{groupId:string,label:string,exists:bool}>
     */
    private function groupOptions(array $configured): array {
        $options = [];
        foreach ($this->groupManager->search('', 500, 0) as $group) {
            $gid = (string)$group->getGID();
            $options[$gid] = ['groupId' => $gid, 'label' => $gid, 'exists' => true];
        }
        ksort($options);
        foreach ($configured as $gid) {
            if ($gid !== '' && !isset($options[$gid])) {
                $options[$gid] = ['groupId' => $gid, 'label' => $gid, 'exists' => false];
            }
        }
        return array_values($options);
    }
    public function getSection(): string { return Application::APP_ID; }
    public function getPriority(): int { return 30; }
}
