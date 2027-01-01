# Architektur – BRStunden

## Verantwortung

BRStunden verwaltet monatliche BR-Stunden, Jahresübersichten, fehlende Monate,
Erinnerungen und Abrechnungsdokumente. Die App ist store-fähig und
eigenständig installierbar: Es gibt keine harten App-Abhängigkeiten.
`flz_permission_matrix` (read-only Projektion der Fachrechte),
`flz_data_protection` (Auskunft/Processing-Katalog) und `orgsuite`
(Suite-Menü) sind optionale Kategorie-B-Integrationen über öffentliche
Event-/Capability-Verträge; ihr Fehlen ist ein gültiger Standalone-Zustand.
Der Betriebsrat ist fachlicher Owner; `Datenschutzbeauftragte` verantwortet
Retention-Policies und zweckgebundene Sperren.

## Fach- und Datenvertrag

- Monatserfassung, Jahresaggregation, Fehlmengenermittlung,
  Reminderplanung, PDF-Erzeugung und E-Mail-Versand bleiben getrennte
  Verantwortungen.
- Eine gespeicherte `0` ist ein vorhandener Fachdatensatz und niemals ein
  fehlender Monat.
- Personenbezogene Stunden- und Bearbeitungsbezüge werden ausschließlich über
  den öffentlichen Datenschutzprovider projiziert.

### Freigestellte BR-Zeit

„davon freigestellt“ ist ein freiwilliger Anteil der BR-Minuten eines
Monatseintrags. Es gelten dieselben Zielpersonen, Bearbeitungsrechte,
Monatsgrenzen, Eingabe- und Rundungsregeln wie für die BR-Stunden.
Der Anteil liegt zwischen null und den BR-Minuten einschließlich.
Er ändert weder BR-, FoBi- und Gesamtsummen noch die Ermittlung fehlender
Monate. Das Löschen des Monatseintrags entfernt auch den Anteil.

Das Formular sendet `releasedHours`. Eine leere Zeichenfolge löscht die
Angabe, eine ausdrückliche Null bleibt erhalten. Fehlt der Parameter,
bleibt der gespeicherte Wert bestehen. Ein zu hoher Anteil verhindert die
gesamte Änderung, auch wenn ein älterer Client nur die BR-Zeit reduziert.
Die Jahresantwort enthält `releasedMinutes` und `releasedHours` nur für
Einträge, die der aktuelle Nutzer bearbeiten darf. Das reine Leserecht
für die Übersicht und das PDF-Recht genügen dafür nicht. Die Abrechnung
verwendet den gespeicherten Wert im Rahmen des bestehenden Exportrechts.
Die personenbezogene Auskunft gibt ihn nur für eigene Einträge aus.
Es gelten die Fristen der BR-Stunden aus `monthly_hours_management`.

**Upgrade ab Store-Version 0.4.4.** Das nächste Paket benötigt gemäß
ADR 0005 eine neue MINOR-Version. Vor Einsatz des neuen Codes ergänzt
`Version000004Date202612160001` die Tabelle `brs_hour_entries` in einem
additiven Schemaschritt um `released_minutes INTEGER NULL`. Nach einer
Unterbrechung kann der Schritt erneut laufen. Eine bereits vorhandene
Spalte bleibt unverändert. Ohne Backfill bleiben alte Einträge einschließlich
Nullstunden und unplausibler Altwerte unangetastet, der Anteil ist unbekannt.
Primärschlüssel, eindeutige Zuordnung zu Mitglied, Jahr und Monat sowie
Indizes bleiben erhalten. Die bisherige Version kann die Spalte ignorieren.
Beim Rückbau bleibt sie bestehen. Vor erneuter Freigabe müssen zwischenzeitlich
mit altem Code geänderte Monatswerte auf widersprüchliche Anteile geprüft werden.

Ein Insert oder Update schreibt alle übergebenen Werte gemeinsam in
einer Anweisung. Bei konkurrierenden vollständigen Änderungen gilt die
letzte erfolgreiche Änderung. Bei ausgelassenem Anteil prüft das Update
die Grenze am aktuellen Datensatz, ohne den Anteil zu überschreiben.
Gleichzeitige Erstanlagen werden durch den eindeutigen Index begrenzt.
Nach einem Konflikt ist der aktuelle Monat vor dem erneuten Speichern zu laden.

## App-lokales Browserbundle

Die zustandslosen Browserbausteine `ApiClient`, `Model`, `Repository`,
`Notice` und der pdfjs-Loader (`Shared.pdfjs`) aus `flz_shared` 0.3.0 liegen
reproduzierbar unter `js/shared` und
werden ausschließlich im app-eigenen Namespace
`window.OCA.BrStunden.Shared` bereitgestellt. Paketversion und Quellhash stehen
in `js/shared/flz-shared.lock.json`. Zur Laufzeit lädt BRStunden weder Dateien
aus einem benachbarten Repository noch LocalBase-Browserassets; bestehende
Kategorie-B-Verträge bleiben getrennt.

Das Bundle hat keinen eigenen Nextcloud-Lebenszyklus und keinen persistenten
Zustand. Installation, Aktualisierung und Deinstallation erfolgen mit der
jeweiligen BRStunden-Version. Ein Update von `flz_shared` erfordert ein neu
gebautes und geprüftes BRStunden-Artefakt; der Rückbau auf die vorherige
BRStunden-Version stellt zugleich deren festgeschriebene Bundleversion wieder
her.

## Processing-Metadaten

`resources/privacy-processing.json` ist die einzige app-eigene Policyquelle
für `monthly_hours_management`, `monthly_reminder_communication` und
`payroll_pdf_generation`. Der öffentliche V1-Provider von
`flz_data_protection` lädt den Katalog lazy und veröffentlicht keine
personenbezogenen Laufzeitdaten.

Die Stundenverwaltung umfasst persistierte Monatswerte, freiwillige Notizen
und Bearbeitungsreferenzen. Der Reminder liest Mitgliedsprofil und E-Mail nur
für Vorschau und Versand; `brs_reminder_runs` enthält ausschließlich
aggregierte Laufwerte. Die Abrechnungs-PDF wird für das betroffene Mitglied
auf eigene Anforderung oder durch Vorsitz beziehungsweise Stellvertretung mit
gesonderter Fachberechtigung als direkte Downloadantwort erzeugt und weder in
AppData noch in Nextcloud Files gespeichert. Der Katalog hält drei volle Kalenderjahre nach Ende des
Bezugsjahrs für Stunden-/Fortbildungswerte, zwölf Monate für freiwillige
Notizen und 90 Tage für aggregierte Reminder-Laufwerte fest; es verbleiben
keine anonymisierten Einzel- oder Jahresaggregate. PDFs bleiben transiente
persönliche Downloads ohne App-Kopie. Rechtsgrundlagen, betriebliche Backup-
und Mailproviderentscheidungen sowie der getestete app-lokale
Ausführungs-/Restorevertrag bleiben ausdrücklich offen.

## Abrechnungsdokumente

Die versionierte Dokumentkonfiguration liegt als ein validierter JSON-Zustand
in der Nextcloud-AppConfig von BRStunden. Sie ist die einzige Quelle für
Organisationsname, Organisationsanschrift, Ausstellungsort (Fallback) sowie optionale
Einleitungs- und Fußtexte. Freigegebene Versionen sind unveränderlich; ein
Entwurf reserviert die nächste Version, beeinflusst aber keine Abrechnung.
Die Freigabe schreibt Version und Freigabezeiger gemeinsam. Ist der Zeiger
beschädigt, wird die höchste weiterhin vollständig validierbare freigegebene
Version verwendet; ist der Gesamtzustand beschädigt, greift die gebündelte
Bestandsversion 1.

Die Platzhaltersprache besteht ausschließlich aus einer festen Whitelist im
Format `{{name}}`. Sie besitzt weder Ausdrücke noch Bedingungen, Includes oder
ausführbaren Code. Eingesetzte Werte durchlaufen weiterhin das PDF-Escaping.
Mitgliedsidentität und -anschrift, Monat, BR-/Fortbildungsstunden,
Gesamtsumme, Unterschriftssemantik und alle Berechnungen bleiben fest im
Renderer und sind administrativ nicht entfernbar. Die aktuelle Ausgabelocale
folgt der Instanz-Locale aus den Nextcloud-Systemeinstellungen (`config.php` `locale`); nur bei nicht konfigurierter Instanz-Locale fachlicher Fallback `de-DE`.

Erzeugte PDFs bleiben transiente Downloadantworten. Sie enthalten
Vorlagenversion und Ausgabelocale im Dokument; es entsteht kein
personenbezogenes Ausstellungsregister. Frühere freigegebene
Konfigurationsversionen bleiben für deterministische Reproduktion erhalten.

### Formularmodi

Jede Dokumentversion hat einen `formMode`:

- `builtin` (Standard): Das integrierte Formular wird vom eigenen Renderer mit
  festem Layout erzeugt. Die gebündelte Erstversion ist organisationsneutral
  (Textkopf, Platzhalter-Stammdaten); ein bereits gespeicherter
  organisationsspezifischer Stand (z. B. mit Bildkopf `legacy-image` in
  Version 1) bleibt gültig und unverändert.
- `custom-pdf`: Die Administration lädt ein eigenes PDF-Formular hoch. Es wird
  content-addressiert (`<sha256>.pdf`) in der BRStunden-AppData unter
  `form-templates/` abgelegt und die Dateireferenz sofort persistent im
  Dokumententwurf gespeichert; der AppConfig-Zustand referenziert nur den Hash.
  Nicht mehr referenzierte Dateien werden beim Persistieren entfernt.

Beim `custom-pdf`-Modus markiert die Administration pro Anker-Feld
(`member_last_name`, `member_first_name`, `member_name`, `member_address`,
`month_label`, `issue_place`, `issue_date`, `organization_name`,
`organization_address`, `intro_text`, `footer_text`, `br_hours`,
`released_hours`, `fobi_hours`, `total_hours`) eine Eintragsstelle mit Seite,
x und y in PDF-Punkten, Schriftgröße und Ausrichtung. Es gibt keine
Pflichtfelder; `released_hours` ist optional und bleibt bei unbekannter
Freistellung leer. Die optionale Schriftart `font` sowie `width` und `height`
als Paar beschreiben Schrift und Rahmen. Bestehende Anker behalten ihre
Koordinaten und ohne Schriftangabe Helvetica.
Die Markierungen liegen ausschließlich in der versionierten
Dokumentkonfiguration und enthalten keine Dateiinhalte. Upload und jede
Markierungsänderung (Position, Größe, Schrift, Löschen) werden serverseitig
sofort im Entwurf persistiert (`PUT /api/document-settings/form`), auch bei
unvollständigen Markierungen; die Freigabe verlangt lediglich mindestens eine
Markierung und bleibt einziger Weg zu einer abrechnungsfähigen Version.

In der Admin-Vorschau sitzen die Optionen der ausgewählten Markierung in einer
Menüspalte rechts vom Dokument (Schriftart, Schriftgröße, Löschen); die Rahmen
zeigen synthetische Beispieltexte des jeweiligen Felds in der gewählten Schrift
und Größe. Verschieben und Größenänderung erfolgen per Zeiger direkt am Rahmen,
die Koordinatentabelle bleibt vollständig per Tastatur bedienbar.

Die grafische Unterschrift des Mitglieds (JPEG, max. 1 MiB) wird über
`POST /api/entries/{year}/{month}/payroll.pdf` (CSRF-geschützt) übertragen,
ausschließlich im Speicher der laufenden Anfrage verarbeitet und als DCTDecode-Bild
in die PDF überlagert (Standardformular: feste Fläche oberhalb der Unterschrift-Linie;
eigenes Formular: optionaler Anker `signature`). Es erfolgt keine dauerhafte Ablage;
das PHP-Upload-Tempfile wird nach der Antwort entfernt.

Das Rendering überlagert die Werte per inkrementellem PDF-Update
(`lib/Pdf/`): Der Parser liest klassische xref-Tabellen, xref-Streams,
Objektströme und FlateDecode, lehnt verschlüsselte und gedrehte Dokumente ab
und hängt neue Objekte plus eine neue xref-Sektion an, ohne die
Original-Bytes zu verändern. Seiten-`/Contents` und `/Resources` werden als
neue Objektversionen mit zusätzlichen eigenen Schriften (`BrF*`) ergänzt.

Upload, Vorschau und Zustand bleiben auf den nativen Nextcloud-Adminbereich
begrenzt (keine `NoAdminRequired`-Attribute; Schreibzugriffe CSRF-geschützt).
Die Vorschau wird mit `nosniff` und `Content-Security-Policy: sandbox`
ausgeliefert und im Adminbereich per lokal gebündeltem PDF.js
(`js/vendor/pdfjs`, gepinnt und im CycloneDX-Inventar
`resources/third-party-components.cdx.json` erfasst) gerendert. Das Laden und
Konfigurieren (Worker-, Font- und CMap-URLs) übernimmt clientseitig der
zentrale pdfjs-Loader des Kategorie-A-Browser-Bundles
(`js/shared/pdfjs-loader.js` → `window.OCA.BrStunden.Shared.pdfjs.load()`);
die zentrale
Quelle der PDF.js-Dateien ist das Kategorie-A-Paket `flz_shared/packages/pdfjs` (ADR 0001); die
app-lokale Kopie wird reproduzierbar daraus gebaut
(`php scripts/build-app-bundle.php --component=pdfjs` in `flz_shared`), und
der Parent-Scanner erzwingt pro PURL identische Baumhashes über alle Apps. Die
Markierungs-Koordinaten werden clientseitig per `convertToPdfPoint` aus den
Klicks berechnet und serverseitig gegen die geparsten Seitengrenzen validiert.


Ein Processing `temporary_admin_full_access` wäre im heutigen Scope falsch:
BR-Stunden besitzt keinen nativen Admin-Bypass und keine app-lokale
Vollzugriffsfreigabe. Diese Nichtanwendbarkeit wird bei jeder Änderung der
Rechte- oder Administrationsgrenze neu bewertet.

## Rechte

Die semantischen Gruppenrollen `member`, `chair` und `deputy` sind app-lokal
und unabhängig: Die Administration ordnet jeder Rolle im nativen Adminbereich
als Combobox eine vorhandene Nextcloud-Gruppe zu (`br_role_groups` in der
eigenen AppConfig). Die Rechteunterscheidung kennt nur die Berechtigungsrollen
`member` und `chair`; die Stellvertretung (`deputy`) wird serverseitig wie der
Vorsitz gewertet (`BrGroupsService::groupIdsForRole`). BRStunden speichert davon
getrennt je Fachberechtigung die zugeordneten Berechtigungsrollen; beliebige
Gruppen-IDs außerhalb dieser Zuordnung und Freitexteingaben sind unzulässig.

Auflösung Rolle → Gruppe (in dieser Reihenfolge):

1. **App-lokale Konfiguration** (kanonisch): alle drei Rollen auf vorhandene,
   paarweise verschiedene Gruppen gelegt → Quelle `app-local`. Eine
   vorhandene, aber ungültige lokale Konfiguration sperrt fail-closed ohne
   Fallback.
2. **Org-Fallback**: nur wenn lokal nichts konfiguriert ist, werden die
   BR-Identitätsgruppen (`works_council_member/chair/deputy`) aus der
   Organisationsdefinition `flz_organization` (öffentlicher V1-Vertrag,
   lazy und fail-closed über `FlzOrganizationBrRoleFallback`) übernommen →
   Quelle `flz_organization`. So werden bereits im System (org bzw. Suite)
   hinterlegte Gruppen mitbenutzt, ohne sie doppelt zu pflegen.
3. Sonst **NOT_CONFIGURED**: Der Fachzugriff bleibt gesperrt; die App ist
   allein lauffähig und benötigt dafür nur die lokale Admin-Konfiguration.

Der Standard ist:

- eigene Zeile in der Jahresübersicht sehen, eigene Monatswerte lesen
  (`hours.entry.read-own`), eigene Stunden verwalten und eigene Abrechnung
  exportieren: alle BR-Mitglieder;
- fremde Zeilen in der Jahresübersicht sehen, fremde Abrechnung exportieren
  und Reminder-Vorschau lesen: Vorsitz
  (die Stellvertretung wird wie der Vorsitz gewertet);
- fremde Stunden korrigieren: keine Rolle, also standardmäßig deaktiviert.

Eigenrechte werden zusätzlich durch den Self-Scope begrenzt. Fremdzugriffe
prüfen Zielmitgliedschaft und konkretes Fachrecht vor jedem Datenzugriff oder
jeder Änderung. Die App besitzt keinen nativen Admin-Bypass; die Verwaltung
der Rollen-Gruppen und der Rollen-Rechte-Zuordnung im Nextcloud-Adminbereich
erteilt dem technischen Admin selbst kein Fachrecht. Navigation und
UI-Sichtbarkeit erteilen keine Rechte. Ist weder eine gültige app-lokale
Rollenkonfiguration noch ein gültiger org-Fallback vorhanden, sperrt die App
Fachzugriffe fail-closed und macht die Permission-Provider-Ausgabe sichtbar
unvollständig (`complete: false` mit Warnung). Unabhängig von der
Rollenquelle bleibt die Berechtigungsauflösung serverseitig in BRStunden;
die App ist ohne `flz_organization` voll funktionsfähig (Standalone).
