# BR-Stunden

Monatliche Erfassung und Jahresuebersicht von BR-Stunden.

BR-Stunden laeuft DSGVO-konform auf Ihrem eigenen Nextcloud-Server. Es gibt
keine dedizierte BR-Stunden-Software als On-Prem-Alternative am Markt; die
Dokumentation der Stunden freigestellter Betriebsratsmitglieder (BAG-relevant)
bleibt damit in Ihrer Hand — ohne Abo bei externer BR-SaaS und ohne dass
diese Daten an externe Cloud-Dienste verlassen.

## Für Anwenderinnen und Anwender

Sie öffnen die App über das App-Menü oben in Nextcloud. Erfasst BR-Stunden je BR-Mitglied und Monat, erzeugt Jahresuebersichten und erinnert am Monatsende an fehlende Eintraege.

In der Jahresübersicht sehen Sie mit der Berechtigung „Eigene Zeile sehen“
Ihre eigene Zeile. Mit der zusätzlichen Berechtigung „Fremde Zeilen sehen“
sehen Sie dort alle BR-Mitglieder — die übrigen Funktionen der App bleiben
davon unberührt.

![Hauptansicht mit synthetischen Demo-Daten](screenshots/hauptansicht.png)

Die wichtigsten Bedienschritte im Überblick:

![Bedienung mit synthetischen Demo-Daten](screenshots/bedienung.png)

Tragen Sie für den ausgewählten Monat Ihre BR-Stunden und Fortbildungsstunden
ein. Unter „davon freigestellt“ können Sie zusätzlich angeben, wie viele der
eingetragenen BR-Stunden in die Freistellung fielen. Bei Bedarf lassen Sie
das Feld leer. Bei bisherigen Einträgen ohne diese Angabe sehen Sie ebenfalls
ein leeres Feld. Die Gesamtstunden ergeben sich aus BR-Stunden und
Fortbildungsstunden. In der Standardabrechnung finden Sie die Angabe in
einem eigenen Feld.

Über den Tab **„Einstellungen“** gelangen Sie zu „Meine Adresse“: Dort können
Sie Ihre **vollständige Postanschrift** eintragen (Straße und Hausnummer,
PLZ, Ort). Sie wird im Nextcloud-Profil
gespeichert — mit der Default-Sichtbarkeit „nur ich“; eine bereits von Ihnen
gewählte Sichtbarkeit bleibt erhalten. Dort erscheint sie unter
„Einstellungen“ → „Profil & Kontakt“ im Feld **„Ort“** (Platzhalter
„Your city“): Auch wenn dort nur „Ort“ steht, gehört die ganze Adresse
(inkl. Straße) in dieses eine Feld. Aus der Adresse wird der Ausstellungsort
(PLZ + Ort) für die Abrechnung ermittelt, und sie kann über den Marker
`member_address` in einem eigenen PDF-Formular erscheinen.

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

Der Ausstellungsort in der Abrechnung wird immer zuerst aus dem Profil des
jeweiligen Mitglieds ermittelt (Ort aus der hinterlegten Adresse mit PLZ);
 erst wenn das Profil keinen Ort liefert, wird die hier konfigurierte
Ausstellungsstadt aus dem Backend verwendet.

Im Admin-Bereich der App werden die organisationsbezogenen Stammdaten der
Abrechnung gepflegt. Unter „Eigenes PDF-Formular“ können Sie ein eigenes
Formular hochladen. Die Vorschau erscheint direkt nach dem Upload; das
hochgeladene Formular wird mit dem Upload sofort gespeichert und bleibt auch
beim erneuten Öffnen der Adminseite erhalten.

1. Ziehen Sie in der Vorschau einen Rahmen um die Stelle, an der der Wert
   erscheinen soll.
2. Wählen Sie das passende Feld aus und bestätigen Sie die Zuordnung. Wiederholen
   Sie das für Nachname, Vorname, Monat, BR-Stunden, Fortbildungsstunden und
   Gesamtstunden. Ausstellungsort und -datum können Sie ebenso getrennt
   markieren wie freigestellte Stunden über „davon freigestellt"
   (`released_hours`). Organisationsname, Organisationsanschrift sowie
   Einleitungs- und Fußtext können Sie optional markieren, falls das Formular
   sie nicht bereits enthält.
3. Ziehen Sie eine platzierte Markierung an die gewünschte Stelle auf derselben
   Seite. Ziehen Sie am Griff des Rahmens, um dessen Größe zu ändern. Die
   Rahmen zeigen Beispieltexte des jeweiligen Felds. Öffnen Sie die Markierung
   per Klick oder Tastatur: In der Spalte rechts vom Dokument wählen Sie
   Helvetica, Times-Roman oder Courier und die gewünschte Schriftgröße oder
   löschen die Markierung. Jede Änderung wird automatisch gespeichert.
4. Wenn Sie die Adminseite erneut öffnen, können Sie die gespeicherten
   Markierungen weiter bearbeiten. Geben Sie den Entwurf separat frei, damit
   neue Abrechnungen seine Einstellungen verwenden; dabei muss mindestens eine
   Markierung gesetzt sein, Pflichtfelder gibt es keine.

Sie können Markierungen auch per Tastatur setzen und bearbeiten. Öffnen Sie
dafür die Koordinatentabelle und tragen Sie Seite und Position ein. Dort
können Sie auch die Ausrichtung festlegen.

## Grafische Unterschrift in der Abrechnung

Vor dem PDF-Download kann optional eine grafische Unterschrift ergänzt werden –
entweder als Bilddatei oder direkt per Touch/Maus auf einer Zeichenfläche. Die
Unterschrift wird nur für diese eine PDF verwendet, in-memory verarbeitet und
**nicht auf dem Server gespeichert**. Im Standardformular landet sie oberhalb der
Unterschrift-Linie; im eigenen PDF-Formular markieren Sie dafür optional das Feld
„Unterschrift“ (Rahmen = Signaturfläche).

Alle Screenshots in diesem Handbuch zeigen ausschließlich synthetische Demo-Daten.
