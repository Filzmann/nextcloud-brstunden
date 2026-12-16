<?php

declare(strict_types=1);

namespace OCA\BrStunden\Service;

use OCP\Accounts\IAccountManager;
use OCP\IGroupManager;
use OCP\IUser;
use OCP\IUserSession;

class BrMemberService {
    public function __construct(
        private IGroupManager $groupManager,
        private IUserSession $userSession,
        private IAccountManager $accountManager,
        private BrGroupsService $groups,
    ) {
    }

    public function currentUserId(): string {
        $user = $this->userSession->getUser();
        if (!$user instanceof IUser) {
            throw new \DomainException('Bitte anmelden.');
        }

        return $user->getUID();
    }

    public function currentUserAddress(): string {
        $user = $this->userSession->getUser();
        return $user instanceof IUser ? $this->addressForUser($user->getUID()) : '';
    }

    public function addressForUser(string $uid): string {
        $group = $this->groupManager->get($this->groups->memberGroupName());
        if ($group === null) return '';
        $user = null;
        foreach ($group->getUsers() as $candidate) {
            if ($candidate instanceof IUser && $candidate->getUID() === $uid) {
                $user = $candidate;
                break;
            }
        }
        if (!$user instanceof IUser) return '';
        try {
            return trim($this->accountManager->getAccount($user)->getProperty(IAccountManager::PROPERTY_ADDRESS)->getValue());
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * Ort (Stadt) aus dem Nutzerprofil: PLZ + Ort aus der hinterlegten Adresse.
     * Leer, wenn das Profil keinen Ort enthält.
     */
    public function placeForUser(string $uid): string {
        return $this->placeFromAddress($this->addressForUser($uid));
    }

    /**
     * Speichert die Adresse des angemeldeten BR-Mitglieds als Profil-Eintrag
     * (IAccountManager::PROPERTY_ADDRESS). Die Default-Sichtbarkeit ist „nur ich“
     * (SCOPE_PRIVATE); ein bereits gesetzter Sichtbarkeits-Scope bleibt erhalten.
     *
     * @return array{address:string,place:string}
     */
    public function saveCurrentUserAddress(string $address): array {
        $this->assertCurrentUserIsMember();
        $user = $this->userSession->getUser();
        if (!$user instanceof IUser) {
            throw new \DomainException('Bitte anmelden.');
        }
        $address = $this->normalizeAddress($address);
        try {
            $account = $this->accountManager->getAccount($user);
            $scope = IAccountManager::SCOPE_PRIVATE;
            try {
                $existingScope = $account->getProperty(IAccountManager::PROPERTY_ADDRESS)->getScope();
                if (in_array($existingScope, IAccountManager::ALLOWED_SCOPES, true)) {
                    $scope = $existingScope;
                }
            } catch (\Throwable) {
                // Kein vorhandener Eintrag: Default-Sichtbarkeit „nur ich“.
            }
            $account->setProperty(IAccountManager::PROPERTY_ADDRESS, $address, $scope, IAccountManager::NOT_VERIFIED);
            $this->accountManager->updateAccount($account);
        } catch (\Throwable) {
            throw new \DomainException('Die Adresse konnte nicht im Profil gespeichert werden.');
        }

        return ['address' => $address, 'place' => $this->placeFromAddress($address)];
    }

    /** Ort (Stadt) aus einer Adresse: PLZ + Ort. Leer, wenn keiner enthalten ist. */
    public function placeFromAddress(string $address): string {
        if (preg_match('/\b\d{4,6}\s+([^\n,]+)/u', $address, $matches) === 1) {
            return trim($matches[1]);
        }
        return '';
    }

    /** Normalisiert und validiert eine Profil-Adresse (optional, max. 4 Zeilen). */
    private function normalizeAddress(string $address): string {
        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $address) === 1) {
            throw new \DomainException('Steuerzeichen sind in der Adresse nicht zulässig.');
        }
        $address = str_replace(["\r\n", "\r"], "\n", trim($address));
        if (strlen($address) > 500) {
            throw new \DomainException('Die Adresse überschreitet die zulässige Länge.');
        }
        $lines = explode("\n", $address);
        if (count($lines) > 4) {
            throw new \DomainException('Die Adresse darf höchstens vier Zeilen enthalten.');
        }
        foreach ($lines as $line) {
            if (strlen($line) > 120) {
                throw new \DomainException('Eine Adresszeile ist zu lang.');
            }
        }

        return $address;
    }

    public function assertCurrentUserIsMember(): void {
        $uid = $this->currentUserId();
        if (!$this->groupManager->isInGroup($uid, $this->groups->memberGroupName())) {
            throw new \DomainException('Nur Mitglieder der konfigurierten Betriebsratsgruppe dürfen BR-Stunden verwalten.');
        }
    }

    public function assertUserIsMember(string $uid): void {
        if (!$this->groupManager->isInGroup($uid, $this->groups->memberGroupName())) {
            throw new \DomainException('Die ausgewählte Person ist kein aktuelles BR-Mitglied.');
        }
    }

    public function memberGroupName(): string {
        return $this->groups->memberGroupName();
    }

    public function members(): array {
        $group = $this->groupManager->get($this->groups->memberGroupName());
        if ($group === null) {
            return [];
        }

        $members = array_map(
            static fn(IUser $user): array => [
                'uid' => $user->getUID(),
                'displayName' => $user->getDisplayName() ?: $user->getUID(),
                'email' => $user->getEMailAddress() ?: '',
            ],
            $group->getUsers()
        );

        usort($members, static fn(array $a, array $b): int => strcasecmp($a['displayName'], $b['displayName']));

        return $members;
    }
}
