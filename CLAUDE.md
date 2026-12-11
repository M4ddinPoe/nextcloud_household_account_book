# CLAUDE.md

Haushaltsbuch-App als Nextcloud-App (App-Id: `household_account_book`).
Backend in PHP auf Basis des Nextcloud App Frameworks (OCP), Frontend in Vue 3 mit `@nextcloud/vue`.

## Arbeitsweise

- **Bei unklaren Anforderungen nachfragen statt raten.** Lieber eine kurze Rückfrage als eine falsche Annahme im Code.
- **Jedes Feature in einem eigenen Branch:** `feature/<kurze-beschreibung>` (z. B. `feature/buchungen-anlegen`), Bugfixes in `fix/<beschreibung>`. Nie direkt auf `main` entwickeln.
- **Sinnvoll committen:** kleine, in sich geschlossene Commits mit aussagekräftiger Nachricht im Imperativ (z. B. `Kategorie-Mapper hinzufügen`). Ein Commit soll einen logischen Schritt enthalten und den Build nicht brechen.
- **Regelmäßig pushen:** nach jedem abgeschlossenen Teilschritt `git push -u origin <branch>`.
- **Tests gehören zu jedem Feature:** neue Logik wird mit Unit-Tests abgedeckt, Controller/Mapper zusätzlich mit Integrationstests, wo sinnvoll.
- **Am Ende jeder Entwicklung `./verify.sh` ausführen.** Ein Feature ist erst fertig, wenn `verify.sh` grün ist. Fehler beheben, nicht Regeln abschalten.

## Clean-Code-Regeln

- Eindeutige, sprechende Namen statt erklärender Kommentare. Keine Abkürzungen außer etablierten (`Id`, `Url`).
- Eine Verantwortung pro Klasse, ein Typ pro Datei, Dateiname = Typname (PSR-4).
- Methoden/Funktionen: höchstens 30 Zeilen bzw. 20 Anweisungen, zyklomatische Komplexität höchstens 10.
  Ziel ist deutlich darunter, idealerweise unter 15 Zeilen.
- Quelldateien unter `lib/` und `src/`: höchstens 200 Zeilen (geprüft durch `CodeSizeTest`).
  Zu große Klassen/Komponenten aufteilen, nicht die Grenze umgehen.
- Keine Regel-Unterdrückungen (`@SuppressWarnings`, `eslint-disable`, `@psalm-suppress`) ohne Rückfrage.

Durchsetzung der Regeln:

| Regel                         | PHP (`lib/`)                                      | JS/Vue (`src/`)                          |
|-------------------------------|---------------------------------------------------|------------------------------------------|
| Methodenlänge ≤ 30 Zeilen     | PHPMD `ExcessiveMethodLength` (minimum 30)        | ESLint `max-lines-per-function: 30`      |
| ≤ 20 Anweisungen              | –  (Review)                                        | ESLint `max-statements: 20`              |
| Zyklomatische Komplexität ≤ 10| PHPMD `CyclomaticComplexity` (reportLevel 10)     | ESLint `complexity: 10`                  |
| Datei ≤ 200 Zeilen            | `tests/Unit/CodeSizeTest.php`                     | ESLint `max-lines: 200` + `CodeSizeTest` |
| Code Style                    | PHP-CS-Fixer mit `nextcloud/coding-standard`      | `@nextcloud/eslint-config`, Stylelint    |
| Statische Analyse             | Psalm (mit `nextcloud/ocp`)                       | ESLint                                   |

## Architektur

Standard-Aufbau einer Nextcloud-App, Schichten strikt getrennt:

```
appinfo/
  info.xml                 App-Metadaten, Nextcloud-Versionsbereich, Navigation
  routes.php               (nur falls nötig; bevorzugt Routen-Attribute an Controllern)
lib/
  AppInfo/Application.php  Bootstrap, DI-Registrierung
  Controller/              Dünne HTTP-Schicht: Request validieren, Service aufrufen, JSONResponse
  Service/                 Fachlogik, keine HTTP- oder SQL-Details
  Db/                      Entities (extends Entity) und Mapper (extends QBMapper)
  Migration/               Datenbank-Migrationen (VersionXXXXDateYYYYMMDD...)
  Exception/               Fachliche Exceptions (z. B. BookingNotFoundException)
src/
  main.js                  Einstiegspunkt
  App.vue
  views/                   Seiten (eine pro Route)
  components/              Wiederverwendbare Komponenten
  router.js, routeNames.js Routen (Hash-History) und ihre Namen
  store/                   Pinia-Stores
  services/                API-Clients (axios über @nextcloud/axios)
  models/                  Reine Logik ohne Vue (Berechnungen, Rechte, Umwandlungen), gut testbar
  test/                    Hilfen für Vitest-Tests
templates/
  main.php                 Mount-Point für das Frontend
l10n/
  de.json                  Gepflegte deutsche Übersetzung (Quelle)
  de.js, de_DE.*           Daraus erzeugt mit `npm run l10n:build`, nicht von Hand ändern
scripts/                   Node-Skripte für die Entwicklung (z. B. l10n.mjs)
tests/
  Unit/                    PHPUnit Unit-Tests (spiegeln die Struktur von lib/)
  Integration/             PHPUnit-Tests gegen eine Nextcloud-Instanz
src/**/*.spec.js           Vitest-Tests für Frontend-Logik
verify.sh
package.sh                 Baut das installierbare Paket; neue Laufzeit-Ordner dort in RUNTIME_PATHS eintragen
```

Regeln für die Schichten:

- **Controller** enthalten keine Fachlogik und keine Datenbankzugriffe. Rückgabe über `JSONResponse`/`DataResponse`.
- **Services** kapseln Fachlogik und kennen nur Mapper und Entities. Abhängigkeiten per Konstruktor-Injection.
- **Mapper** sind die einzige Stelle mit SQL (`IQueryBuilder`).
- **Zugriff** auf ein Haushaltsbuch prüft der Service über `ProjectAccess`: lesen dürfen alle Mitglieder, bearbeiten Admins alles und andere Mitglieder nur eigene Einträge.
- **REST-API für Clients** (Android-App): OCS-Controller (`*OcsController`, `#[ApiRoute]`) unter `/api/v1/…`,
  getrennt von den Web-Controllern (`*ApiController`, `#[FrontpageRoute]`). Anmeldung nur über Nextcloud
  (App-Passwort, Login Flow v2, Single Sign-On), kein eigenes Token. Rückgaben als Arrays mit den Psalm-Typen aus
  `ResponseDefinitions`; `openapi.json` daraus mit `composer run openapi` erzeugen. Routen-URLs als String-Literal,
  weil openapi-extractor keine Konstanten auflöst. Doku: `docs/api.md`.
- Nur öffentliche Nextcloud-API (`OCP\…`) verwenden, nie interne Klassen (`OC\…`).
- **Keine Foreign Keys.** Wer Haushaltsbücher, Mitglieder oder Kategorien löscht, räumt abhängige Daten (`hab_members`,
  `hab_fixed_entries`, `hab_categories`) im Service in derselben Transaktion mit auf. Verweise eines Eintrags auf ein
  gelöschtes Mitglied oder eine gelöschte Kategorie werden auf NULL gesetzt, der Eintrag bleibt erhalten.
  Ausnahme variable Ausgaben (`hab_expenses`, `hab_expense_shares`): Ein Mitglied, das Ausgaben bezahlt hat oder an
  ihnen beteiligt ist, wird nicht entfernt, die Entfernung wird abgelehnt. Bewusste Entscheidung: Ein NULL-Verweis
  würde die Salden der übrigen Mitglieder nachträglich verschieben. Die Prüfung ist wie die Eindeutigkeit applikatorisch
  (ohne Sperre), parallel angelegte Ausgaben während einer Entfernung sind bei Haushaltsbüchern unwahrscheinlich.
- **Geldbeträge** werden als Ganzzahl in Cent gespeichert und berechnet, nie als Float. Umrechnungen (Quartal/Jahr → Monat)
  summieren zuerst in Cent und runden dann einmal auf ganze Cent. Formatierung erst im Frontend.
- **Eindeutigkeit** (Mitgliedsnamen, Kategorienamen pro Ebene) prüft der Service vor dem Speichern, ohne Unique-Index.
  Bewusste Entscheidung: Top-Level-Kategorien haben `parent_id` NULL, das ein Unique-Index nicht vergleicht, und
  Änderungen macht nur der Admin eines Haushaltsbuchs, parallele Duplikate sind daher unwahrscheinlich.
- Datenbanktabellen mit Präfix `hab_` (Nextcloud-Limit für Tabellennamen beachten).
- **Mehrsprachigkeit (Englisch, Deutsch):** Quelltexte sind Englisch. Alle sichtbaren Texte laufen über
  `t(APP_ID, '…')`/`n(APP_ID, …)` im Frontend bzw. `$this->l10n->t('…')` im Backend, mit String-Literal als Text,
  damit `npm run l10n:check` sie findet. Mengenabhängige Texte immer mit `n()` statt `{count}`.
- Neue oder geänderte Texte in `l10n/de.json` übersetzen (Anrede „du“, gilt auch für `de_DE`) und
  `npm run l10n:build` ausführen. `verify.sh` meldet fehlende, unbenutzte und veraltete Übersetzungen.
- **Standardkategorien** stehen englisch in `DefaultCategories` und werden beim Anlegen eines Haushaltsbuchs
  in der Sprache des Erstellers gespeichert. Danach sind sie normale Daten und werden nicht mehr übersetzt.

## Tests

- PHP: PHPUnit, Testklasse heißt `<KlasseUnterTest>Test`, gleiche Ordnerstruktur wie in `lib/`.
- Abhängigkeiten in Unit-Tests mocken (`$this->createMock(...)`), keine echte Datenbank.
- Testnamen beschreiben das Verhalten: `testCreateBookingRejectsNegativeAmount`.
- Frontend: Vitest + `@vue/test-utils` für Stores, Services und Komponenten mit Logik.
- Für jeden behobenen Bug zuerst einen fehlschlagenden Test schreiben.

## verify.sh

`./verify.sh` ist der einzige Qualitäts-Gate und muss vor jedem Abschluss laufen. Es bricht beim ersten Fehler ab (`set -euo pipefail`) und führt aus:

1. `composer install` und `npm ci`
2. PHP-Syntax-Check (`php -l`) und `composer run cs:check` (PHP-CS-Fixer, Dry-Run)
3. `composer run psalm`
4. `composer run phpmd` (Methodenlänge, Komplexität) und Abgleich von `openapi.json` mit den OCS-Controllern
5. `composer run test:unit` (PHPUnit inkl. `CodeSizeTest`)
6. `npm run lint` (ESLint + Stylelint)
7. `npm run l10n:check` (Übersetzungen vollständig und aktuell)
8. `npm run build` (Vite-Produktionsbuild)
9. `npm run test` (Vitest)

Neue Prüfungen werden in `verify.sh` ergänzt, nicht nur lokal ausgeführt.

Bekannte Abweichungen wegen lokal PHP 8.6 (neuer als von den Werkzeugen unterstützt):
- `.php-cs-fixer.dist.php` erlaubt mit `setUnsupportedPhpVersionAllowed(true)` den Lauf unter PHP 8.6.
- Das Composer-Skript `phpmd` läuft mit `error_reporting=E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED & ~E_NOTICE & ~E_USER_NOTICE`,
  weil PHPMDs Abhängigkeit pdepend unter 8.6 Deprecations und Notices ausgibt. Regelverstöße meldet PHPMD weiterhin.
  Den Wert nicht weiter lockern; sobald PHPMD/pdepend PHP 8.6 unterstützen, wieder entfernen.

## Nützliche Befehle

```bash
./verify.sh                 # alles bauen, prüfen, testen
./package.sh                # Nextcloud-Paket nach build/<app-id>-<version>.tar.gz bauen
composer run cs:fix         # PHP-Code-Style automatisch korrigieren
composer run openapi        # openapi.json aus den OCS-Controllern erzeugen
npm run lint:fix            # ESLint-Fehler automatisch korrigieren
npm run dev                 # Frontend im Watch-Modus bauen
npm run l10n:build          # Übersetzungsdateien aus l10n/de.json erzeugen
```
## Git-Workflow
- Neue Features immer auf eigenem Branch `feature/<kurzname>`, nie direkt auf main.
- Nach Fertigstellung: Tests ausführen, committen, pushen und mit
  `gh pr create --fill` einen Pull Request öffnen.
- Nicht selbst mergen – das Review läuft automatisch.
