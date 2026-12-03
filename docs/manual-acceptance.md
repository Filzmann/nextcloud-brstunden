# Manuelles Abnahmeformular – BRStunden

Dieses Formular dokumentiert die fachliche, visuelle und datenschutzbezogene
Abnahme des aktuellen BRStunden-Entwicklungsstands auf einem realitätsnahen
Staging-System. Eine erfolgreiche Abnahme bestätigt weder Produktivreife noch
Rechtssicherheit. Pro Prüffall wird genau ein Ergebnis markiert und eine
Abweichung knapp begründet.

Keine personenbezogenen Echtdaten, realen Stundenabrechnungen, E-Mail-Adressen,
Dateipfade oder Zugangsdaten eintragen. Ausschließlich neutrale Testkonten und
synthetische Stundenwerte verwenden.

## Kopfdaten

| Feld | Eintrag |
|---|---|
| Datum und Uhrzeit | |
| Prüfer*in | |
| Umgebung und URL | |
| BRStunden-Version | |
| Nextcloud-Version | |
| Browser und Version | |
| Fenstergröße / Zoom | |
| Neutrale Testkonten und Gruppen | |
| Testjahr und Testmonate | |

Ergebniskennzeichnung: `[ ] erfolgreich` / `[ ] nicht erfolgreich` /
`[ ] nicht geprüft`. Bei „nicht erfolgreich“ oder „nicht geprüft“ ist eine
Begründung verpflichtend.

## A. Einstieg, Zugriff und Jahresübersicht

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| A1 | Zugriff als BR-Mitglied | Mit einem neutralen Mitglied der im LocalBase-Vertrag konfigurierten BR-Mitgliedergruppe BRStunden öffnen. | Erfassung und Jahresübersicht werden geladen. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A2 | Zugriff ohne Mitgliedschaft | Mit einem angemeldeten Konto ohne BR-Mitgliedschaft App und direkten API-Aufruf versuchen. | Der Zugriff wird serverseitig verweigert; die Menüsichtbarkeit erteilt kein Recht. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A3 | BR-Suite-Navigation | BRStunden über den gemeinsamen BR-Einstieg öffnen und zwischen aktivierten BR-Apps wechseln. | BRStunden ist korrekt markiert und ohne eigenen doppelten Haupteinstieg erreichbar. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A4 | Jahreswechsel | Zwei unterschiedliche Testjahre öffnen, darunter eines ohne Einträge. | Monate und Einträge gehören eindeutig zum gewählten Jahr; ein leeres Jahr wird verständlich dargestellt. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A5 | Übersicht und Notizhinweis | Mehrere Mitglieder mit unterschiedlichen Einträgen anzeigen und einen Eintrag mit Notiz prüfen. | Mitglieder stehen in Zeilen, Monate in Spalten; vorhandene Notizen werden zugänglich, aber nicht unnötig offenbart, gekennzeichnet. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A6 | Tastatur, Fokus und Scrollen | Jahr, Formular, Übersicht, Erinnerungsbereich und PDF-Aktion nur mit Tastatur bedienen; kleines Fenster verwenden. | Alle Aktionen sind erreichbar, Fokus ist sichtbar und breite Tabellen bleiben innerhalb der App scrollbar. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A7 | BR-Rollenhierarchie | Je ein synthetisches Konto ausschließlich der Vorsitz- beziehungsweise Stellvertretungsgruppe zuordnen und danach zusätzlich in die konfigurierte BR-Mitgliedergruppe aufnehmen. | Der widersprüchliche Stand wird serverseitig abgewiesen; erst mit zusätzlicher BR-Mitgliedschaft ist der gemeinsame Vertrag gültig. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A8 | Abweichende Mitgliedergruppe | Einen gültigen, vom Default abweichenden LocalBase-BR-Gruppenvertrag verwenden und Übersicht sowie Reminderempfänger prüfen. | Zugriff, Mitgliederliste, Zustandsausgabe und Reminder verwenden ausschließlich die konfigurierte Mitgliedergruppe. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A9 | Berechtigungsverwaltung | Als native*r Admin die BR-Stunden-Einstellungen öffnen, Rollen je Fachrecht per Checkbox ändern und die Seite neu laden. | Ausschließlich Mitglied, Vorsitz und Stellvertretung sind auswählbar; Gruppen-Freitext fehlt und die Auswahl bleibt gespeichert. | [ ] erfolgreich [ ] nicht erfolgreich [x] nicht geprüft | Manuelle Stagingprüfung ausstehend. |

## B. Eigene Monatserfassung

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| B1 | Neuer Monatseintrag | Für einen fehlenden vergangenen Testmonat BR- und FoBi-Stunden sowie eine neutrale Notiz speichern. | Genau ein eigener Monatseintrag entsteht und erscheint nach Neuladen in Formular und Übersicht. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B2 | Gespeicherte Null | Für einen anderen Monat ausdrücklich `0` Stunden speichern. | Der Datensatz bleibt vorhanden und der Monat gilt nicht als fehlend. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B3 | Änderung | Einen vorhandenen eigenen Eintrag ändern und neu laden. | Nur der gewählte Monat wird aktualisiert; andere Monate bleiben unverändert. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B4 | Löschung | Einen entbehrlichen eigenen Testeintrag löschen und die Übersicht aktualisieren. | Der Eintrag verschwindet und der Monat gilt wieder als fehlend; andere Einträge bleiben erhalten. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B5 | Fremdeintrag | Als normales BR-Mitglied den Eintrag eines anderen Mitglieds über Oberfläche und direkten API-Aufruf zu ändern versuchen. | Beide Wege werden abgewiesen; der fremde Datensatz bleibt unverändert. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B6 | Eingabegrenzen | Leere, negative, nicht numerische und übermäßig große Werte sowie einen unzulässigen Monat versuchen. | Ungültige Eingaben werden verständlich abgewiesen und überschreiben keinen gültigen Stand. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| B7 | Berechtigte Fremdkorrektur | Das standardmäßig inaktive Fremdkorrekturrecht einer Testrolle zuweisen, einen fremden Eintrag ändern und das Recht wieder entfernen. | Nur mit aktivem Recht wird der Eintrag geändert und die handelnde UID als Bearbeitungsbezug gespeichert; nach Entzug bleibt der Datensatz unverändert. | [ ] erfolgreich [ ] nicht erfolgreich [x] nicht geprüft | Manuelle Stagingprüfung ausstehend. |

## C. Fehlende Monate und Erinnerungen

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| C1 | Ermittlung fehlender Monate | Testmitglied mit Lücke, Testmitglied mit vollständigen Einträgen und Testmonat mit gespeicherter Null vergleichen. | Nur tatsächlich fehlende Datensätze werden als fehlend gemeldet; `0` gilt als vorhanden. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C2 | Zeitliche Begrenzung | Laufendes Jahr prüfen, in dem zukünftige Monate noch nicht erreicht sind. | Zukünftige Monate werden nicht vorzeitig als erinnerungspflichtig behandelt. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C3 | Erinnerungsprüfung | Den sichtbaren Erinnerungsstatus für mehrere neutrale Mitglieder laden. | Betroffene Mitglieder und Monate werden korrekt ermittelt, ohne unnötige Notizinhalte offenzulegen. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C4 | Monatsendversand | In einer dafür vorgesehenen Testumgebung einen fälligen Monatsendlauf mit Test-Mailboxen ausführen. | Nur Mitglieder mit fehlenden fälligen Monaten erhalten eine Nachricht; Inhalte sind datensparsam. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C5 | Wiederholungsschutz | Denselben fälligen Monatsendlauf erneut ausführen. | Für denselben Jahr-/Monatslauf wird keine zweite Erinnerungs-E-Mail versendet. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| C6 | Fehlerisolation | Eine ausschließlich für Tests bestimmte nicht erreichbare Mailadresse neben einer gültigen Testadresse verwenden. | Ein Fehler wird nachvollziehbar behandelt und führt nicht zu falschen Erfolgsaussagen oder Datenverlust. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |

## D. PDF-Abrechnung und Datenschutz

| ID | Was wird geprüft? | Auszuführende Schritte | Erwartetes Ergebnis | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|---|
| D1 | PDF für vorhandenen Eintrag | Einen gespeicherten eigenen Testmonat wählen und PDF herunterladen. | Eine lesbare, vorausgefüllte Abrechnung mit genau den gespeicherten synthetischen Werten wird erzeugt. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D2 | Kein PDF ohne Eintrag | Einen Monat ohne eigenen Datensatz wählen und PDF-Aktion prüfen. | Die Aktion bleibt deaktiviert oder wird serverseitig verständlich abgewiesen. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D3 | Fremdes PDF ohne Recht | Als gewöhnliches BR-Mitglied den direkten Download für den Datensatz eines anderen Mitglieds versuchen. | Der Zugriff wird serverseitig verweigert; es werden keine fremden Stunden offengelegt. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D4 | Inhalt und Dateiname | PDF-Inhalt, Metadaten und Dateinamen auf unnötige Personen- oder Systemdaten prüfen. | Nur die für die Testabrechnung vorgesehenen Angaben sind enthalten; keine technischen Pfade oder Secrets werden sichtbar. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D5 | Datensparsame Abnahme | Formular, Screenshots, Testmails und PDFs vor Ablage oder Weitergabe prüfen. | Es wurden ausschließlich synthetische Daten verwendet und keine Zugangsdaten dokumentiert. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| D6 | Berechtigter Fremdexport | Als Vorsitz beziehungsweise Stellvertretung eine vorhandene Abrechnung eines anderen Testmitglieds öffnen. | Nur das ausgewählte aktuelle BR-Mitglied wird exportiert; nach Entzug des Fremdexportrechts wird derselbe Zugriff serverseitig verweigert. | [ ] erfolgreich [ ] nicht erfolgreich [x] nicht geprüft | Manuelle Stagingprüfung ausstehend. |
| D7 | Dokumententwurf und Vorschau | Im Nextcloud-Adminbereich synthetische Organisationsdaten und zulässige Platzhalter als Entwurf speichern und die Vorschau prüfen. | Die Vorschau zeigt ausschließlich Text; der bisher freigegebene PDF-Export bleibt bis zur Freigabe unverändert. | [ ] erfolgreich [ ] nicht erfolgreich [x] nicht geprüft | Manuelle Stagingprüfung ausstehend. |
| D8 | Dokumentfreigabe und Rückfall | Den validierten Entwurf freigeben, eine PDF erzeugen und anschließend einen ungültigen Entwurf versuchen. | Die PDF nennt neue Vorlagenversion und `de-DE`; feste Stunden-/Summenfelder bleiben erhalten. Der ungültige Entwurf wird verworfen und die letzte Freigabe bleibt aktiv. | [ ] erfolgreich [ ] nicht erfolgreich [x] nicht geprüft | Manuelle Stagingprüfung ausstehend. |

| D9 | Eigenes PDF-Formular hochladen | Im Nextcloud-Adminbereich ein synthetisches Test-PDF (max. 5 MiB, unverschlüsselt, ohne /Rotate) als eigenes Formular hochladen. | Der Upload wird angenommen, Seitenanzahl und SHA-256 werden angezeigt; verschlüsselte, gedrehte oder zu große Dateien werden mit verständlicher Meldung abgelehnt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | Manuelle Stagingprüfung ausstehend. |
| D10 | Zahlenfelder markieren | In der Vorschau je ein Feld wählen und per Klick die Eintragsstelle setzen; Koordinaten alternativ numerisch in der Markierungstabelle nachbearbeiten. | Markierungen erscheinen in der Vorschau und in der Tabelle; Pflichtfelder (Name, Monat, BR-/FoBi-/Gesamtstunden) werden beim Speichern ohne Markierung serverseitig abgelehnt. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | Manuelle Stagingprüfung ausstehend. |
| D11 | Abrechnung mit eigenem Formular | Entwurf mit eigenem Formular und Markierungen freigeben, danach PDF für einen gespeicherten Testmonat erzeugen; Vorschau-Endpunkt direkt als Nicht-Admin aufrufen. | Die PDF enthält das hochgeladene Formular mit den Werten an den markierten Stellen; der direkte Vorschau-Aufruf ist ohne Admin-Recht serverseitig verweigert. | [ ] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | Manuelle Stagingprüfung ausstehend. |


## Abschlussentscheidung

| Feld | Eintrag |
|---|---|
| Anzahl erfolgreich | 25 |
| Anzahl nicht erfolgreich | 0 |
| Anzahl nicht geprüft | 3 |
| Kritische Abweichungen / Ticketreferenzen | |
| Erneute Prüfung erforderlich bis | |
| Entscheidung zum aktuellen Entwicklungsstand | [ ] abgenommen [ ] mit Auflagen abgenommen [ ] nicht abgenommen |
| Produktiv- oder Rechtssicherheitsfreigabe | nicht Bestandteil dieses Formulars |
| Begründung der Gesamtentscheidung | Der frühere Scope wurde abgenommen; die drei neuen Berechtigungsfälle benötigen noch die manuelle Stagingprüfung. |
| Name / Datum | |
