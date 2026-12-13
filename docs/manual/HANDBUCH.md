# BR-Stunden

Monatliche Erfassung und Jahresuebersicht von BR-Stunden.

BR-Stunden laeuft DSGVO-konform auf Ihrem eigenen Nextcloud-Server. Es gibt
keine dedizierte BR-Stunden-Software als On-Prem-Alternative am Markt; die
Dokumentation der Stunden freigestellter Betriebsratsmitglieder (BAG-relevant)
bleibt damit in Ihrer Hand — ohne Abo bei externer BR-SaaS und ohne dass
diese Daten an externe Cloud-Dienste verlassen.

## Für Anwenderinnen und Anwender

Sie öffnen die App über das App-Menü oben in Nextcloud. Erfasst BR-Stunden je BR-Mitglied und Monat, erzeugt Jahresuebersichten und erinnert am Monatsende an fehlende Eintraege.

![Hauptansicht mit synthetischen Demo-Daten](screenshots/hauptansicht.png)

Die wichtigsten Bedienschritte im Überblick:

![Bedienung mit synthetischen Demo-Daten](screenshots/bedienung.png)

## Für Administratorinnen und Administratoren

Die App wird in der App-Verwaltung von Nextcloud aktiviert und im eigenen
Admin-Bereich der App eingerichtet und konfiguriert.

![Admin-Bereich mit synthetischen Demo-Daten](screenshots/admin.png)

Zuerst ordnen Sie im Admin-Bereich unter „BR-Rollen-Gruppen“ den drei
BR-Rollen (Mitglied, Vorsitz, Stellvertretung) je eine vorhandene
Nextcloud-Gruppe zu. Ohne gültige Zuordnung bleiben alle Fachzugriffe
gesperrt — sofern nicht bereits BR-Identitätsgruppen in der zentralen
Organisationsdefinition (`flz_organization`) hinterlegt sind; diese werden
automatisch übernommen, bis Sie hier eine app-lokale Zuordnung speichern.
Anschließend ordnen Sie unter „Berechtigungen“ die sechs Fachberechtigungen
den Berechtigungsrollen „BR-Mitglied“ und „BR-Vorsitz“ zu — die Stellvertretung
wird wie der Vorsitz gewertet. Die Berechtigungsmatrix-App
(`flz_permission_matrix`) ist optional und zeigt diese Rechte nur an.

Unter „Ausgabelocale“ stellen Sie die Sprache für Abrechnungen, Reminder und
Datumsangaben ein („System übernehmen“ oder eine der angebotenen Locales wie
de-DE, en-GB, en-US). Die gewählte Locale wird reproduzierbar in der
freigegebenen Dokumentvorlage gespeichert.

Im Admin-Bereich der App werden die organisationsbezogenen Stammdaten der
Abrechnung gepflegt. Optional kann dort statt des integrierten Standardformulars
ein eigenes PDF-Formular hochgeladen werden: Nach dem Upload ziehen Sie in der
Vorschau einen Rahmen um die Stelle, an die ein Wert eingetragen werden soll,
und wählen dann das Feld aus (Name, Monat, BR-Stunden, Fortbildungsstunden,
Gesamt); alternativ klicken Sie in die Vorschau oder tragen die Koordinaten in
der Tabelle ein. Gespeichert wird der Entwurf, freigegeben wird er separat;
erst die freigegebene Version erzeugt Abrechnungen.

Alle Screenshots in diesem Handbuch zeigen ausschließlich synthetische Demo-Daten.
