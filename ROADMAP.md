# Roadmap – BRStunden

Diese Datei enthält ausschließlich offene Arbeit, zurückgestellte Vorhaben
und Freigabegates. Der aktuelle Funktionsumfang steht in `README.md`,
erledigte Änderungen in `CHANGELOG.md` und geltende Architektur in
`docs/architecture.md`.

## Store-Readiness

### BRS-STORE – Store-Kandidat und Delivery für brstunden

Wie `brsprechstundenbuch` (Store-Release 0.1.0 am 04.12.2026) soll auch
`brstunden` in den Nextcloud App Store. Maschinenprüfbare Gates siehe
`docs/store-readiness.md`: Metadaten ohne App-Abhängigkeiten, unabhängige
app-lokale Berechtigungen, Handbuch V1, L10N, Lizenz, lokale Tests und das
`scripts/build-app-store-candidate.sh`-Gate. Verbleibende Schritte
(Zertifikats-PR, App-Registrierung, signiertes Release, Store-Upload) sind
menschlich freizugebende Delivery-Ereignisse und brauchen einen sauberen
Commit des erreichten Stands.

## Nextcloud-Kompatibilitätsgate

### BRS-NC-COMPAT – RC-Kompatibilität und Zukunftsobergrenze nachweisen

Erledigt 2026-12-07 (portfolioweiter RC-Gate, RC=0 2026-12-07T21:30:46Z): fresh
NC 33.0.11/34.0.6/35.0.3/36-master + Upgrades 33→34, 34→35, 35→36, alle Stages
grün, alle 18 Apps; diese App gepinnt auf `c505a90` (aktuelles HEAD `5b4471c`
nur Dok-Commits). Evidence `/home/filzmann/br-compat-gate/work/evidence-rc-20261208/`
(Manifest mit gepinnten Commits), Gate-Log `work/gate-pm-20261208.log`.
Deklarierte Range 33–35 vollständig nachgewiesen; NC36-master grün als
Zukunftsobergrenze (`max-version` bleibt 35). Erneuter lückenloser Nachweis
beim nächsten veröffentlichungsfähigen RC.

Die `min-version` muss beim Release Candidate die aktuelle, autoritativ
ermittelte openDesk-Nextcloud-Hauptversion abdecken. Erst beim Erstellen eines
veröffentlichungsfähigen RC werden alle deklarierten Majors lückenlos geprüft:
Fresh Install/Upgrade, DI, Migrationen, Reminder-Job, Abrechnung/PDF, Assets
und sichtbare Oberfläche. `max-version` folgt ausschließlich der höchsten
lückenlos nachgewiesenen Major aus offiziellen, gepinnten Nextcloud-Git-Quellen;
eine offiziell benannte und testbare künftige Major (z. B. NC36) wird dabei
geprüft. Der regelmäßige Check der neuesten veröffentlichten Entwicklungsruntime
ist davon getrennt und ersetzt keinen RC-Nachweis.

## Weitere geplante Arbeiten

- Reminder, Jahresübersicht und Abrechnung auf einem realitätsnahen Staging
  fachlich und datenschutzbezogen abnehmen.
- Weitere Funktionen erst nach einem konkreten Fachbedarf und benanntem
  Rechtevertrag aufnehmen.

## Bewusst zurückgestellt – niedrigste Priorität

### BRS-L10N – Oberfläche, Reminder, E-Mail und PDF lokalisieren

Erledigt (ZM-06 für brstunden freigegeben): Neuer `LocaleService`
(app-lokale Ausgabelocale `output_locale` im Admin, Vorrang vor der
System-Locale, Fallback de-DE; intl-basierte Monats-/Datumsnamen mit
deutschem Fallback), locale-fähige Monats-/Datumslabels in
`CalendarService`/`PayrollPdfService`, Reminder-Mail und alle PDF-Texte
über `t()` lokalisiert. ISO-Daten, Monatsnummern, Minutenwerte,
API-Schlüssel und Fachwerte bleiben sprachneutral. Die Ausgabelocale wird
app-lokal im Admin entschieden und reproduzierbar im Dokument-Template
(`outputLocale`) gespeichert. Kataloge `l10n/{de,de_DE,en,en_GB}.{json,js}`
vollständig (L10nCatalogContractTest).

## Marktanalyse 2026-12-06 (Quelle: Parent docs/market-analysis/, siehe roadmap-empfehlungen.md, produkte/brstunden.md, review-2026-12-06.md)

### MKT-BRS-02 – Nischenpositionierung BR-Stundenerfassung dokumentieren

Die Nischenpositionierung von brstunden dokumentieren: keine dedizierte BR-Stunden-Software am Markt, BAG-Relevanz für freigestellte Betriebsratsmitglieder. Begründung: Der Marktscan belegt die echte Lücke gegenüber BR-SaaS (BRbase, humbee) und kostenlosen Gewerkschafts-Tools (Parent `docs/market-analysis/roadmap-empfehlungen.md` §4, `docs/market-analysis/produkte/brstunden.md`).
Status: dokumentiert 2026-12-06 in `docs/manual/HANDBUCH.md` (Einleitung).
