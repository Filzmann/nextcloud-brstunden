# BRStunden

Nextcloud-App-Prototyp fuer monatliche BR-Stunden und Jahresuebersichten.

## Status

Development-Prototyp. Nicht produktiv und nicht rechtssicher.

Enthalten:

- Store-fähige, eigenständig installierbare App: keine harten App-Abhängigkeiten
  in `appinfo/info.xml`; `flz_permission_matrix`, `flz_data_protection` und
  `orgsuite` sind optionale Integrationen.
- BR-Mitglieder sowie Vorsitz und Stellvertretung aus den app-lokal im
  Adminbereich konfigurierten BR-Rollen-Gruppen (unabhängige Berechtigungen,
  fail-closed bei fehlender oder ungültiger Konfiguration). Ist lokal nichts
  konfiguriert, werden vorhandene BR-Identitätsgruppen der
  Organisationsdefinition (`flz_organization` V1) übernommen; die App
  funktioniert aber auch komplett ohne andere Apps (Standalone).
- Monatliche Stundeneinträge pro BR-Mitglied, getrennt nach BR-Stunden und FoBi-Stunden.
  Das optionale Feld „davon freigestellt“ erfasst einen Teil der BR-Stunden.
  Einträge ohne diese Angabe zeigen ein leeres Feld. Die Summen verwenden
  weiterhin die BR- und FoBi-Stunden.
- Jahresuebersicht mit Monaten als Spalten und BR-Mitgliedern als Zeilen.
- Fehlende Monate je Mitglied.
- Background-Job, der am letzten Tag des Monats Erinnerungs-E-Mails an Mitglieder mit fehlenden Monaten vorbereitet und versendet.
- Reminder-Laeufe werden pro Jahr/Monat markiert, damit Monatsend-Mails nicht mehrfach versendet werden.
- BR-Mitglieder verwalten standardmäßig nur eigene Einträge; das getrennte
  Recht zur Fremdkorrektur ist vorhanden und standardmäßig deaktiviert.
- BR-Mitglieder exportieren die eigene PDF-Abrechnung; der Vorsitz (die
  Stellvertretung wird wie der Vorsitz gewertet) darf standardmäßig zusätzlich
  Abrechnungen anderer BR-Mitglieder erzeugen und die Reminder-Vorschau lesen.
- Die sechs Fachberechtigungen werden im nativen Nextcloud-Adminbereich über
  Auswahlfelder den semantischen BR-Rollen zugeordnet. Die Rollen-Gruppen
  werden dort ebenfalls app-lokal gepflegt; technische Gruppen-IDs werden
  nicht als Berechtigung gespeichert.
- Das organisationsneutrale Standardformular der PDF-Abrechnung enthält ein
  Feld für freigestellte Stunden. Für eigene PDF-Formulare lässt sich dieses
  Feld optional über die Markierung `released_hours` zuordnen.
- Im Adminbereich lassen sich Markierungen in der PDF-Vorschau verschieben
  und am Griff des Rahmens in der Größe ändern; die Rahmen zeigen
  Beispieltexte. Schriftart, Schriftgröße und Löschen stehen in der
  Menüspalte rechts vom Dokument. Die Koordinatentabelle bleibt per Tastatur
  bedienbar. Upload und Markierungen werden sofort persistent im Entwurf
  gespeichert; die Freigabe verlangt mindestens eine Markierung und erst die
  freigegebene Version erzeugt Abrechnungen.

Die App besitzt keinen fachlichen Nextcloud-Admin-Bypass: Auch native
Administrierende erhalten ohne fachliche Rolle keine Stundenrechte. Daher ist
ein app-lokaler Vollzugriffsschalter weiterhin nicht anwendbar. Der
PermissionProvider veröffentlicht die sechs getrennten Rechte mit ihrem
Eigen- oder Fremdscope; ein Negativvertrag erzwingt eine Neubewertung, sobald
ein Admin-Vollzugriffspfad ergänzt wird.

Die zustandslosen Browserbausteine (inkl. pdfjs-Loader `Shared.pdfjs`) aus
`flz_shared` 0.3.0 werden reproduzierbar
im app-lokalen `js/shared`-Bundle unter `window.OCA.BrStunden.Shared`
ausgeliefert. BRStunden benötigt dafür weder eine installierte `flz_shared`-
Laufzeit-App noch LocalBase-Browserassets. Änderungen am gemeinsamen Paket
werden mit einer neuen BRStunden-Appversion ausgeliefert; ein Rückbau auf die
vorherige Appversion stellt deren festgeschriebene Bundleversion wieder her.

## Datenschutz

Der app-eigene `PersonalDataProvider` liefert eigene Monatswerte,
Fortbildungszeiten und Notizen subjectgebunden an das Datenschutz-Center;
fremde Bearbeitungsreferenzen werden neutralisiert. Der versionierte
Processing-Metadata-Provider beschreibt ergänzend die drei Verarbeitungen
Stundenverwaltung, Erinnerungskommunikation und transiente PDF-Erzeugung aus
`resources/privacy-processing.json`, ohne personenbezogene Laufzeitdaten in
den Katalog zu übernehmen. Offene fachliche und rechtliche Entscheidungen
bleiben dort sichtbar als `PRIVACY-DECISION-REQUIRED`.

BR-Stunden speichert erzeugte Abrechnungs-PDFs nicht app-seitig. Die
Erinnerungsläufe speichern keine Empfängerlisten oder Nachrichtenkopien,
sondern ausschließlich aggregierte Laufwerte.

Organisationsname, Organisationsanschrift, Ausstellungsort sowie optionale
Einleitungs- und Fußtexte der PDF werden versioniert im nativen
Nextcloud-Adminbereich gepflegt. Entwürfe verändern laufende Exporte nicht;
erst eine ausdrückliche Freigabe aktiviert eine neue unveränderliche Version.
Die PDF hält ihre Vorlagenversion und die derzeit feste Ausgabelocale `de-DE`
selbst fest. Berechnungen, Mitglieds-/Monatsbezug, Stundenfelder, Gesamtsumme
und Unterschriftssemantik bleiben nicht editierbar.

## Lokale URL

```text
https://nextcloud-dev.ddev.site/apps/brstunden/
```

## DDEV

Aus dem dokumentierten `nextcloud-dev`-Root:

```bash
ddev exec -d /var/www/html/html php occ app:enable brstunden
ddev exec -d /var/www/html/html php occ status
```

Diese lokale Nextcloud-Version hat keinen occ migrations:migrate-Befehl. Die Migration wird beim Aktivieren der App ausgefuehrt; occ status sollte danach needsDbUpgrade: false melden.

## Abnahme und Roadmap

Für die fachliche, visuelle und datenschutzbezogene Staging-Prüfung steht ein
ausfüllbares [manuelles Abnahmeformular](docs/manual-acceptance.md) bereit.
Es bezieht sich ausdrücklich auf den aktuellen Entwicklungsstand und erteilt
keine Produktiv- oder Rechtssicherheitsfreigabe.

Geplante Erweiterungen und offene Fachentscheidungen stehen in der
[`ROADMAP.md`](ROADMAP.md).

## Dokumentation

- [Architektur](docs/architecture.md)
- [Lokalisierungsinventar](docs/l10n-inventory.md)
- [Manuelle Abnahme](docs/manual-acceptance.md)
- [Handbuch](docs/manual/HANDBUCH.md)
- [Roadmap](ROADMAP.md)
- [Changelog](CHANGELOG.md)
- [Arbeitsregeln](AGENTS.md)
