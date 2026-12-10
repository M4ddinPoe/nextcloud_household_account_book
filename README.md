# Haushaltsbuch für Nextcloud

Ein Haushaltsbuch als Nextcloud-App (App-Id `household_account_book`): Fixkosten und variable Ausgaben eines
Haushalts erfassen, gemeinsame Ausgaben aufteilen und auswerten. Die Oberfläche gibt es auf Deutsch und Englisch.

## Funktionen

- **Haushaltsbücher mit Mitgliedern:** Nextcloud-Benutzer oder Mitglieder ohne Konto. Wer ein Haushaltsbuch anlegt,
  ist dessen Admin. Alle Mitglieder dürfen lesen, bearbeiten dürfen Admins alles und andere Mitglieder ihre eigenen
  Einträge.
- **Fixkosten:** Einnahmen sowie monatliche, quartalsweise und jährliche Ausgaben, je Mitglied oder gemeinsam, mit
  Zusammenfassung pro Monat.
- **Variable Kosten:** Ausgaben mit Zahler und gleichmäßiger oder prozentualer Aufteilung. Der aktuelle Stand zeigt, wer
  wem wie viel schuldet. Die Liste lässt sich nach Woche, Monat oder Jahr filtern.
- **Kassenbons erfassen:** Foto aufnehmen oder ein Bild aus der Nextcloud wählen. Datum, Betrag und Geschäft werden
  automatisch gelesen und lassen sich vor dem Speichern neben dem Bon prüfen. Gelesen wird mit der KI von Nextcloud,
  wenn eine eingerichtet ist (siehe [KI für Kassenbons einrichten](#ki-für-kassenbons-einrichten)), sonst mit
  [tesseract.js](https://tesseract.projectnaptha.com/) direkt im Browser. Der Bon wird nicht gespeichert.
- **Kategorien:** beliebig tief verschachtelt, mit Icons und sortierbar. Neue Haushaltsbücher bekommen
  Standardkategorien in der Sprache des Erstellers.
- **Dashboard:** Kosten pro Monat, pro Kategorie und als Kreisdiagramme, mit Filtern.
- **Import und Export:** eigenes JSON-Format sowie Import von CSV-Exporten aus Cospend.
- **REST-API** (OCS) für Clients wie eine Android-App, beschrieben in [`docs/api.md`](docs/api.md).

## Voraussetzungen

- Nextcloud 34 oder 35
- PHP 8.2 oder neuer mit der Erweiterung `intl`

## How to Install

### Paket installieren

1. Paket bauen (siehe [How to Build](#how-to-build)) oder ein fertiges `household_account_book-<version>.tar.gz`
   verwenden.
2. Paket in den App-Ordner der Nextcloud entpacken, üblicherweise `apps/` oder `custom_apps/`:

   ```bash
   tar -xzf household_account_book-<version>.tar.gz -C /var/www/nextcloud/custom_apps
   chown -R www-data:www-data /var/www/nextcloud/custom_apps/household_account_book
   ```

3. App aktivieren, entweder unter *Apps → Deaktivierte Apps* oder per `occ`:

   ```bash
   sudo -u www-data php occ app:enable household_account_book
   ```

Danach steht „Haushaltsbuch“ im App-Menü. Beim ersten Öffnen legst du ein Haushaltsbuch an.

**Aktualisieren:** Den alten Ordner `household_account_book` durch den neuen ersetzen und `occ upgrade` ausführen.
Die Datenbank-Migrationen laufen dabei automatisch.

### KI für Kassenbons einrichten

Ohne weitere Einrichtung liest die App Kassenbons mit tesseract.js im Browser. Das klappt bei glatten, gut
ausgeleuchteten Bons, scheitert aber oft an zerknitterten Bons oder schrägen Fotos. Deutlich zuverlässiger ist die KI
von Nextcloud. Die App nutzt sie automatisch, sobald ein Admin sie eingerichtet hat. Dann wird das Foto an den
gewählten KI-Anbieter geschickt.

Welche Texterkennung einen Bon gelesen hat, zeigt der Prüfdialog unter dem Formular an, bei Bedarf auch, warum der
Browser einspringen musste.

#### 1. Hintergrundjobs zügig abarbeiten

Nextcloud führt KI-Aufgaben als Hintergrundjobs aus. Die App wartet höchstens 2 Minuten auf das Ergebnis, danach liest
der Browser. Im Modus „AJAX“ bleiben die Aufgaben meist zu lange liegen.

- Unter *Verwaltungseinstellungen → Grundeinstellungen → Hintergrund-Aufgaben* **Cron** wählen und den Cronjob
  einrichten, wie es die [Nextcloud-Dokumentation](https://docs.nextcloud.com/server/latest/admin_manual/configuration_server/background_jobs_configuration.html)
  beschreibt.
- Empfohlen ist zusätzlich ein dauerhaft laufender Worker für KI-Aufgaben, sonst wartet jede Aufgabe auf den nächsten
  Cron-Lauf (bis zu 5 Minuten):

  ```bash
  sudo -u www-data php occ background-job:worker 'OC\TaskProcessing\SynchronousBackgroundJob'
  ```

  Für den Dauerbetrieb eignet sich ein systemd-Dienst, z. B. `/etc/systemd/system/nextcloud-ai-worker.service`:

  ```ini
  [Unit]
  Description=Nextcloud KI-Worker
  After=network.target

  [Service]
  User=www-data
  ExecStart=/usr/bin/php /var/www/nextcloud/occ background-job:worker -t 60 'OC\TaskProcessing\SynchronousBackgroundJob'
  Restart=always

  [Install]
  WantedBy=multi-user.target
  ```

  ```bash
  sudo systemctl enable --now nextcloud-ai-worker
  ```

  Mit `-t 60` beendet sich der Worker nach einer Minute und wird von systemd neu gestartet. So lädt er
  Konfigurationsänderungen regelmäßig neu.

#### 2. KI-Integration installieren

Installiere unter *Apps* die Apps **OpenAI and LocalAI integration** (`integration_openai`) und **Assistant**. Die
Integration warnt, wenn Assistant fehlt.

Ihre Einstellungen findest du unter *Verwaltungseinstellungen → Künstliche Intelligenz* (je nach Version auch
*Assistent*, Adresse `/settings/admin/ai`) im Abschnitt **OpenAI and LocalAI integration**.

Die App braucht den Aufgabentyp **Bilder analysieren** (`core:analyze-images`). Gibt es den nicht, nutzt sie die
Texterkennung (OCR) von Nextcloud, falls ein Anbieter sie bereitstellt. Für die Integration gilt:

- Mit **OpenAI** ist „Bilder analysieren“ automatisch verfügbar.
- Mit **jedem anderen Anbieter** musst du unter *Select enabled features* den Punkt **Analyze image provider**
  einschalten.
- Als *Default completion model* brauchst du ein Modell, das Bilder verarbeiten kann. Die Integration nutzt für die
  Bildanalyse dieses Modell, ein reines Textmodell liest keine Bons.

Gibt es mehrere Anbieter für „Bilder analysieren“, legst du auf derselben Einstellungsseite fest, welcher genutzt wird.

#### Mistral

Getestet mit Integration 4.5.2 und Nextcloud 34.

| Einstellung            | Wert                                                                                   |
|------------------------|----------------------------------------------------------------------------------------|
| Service URL            | `https://api.mistral.ai/v1`                                                            |
| Service name           | `Mistral` (optional; erscheint so im Hinweis des Prüfdialogs, sonst steht dort „LocalAI“) |
| Authentication method  | API key                                                                                |
| API key                | Schlüssel aus der [Mistral-Konsole](https://console.mistral.ai/) unter *API Keys*      |
| Default completion model | `mistral-small-latest` (kann Bilder lesen; `mistral-medium-latest` geht auch)       |
| Select enabled features | **Analyze image provider** einschalten                                                |

Modelle wie `codestral-latest` oder `open-mistral-nemo` können keine Bilder lesen.

#### OpenAI (ChatGPT)

Nicht selbst getestet; die Werte folgen dem Quellcode der Integration.

| Einstellung            | Wert                                                                                   |
|------------------------|----------------------------------------------------------------------------------------|
| Service URL            | leer lassen                                                                            |
| API key                | Schlüssel von [platform.openai.com](https://platform.openai.com/api-keys)              |
| Default completion model | ein Modell mit Bildverarbeitung, z. B. `gpt-4o-mini`                                 |

Ein ChatGPT-Abo (Plus, Pro) enthält keinen API-Zugang. Die API wird bei OpenAI separat nach Verbrauch abgerechnet.

#### Andere Anbieter mit OpenAI-kompatibler API

Die Integration funktioniert mit jedem Dienst, der die OpenAI-API nachbildet. Eingerichtet wird wie bei Mistral:
Service URL, Service name, API key, ein Modell mit Bildverarbeitung und **Analyze image provider** einschalten. Die
folgenden Adressen stammen aus der Dokumentation der Anbieter und sind nicht mit dieser App getestet:

| Anbieter                | Service URL                                              | Beispiel für ein Modell mit Bildverarbeitung |
|-------------------------|----------------------------------------------------------|----------------------------------------------|
| IONOS AI Model Hub      | `https://openai.inference.de-txl.ionos.com/v1`           | laut Modellliste von IONOS                   |
| Google Gemini           | `https://generativelanguage.googleapis.com/v1beta/openai` | `gemini-2.5-flash`                          |
| Ollama (eigener Server) | `http://<server>:11434/v1`, API-Schlüssel beliebig       | `qwen2.5vl`, `llava`                         |
| LocalAI (eigener Server)| `http://<server>:8080/v1`                                | ein installiertes Vision-Modell              |

Lokale Modelle ohne Grafikkarte sind für Bilder oft zu langsam: Braucht die Antwort länger als 2 Minuten, liest der
Browser den Bon.

#### Prüfen und Fehlersuche

- Nach dem Speichern der Einstellungen bietet die App die KI an, ein Neuladen der Seite genügt. Der Prüfdialog sollte
  dann „Gelesen von der KI von Nextcloud (…)“ anzeigen.
- *„… weil in Nextcloud keine KI zum Lesen von Kassenbons eingerichtet ist“:* „Analyze image provider“ ist nicht
  eingeschaltet, oder die Integration ist deaktiviert.
- *„… weil die KI von Nextcloud nicht innerhalb von 2 Minuten geantwortet hat“:* Es läuft kein Worker oder Cron, oder
  der Anbieter ist zu langsam.
- *„… weil die Antwort der KI von Nextcloud weder Datum noch Betrag enthielt“:* Die Antwort lässt sich im Dialog
  aufklappen. Häufig kann das gewählte Modell keine Bilder lesen.
- *„… weil die KI von Nextcloud einen Fehler gemeldet hat“:* Details stehen im Nextcloud-Log
  (*Verwaltungseinstellungen → Protokollierung*), z. B. ein ungültiger API-Schlüssel.
- Offene KI-Aufgaben listet `occ taskprocessing:task:list --appId=household_account_book`.

## How to Build

Benötigt werden PHP 8.2 oder neuer mit Composer sowie Node.js 22 oder neuer mit npm 10 oder neuer.

```bash
git clone https://github.com/M4ddinPoe/nextcloud_household_account_book.git
cd nextcloud_household_account_book
composer install
npm ci
npm run build
```

Das gebaute Frontend liegt danach in `js/`.

**Installierbares Paket bauen:**

```bash
./package.sh
```

Das Skript baut das Frontend und packt nur die Laufzeit-Ordner (`appinfo`, `lib`, `templates`, `img`, `js`, `l10n`) nach
`build/household_account_book-<version>.tar.gz`. Die Version stammt aus `appinfo/info.xml`.

### Entwicklung

- Für die Entwicklung den Projektordner in `custom_apps/` einer Nextcloud-Testinstanz einbinden, z. B. per Symlink
  oder Bind-Mount, und die App aktivieren.
- `npm run dev` baut das Frontend bei jeder Änderung neu.
- `./verify.sh` ist das Qualitäts-Gate: Code-Style, Psalm, PHPMD, PHPUnit, ESLint, Stylelint, Übersetzungen, Build und
  Vitest. Eine Änderung ist erst fertig, wenn es grün ist.
- Texte stehen im Quellcode auf Englisch. Die deutsche Übersetzung wird in `l10n/de.json` gepflegt und mit
  `npm run l10n:build` in die übrigen Dateien übernommen.
- `composer run openapi` erzeugt `openapi.json` aus den OCS-Controllern neu.

Architektur und Regeln für Beiträge stehen in [`CLAUDE.md`](CLAUDE.md).

## Lizenz

AGPL, siehe `appinfo/info.xml`.
