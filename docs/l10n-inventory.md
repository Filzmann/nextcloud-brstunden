# L10N-Inventar – BR-Stunden (`brstunden`)

Stand: migriert und fachlich fertiggestellt (ZM-06/BRS-L10N). Quellsprache ist
Deutsch (Suite-Konvention); sichtbare Texte sind mit `IL10N::t()` bzw.
`window.t('brstunden', …)` markiert; die Kataloge `l10n/en.json`/`en.js` und
`l10n/en_GB.json`/`en_GB.js` liefern Englisch. Ohne Katalogeintrag greift der
deutsche Quelltext. Monats- und Datumsnamen sind über `LocaleService`
locale-fähig (intl, Fallback deutsch); ISO-Daten, Monatsnummern, Minutenwerte,
API-Schlüssel und Fachwerte bleiben sprachneutral. Die Ausgabelocale wird
app-lokal im Admin gewählt (`output_locale`, Default „System übernehmen“) und
reproduzierbar im Dokument-Template gespeichert; die Locale-Quelle ist
serverseitig `config.php locale` (Fallback `de-DE`), clientseitig
`OC.getLocale()`.

`tests/Ui/L10nCatalogContractTest.php` erzwingt Katalogvollständigkeit für alle
`t()`-Schlüssel und Ausnahmetexte.
