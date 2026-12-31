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
| A1 | Zugriff als BR-Mitglied | Mit einem neutralen Mitglied der app-lokal konfigurierten BR-Mitgliedergruppe BRStunden öffnen. | Erfassung und Jahresübersicht werden geladen. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A2 | Zugriff ohne Mitgliedschaft | Mit einem angemeldeten Konto ohne BR-Mitgliedschaft App und direkten API-Aufruf versuchen. | Der Zugriff wird serverseitig verweigert; die Menüsichtbarkeit erteilt kein Recht. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A3 | BR-Suite-Navigation | BRStunden über den gemeinsamen BR-Einstieg öffnen und zwischen aktivierten BR-Apps wechseln. | BRStunden ist korrekt markiert und ohne eigenen doppelten Haupteinstieg erreichbar. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A4 | Jahreswechsel | Über das Jahres-Auswahlfeld zwei unterschiedliche Testjahre wählen, darunter eines ohne Einträge. | Monate und Einträge gehören eindeutig zum gewählten Jahr; ein leeres Jahr wird verständlich dargestellt. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A5 | Übersicht und Notizhinweis | Mehrere Mitglieder mit unterschiedlichen Einträgen anzeigen und einen Eintrag mit Notiz prüfen. | Mitglieder stehen in Zeilen, Monate in Spalten; vorhandene Notizen werden zugänglich, aber nicht unnötig offenbart, gekennzeichnet. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A6 | Tastatur, Fokus und Scrollen | Jahr, Formular, Übersicht, Erinnerungsbereich und PDF-Aktion nur mit Tastatur bedienen; kleines Fenster verwenden. | Alle Aktionen sind erreichbar, Fokus ist sichtbar und breite Tabellen bleiben innerhalb der App scrollbar. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
| A7 | BR-Rollen-Gruppen konfigurieren | Ohne lokale Konfiguration bei vorhandener flz_organization-Definition prüfen, dass die org-Identitätsgruppen übernommen werden (Quellenanzeige „flz_organization“). Danach als native*r Admin im BR-Stunden-Adminbereich für Mitglied, Vorsitz und Stellvertretung je eine vorhandene Nextcloud-Gruppe eintragen und speichern; danach eine nicht vorhandene oder doppelte Gruppe versuchen. | Org-Fallback wird angezeigt und benutzt; gültige lokale Zuordnung überschreibt ihn (Quelle „app-local“); ungültige Eingaben werden mit 422 abgelehnt, nichts wird teilweise gespeichert und der Zugriff bleibt fail-closed gesperrt. | [ ] erfolgreich [ ] nicht erfolgreich [x] nicht geprüft | Manuelle Stagingprüfung ausstehend. |
| A8 | Abweichende Mitgliedergruppe | Eine vom Default abweichende, gültige app-lokale BR-Mitgliedergruppe konfigurieren und Übersicht sowie Reminderempfänger prüfen. | Zugriff, Mitgliederliste, Zustandsausgabe und Reminder verwenden ausschließlich die konfigurierte Mitgliedergruppe. | [x] erfolgreich [ ] nicht erfolgreich [ ] nicht geprüft | |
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
| B8 | Optionaler Teil der BR-Stunden | Einen vorhandenen Testeintrag ohne Freistellungsangabe öffnen. Für 6 BR-Stunden und 2 Fortbildungsstunden zunächst 3 freigestellte Stunden speichern und den Monat erneut öffnen. Die Werte 7 und −1 versuchen, danach das Feld leeren, speichern und erneut öffnen. | Einträge ohne Angabe zeigen ein leeres Feld. Die 3 Stunden werden gespeichert. Die ungültigen Werte werden abgewiesen, und der letzte gültige Stand bleibt erhalten. Nach dem Leeren bleibt der Monat vorhanden. Die Summe beträgt weiterhin 8 Stunden. | [ ] erfolgreich [ ] nicht erfolgreich [x] nicht geprüft | Manuelle Stagingprüfung ausstehend. |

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
| D9 | PDF-Vorschau und persistente Ablage des Uploads | Im Nextcloud-Adminbereich ein gut erkennbares synthetisches Test-PDF hochladen (max. 5 MiB, unverschlüsselt, ohne `/Rotate`). Den Test mit einem bereits gespeicherten, optisch unterscheidbaren Formular wiederholen. In beiden Fällen die Vorschau prüfen und die Adminseite neu laden, ohne den Entwurf zu speichern. Separat eine verschlüsselte, eine gedrehte und eine zu große Datei ausprobieren. | Unmittelbar nach erfolgreichem Upload erscheint das gerade hochgeladene Formular. Seitenanzahl und SHA-256 werden angezeigt. Das hochgeladene Formular bleibt auch nach dem Neuladen erhalten. Unzulässige Dateien werden mit verständlicher Meldung abgelehnt. | [ ] erfolgreich [ ] nicht erfolgreich [x] nicht geprüft | Manuelle Stagingprüfung ausstehend. |
| D10 | Eintragsstellen visuell und per Tastatur markieren | Im frisch hochgeladenen Formular einen Rahmen ziehen, im eingeblendeten Feldwähler das gewünschte Feld auswählen und die Zuordnung bestätigen. Auch einmal abbrechen. Die Pflichtfelder vervollständigen und mindestens eine Markierung ausschließlich mit der Tastatur in der Koordinatentabelle setzen oder bearbeiten. Den Entwurf speichern und die Adminseite neu laden. Separat einen Speicherversuch mit fehlender Pflichtmarkierung durchführen. | Bestätigte Markierungen erscheinen an den gewählten Stellen und stimmen mit der Tabelle überein. Abbrechen übernimmt keine Markierung. Die Tabellenbedienung funktioniert mit sichtbarem Fokus. Markierungen werden bei jeder Änderung automatisch gespeichert; Formular und gespeicherte Markierungen sind nach dem Neuladen sichtbar. Beim Speichern und Freigeben des Entwurfs sind unvollständige Markierungen zulässig; die Freigabe lehnt lediglich ein Formular ohne jegliche Markierung serverseitig ab. | [ ] erfolgreich [ ] nicht erfolgreich [x] nicht geprüft | Manuelle Stagingprüfung ausstehend. |
| D11 | Abrechnung mit eigenem Formular | Den nach dem Neuladen angezeigten Entwurf freigeben und die PDF für einen gespeicherten Testmonat erzeugen. In einer Zahlenzeile die rechtsbündige und in einem Textfeld die linksbündige Position mit der Markierung in der Vorschau vergleichen. Vorschau-Endpunkt direkt als Nicht-Admin aufrufen. | Die PDF enthält das hochgeladene Formular. Die Testwerte erscheinen an den markierten Stellen und halten die gewählte Ausrichtung ein. Der direkte Vorschau-Aufruf wird ohne Admin-Recht serverseitig verweigert. | [ ] erfolgreich [ ] nicht erfolgreich [x] nicht geprüft | Manuelle Stagingprüfung ausstehend. |
| D12 | Platzierte Markierungen bearbeiten | Eine vorhandene Markierung auf derselben Seite ziehen und am Rahmengriff die Größe ändern. Die Markierung per Klick oder Tastatur auswählen: In der Menüspalte rechts vom Dokument abwechselnd Helvetica, Times-Roman und Courier sowie die Schriftgröße ändern. Prüfen, dass die Rahmen Beispieltexte in der gewählten Schrift und Größe zeigen. Eine weitere optionale Markierung mit der Tastatur öffnen und über die Menüspalte löschen. Entwurf speichern und die Adminseite neu laden. | Vorschau und Koordinatentabelle stimmen überein. Der Fokus bleibt sichtbar. Nach dem Neuladen (ohne erneutes Speichern) sind Position, Rahmengröße und Schrift gespeichert und die gelöschte Markierung fehlt. Bis zur Freigabe wird die bisher freigegebene Vorlage für Abrechnungen verwendet. Nach der Freigabe entsprechen Position und Schrift in der erzeugten PDF der gespeicherten Zuordnung. | [ ] erfolgreich [ ] nicht erfolgreich [x] nicht geprüft | Manuelle Browser- und PDF-Prüfung ausstehend. |
| D13 | Freigestellte Stunden im Standardformular | Für die Testdaten aus B8 vor und nach dem Leeren der Angabe jeweils die Standardabrechnung erzeugen. | Das Feld zeigt zunächst 3 freigestellte Stunden und ist nach dem Leeren leer. Die BR-Stunden und die Gesamtstunden betragen jeweils 6 und 8. | [ ] erfolgreich [ ] nicht erfolgreich [x] nicht geprüft | Manuelle PDF-Prüfung ausstehend. |
| D14 | Freigestellte Stunden im eigenen Formular | Ein eigenes Testformular mit und ohne Marker `released_hours` freigeben und jeweils eine Abrechnung mit dem Wert 3 erzeugen. Mit freigegebenem Marker auch eine Abrechnung ohne Angabe erzeugen. | Beide Formularvarianten lassen sich freigeben. Bei gesetztem Marker und vorhandenem Wert erscheint 3 an der markierten Stelle. Ohne Wert bleibt die Stelle leer. Ohne Marker erscheinen die übrigen zugeordneten Werte. | [ ] erfolgreich [ ] nicht erfolgreich [x] nicht geprüft | Manuelle PDF-Prüfung ausstehend. |


## Bedienungsregression (Release-Gate)

Verbindliches Prinzip ab 2026-12-04: „Was funktioniert, darf bleiben“. Vor
jedem Release ist eine nachvollziehbare Auswirkungsanalyse des erlernten
Bedienablaufs zu dokumentieren; unbegründete Bedienungsregressionen oder
fehlende verpflichtende Nachweise blockieren die reguläre Freigabe. Details
stehen im lokalen Skill `work-in-nextcloud-app` (Abschnitt „UI and
accessibility contract“).

Dokumentierter Referenzstand bei Einführung (2026-12-04): kein freigegebener Tag vorhanden; Entwicklungsreferenzstand `bab03ea` (HEAD), Nextcloud 35.0.3 (lokale DDEV-Runtime) – als Entwicklungsstand, nicht als freigegeben, kennzeichnen.

Automatisierter semantischer Browser-Smoke (lokales DDEV, synthetischer Testnutzer `flz-smoke`, 2026-12-04, Stand `02ac9f1`, Nextcloud 35.0.3, synthetische Daten, keine Pixelvergleiche): BESTANDEN – HTTP 200; Menüpunkt „Stunden“ aktiv, App-Root sichtbar, Bezeichnung korrekt. Flow: `tests/js/browser-ddev-smoke.mjs` über `scripts/browser-ddev-smoke.sh` (Parent).

| Feld | Eintrag |
|---|---|
| Referenzstand (Release/Tag/Commit) | |
| Plattformversion (Nextcloud) | |
| Referenzstand freigegeben? | [ ] ja [ ] nein – dann eindeutig als Entwicklungsreferenzstand kennzeichnen, nicht als freigegeben ausgeben |
| Betroffene Rollen | |
| Betroffene Kernabläufe | |


Kernabläufe anhand stabiler semantischer Merkmale prüfen: notwendige Aktionen
auffindbar, Bezeichnungen und Reihenfolge nachvollziehbar, Navigation und
Kernabläufe erhalten, Berechtigungsgrenzen korrekt; bei relevanter Änderung
zusätzlich Tastatur/Fokus, responsive Ansicht, Fehlersituationen und fachliche
Standardwerte. Visuelle Vergleiche nur mit synthetischen Testdaten und nach
bewusster Prüfung. Ergebnis je Kernablauf dokumentieren (bestanden /
fehlgeschlagen / nicht geprüft / nicht betroffen mit Begründung); die
projektspezifischen Statusbegriffe dieses Formulars haben Vorrang.

| ID | Kernablauf | Geprüfte semantische Merkmale | Ergebnis | Warum/Beleg/Abweichung |
|---|---|---|---|---|
| R1 | Abschnitt A: Einstieg, Zugriff und Jahresübersicht | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R2 | Abschnitt B: Eigene Monatserfassung | B8 prüft Eingabe, Leeren, Wiederöffnen und Summen. | [ ] bestanden [ ] fehlgeschlagen [x] nicht geprüft [ ] nicht betroffen | Manuelle Stagingprüfung ausstehend. |
| R3 | Abschnitt C: Fehlende Monate und Erinnerungen | | [ ] bestanden [ ] fehlgeschlagen [ ] nicht geprüft [ ] nicht betroffen | |
| R4 | Abschnitt D: PDF-Abrechnung und Datenschutz | D9–D14 prüfen Vorschau, Bedienung per Zeiger und Tastatur, Freigabe sowie Position, Schrift und freigestellte Stunden im erzeugten PDF. | [ ] bestanden [ ] fehlgeschlagen [x] nicht geprüft [ ] nicht betroffen | Manuelle Browser- und PDF-Prüfung ausstehend. |

### Bedienungsregression Release 0.5.3 (2026-12-31)

| Feld | Eintrag |
|---|---|
| Referenzstand (Release/Tag/Commit) | freigegebener Store-Release 0.5.2 (signiert, `brstunden-store-0.5.2-signed.tar.gz`) → Kandidat 0.5.3 aus `main` `68051f0` |
| Plattformversion (Nextcloud) | 35.0.4.3 (lokale DDEV-Runtime nextcloud-dev) |
| Referenzstand freigegeben? | [x] ja — 0.5.2 ist live im Nextcloud App Store |
| Betroffene Rollen | BR-Mitglieder (app-lokal gewählte Gremiengruppe), Admin |
| Betroffene Kernabläufe | R1 (Einstieg/Jahresübersicht: neue Tab-Gliederung „BR-Stunden“/„Einstellungen“, „Meine Adresse“ im Tab „Einstellungen“, positiv formulierte Übersicht-Rechte mit ownRowOnly-Hinweis), R4 (PDF-Abrechnung: Stempel-Fixes) |

Ergebnis: R1 bestanden — Tab-Umschalter „BR-Stunden“/„Einstellungen“ mit ARIA-Tabellenmuster (Pfeiltasten), `section[hidden]`-Fix gegen Core-`display:block`-Überschreibung, Meldungen über beiden Tabs sichtbar; JS-Suite und DDEV-Browser-Smoke grün auf `main` `68051f0`. R4 bestanden — PDF-Marker jetzt in eigenem Grafiks konservativer Zustand (sichtbar auch bei weissem Streamabschluss) und Overlay-Fonts überleben den zweiten Merge; Regressions-Tests mit Fixtures + Ghostscript-Render gegen reales Formular grün. R2/R3 nicht betroffen (Monatserfassung und Erinnerungen unverändert); PHP-/JS-Suiten grün; DDEV-Abnahme (484 Fälle gesamt über alle Apps) bestanden.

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
| Begründung der Gesamtentscheidung | Die Zahlen oben gehören zum früheren Abnahmestand. Die ausstehenden manuellen Prüfungen sind in den Abschnitten B und D gekennzeichnet. |
| Name / Datum | |

## Staging-Pass 2026-12-08 (DDEV nextcloud-dev, NC 35.0.3.2, nach `occ upgrade`)

- Seite `/index.php/apps/brstunden/` als admin HTTP 200 (curl). PHP-Suite grün. Version 0.4.4 in DDEV.

## Staging-Pass 2026-12-13 (DDEV nextcloud-dev, NC 35.0.3.2, Arbeitsstand mit Rollen- und L10N-Änderungen)

- `occ status`: installed, needsDbUpgrade false. `occ app:list`: brstunden 0.4.4 enabled; neue Dateien (`LocaleService`, `LocaleSettingsController`) in `custom_apps/brstunden` vorhanden.
- Assets über HTTPS: `js/admin-form.js`, `js/admin-settings.js` → 200 `text/javascript`; `css/style.css` → 200 `text/css`.
- `GET /apps/brstunden/` ohne Login → 401 (korrekt). `/status.php` → 200.
- **Blocker:** `GET /login` → HTTP 500; `data/nextcloud.log` meldet „Allowed memory size of 1073741824 bytes exhausted“ (Request used 1018 MB of 1024M) bei Login-Requests. Browser-Smoke (`scripts/browser-ddev-smoke.sh`, flz-smoke/br-demo-1) daher nicht durchführbar; Admin-Oberfläche (Drag-Rahmen, Ausgabelocale, 2-Spalten-Matrix) visuell **nicht geprüft**. Ursache vermutlich Web-PHP memory_limit (CLI: -1); Erhöhung in der DDEV-Konfiguration ist zustandsändernd und wartet auf Freigabe.
- Lokal grün: `php tests/run.php`, `node tests/run-js.mjs`, `node --check` alle JS, L10nCatalogContractTest (229 Keys), Parent `check-ui-consistency-contract.sh`, `check-js-runtime-coverage --repo brstunden --base HEAD`, `check-app-manuals` (brstunden OK).
- Offen: Reminder-/PDF-/Locale-Verhalten auf laufender Instanz (Browser/API mit Login) nach Behebung des Memory-Limits.

## DDEV-Abnahmelauf 2026-12-19 (maschinell prüfbarer Anteil)

Maschinell geprüft in diesem Lauf (DDEV `nextcloud-dev`, Nextcloud 35.0.3.2, `occ status`: maintenance false, needsDbUpgrade false):

- App ist enabled (`occ config:app:get brstunden enabled` = yes).
- PHP-Suite `php tests/run.php`: OK. JS-Suite `node tests/run-js.mjs`: OK.
- Browser (headless Chrome, synthetischer Account `brwcheck`): `GET /index.php/apps/brstunden/` → HTTP 200, App-Root vorhanden; keine JS-Konsolenfehler außer den umgebungsbedingten Theming-Favicon-500ern (appdata-Theming in DDEV nicht schreibbar) und fachlich erwarteten 403s (fehlende Berechtigung des synthetischen Accounts).

- Keine app-spezifischen DDEV-Smoke-Skripte vorhanden; Abdeckung über PHP-/JS-Suiten und Browser-Pass.


Manuelle Browser-Feinschritte (Tastatur/Fokus im Detail, reale Smartphone-Ansicht) bleiben außerhalb dieses Laufs und sind — soweit nicht oben als bestanden belegt — als „nicht geprüft“ zu werten.
