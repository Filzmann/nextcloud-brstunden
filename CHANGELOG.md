# Changelog

## Unreleased

- Rechteunterscheidung auf Mitglied und Vorsitz reduziert: Die Stellvertretung wird wie der Vorsitz gewertet (`BrGroupsService::groupIdsForRole`, `CapabilitySettingsService` bildet gespeicherte `deputy`-Zuordnungen auf `chair` ab). Admin-Berechtigungsmatrix zeigt nur noch die Spalten Mitglied und Vorsitz; die drei BR-Rollen-Gruppen bleiben in der Gruppenzuordnung erhalten. PDF-Formular: Eintragsstellen werden optisch per Drag-Rahmen in der Vorschau markiert und danach das Feld ausgewählt (zusätzlich zum bisherigen Klick und zur Koordinatentabelle).
- BRS-L10N (ZM-06) umgesetzt: locale-fähige Monats-/Datumsnamen über neuen `LocaleService` (intl mit deutschem Fallback), Reminder-Mail und PDF-Texte vollständig über `t()` lokalisiert, app-lokale Ausgabelocale im Admin wählbar (`PUT /api/locale-settings`) und reproduzierbar im Dokument-Template gespeichert. Kataloge synchronisiert.

- Store-Release 0.4.4 live (2026-12-08): Zertifikats-PR #1544 gemerged, App per API registriert (HTTP 201), signierter Kandidat `nc35-rc20261208-01` (SHA-256 `c6db4a7d…05ca`) als v0.4.4 auf GitHub + Store-POST HTTP 201; Store-Seite listet 0.4.4. Ab jetzt Production (ADR 0005). MKT-BRS-01 erledigt.

- Store-Readiness 2026-12-08: Zertifikats-PR #1544 gemerged (13:29:27Z), crt verifiziert; Kandidat `nc35-rc20261208-01` aus HEAD `c505a90` in DDEV signiert und sha512-verifiziert inkl. Negativtest — signiertes Archiv `dist/brstunden-store-nc35-rc20261208-01-signed.tar.gz` (SHA-256 `c6db4a7d…05ca`, 375 Dateien). Verbleibend: App-Registrierung + Store-Upload (Simon). Details in `docs/store-readiness.md`.
- Store-Readiness: Kandidat `nc35-rc20261207-01` aus HEAD `87ba3a4` gebaut (Gate exit 0, SHA-256 `a0c7a2f7…0935`, signierfertig). Zertifikats-PR #1544: angeforderte Änderungen adressiert (AI-Offenlegung im PR-Template unverändert, DCO grün) — wartet auf Merge; danach crt holen + DDEV-Signierung + Store-Upload (Delivery-Ereignis Simon). Details in `docs/store-readiness.md`.
- info.xml: Marketing-Positionierung (DSGVO/Self-Hosted/AGPL, Filzmann-Brand) in name/summary/description; l10n-Kataloge synchronisiert.
- Store-Readiness mit unabhängigen Berechtigungen: `appinfo/info.xml` deklariert
  keine App-Abhängigkeiten mehr (`flz_permission_matrix`, `orgsuite` entfernt;
  nur noch `php` 8.3 und Nextcloud 33–35) und trägt Store-Metadaten
  (website/bugs/repository). Die BR-Rollen-Gruppen (Mitglied, Vorsitz,
  Stellvertretung) werden app-lokal in der eigenen AppConfig konfiguriert und
  serverseitig gegen vorhandene Nextcloud-Gruppen validiert; die Auflösung
  erfolgt fail-closed. Ohne lokale Konfiguration werden vorhandene
  BR-Identitätsgruppen der Organisationsdefinition (`flz_organization` V1,
  öffentlicher Vertrag, lazy/fail-closed) als Fallback mitbenutzt — die App
  bleibt aber auch ohne jede andere App voll funktionsfähig (Standalone).
  Die Berechtigungsmatrix ist nur noch optionale read-only Projektion der
  sechs Fachrechte (PermissionProvider), kein Laufzeitvertrag. Neuer
  Adminbereich-Abschnitt „BR-Rollen-Gruppen“ inkl. CSRF-geschütztem
  `PUT /api/role-settings` (nur native Admins) und Quellenanzeige
  (app-lokal vs. flz_organization). Standalone-Navigation über
  `StandaloneNavigationListener` (eigener Eintrag nur ohne aktives
  OrgSuite-Menü); OrgSuite-Assets werden nicht mehr hart aus dem Template
  geladen. Repair-Step meldet nur noch den Konfigurationszustand.
- Jahresnavigation als echtes Auswahlfeld: Das Jahr wird nicht mehr als
  Zahlenfeld mit „Aktualisieren“-Button, sondern als `<select>` geführt. Die
  wählbaren Jahre kommen serverseitig aus `/api/state` (`years`): laufendes
  Jahr plus lückenloser Bereich vom frühesten Eintragsjahr bis zum spätesten
  Eintragsjahr, absteigend. Wechsel lädt die Jahresübersicht sofort.
- Generisches Standardformular: Die gebündelte Vorlage ist organisationsneutral
  (Textkopf, Platzhalter-Stammdaten); bestehende gespeicherte Vorlagen bleiben
  unverändert gültig.
- Eigenes PDF-Formular: Die Administration kann im App-Adminbereich ein PDF
  hochladen (AppData, content-addressiert) und pro Feld die Eintragsstelle in
  einer PDF.js-Vorschau markieren; die Abrechnung wird per inkrementellem
  PDF-Update an den markierten Stellen überlagert. Upload/Vorschau sind auf den
  nativen Adminbereich begrenzt und CSRF-geschützt. PDF.js 6.2.108 ist lokal
  gebündelt und im CycloneDX-Inventar erfasst.

- JavaScript-L10N-Collector erkennt app-eigene Übersetzungsschlüssel wieder; eine synthetische Positiv-/Fremd-App-Probe sichert das bestehende Gate ab.

- min-version auf Nextcloud 33 angehoben: NC 29–32 sind offiziell EOL (25.11.2026); der RC-Kompatibilitätsgate zeigte auf NC 29 eine nicht vorhandene private API (`AppManager::getEnabledApps()`).
- L10N-Migration (ZM-06): sichtbare Texte über Nextcloud-l10n (deutsche Quelltexte, Kataloge `l10n/en.*` + `l10n/en_GB.*`), inkl. `tests/Ui/L10nCatalogContractTest.php` und `docs/l10n-inventory.md`.

- Zustandslose Browserbausteine aus `flz_shared` 0.3.0 werden als geprüftes,
  app-lokales Bundle unter `window.OCA.BrStunden.Shared` ausgeliefert.
  LocalBase-Browserassets sind keine Laufzeitabhängigkeit.
- Der app-lokale pdfjs-Loader (dynamischer Import von
  `js/vendor/pdfjs/pdf.min.mjs` plus `GlobalWorkerOptions`-Konfiguration) wird
  durch das zentrale Kategorie-A-Modul `shared/pdfjs-loader`
  (`window.OCA.BrStunden.Shared.pdfjs.load()`) aus dem `flz_shared`-
  Browser-Bundle ersetzt; `templates/admin.php` und `templates/index.php`
  laden `shared/pdfjs-loader` vor dem ersten Konsumenten. Die app-lokale
  PDF.js-Kopie unter `js/vendor/pdfjs` bleibt bestehen und wird vom Loader
  geladen (gleiche Worker-/Font-/CMap-URLs); Preview, Anchors und Rendering
  bleiben app-lokal.
- Der isolierte Browser-Consumer-Smoke verwendet absolute Quelldateipfade in
  der VM, damit die Coverage-Messung ausgeführte Kategorie-A- und App-Dateien
  eindeutig zuordnet.
- Abrechnungsstammdaten und optionale Texte liegen nun versioniert in der
  nativen App-Administration. Validierte Entwürfe wirken erst nach Freigabe;
  die letzte gültige freigegebene Version bleibt der sichere Rückfall.
  Platzhalter sind auf eine nicht ausführbare Whitelist begrenzt.
- PDFs halten Vorlagenversion und die feste Ausgabelocale `de-DE` selbst fest.
  Berechnungen und notwendige Formularsemantik bleiben unveränderlich; eine
  zusätzliche personenbezogene Dokumentablage entsteht nicht.
- Organisationsrollen und Fachberechtigungen getrennt: sechs app-lokale
  Rechte verwenden die kanonischen LocalBase-Rollen Mitglied, Vorsitz und
  Stellvertretung. Vorsitz und Stellvertretung dürfen standardmäßig fremde
  Abrechnungen exportieren und die Reminder-Vorschau lesen; Fremdkorrekturen
  sind als eigenes Recht vorhanden und standardmäßig deaktiviert. Die
  barrierearme Zuordnung liegt im nativen Nextcloud-Adminbereich, beliebige
  Gruppen-Freitexte werden weder angeboten noch akzeptiert.
- Fremde Stunden- und PDF-Ziele werden serverseitig auf aktuelle
  BR-Mitgliedschaft und konkretes Fachrecht geprüft. Abgewiesene Zugriffe
  lesen oder verändern keine Fachdaten; der Processing-Katalog weist den
  berechtigten Fremdexport aus.
- Nextcloud 35.0.1 durch Fresh Install, Upgrade 34→35 sowie Provider-,
  Berechtigungs-, Runtime-, UI-/API- und Asset-Smokes bestätigt. Der
  Permission-Provider-Listener erfüllt nun Nextclouds öffentlichen
  `IEventListener`-Vertrag; die Berechtigungssemantik bleibt unverändert.
  Die deklarierten Hauptversionen 29 bis 32 waren nicht Teil dieses Laufs.
- App-eigenen Processing-Metadata-Katalog für Stundenverwaltung,
  Erinnerungskommunikation und PDF-Erzeugung über den öffentlichen
  Datenschutz-V1-Vertrag veröffentlicht.
- Dokumentations- und Steuerungsstruktur vereinheitlicht.

## 0.4.4

- Bestehender BRStunden-Entwicklungsstand bei Einführung dieses Changelogs.
- Der aktuelle Funktionsumfang steht in `README.md`.
