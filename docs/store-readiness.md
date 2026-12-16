# Store-Readiness – BR-Stunden (`brstunden`)

Stand: 04. Dezember 2026. Zweite BR-App mit Store-Ziel nach
`brsprechstundenbuch` (Store-Release 0.1.0 am 04.12.2026). Fokus dieses
Laufs: **unabhängige Berechtigungen** — die App darf nicht von
`flz_permission_matrix` oder `orgsuite` abhängen.

## Erledigt und geprüft (04.12.2026)

- **Unabhängige Berechtigungen mit org-Fallback**: Die semantischen BR-Rollen
  (Mitglied, Vorsitz, Stellvertretung) werden app-lokal in der eigenen
  AppConfig (`br_role_groups`) konfiguriert und serverseitig gegen vorhandene
  Nextcloud-Gruppen validiert (`BrGroupsService::configure()`, fail-closed
  bei ungültiger/gelöschter lokaler Gruppe). Ohne lokale Konfiguration werden
  vorhandene BR-Identitätsgruppen aus `flz_organization` (öffentlicher V1-Vertrag,
  `FlzOrganizationBrRoleFallback`, lazy und fail-closed) übernommen — so werden
  im System (org/Suite) bereits hinterlegte Gruppen mitbenutzt, ohne sie doppelt
  zu pflegen; lokal hat die eigene Zuordnung Vorrang. **Standalone** funktioniert
  die App ohne jede andere App allein über die Admin-Konfiguration.
  Die sechs Fachberechtigungen bleiben app-lokal in `CapabilitySettingsService`
  und lösen sich serverseitig über die so ermittelten Rollen-Gruppen auf.
  Admin-UI: „BR-Rollen-Gruppen“ plus CSRF-geschütztes `PUT /api/role-settings`
  (nur native Nextcloud-Admins, AppFramework-Standard ohne
  Admin-/CSRF-Ausnahme-Attribut) und Quellenanzeige (app-lokal vs.
  flz_organization).
- **Keine harten App-Abhängigkeiten**: `appinfo/info.xml` deklariert nur
  `php min-version="8.3"` und `nextcloud min-version="33" max-version="35"`;
  `flz_permission_matrix` und `orgsuite` sind entfernt. Store-Metadaten:
  website `https://github.com/Filzmann/flz-full-suite`, bugs/repository
  `nextcloud-brstunden` (Remote existiert), licence `agpl`, Autor
  „Filzmann Software“.
- **Optionale Integrationen bleiben optional**: `flz_organization` (BR-Rollen-
  Fallback), `RegisterPermissionProvidersEvent` (read-only Projektion der sechs
  Rechte in die Berechtigungsmatrix), `flz_data_protection`-Provider und der
  OrgSuite-`SuiteMenuCapability` werden nur über `::class`-Event-Registrierungen
  bzw. `class_exists` konsumiert; ohne die jeweilige App feuert das Event nie
  bzw. liefert der Gateway `null`/`available=false` — ein gültiger
  Standalone-Zustand. Das gilt für alle FLZ-/BR-Apps: keine App verlangt eine
  andere App zur Laufzeit.
- **Navigation**: OrgSuite-Assets werden nicht mehr hart aus
  `templates/index.php` geladen (`script('orgsuite', …)` entfernt; OrgSuite
  injiziert global, solange sein Menü aktiv ist). Das Host-Element
  `data-orgsuite data-suite="br" data-current-app="brstunden"` bleibt.
  `StandaloneNavigationListener` registriert einen eigenen Eintrag nur ohne
  aktives OrgSuite-Menü (inkl. `menu_enabled === false`- und
  `menu_apps`-Fallback). Navigation erteilt keine Rechte.
- **Repair-Step**: `EnsureBrGroupsStep` meldet nur noch den
  Konfigurationszustand; BRStunden legt keine Gruppen an und ändert keine
  Mitgliedschaften.
- **Kein LocalBase-Bezug** im Produktivcode (lib/appinfo/templates/js);
  Kategorie-A-Bundle (`js/shared`) bleibt app-lokal gebündelt.
- **Lizenz**: `LICENSE` enthält AGPL-Text.
- **L10N (ZM-06)**: Kataloge `l10n/{de,de_DE,en,en_GB}.{json,js}`;
  `tests/Ui/L10nCatalogContractTest.php` OK (204 Schlüssel inkl. neuer
  Rollen-Gruppen-Texte).
- **Handbuch V1**: `docs/manual/HANDBUCH.md` + `screenshots.tsv` +
  Screenshots mit synthetischen Demo-Daten; `scripts/check-app-manuals
  --app brstunden` OK.
- **Tests**: `php tests/run.php` und `node tests/run-js.mjs` grün
  (04.12.2026), inkl. neuer Vertrags- und Negativtests
  (`BrGroupsServiceTest` fail-closed, `StandaloneNavigationListenerTest`,
  `SuiteNavigationTest`, erweiterte Admin-/Controller-Smokes).

## Offen vor erstem Store-Release (menschliche Freigaben, analog brsprechstundenbuch)

1. ~~Sauberen Commit des erreichten Stands~~ — erledigt 07.12.2026:
   Arbeitsbaum clean auf `87ba3a4`.
2. Zertifikats-PR für `CN=brstunden` bei nextcloud/app-certificate-requests:
   **PR #1544 angelegt 04.12.2026** (Branch `cert-brstunden`, DCO sign-off); Schlüssel + CSR lokal unter `~/.nextcloud/certificates/brstunden.{key,csr}`. **Stand 07.12.2026:** Review von @mgallien mit CHANGES_REQUESTED (AI-Offenlegungsteil des PR-Templates fehlte) — adressiert: PR-Body enthält den Template-Abschnitt unverändert inkl. angekreuzter DCO-Box und AI-Section, DCO-Check grün, Antwort-Comment gepostet; wartet auf Re-Review/Merge durch das Nextcloud-Team.
3. App-Registrierung auf apps.nextcloud.com (App-ID `brstunden`).
4. Kandidaten bauen (`scripts/build-app-store-candidate.sh --app brstunden
   --label <version>`), in DDEV signieren (`occ integrity:sign-app`),
   verifizieren, GitHub-Release, Store-Upload (`POST /api/v1/apps/releases`).
5. Release-Version in `info.xml`/`CHANGELOG.md` setzen (aktuell noch 0.4.4);
   ab dem ersten Store-Release gilt ADR 0005 (Production: keine breaking
   changes an öffentlichen APIs, Schema, Berechtigungen, Metadaten).
6. DDEV-Runtime-Nachweis nach Umstellung: App ohne `flz_permission_matrix`/
   `orgsuite` aktivieren, Rollen-Gruppen im Adminbereich konfigurieren,
   Seite/Assets/Reminder-Job prüfen (manuelle Abnahme A1–A9 in
   `docs/manual-acceptance.md`).

## Rebrand/technische Identität

App-ID `brstunden`, Name „BR-Stunden" und Repo
(`Filzmann/nextcloud-brstunden`) sind store-konform; BR-Apps behalten ihre
Identität (kein flz-Rebrand). Suite-Einstieg über OrgSuite-Capability inkl.
`menu_apps`-Fallback, ohne OrgSuite eigener Navigationseintrag.

## Stand 2026-12-06 (Kandidaten-Welle nc35-rc20261205-01)

- Store-Kandidat frisch gebaut aus aktuellem HEAD `599be0e` (Branch `chore/flz-shared-0.4.0-demo-registry-v2`):
  `dist/brstunden-store-nc35-rc20261205-01.tar.gz`, Gate grün, SHA-256 `0729d8a03940bc9daf4f7519e826cd073f1b461ebd96609434078987b2387024`, Evidence `dist/brstunden-store-nc35-rc20261205-01.evidence.json`.
- Zertifikats-PR nextcloud/app-certificate-requests#1544 weiterhin OPEN (geprüft 2026-12-06); key+CSR lokal verifiziert (Pubkey-Match). Signierung sobald das Zertifikat nach Merge bereitsteht.

## Stand 2026-12-07 (Kandidaten-Welle nc35-rc20261207-01)

- Store-Kandidat frisch gebaut aus aktuellem HEAD `87ba3a4` (Arbeitsbaum clean):
  `scripts/build-app-store-candidate.sh --app brstunden --label nc35-rc20261207-01`
  Gate exit 0 → `dist/brstunden-store-nc35-rc20261207-01.tar.gz`, SHA-256
  `a0c7a2f72aec2675c855d18cfb6d2a455f6445a91d25de586fabb436f7650935`, Evidence
  `dist/brstunden-store-nc35-rc20261207-01.evidence.json` (inkl. gerendertem Handbuch-PDF).
- Damit ist der Kandidat signierfertig: Sobald PR #1544 gemerged ist, `brstunden.crt`
  aus upstream master holen (`gh api repos/nextcloud/app-certificate-requests/contents/brstunden/brstunden.crt -H 'Accept: application/vnd.github.raw' -o ~/.nextcloud/certificates/brstunden.crt`),
  Kandidaten entpacken, in DDEV signieren (`occ integrity:sign-app --privateKey=…/brstunden.key --certificate=…/brstunden.crt --path=<stage>`),
  sha512-Hashes in `appinfo/signature.json` verifizieren (inkl. Negativtest), als
  `dist/brstunden-store-<label>-signed.tar.gz` repacken. App-Registrierung und
  Store-Upload bleiben menschlich freizugebende Delivery-Ereignisse (Simon).

## Stand 2026-12-08 (Signierung nc35-rc20261208-01)

- Zertifikats-PR nextcloud/app-certificate-requests#1544 **gemerged** 2026-12-08T13:29:27Z. `brstunden.crt` aus upstream master geholt und gegen die lokale Kopie verifiziert (identisch, SHA-256 `37691582aa8263305c4a082e59ba0a9facef729e96ea63f36a3a4cf77f5bd9c6`; CN=brstunden, Issuer NC Code Signing Intermediate, gültig bis 2037-03-15; key↔cert-Pubkey-Match bestanden).
- Store-Kandidat frisch gebaut aus HEAD `c505a90` (Arbeitsbaum clean): `dist/brstunden-store-nc35-rc20261208-01.tar.gz`, SHA-256 `66d473a24cf5f53fbadcf441428cc05ba0b17a10c8dcab2516004592452ddb72`, Evidence `dist/brstunden-store-nc35-rc20261208-01.evidence.json`.
- Signierung in DDEV (NC 35.0.3.2) mit `occ integrity:sign-app` (key+crt): signiertes Archiv `dist/brstunden-store-nc35-rc20261208-01-signed.tar.gz`, SHA-256 `c6db4a7d02a115c5343f2b4a99a95dfff47b333d54a728906a1c19c6882a05ca`, 375 Dateien, Evidence `dist/brstunden-store-nc35-rc20261208-01-signed.tar.gz.evidence.json`, signiert 2026-12-08T13:51:43Z (reproduzierbar, SOURCE_DATE_EPOCH=1796663409 = Commit-Epoche).
- Verifikation: alle 329 Hashes aus `appinfo/signature.json` sha512-match (mismatches=0); Negativtest (Tamper an `appinfo/info.xml`) erkannt (mismatches=1), nach Restore wieder 0. Log: `/home/filzmann/br-compat-gate/work/sign-20261208.log`.
- Verbleibend (manuell, Simon): App-Registrierung auf apps.nextcloud.com (crt + ID-Signatur aus key), Store-Upload (`POST /api/v1/apps/releases`), Store-Seite + GitHub-Release prüfen. Ab erstem Store-Release: ADR 0005 (Production).

## Stand 2026-12-08 (Registrierung + Store-Release 0.4.4 — LIVE)

- Registrierung `POST /api/v1/apps` (`id` + `certificate` PEM + `signature` = ID-Signatur aus `brstunden.key`): **HTTP 201** am 2026-12-08.
- Release-POST `POST /api/v1/apps/releases`: **HTTP 201** am 2026-12-08.
- Download: `https://github.com/Filzmann/nextcloud-brstunden/releases/download/v0.4.4/brstunden-store-nc35-rc20261208-01-signed.tar.gz`, SHA-256 `c6db4a7d02a115c5343f2b4a99a95dfff47b333d54a728906a1c19c6882a05ca`.
- Store-Seite `https://apps.nextcloud.com/apps/brstunden` listet **0.4.4** (geprüft 2026-12-08).
- Ab diesem Release: ADR 0005 Production.

## Stand 2026-12-16 (Store-Release 0.5.0 vorbereitet — Kandidat nc35-rc20261216-01)

- Version auf **0.5.0** gehoben (`info.xml`, CHANGELOG), Commit `770fe17` auf Branch `feat/custom-pdf-form-positive-permissions` (PR #21).
- Kandidat gebaut aus sauberem Commit `770fe17`: `dist/brstunden-store-nc35-rc20261216-01.tar.gz`, Gate grün (Handbuch vollständig, HANDBUCH.pdf enthalten), SHA-256 `0dfe4f3fc18835901e81d2c62147c58ef6631e2be1529a8179dfcb2334b11cb8`, Evidence `dist/brstunden-store-nc35-rc20261216-01.evidence.json`.
- Signierung in DDEV (NC 35.0.3) mit `occ integrity:sign-app` (brstunden.key + brstunden.crt): signiertes Archiv `dist/brstunden-store-nc35-rc20261216-01-signed.tar.gz`, SHA-256 `80af559ef6ed48f1060318d4c441f4ed535e172f56fc09625a5e9d3b3345c186`, 383 Dateien. Verifikation: 335 sha512-Hashes match (mismatches=0); Tamper-Negativtest an `appinfo/info.xml` erkannt (mismatches=1), nach Restore wieder 0.
- GitHub-Release **v0.5.0** mit signiertem Archiv + Evidence: `https://github.com/Filzmann/nextcloud-brstunden/releases/download/v0.5.0/brstunden-store-nc35-rc20261216-01-signed.tar.gz`.
- Offen: Store-POST `POST /api/v1/apps/releases` (download + signature) — braucht das aktuelle Account-API-Token (Simon; das rotierte Token liegt nicht in dieser Umgebung). Danach Store-Seite `https://apps.nextcloud.com/apps/brstunden` auf 0.5.0 prüfen.

## Stand 2026-12-16 (Store-Release 0.5.0 — LIVE)

- Store-POST `POST /api/v1/apps/releases` (download = GitHub-Release-Asset v0.5.0, signature = `openssl dgst -sha512 -sign brstunden.key` ueber das signierte Archiv, base64): **HTTP 201** am 2026-12-16.
- Store-Seite `https://apps.nextcloud.com/apps/brstunden` listet **0.5.0** (geprueft 2026-12-16; 0.4.4 nicht mehr gelistet).
- Download: `https://github.com/Filzmann/nextcloud-brstunden/releases/download/v0.5.0/brstunden-store-nc35-rc20261216-01-signed.tar.gz`, SHA-256 `80af559ef6ed48f1060318d4c441f4ed535e172f56fc09625a5e9d3b3345c186`.
