# Filzmann BR-Stunden

BR-Stunden erfasst die monatlichen BR-Stunden und FoBi-Stunden jedes
Betriebsratsmitglieds — mit Jahresübersicht, Monatsende-Reminder und PDF-Export.

## Für Anwenderinnen und Anwender

### Stunden eintragen (Hauptansicht)

Oben wählen Sie den Monat und tragen BR-Stunden, davon freigestellte Stunden,
FoBi-Stunden und eine optionale Notiz ein. „Speichern“ legt den Monat an oder
korrigiert ihn, „Löschen“ entfernt ihn, „PDF“ erzeugt den Stundenzettel. Eine
Grafische Unterschrift kann optional hinterlegt werden (Marker im PDF-Formular).

![Hauptansicht mit synthetischen Demo-Daten](screenshots/hauptansicht.png)

### Jahresübersicht

Die Jahresübersicht zeigt eine Zeile pro BR-Mitglied und eine Spalte pro Monat. Monate
bis zum aktuell bearbeitbaren Monat, für die noch kein Eintrag vorliegt, sind als
fehlend markiert (rot „Fehlt“); befüllte Monate sind zusätzlich markiert (farbiger
Akzentbalken und dezente Hinterlegung) und zeigen die erfassten Stunden (BR und FoBi)
samt Summenspalte. Mit der Berechtigung „Fremde Zeilen sehen“ werden alle BR-Mitglieder
angezeigt, sonst nur die eigene Zeile.

### Bedienung im Detail

Über die Monatsauswahl wechseln Sie den Monat; das Jahr oben rechts wechselt die
Jahresübersicht. Alle Eingaben werden serverseitig geprüft — nur eigene Monate und nur
bis zum freigegebenen Zeitraum dürfen bearbeitet werden.

![Bedienung mit synthetischen Demo-Daten](screenshots/bedienung.png)

## Für Administratorinnen und Administratoren

### Einrichtung und Freigabezeitraum

Aktivieren Sie die App und konfigurieren Sie im Admin-Bereich den bearbeitbaren
Zeitraum (bis zu welchem Monat rückwirkend Stunden eingetragen werden dürfen) sowie
PDF-/Unterschrifts-Einstellungen (Marker-Font, Größe, Position). Fachrechte werden
über die native Nextcloud-Gremiengruppe vergeben.

![Admin-Bereich mit synthetischen Demo-Daten](screenshots/admin.png)

### Monatsende-Reminder

Ein Hintergrundjob am letzten Tag des Monats verschickt Erinnerungs-E-Mails an
Mitglieder mit fehlenden Monaten. Jeder Lauf wird pro Jahr/Monat in
`brs_reminder_runs` markiert, damit keine Monatsend-Mail doppelt versendet wird;
Empfängerlisten werden nicht gespeichert, nur aggregierte Laufwerte.

### Demo-Content

`occ brstunden:demo:seed` erzeugt synthetische Stundenjahre und ein Demokonto,
`occ brstunden:demo:cleanup` räumt auf. Der Datenschutzbeauftragte kann den
Demo-Content zentral über `flz_organization` (de-)aktivieren.

### Querverträge zu anderen Apps

- **flz_permission_matrix** zeigt die BR-Rollen zentral; **flz_data_protection**
  bündelt Auskunft und Retention. **brtop** liefert die Sitzungstermine, zu denen
  Stunden relevant sind. Es ist ratsam, BR-Stunden zusammen mit brtop und der
  Berechtigungsmatrix zu betreiben, damit Rollen, Sitzungen und Stundenabrechnung
  konsistent zusammenspielen.

## Anhang für Entwicklerinnen und Entwickler: offene Verträge (V1)

- `ProductFamilyCapability` (Version 1.0, Payload mit `version`) deklariert die
  Produktfamilie `br` für OrgSuite/Navigation.
- Es gibt keine eigenen öffentlichen Fach-Events; die App konsumiert bei Bedarf
  flz_shared-/Capability-Verträge fail-closed (fehlender Provider = leerer,
  gültiger Standalone-Zustand).
- Demo-Content-Vertrag DC-01 über `brstunden:demo:seed` / `brstunden:demo:cleanup`.

Alle Screenshots in diesem Handbuch zeigen ausschließlich synthetische Demo-Daten.
