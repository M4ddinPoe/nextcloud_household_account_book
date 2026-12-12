# REST-API (OCS, v1)

Über diese API können Clients wie die Android-App alles bearbeiten, was auch die Weboberfläche kann:
Haushaltsbücher, Mitglieder, Kategorien, Fixkosten und variable Ausgaben.

Die vollständige, maschinenlesbare Beschreibung steht in [`openapi.json`](../openapi.json). Sie wird mit
`composer run openapi` aus den OCS-Controllern erzeugt; `verify.sh` prüft, dass sie aktuell ist. Aus ihr lässt sich
z. B. mit dem OpenAPI Generator ein Kotlin-Client erzeugen.

## Basis-URL und Header

```
https://<nextcloud>/ocs/v2.php/apps/household_account_book/api/v1
```

Jede Anfrage braucht diese Header:

| Header            | Wert               | Zweck                                                          |
|-------------------|--------------------|----------------------------------------------------------------|
| `OCS-APIRequest`  | `true`             | Pflicht; ohne ihn lehnt Nextcloud die Anfrage ab (CSRF-Schutz) |
| `Accept`          | `application/json` | Antwort als JSON statt XML                                     |
| `Content-Type`    | `application/json` | bei `POST` und `PUT`, Parameter im JSON-Body                   |

## Anmeldung

Die API kennt kein eigenes Token. Angemeldet wird immer ein Nextcloud-Benutzer, der dieselben Rechte hat wie in der
Weboberfläche: Lesen dürfen alle Mitglieder eines Haushaltsbuchs, bearbeiten darf der Admin alles und jedes andere
Mitglied nur die eigenen Einträge.

### 1. Über die installierte Nextcloud-App (Single Sign-On)

Ist die Nextcloud-Files-App auf dem Gerät installiert, nutzt die Android-App die Bibliothek
[Android-SingleSignOn](https://github.com/nextcloud/Android-SingleSignOn). Der Nutzer wählt sein Konto aus und gibt
den Zugriff in der Files-App frei; die Haushaltsbuch-App bekommt dabei kein Passwort zu sehen. Anfragen laufen über
die Files-App:

```kotlin
val request = NextcloudRequest.Builder()
    .setMethod("GET")
    .setUrl("/ocs/v2.php/apps/household_account_book/api/v1/projects")
    .setHeader(mapOf("OCS-APIRequest" to listOf("true"), "Accept" to listOf("application/json")))
    .build()
```

### 2. Per Token (Nextcloud-App-Passwort)

Das Token ist ein Nextcloud-App-Passwort. Es wird per HTTP Basic Auth mit dem Login-Namen geschickt:

```bash
curl -u "<loginName>:<appPassword>" \
  -H "OCS-APIRequest: true" -H "Accept: application/json" \
  https://<nextcloud>/ocs/v2.php/apps/household_account_book/api/v1/projects
```

Es gibt zwei Wege, an ein App-Passwort zu kommen:

- **Login Flow v2 (empfohlen):** Die App ruft `POST https://<nextcloud>/index.php/login/v2` auf und öffnet die
  zurückgegebene `login`-URL im Browser. Dort meldet sich der Nutzer an (auch mit Zwei-Faktor) und bestätigt den
  Zugriff. Währenddessen fragt die App `poll.endpoint` mit `token=<poll.token>` ab, bis sie `server`, `loginName` und
  `appPassword` erhält. Siehe
  [Nextcloud-Dokumentation zu Login Flow v2](https://docs.nextcloud.com/server/latest/developer_manual/client_apis/LoginFlow/index.html#login-flow-v2).
- **Von Hand:** Der Nutzer legt unter *Persönliche Einstellungen → Sicherheit → Geräte & Sitzungen* ein App-Passwort an
  und gibt es zusammen mit Server-Adresse und Benutzername in der App ein.

App-Passwörter lassen sich an derselben Stelle jederzeit widerrufen.

## Antwortformat

Nextcloud verpackt jede Antwort in einen OCS-Umschlag; die eigentlichen Daten stehen in `ocs.data`:

```json
{
  "ocs": {
    "meta": { "status": "ok", "statuscode": 200, "message": "OK" },
    "data": [ { "id": 7, "title": "Familie", "members": [ … ] } ]
  }
}
```

Fehler kommen mit passendem HTTP-Status. Die Meldung in `ocs.meta.message` ist in der Sprache des Nutzers und kann
direkt angezeigt werden.

| Status | Bedeutung                                                                    |
|--------|------------------------------------------------------------------------------|
| 400    | Eingabe ungültig (z. B. leerer Titel, Prozente ergeben nicht 100 %)          |
| 401    | Nicht angemeldet oder App-Passwort ungültig                                  |
| 403    | Angemeldet, aber nicht berechtigt (z. B. fremder Eintrag, nur Admin erlaubt) |
| 404    | Haushaltsbuch, Eintrag usw. nicht gefunden oder Nutzer ist kein Mitglied     |
| 412    | Header `OCS-APIRequest: true` fehlt                                          |

## Endpunkte

Alle Pfade relativ zur Basis-URL.

| Methode  | Pfad                                            | Zweck                                         |
|----------|-------------------------------------------------|-----------------------------------------------|
| `GET`    | `/projects`                                     | Haushaltsbücher des Nutzers mit Mitgliedern   |
| `POST`   | `/projects`                                     | Haushaltsbuch anlegen                         |
| `PUT`    | `/projects/{projectId}`                         | Haushaltsbuch umbenennen (Admin)              |
| `POST`   | `/projects/{projectId}/members`                 | Mitglied hinzufügen (Admin)                   |
| `DELETE` | `/projects/{projectId}/members/{memberId}`      | Mitglied entfernen (Admin)                    |
| `GET`    | `/projects/{projectId}/categories`              | Kategorien                                    |
| `POST`   | `/projects/{projectId}/categories`              | Kategorie anlegen (Admin)                     |
| `PUT`    | `/projects/{projectId}/categories/{categoryId}` | Kategorie umbenennen (Admin)                  |
| `DELETE` | `/projects/{projectId}/categories/{categoryId}` | Kategorie samt Unterkategorien löschen (Admin)|
| `POST`   | `/projects/{projectId}/categories/{categoryId}/move` | Kategorie eine Position hoch/runter (Admin) |
| `GET`    | `/projects/{projectId}/fixed-entries`           | Fixe Einnahmen und Ausgaben                   |
| `POST`   | `/projects/{projectId}/fixed-entries`           | Fixen Eintrag anlegen                         |
| `PUT`    | `/projects/{projectId}/fixed-entries/{entryId}` | Fixen Eintrag ändern                          |
| `DELETE` | `/projects/{projectId}/fixed-entries/{entryId}` | Fixen Eintrag löschen                         |
| `GET`    | `/projects/{projectId}/expenses`                | Variable Ausgaben, neueste zuerst             |
| `POST`   | `/projects/{projectId}/expenses`                | Ausgabe anlegen                               |
| `PUT`    | `/projects/{projectId}/expenses/{expenseId}`    | Ausgabe ändern                                |
| `DELETE` | `/projects/{projectId}/expenses/{expenseId}`    | Ausgabe löschen                               |

Parameter und Antwortfelder beschreibt `openapi.json` im Detail. Wichtig für Clients:

- **Beträge** sind Ganzzahlen in Cent (`amountCents`), nie Gleitkommazahlen.
- **Datum** einer Ausgabe im Format `YYYY-MM-DD`.
- **Aufteilung** einer variablen oder fixen Ausgabe: `splitMode` ist `equal` oder `percentage`. Bei `percentage`
  trägt jeder Eintrag in `shares` `basisPoints` (10000 = 100 %), die zusammen 10000 ergeben müssen.
- **Reihenfolge** der Kategorien: `GET …/categories` liefert sie sortiert. `sortOrder` gibt die Position unter den
  Geschwistern an (gleiche `parentId`). `…/move` mit `{"direction": "up"}` oder `"down"` verschiebt eine Kategorie
  innerhalb ihrer Ebene und gibt alle Kategorien in neuer Reihenfolge zurück.
- **Typ** eines fixen Eintrags: `income`, `monthly_expense`, `quarterly_expense` oder `yearly_expense`.
  `payerMemberId` ist das Mitglied, das die Ausgabe bezahlt oder die Einnahme bekommt; `null` heißt ganzer Haushalt
  (nur bei Altdaten oder nach dem Entfernen eines Mitglieds). Fixe Ausgaben brauchen `splitMode` und `shares` wie
  variable Ausgaben, bei Einnahmen sind `splitMode` `null` und `shares` leer.
- **Mitglieder** sind Nextcloud-Nutzer (`{"type": "user", "userId": "bob"}`) oder eigene Mitglieder ohne Konto
  (`{"type": "custom", "displayName": "Oma"}`).

Nextcloud-Nutzer zum Hinzufügen findet die App über die Core-API
`GET /ocs/v2.php/core/autocomplete/get?search=<Text>&itemType=%20&itemId=%20&shareTypes[]=0`.

## Versionierung

Inkompatible Änderungen (Felder entfernen oder umbenennen, Bedeutung ändern) bekommen einen neuen Pfad `/api/v2`;
`/api/v1` bleibt dann bestehen, bis die Android-App umgestellt ist. Neue Felder und Endpunkte kommen ohne neue Version
hinzu, Clients müssen unbekannte Felder ignorieren.
