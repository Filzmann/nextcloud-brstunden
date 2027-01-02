# Changelog

## 0.5.4 (unreleased)

- Detail-Rechte in der Berechtigungsmatrix bearbeitbar: neuer `BrStundenPermissionChangeHandler` (V1, `DetailedPermissionChangeHandler`, Fähigkeit `right-change`) registriert über `RegisterPermissionChangeHandlersEvent`. grant/revoke auf `hours.*`-Zeilen bildet die Gruppe über `BrGroupsService` auf die native Rolle ab (Stv. zählt als Vorsitz) und schreibt die `permission_roles_*`-Liste; unbekannte Gruppen/Capabilities werden abgelehnt. Tests: PermissionChangeHandlerTest, PHP-/JS-/L10n-Suiten grün.

## 0.5.3 (2026-12-29)

- Graduelle Berechtigungen auch in der Laufzeit wirksam (2026-12-29, Simon): `hours.entry.delete-own` und `hours.entry.delete-foreign` sind eigene Runtime-Capabilities mit eigenen AppConfig-Schlüsseln und Admin-Labels. `HoursService::deleteEntry()` prüft `AuthorizationService::assertCanDeleteEntryFor()` statt des Verwaltungsrechts; die UI deaktiviert den Löschen-Button unabhängig vom Bearbeiten (`data-can-delete` in der Übersicht). Migration `Version000005Date202612300001` kopiert die bisherige Zuordnung additiv und idempotent in die neuen Schlüssel (Versions-Bump 0.5.2 → 0.5.3, damit `occ upgrade` läuft). PermissionProvider nutzt die echten Capability-Schlüssel. Tests: PermissionProviderTest (9 Zeilen mit echten Schlüsseln), AuthorizationServiceTest (delete-own/delete-foreign positiv+negativ), HoursServiceTest (Löschpfad über Delete-Autorisierung), main-workflow-smoke (Löschen unabhängig vom Bearbeiten); PHP-/JS-Suiten grün, L10nCatalogContractTest OK.

## 0.5.0 (2026-12-16)

- - Graduelle Berechtigungen (2026-12-29, Simon): Die Eintrags-Capabilities werden in der Matrix pro Operation getrennt projiziert — `hours.entry.manage-own` als `.write` (anlegen/ändern) und `.delete` (löschen), ebenso `hours.entry.manage-foreign`. Die Runtime-Capability und ihre Rollenzuordnung bleiben unverändert; beide Zeilen folgen derselben Zuordnung. 6 neue l10n-Schlüssel. Tests: PermissionProviderTest (9 granulare Zeilen), PHP-/JS-Suiten grün.

- Eigenes PDF-Formular im Admin: Upload (max. 5 MiB, persistent im Entwurf), Eintragsstellen per Rahmen markieren und einem Feld zuordnen (keine Pflichtfelder), Markierungen verschieben und in der Größe ändern, Schriftart/Schriftgröße über die Menüspalte rechts vom Dokument, Beispieltexte in den Rahmen. Freigabe erst nach „Entwurf freigeben“ wirksam.
- PDF-Export: Marker-Werte und grafische Unterschrift (Datei oder Touch-Zeichnung, wird nicht auf dem Server gespeichert) werden an den markierten Stellen eingestempelt; Overlay-Stream mit eigenem Grafikzustand (sichtbar auch bei weißer Füllfarbe des Original-Streams).
- Profil-Adresse: BR-Mitglieder pflegen ihre Postanschrift im neuen Tab „Einstellungen“ („Meine Adresse“); Speicherung im Nextcloud-Profilfeld „Ort“ mit Default-Sichtbarkeit „nur ich“ (`PUT /api/profile/address`, CSRF-geschützt). Aus PLZ + Ort wird der Ausstellungsort der Abrechnung ermittelt.
- Berechtigungen positiv formuliert: `hours.overview.read-own` („Eigene Zeile sehen“, Default Mitglied) und `hours.overview.read` („Fremde Zeilen sehen“, Default Vorsitz inkl. Stellvertretung); ohne beide Rechte keine Zeilen in der Jahresübersicht.
- BR-Rollen-Gruppen im Admin werden über `BrRoleGroupDetector` (flz_shared 0.6.0) erkannt und vorausgewählt.
- Tab „Einstellungen“ in der App; Bereich „Meine Adresse“ dort gebündelt.

## Unreleased

- Fix: Erinnerungsmails enthielten bei injiziertem IL10N (z.B. englische Instanzsprache) unersetzte Platzhalter (`Hello {name}, ... in {year}:`), weil `IL10N::t()` nur sprintf-Platzhalter (`%s`) auswertet. `ReminderService::t()` übersetzt jetzt ohne Parameter und ersetzt `{platzhalter}` anschließend am übersetzten Text; die l10n-Kataloge bleiben unverändert. Regressionstest mit englischem Fake-IL10N (vsprintf-Verhalten) in `tests/unit/ReminderServiceTest.php`; PHP-/JS-Suiten grün.

- FR-02 Teil 4 (2026-12-20): Öffentlicher V1-Handshake vollständig — neue `lib/PublicApi/V1/Contract.php` (APP_ID/VERSION `1.0`/`supports()`), `ProductFamilyCapability` deklariert additiv `version = Contract::VERSION`; bestehende Vertragskonstanten (`CONTRACT_VERSION`) an `Contract::VERSION` gekoppelt. Test: `tests/Contract/ProductFamilyCapabilityV1ContractTest.php` (Handshake, Version im Payload, exakte V1-Schlüsselmenge); PHP-Suite grün.

- Berechtigungen der Jahresübersicht positiv formuliert statt negativem Fallback: neue Berechtigung `hours.overview.read-own` („Eigene Zeile sehen“, Default: alle BR-Mitglieder) und `hours.overview.read` umbenannt zu „Fremde Zeilen sehen“ (Default: Vorsitz inkl. Stellvertretung). `yearOverview()` sowie die Antworten nach Speichern/Löschen liefern bei „Fremde Zeilen sehen“ alle Zeilen, bei nur „Eigene Zeile sehen“ nur die eigene (`ownRowOnly`), ohne beide Rechte keine Zeilen. Admin-Matrix, PermissionProvider, Handbuch und Architektur-Doku angepasst; DDEV-Config unverändert gültig (`permission_roles_overview_read=["chair"]`, `read-own` über Default [member]).
- BR-Rollen-Gruppen im Admin: vorhandene passende Gruppen werden über den kanonischen `BrRoleGroupDetector` (flz_shared 0.6.0) erkannt und in den Auswahlfeldern vorausgewählt (app-lokale Konfiguration hat weiterhin Vorrang). Vendor-Bundle auf 0.6.0 aktualisiert.

- Extra-Tab „Einstellungen“ in der App: Die App-Seite ist jetzt in die Tabs „BR-Stunden“ und „Einstellungen“ gegliedert (ARIA-Tabellenmuster mit Pfeiltasten). Der Bereich „Meine Adresse“ liegt im Tab „Einstellungen“; Meldungen bleiben über beiden Tabs sichtbar.
- Fix: Versteckte Tab-Panels blieben sichtbar, weil Nextcloud-Core `section { display: block }` setzt und damit das UA-`[hidden]` überschreibt; eigene Regel `#brstunden-app section[hidden] { display: none }` stellt den Umschalter wieder her.
- BR-Mitglieder ohne die Berechtigung „Jahresübersicht lesen“ können die App jetzt trotzdem nutzen: `state()` verlangt nur die BR-Mitgliedschaft, und `yearOverview()` sowie die Antworten nach Speichern/Löschen liefern ohne dieses Recht nur die eigene Zeile (`ownRowOnly`); die Übersicht zeigt dann einen entsprechenden Hinweis. Die Berechtigungsbeschreibung nennt das Verhalten.
- Fix: Beim Stempeln der Marker-Werte in eigene PDF-Formulare wurde der Grafiksustand des Original-Streams geerbt; endete dieser mit einer weissen Fuellfarbe (z.B. LibreOffice-Export), blieben die eingesetzten Texte unsichtbar (weiss auf weiss), waehrend die Unterschrift als Bild sichtbar war. Der Overlay-Stream oeffnet jetzt einen eigenen Grafikszustand (`q`) mit explizitem Schwarz (`0 0 0 rg`/`RG`) und schliesst mit `Q`. Regressions-Test mit Fixture gegen weissen Streamabschluss; gegen das reale hochgeladene Formular per Ghostscript-Render verifiziert.
- Fix: Wurde eine Unterschrift (Bild) mitgestempelt, verlor der zweite Merge der indirekten Ressourcen-Objekte die bereits eingetragenen Overlay-Fonts (`BrF1`/`BrF2`) — die Marker-Texte waren dann ohne Font-Ressource unsichtbar. `mergeResources`/`mergeFontDict`/`mergeXObjectDict` bauen jetzt auf bereits angehängten Objektversionen auf statt auf dem Original. Regressions-Test mit Signaturbild auf indirekten Ressourcen; gegen das reale Formular per Ghostscript-Render verifiziert (Texte und Unterschrift sichtbar).
- Profil-Adresse: BR-Mitglieder können ihre Adresse direkt in der App unter „Meine Adresse“ pflegen (`PUT /api/profile/address`, CSRF-geschützt, nur eigenes BR-Mitglied). Die Adresse wird im Nextcloud-Benutzerprofil (`IAccountManager::PROPERTY_ADDRESS`) gespeichert — mit Default-Sichtbarkeit „nur ich“ (`SCOPE_PRIVATE`); ein bereits gesetzter Sichtbarkeits-Scope bleibt erhalten. Es gibt keine app-eigene Adressablage. Hinweistext und Handbuch beschreiben ausdrücklich, dass das Profilfeld „Ort“ (Platzhalter „Your city“) unter „Profil & Kontakt“ die vollständige Postanschrift (Straße, PLZ, Ort) aufnimmt. Neuer Processing-Katalog-Eintrag `profile_address_maintenance`; `api#state` liefert Adresse und abgeleiteten Ort.
- Rechteunterscheidung auf Mitglied und Vorsitz reduziert: Die Stellvertretung wird wie der Vorsitz gewertet (`BrGroupsService::groupIdsForRole`, `CapabilitySettingsService` bildet gespeicherte `deputy`-Zuordnungen auf `chair` ab). Admin-Berechtigungsmatrix zeigt nur noch die Spalten Mitglied und Vorsitz; die drei BR-Rollen-Gruppen bleiben in der Gruppenzuordnung erhalten.
- Eigene PDF-Formulare werden direkt nach dem Upload in der Vorschau angezeigt und samt Dateireferenz sofort persistent im Entwurf hinterlegt. Eintragsstellen lassen sich mit einem Rahmen markieren und anschließend einem Feld zuordnen. Markierungen werden bei jeder Änderung automatisch im Entwurf gespeichert. Über die Koordinatentabelle lassen sich die Markierungen auch per Tastatur setzen und bearbeiten. Die Freigabe verlangt mindestens eine Markierung (keine Pflichtfelder); erst die freigegebene Version erzeugt Abrechnungen.
- Platzierte Markierungen lassen sich auf derselben PDF-Seite ziehen und am Rahmengriff in der Größe ändern. Die Rahmen zeigen Beispieltexte des jeweiligen Felds. Klick oder Tastatur auf einer Markierung öffnet die Menüspalte rechts vom Dokument mit Schriftart (Helvetica, Times-Roman, Courier), Schriftgröße und Löschen. Die Änderungen werden nach Freigabe des Entwurfs für die Abrechnung wirksam.
- Die Monatserfassung bietet das optionale Feld „davon freigestellt“ für einen Teil der BR-Stunden. Einträge ohne diese Angabe zeigen ein leeres Feld. Die Summen verwenden weiterhin BR- und Fortbildungsstunden. Das Standard-PDF zeigt ein eigenes Feld dafür, und eigene Formulare können den optionalen Marker `released_hours` verwenden.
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
