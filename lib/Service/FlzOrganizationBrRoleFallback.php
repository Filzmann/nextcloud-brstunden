<?php

declare(strict_types=1);

namespace OCA\BrStunden\Service;

use OCA\FlzOrganization\PublicApi\V1\Contract;
use OCA\FlzOrganization\PublicApi\V1\OrganizationSnapshotService as ProviderSnapshotService;
use OCP\App\IAppManager;
use OCP\IL10N;
use OCP\Server;
use Psr\Log\LoggerInterface;
use Throwable;
use UnexpectedValueException;

/**
 * Optionaler Fallback auf die BR-Identitätsgruppen der zentralen
 * Organisationsdefinition (flz_organization, öffentlicher V1-Vertrag).
 * Wird nur konsultiert, wenn BRStunden keine app-lokale Rollen-Gruppen
 * konfiguriert hat. Auflösung lazy und fail-closed: nicht installiert,
 * nicht aktiv, inkompatible Vertragsklasse oder Providerfehler liefern
 * available=false — ein gültiger Standalone-Zustand.
 */
class FlzOrganizationBrRoleFallback implements BrRoleGroupFallbackInterface {
    private const PROVIDER_APP_ID = 'flz_organization';
    private const SUPPORTED_CONTRACT_VERSION = '1.0';
    private const IDENTITY_KEYS = [
        BrGroupsService::ROLE_MEMBER => 'works_council_member',
        BrGroupsService::ROLE_CHAIR => 'works_council_chair',
        BrGroupsService::ROLE_DEPUTY => 'works_council_deputy',
    ];

    public function __construct(
        private IAppManager $apps,
        private LoggerInterface $logger,
        private ?IL10N $l10n = null,
    ) {}

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    public function snapshot(): array {
        if (!$this->isProviderAvailable()) {
            return ['available' => false, 'groups' => [], 'warning' => null];
        }
        try {
            $payload = $this->readProviderSnapshot();
            foreach (['contractVersion', 'isValid', 'identityGroupId'] as $method) {
                if (!method_exists($payload, $method)) throw new UnexpectedValueException('Unvollständiger Organisationsvertrag.');
            }
            if ($payload->contractVersion() !== self::SUPPORTED_CONTRACT_VERSION || $payload->isValid() !== true) {
                return ['available' => false, 'groups' => [], 'warning' => null];
            }
            $groups = [];
            foreach (self::IDENTITY_KEYS as $role => $identityKey) {
                $groupId = $payload->identityGroupId($identityKey);
                if (!is_string($groupId) || $groupId === '') {
                    return ['available' => false, 'groups' => [], 'warning' => null];
                }
                $groups[$role] = $groupId;
            }
            return ['available' => true, 'groups' => $groups, 'warning' => null];
        } catch (Throwable $error) {
            $this->logger->warning('BR-Stunden org-Fallback (flz_organization V1) ist nicht verfügbar.', [
                'app' => 'brstunden',
                'provider' => self::PROVIDER_APP_ID,
                'exceptionClass' => $error::class,
            ]);
            return ['available' => false, 'groups' => [], 'warning' => $this->t('Die Organisationsdefinition (flz_organization V1) ist vorübergehend nicht verfügbar.')];
        }
    }

    protected function isProviderAvailable(): bool {
        try {
            if (!array_key_exists(self::PROVIDER_APP_ID, $this->apps->getAppInstalledVersions(false))) return false;
            if (!in_array(self::PROVIDER_APP_ID, $this->apps->getEnabledApps(), true)) return false;
            return class_exists(Contract::class) && class_exists(ProviderSnapshotService::class);
        } catch (Throwable) {
            return false;
        }
    }

    protected function readProviderSnapshot(): object {
        if (!class_exists(ProviderSnapshotService::class)) throw new UnexpectedValueException('Der Organisationsdienst (flz_organization V1) fehlt.');
        $provider = Server::get(ProviderSnapshotService::class);
        if (!$provider instanceof ProviderSnapshotService) throw new UnexpectedValueException('Der Organisationsdienst (flz_organization V1) ist nicht auflösbar.');
        return $provider->snapshot();
    }
}
