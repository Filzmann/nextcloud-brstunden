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

Status seit 17. September 2026: Die Umsetzung beginnt erst nach allen höher
priorisierten Roadmap-Aufgaben und einer erneuten ausdrücklichen Freigabe des
Root-Vorhabens `ZM-06`. Neue Funktionen und Codeänderungen berücksichtigen
die spätere Lokalisierbarkeit an den jeweils berührten Stellen, lösen aber
keine flächige Umstellung oder Übersetzungsimplementierung aus.

Bei der späteren Umsetzung werden Datumsnamen locale-fähig; ISO-Daten,
Monatsnummern, Minutenwerte, API-Schlüssel und Fachwerte bleiben
sprachneutral. Die persönliche oder organisationsweite Ausgabelocale wird
app-lokal entschieden und für Abrechnungen reproduzierbar gespeichert.

## Marktanalyse 2026-12-06 (Quelle: Parent docs/market-analysis/, siehe roadmap-empfehlungen.md, produkte/brstunden.md, review-2026-12-06.md)

### MKT-BRS-01 – Zertifikats-PR #1544 mergen und Store-Upload nach Freigabe durch Simon

Zertifikats-PR #1544 mergen und den Store-Upload nach Freigabe durch Simon durchführen; ab dem ersten Store-Release greift ADR 0005 — die Production-Pflichten (keine Breaking Changes) deshalb früh kommunizieren. Begründung: Die Nischenlücke BR-Stunden-Software und die BAG-Relevanz für freigestellte BR begründen den P1-Store-Release (Parent `docs/market-analysis/roadmap-empfehlungen.md` §1, `docs/market-analysis/produkte/brstunden.md`).
Status: offen. Stand 08.12.2026: PR #1544 gemerged (2026-12-08T13:29:27Z), crt verifiziert (SHA-256 `37691582…d9c6`); Kandidat `nc35-rc20261208-01` aus HEAD `c505a90` in DDEV signiert + verifiziert inkl. Negativtest (signiertes Archiv SHA-256 `c6db4a7d…05ca`, 375 Dateien). **Erledigt 2026-12-08:** App-Registrierung `POST /api/v1/apps` HTTP 201, Store-Release 0.4.4 `POST /api/v1/apps/releases` HTTP 201; Store-Seite listet 0.4.4. Ab jetzt Production (ADR 0005). Details: `docs/store-readiness.md`.

### MKT-BRS-02 – Nischenpositionierung BR-Stundenerfassung dokumentieren

Die Nischenpositionierung von brstunden dokumentieren: keine dedizierte BR-Stunden-Software am Markt, BAG-Relevanz für freigestellte Betriebsratsmitglieder. Begründung: Der Marktscan belegt die echte Lücke gegenüber BR-SaaS (BRbase, humbee) und kostenlosen Gewerkschafts-Tools (Parent `docs/market-analysis/roadmap-empfehlungen.md` §4, `docs/market-analysis/produkte/brstunden.md`).
Status: dokumentiert 2026-12-06 in `docs/manual/HANDBUCH.md` (Einleitung).
