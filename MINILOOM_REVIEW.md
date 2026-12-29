# MiniLoom – Architektur- und Qualitätsreview

**Stand:** 14. Oktober 2026 · **Quellstand:** `53e32135365ab439dd663983c2e3a3a79db3d451`  
**Auftrag:** Analyse der vorhandenen Library; keine Umsetzung. Diese Markdown-Datei ist die einzige Änderung am Projekt.

**Navigation:** [Executive Summary](#1-executive-summary) · [Architektur](#2-architekturübersicht) · [Technische Analyse](#3-technische-analyse) · [Quick Wins](#4-quick-wins) · [Qualitätsverbesserungen](#5-architektur--und-qualitätsverbesserungen) · [Performance](#6-performance-optimierungen) · [Erweiterungen](#7-erweiterungspotenziale) · [Technische Schulden](#8-technische-schulden) · [Roadmap](#9-roadmap)

## 1. Executive Summary

MiniLoom hat eine gut erkennbare und für kleine Projekte passende Grundidee: direkt nutzbare PHP-Bausteine, keine verpflichtenden Laufzeitpakete, explizite Registrierung und eine überschaubare Codebasis. Diese Richtung sollte erhalten bleiben. Ein Austausch gegen eine Framework-Architektur würde die wichtigsten Probleme nicht besser lösen als gezielte Korrekturen.

Der aktuelle Stand ist allerdings **eine persönliche Prototyping-Werkzeugbibliothek mit unterschiedlich reifen Komponenten**, keine durchgehend verlässliche Basis für öffentlich erreichbare Anwendungen. Diese Einschätzung passt zur Selbsteinordnung in der README. Die wesentlichen Hindernisse sind nicht fehlende Framework-Funktionen, sondern Fehler in vorhandenen Kernfunktionen und fehlende Absicherung ihrer Zusammenspielwege.

### Zielerfüllung

| Designziel | Bewertung der tatsächlich vorhandenen Umsetzung |
|---|---|
| Unabhängigkeit | Stark: keine externen PHP-Laufzeitpakete. Einschränkung: MySQL-Extension ist auch für reine HTML-/SQLite-Nutzung verpflichtend; optionale Funktions-Extensions sind teilweise undokumentiert. |
| Leichtgewichtigkeit | Gute Grundlage: Composer-Autoloading, keine automatische Modul-Erkennung, exakte Routen in einer Map, einfache native PHP-Templates. Keine belastbaren Webbenchmarks vorhanden. |
| Developer Experience | Uneinheitlich: kurze CRUD- und Routing-APIs, aber nicht funktionierendes HTTP-Autoloading, inkonsistente Regelkonstanten, implizite Action-Sichtbarkeit und kaum Einstiegshilfen. |
| Wartbarkeit | Verständliche Ordnerstruktur und weitgehend konsistenter Stil. Statische Zustände, mutable gemeinsame Repositories und mehrere ungesicherte Modulpfade erhöhen den Pflegeaufwand. |
| Performance | Wenig allgemeiner Overhead zu erwarten; konkret unnötige Konfigurationsabfragen, wiederholtes Laden leerer Beziehungen und Wiederverbindungen vorhanden. Keine Aussage über reale Antwortzeiten möglich. |
| Flexibilität | Core-Bausteine lassen sich unabhängig einsetzen. Controller-Vererbung, globale Verbindungen, integerbasierte IDs und faktisch MySQL-spezifische Module schränken einige Nutzungspfade ein. |
| Modernes PHP | Sinnvolle Typen, Enums und Property Promotion vorhanden. Der Composer-Vertrag erlaubt trotzdem PHP 8.0, auf dem Enums nicht funktionieren. Zwei Deprecations unter PHP 8.5 sind nachgewiesen. |
| Schöne Ergebnisse | Native PHP-/HTML-Templates ermöglichen beliebige Gestaltung. UI-Komponenten, Layoutsystem, CSS-/JS-Assets und responsive Beispiele werden bisher nicht bereitgestellt. |

### Größte Stärken

- Keine Laufzeitabhängigkeiten von anderen PHP-Paketen; insgesamt 76 PHP-Quelldateien mit 9.432 Zeilen einschließlich Kommentaren.
- Gute fachliche Gliederung: Core unter `Controlling`, `Data`, `Routing`, `Helper` usw.; spezifischere Funktionen unter `Modules`.
- Native PHP-Templates, PDO und Callbacks halten die technische Grundlage verständlich.
- Prepared Statements schützen Werte im regulären Repository-Pfad; das muss nicht durch ein anderes Datenzugriffssystem ersetzt werden.
- `IModule` und `IJobWorker` definieren konkrete Erweiterungspunkte ohne große Infrastruktur.
- Vorhandene Tests, PHPStan Level 8 und ein Coding-Standard sind eine brauchbare Basis für gezielte Stabilisierung.

### Größte Schwächen und Risiken

1. **Datenverlust:** `whereIn('id', [])->delete()` löscht ohne WHERE-Bedingung sämtliche Zeilen. Nachweis in einer isolierten In-Memory-Datenbank, siehe **ML-003**.
2. **Sicherheitsgrenzen:** Renderer-Daten können den auszuführenden Templatepfad beziehungsweise PHP-Templateinhalt überschreiben; öffentliche Actions umgehen Middleware; komplexe Beziehungen interpolieren Daten direkt in SQL; GCM akzeptiert verkürzte Tags. Voraussetzungen stehen in **ML-005, ML-013, ML-018, ML-020**.
3. **Kern-API-Ausfälle:** HTTP-Controller ist über normales PSR-4 nicht zuverlässig verfügbar; `findOneById()` erzeugt falsche Daten; benannte Model-Verbindungen werden ignoriert; wiederholte Feldbedingungen erzeugen ungültiges SQL.
4. **Module funktionieren nicht durchgängig:** Die Job-View wird vom SQL-Dateiexecutor übersprungen, Job-JSON-Getter liefern falsche Typen, Migrationsidentitäten sind inkonsistent und Konfigurationsschemas werden unvollständig beziehungsweise falsch angewendet.
5. **Grüne Checks vermitteln zu viel Sicherheit:** 162 vorhandene Tests bestehen, PHPStan findet keine Fehler; viele der genannten Pfade haben aber überhaupt keine entsprechenden Verhaltenstests.

**Empfehlung:** Zunächst Bugs und Sicherheitsgrenzen korrigieren und durch kleine Regressionstests absichern. Anschließend Zustandsverwaltung und API-Verträge vereinfachen, dann messbare Performanceverbesserungen und Dokumentation. Neue Funktionen erst anhand realer Nutzung priorisieren. Ein DI-Container, neuer Event Bus, anderes ORM oder Frontend-Framework ist dafür nicht erforderlich.

## 2. Architekturübersicht

### 2.1 Umfang und Orientierung

Untersucht wurden sämtliche 76 PHP-Dateien unter `src`, 26 PHP-Dateien unter `tests` einschließlich Testhilfen und Templatefixture, drei Modulmigrationen, die SQL-Testfixture, Composer-Metadaten, README-Dateien, CI-Workflow, PHPStan-/PHPCS-Konfiguration und `.gitignore`. Die PNG-Testdatei dient ausschließlich als Eingabefixture. `vendor` wurde zur Bestimmung und Ausführung der bereits installierten Werkzeuge herangezogen, nicht als eigener MiniLoom-Quellcode bewertet.

```text
composer.json                  PSR-4 und Entwicklungswerkzeuge
src/
  Routing/HTTP, Routing/CLI     Registrierung und Dispatch
  Controlling/                 Aufruf, Controller, Middleware
  ObjectHandling/              Factory, Singleton, Docblock-Injektion
  Event/                       Synchroner Mediator
  Data/                        Datenbehälter und Change Tracking
    Validation/, Filter/       Feldregeln und Transformationen
    Database/SQL/              PDO, Query Builder, Active-Record-artige Models
  Moduling/                    IModule und statische Modulregistrierung
  Modules/
    DataIntegrity/             Zeitstempel und Zustandsmarkierungen
    Migration/                 SQL-Dateien und Migrationsstatus
    GlobalConfiguration/       Sector → Section → Field
    JobManagement/             Jobs, Typen, Historie und Worker
  Helper/                      Rendering, Arrays, CSV, XML, Bilder, Tempdateien
  Security/                    HMAC, JWT-artige Tokens, OpenSSL-Verschlüsselung
tests/                         21 *Test.php-Dateien plus Hilfen/Fixtures
```

Es gibt keinen eigenen verpflichtenden Bootstrap, Front Controller, HTTP-Serveradapter oder vorgeschriebenen Anwendungsordner. Die Anwendung bindet Composer ein, registriert bei Bedarf Verbindungen, Module und Routen und startet den passenden Router. Das ist eine passende Library-Entscheidung.

### 2.2 Komponenten, APIs und Abhängigkeiten

| Komponente | Öffentliche Nutzung und Verantwortung | Wesentliche Kopplung |
|---|---|---|
| HTTP-Router | `on(HTTPVerb, path, controller, action)`, `processRequest()`; exakte Pfade und Ausgabe eines Action-Strings | `Caller`, HTTP-Header, bei XML-Fehlern `XMLConverter`, `$_SERVER` |
| CLI-Router | `on(command, controller, method)`, `processInput()`; Optionsparser und Fehlerausgabe | `Caller`, globales `argv` |
| Caller / Controller | `Caller::call()` erzeugt einen Singleton und ruft eine registrierte Methode auf | `BaseController`, Factory, Mediator; Middleware läuft über `__call()` |
| HTTP-Controller | GET/POST, Body/JSON, Header, Redirects, JSON-/XML-/Textantworten | PHP-Superglobals, native Header, Datenbehälter; Dateiname widerspricht Klassenname |
| ObjectFactory | `create()`, `singleton()`; Reflection und optionale Property-Injektion | Docblock-Parser und zwei Singleton-Speicherwege |
| Mediator | `on(event, callable)`, `trigger(event, EventArgs)` | Synchron; Singleton, keine Persistenz oder Queue |
| DataContainer | Dynamisches Schlüssel-/Wertobjekt, Fallbackzugriff, JSON | Keine DB; Magic Methods als bewusst flexible API |
| Model | Dynamische Felder, Dirty Tracking, selektive JSON-Ausgabe | Keine DB; Datenmodell nicht als Feldschema abgesichert |
| ValidationModel | `isValid()`, `getErrors()`, `filter()` | Traits; Scopes, Regelkonstanten und Callable-Ausführung |
| Connection / Manager | PDO öffnen, typisierte Wertbindung, Zeilen lesen; benannte/default Verbindung registrieren | Native PDO-Treiber; globaler Manager |
| BaseRepository | Fluent WHERE/Sortierung/Limit, CRUD, Roh-SQL und Transaktionen | Mutable Query-Zustände, eine Connection; SQL-Stringbuilder |
| ModelRepository | Zeilen in konfigurierte Modelklasse umwandeln | `BaseRepository`, Modelkonstruktoren |
| DatabaseAbstractionModel | `repository()`, `findOneById()`, `save()`, `validateAndSave()`, `delete()`, Beziehungen und Events | Validation/Filter, gemeinsame Repositories und Modelcache, Mediator |
| ModuleManager | `registerModule()`, `registerRoutes()`, `registerCommands()` | Statisches Registry; explizite `IModule`-Instanzen |
| Module | Fachliche Funktionen auf Core aufsetzen | DB-Models; Configuration/Jobs verwenden DataIntegrity, Migration liest Modulregistrierung |
| Renderer | `renderFile()`, `renderHtml()`, `interpolate()` | PHP `require`/`eval`, Output Buffering; keine andere Templateengine |
| Security | HMAC-Signaturen, Token-Packing/-Prüfung, passwortbasierte OpenSSL-Verschlüsselung | Native Hash-/OpenSSL-Funktionen, `DataContainer` |

### 2.3 Tatsächliche Ausführungspfade

```mermaid
flowchart TD
    App[Anwendung: Composer + explizite Registrierung] --> HTTP[HTTP-Router]
    App --> CLI[CLI-Router]
    App --> MM[ModuleManager]
    MM --> HTTP
    MM --> CLI
    HTTP --> Caller
    CLI --> Caller
    Caller --> Factory[ObjectFactory / Singleton]
    Factory --> Annotations[Docblock-Property-Injektion]
    Caller --> Controller[BaseController-Ableitung]
    Controller --> Magic[Geschützte Action über __call]
    Magic --> MW[Middleware]
    MW --> Action[Action]
    Controller --> Public[Öffentliche Action direkt]
    Public --> Action
    Action --> Renderer[Native Templates]
    Action --> Model[DatabaseAbstractionModel]
    Model --> Repo[ModelRepository / BaseRepository]
    Repo --> Conn[ConnectionManager / Connection / PDO]
    Model --> Mediator[Synchroner Mediator]
```

Die ungewöhnliche Nutzung geschützter Actions ist erkennbar beabsichtigt: `BaseController::__call()` kann aus dem Klassenscope geschützte Methoden aufrufen und davor Middleware ausführen. Diese Idee ist nicht wegen ihrer Ungewöhnlichkeit schlecht. Problematisch sind ihre implizite Sicherheitswirkung, fehlende Dokumentation und der abweichende Pfad öffentlicher Actions.

### 2.4 Rekonstruierte Designentscheidungen

- **Explizit statt automatischer Discovery:** Module stellen Listen bereit; die Anwendung entscheidet über Registrierung. Das spart Konventionen und Scanning.
- **Kurze statische APIs:** Globale Verbindungen, Factory, Mediator und Active-Record-artige Models verringern Anwendungsboilerplate. Der Preis ist ein impliziter Prozesslebenszyklus.
- **Flexible Datenspeicherung:** Magic Methods und Arrays ermöglichen schnelles Prototyping. Statische Analyse muss deshalb die realen Datenverträge nicht vollständig kennen.
- **Repository plus aktives Model:** SQL-Builder bleibt separat verwendbar; Models ergänzen Validierung, Speicherung, Beziehungen und Events. Das Grundprinzip ist sinnvoll, die derzeitige gemeinsame Mutable-State-Verwaltung nicht ausreichend abgesichert.
- **Native Templates:** Kein Templatecompiler oder externes UI-System. Wiederverwendung über PHP-Dateien ist möglich; Layouts und Escaping bleiben weitgehend Anwendungscode.
- **Optionale Fachmodule:** DB-Konfiguration und Jobworker sind deutlich spezieller als Core-Helpers. Sie sollen keine Voraussetzung für eine kleine Webseite werden.
- **Legacy-Kompatibilität:** `ArrayReader::getConfig()` und `StringHelper` erhalten frühere APIs. Kleine Wrapper sind vertretbar, solange sie einen dokumentierten Übergangspfad haben.

### 2.5 Grenzen zwischen Library und Anwendung

MiniLoom enthält keinen Session-, Benutzer-, Passwort-, Upload-, Berechtigungs- oder CSRF-Verwaltungsbaustein. Deshalb sind fehlende vollständige Authentifizierung, Session-Rotation oder Uploadregeln **keine nachgewiesenen Library-Sicherheitslücken**. Anwendungen müssen diese Anforderungen bei ihrer jeweiligen Funktion erfüllen. Ein optionaler CSRF-Helper oder ein sicheres Beispiel kann wiederkehrende Arbeit reduzieren; ein vollständiges Auth-System folgt daraus nicht.

Anders verhält es sich bei vorhandenen Funktionen: Middleware muss ihre dokumentierte Grenze halten, SQL-Werte dürfen nicht plötzlich im Roh-SQL landen, View-Daten dürfen den auszuführenden Code nicht umdefinieren und ein Verschlüsselungshelper muss Authentifizierungsdaten prüfen.

## 3. Technische Analyse

### 3.1 Methodik, Evidenz und Einschränkungen

**Evidenzkennzeichnung:**

- **N – Nachgewiesen:** durch konkrete Implementierung zwingend begründet und/oder isoliert reproduziert. Ein Laufzeitnachweis wird ausdrücklich genannt.
- **R – Plausibles Risiko:** Codepfad und Voraussetzungen sind bekannt; Ausmaß oder Betriebssituation wurden nicht reproduziert.
- **O – Optional:** Verbesserungsidee, keine bestehende Fehlfunktion.

**Schweregrade:** Kritisch = möglicher schwerer unmittelbarer Datenverlust; Hoch = zentrale Funktion gestört oder relevante Sicherheitsgrenze verletzt; Mittel = begrenzte Fehlfunktion, erhöhte Wartungs-/Betriebsrisiken; Niedrig = geringe direkte Auswirkungen. Bei Sicherheitsbefunden gelten immer die ausdrücklich genannten Nutzungsvoraussetzungen.

**Aufwand:** Klein ≈ bis etwa ein Arbeitstag, Mittel ≈ zwei bis fünf Arbeitstage, Groß ≈ mehr als eine Woche oder mehrere kompatibilitätsrelevante Schritte. Schätzungen umfassen fokussierte Tests und kurze Dokumentation, sind keine Zusagen. Nutzen wird relativ zu kleinen Webprojekten bewertet. Kategorien benennen den Schwerpunkt; Auswirkungen können mehrere Bereiche berühren.

Der Bericht enthält **46 Befunde: 1 Kritisch, 26 Hoch, 17 Mittel, 2 Niedrig**. Diese Anzahl umfasst gruppierte Teilprobleme, nicht 46 unabhängige Angriffswege. Die Zahl ist kein Reifegradscore; entscheidend sind betroffener Nutzungspfad, Voraussetzungen und Nutzen einer Korrektur.

#### Ausgeführte Prüfungen

| Prüfung | Ergebnis | Aussagegrenze |
|---|---|---|
| Syntaxprüfung `php -l` | 102 PHP-Dateien, 0 Syntaxfehler unter PHP 8.5.11 | Kein PHP-8.0-/8.1-Nachweis, keine Semantikprüfung |
| Vorhandene PHPUnit-Suite, Version 13.1.8 | 162 Tests, 224 Assertions; keine Fehler/Failures; 2 PHP-Deprecation-Ursachen, 2 Tests mit PHPUnit-Notices | Keine gemessene Zeilen-/Branchabdeckung |
| Optionen des vorhandenen Composer-Testskripts | Dieselbe Suite läuft auch mit den vorhandenen Anzeigeoptionen durch | Autoload per explizitem Bootstrap, Schreibcache deaktiviert |
| PHPStan 2.1.54, Level 8 | Keine Fehler | Dynamische Modeldaten als `universalObjectCratesClasses`; keine Prüfung ihrer tatsächlichen Inhalte |
| PHPCS 3.7.2 mit vorhandener Konfiguration | 0 Fehler, 9 Warnungen wegen langer Zeilen in 5 Dateien | Die umfangreiche XML-Datei bindet nicht das gesamte Standardregelsystem `PSR12` ein |
| `composer --no-plugins validate --strict --no-check-publish` | Gültige Composer-Metadaten einschließlich lokalem Lockfile | Keine Installation, kein frischer Dependency-Resolve, kein Advisory-Audit |
| Isolierte Laufzeitproben | Unter anderem leeres IN/DELETE, Middlewarepfade, Model-Hydration, Verbindungsauswahl, Renderer-Kollisionen, GCM-Taglänge, Queryanzahlen | Keine produktiven Daten, kein vollständiger Web-/MySQL-/Mehrprozessbetrieb |

Testausführung erfolgte aus einer temporären Kopie von `tests` unter `/private/tmp/miniloom-review-0x78_x_0`, mit dem vorhandenen Composer-Autoloader und `--do-not-cache-result`. Datenbankdateien der Tests lagen damit außerhalb des Projekts. Keine Abhängigkeiten wurden installiert oder aktualisiert. Zusätzlich verwendete Prüfdateien liegen ausschließlich im temporären Verzeichnis. Es wurden keine neuen Projekttests implementiert.

Reproduzierbare Testform:

```sh
cd <temporäre Testkopie>
/Users/fniess/development/MiniLoom/vendor/bin/phpunit \
  --bootstrap /Users/fniess/development/MiniLoom/vendor/autoload.php \
  --do-not-cache-result --colors=never --display-all-issues tests
```

PHPStan konnte zunächst wegen eines im Sandboxbetrieb nicht erlaubten lokalen TCP-Listeners nicht starten. Mit `--debug` lief dieselbe Analyse ohne parallele Worker erfolgreich. Eine temporäre Zusatzkonfiguration inkludierte die Projektkonfiguration und verlegte `tmpDir` nach `/private/tmp`; die Projektkonfiguration blieb unverändert.

Bei SQL-Proben wurden native SQLite-In-Memory-Datenbanken verwendet. Einige übergreifende Model-/Queryzählungsproben verwendeten eine Testableitung von `Connection`, deren `connect()` eine bestehende Verbindung erhält, um **ML-009** als störenden Nebeneffekt auszuschließen. Dieses Hilfsmittel verändert nicht die Library. Ergebnisse daraus belegen Model-/Builderlogik, nicht das Verhalten sämtlicher PDO-Treiber.

Nicht durchgeführt: MySQL-Modulmigrationen gegen einen echten Server, SQL-Server-/PostgreSQL-/Firebird-Integration, echte parallele Jobworker, Browser-/HTTP-End-to-End-Tests, Lasttests, Coverage-Messung. Kein Xdebug-/PCOV-Coveragetreiber war geladen. Die Webquellen wurden nur zur Verifikation konkreter PHP-/Kryptografieverträge genutzt; Primärquellen stehen direkt an den betreffenden Befunden.

### 3.2 Architektur, Datenzugriff und Persistenz

#### ML-001 – HTTP-Controller widerspricht PSR-4

**Kategorie:** Bug · **Schweregrad:** Hoch · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch

**Positionen:** [HTTPController.php](src/Controlling/HTTP/HTTPController.php), Z. 11–20; [composer.json](composer.json), Z. 6–10.

**Befund und Begründung:** Die Datei heißt `HTTPController.php`, definiert aber `zeroline\MiniLoom\Controlling\HTTP\Controller`. PSR-4 sucht für diese Klasse `Controller.php`. Ein frischer Prozess mit ausschließlich `vendor/autoload.php` ergibt für `class_exists(...\HTTP\Controller)` `false`. Ein separater Lookup von `...\HTTP\HTTPController` lädt die vorhandene Datei, findet jedoch die angefragte Klasse ebenfalls nicht. Ein vorheriger Include kann den Fehler zufällig verdecken.

**Auswirkung:** Der naheliegende Einstieg über einen HTTP-Controller scheitert, bevor eine Action ausgeführt wird. Tests decken diesen Bereich nicht ab.

**Vorschlag:** Klassen-/Dateivertrag einmal konsistent festlegen, bestehenden öffentlichen Namen berücksichtigen und beide normalen Autoloadpfade in frischen Prozessen prüfen. Kein eigener Autoloader nötig.

#### ML-002 – PHP-, Extension- und Datenbankvertrag ist ungenau

**Kategorie:** Developer Experience · **Schweregrad:** Hoch · **Evidenz:** N/R · **Aufwand:** Mittel · **Nutzen:** Hoch

**Positionen:** [composer.json](composer.json), Z. 19–27; [HTTPVerb.php](src/Routing/HTTP/HTTPVerb.php), Z. 15; [DatabaseType.php](src/Data/Database/SQL/DatabaseType.php), Z. 13–24; [Connection.php](src/Data/Database/SQL/Connection.php), Z. 69–91, 117–150; [Crypter.php](src/Security/Encryption/OpenSSL/Crypter.php), Z. 99–109; [Validator.php](src/Data/Validation/Validator.php), Z. 433–436; [WorkerCommandController.php](src/Modules/JobManagement/Commands/WorkerCommandController.php), Z. 210–216.

**Befund:** `php: 8.*` erlaubt PHP 8.0, Enums benötigen mindestens 8.1. Die installierte PHPUnit-Version fordert laut ihrem eigenen `composer.json` PHP ≥8.4.1; Library- und Entwicklerplattform sind nicht unterschieden. `ext-pdo_mysql` ist zwingend, selbst wenn nur Renderer oder SQLite verwendet wird. Optional genutzte Extensions wie OpenSSL, SimpleXML, fileinfo, BCMath, ctype und pcntl werden nicht als Funktionsvoraussetzungen erläutert.

Für alle Nicht-SQLite-Treiber wird ein einheitlicher DSN plus MySQL-Initialisierungsoptionen verwendet. Der Builder nutzt immer `LIMIT`, obwohl `getLimitStyle()` auch `TOP` kennt. Modulmigrationen enthalten MySQL-DDL. Zehn Enumfälle belegen daher keine zehn funktionierenden DB-Backends.

**Auswirkung:** Installationsprobleme und mehr Portabilitätsversprechen als geprüft; etwa Emoji-Probleme durch `SET NAMES utf8` trotz utf8mb4-Tabellen. Andere Treiber wurden nicht live getestet.

**Vorschlag:** Mindest-PHP-Version und separate Entwickleranforderung festlegen; tatsächliche DB-Unterstützung deklarieren. Für den Core PDO verlangen und treiberspezifische/optionale Extensions gezielt dokumentieren beziehungsweise zur Funktionsnutzung prüfen. Für MySQL konsistente utf8mb4-Defaults und sicheres Options-Merging. Unsupported-Treiber zunächst klar begrenzen, statt einen umfassenden Dialektlayer zu bauen.

#### ML-003 – Leeres `IN` entfernt den Schreibfilter vollständig

**Kategorie:** Bug · **Schweregrad:** Kritisch · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch

**Positionen:** [BaseRepository.php](src/Data/Database/SQL/BaseRepository.php), Z. 330–345, 674–727, 855–871.

**Befund:** `buildWhere()` ergänzt für `IN` nur bei mindestens einem Wert eine Bedingung. Bei `whereIn('id', [])` bleibt die WHERE-Liste leer. Eine normale Anwendung kann so versehentlich einen Volltabellen-DELETE oder -UPDATE erzeugen.

**Laufzeitnachweis:** In einer isolierten Tabelle mit zwei Zeilen liefert `whereIn('id', [])->read()` beide Zeilen. `whereIn('id', [])->delete()` liefert `true`; anschließend ist die Zeilenanzahl `0`.

**Auswirkung:** Unmittelbarer Datenverlust über eine reguläre API, ohne Roh-SQL. Gerade bei dynamisch zusammengestellten ID-Listen ist eine leere Auswahl kein exotischer Fall.

**Vorschlag:** Leeres IN als immer falsche Bedingung abbilden; leeres NOT IN explizit semantisch definieren. Beide Fälle für SELECT, UPDATE und DELETE absichern. Eine zusätzliche bewusste Freigabe unbeschränkter Schreiboperationen ist optional; sie ersetzt die Korrektur der IN-Semantik nicht.

#### ML-004 – Wiederholte Feldnamen erzeugen falsche Platzhalter

**Kategorie:** Bug · **Schweregrad:** Hoch · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch

**Positionen:** [BaseRepository.php](src/Data/Database/SQL/BaseRepository.php), Z. 459–467, 487–489, 640–644, 690–695, 710–716.

**Befund:** Eine Platzhalterkollision führt zu einem gequoteten Zufalls-Bezeichner statt zu einem neuen gebundenen Parameter. Der neue Wert wird nicht in `$placeholder` aufgenommen.

**Laufzeitnachweis:** `whereRaw('id', 0, '>')->whereRaw('id', 3, '<')->read()` scheitert mit `no such column: id<Zufallszahl>`. Auch `where('x', 'A')->update(['x' => 'C'])` scheitert, weil SET und WHERE dasselbe Feld benutzen.

**Auswirkung:** Gängige Bereichsfilter und Updates sind unzuverlässig. Zufallsnamen erschweren zusätzlich die Fehlerreproduktion.

**Vorschlag:** Vom Feldnamen unabhängige, deterministisch fortlaufende Parameter wie `:p0`, `:p1`; jeden Wert registrieren. Mehrfach-WHERE, IN plus WHERE und SET plus WHERE gezielt prüfen.

#### ML-005 – Komplexe Beziehungen interpolieren Modelwerte in SQL

**Kategorie:** Sicherheit · **Schweregrad:** Hoch · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch

**Positionen:** [DatabaseAbstractionModel.php](src/Data/Database/SQL/DatabaseAbstractionModel.php), Z. 348–370; [ModelRepository.php](src/Data/Database/SQL/ModelRepository.php), Z. 115–117.

**Befund:** Bei komplexen Beziehungen wird `$this->{$ownFieldName}` direkt an die SQL-Bedingung angehängt. Die umgebende Model-API erzwingt für dieses dynamische Feld keinen sicheren Integerwert. Im Unterschied zur einfachen Beziehung wird kein Parameter gebunden.

**Laufzeitnachweis:** Ein isoliertes Model mit `id = '1 OR 1=1'` lädt über die komplexe Beziehung beide zugeordneten Datensätze statt nur den zu ID 1. Kein produktiver DB-Zugriff wurde verwendet.

**Auswirkung:** SQL-Injection, wenn der betreffende Modelwert aus unvertrauenswürdigen Eingaben stammt. Bei garantiert intern erzeugten Integer-IDs ist diese konkrete Voraussetzung nicht gegeben; die Library sollte sie dennoch nicht implizit voraussetzen.

**Vorschlag:** Einen gebundenen Parameter für den Beziehungswert verwenden und `readRaw()` um Parameterübergabe ergänzen. Identifier separat behandeln. Prepared Statements binden Werte, keine SQL-Struktur: [PHP-PDO-Dokumentation](https://www.php.net/manual/en/pdo.prepare.php).

#### ML-006 – Identifier und Sortierrichtungen sind keine sichere Eingabe-API

**Kategorie:** Sicherheit · **Schweregrad:** Hoch · **Evidenz:** R, Implementierung N · **Aufwand:** Mittel · **Nutzen:** Hoch

**Positionen:** [BaseRepository.php](src/Data/Database/SQL/BaseRepository.php), Z. 163–185, 200–206, 358–363, 445–448, 487–494, 608, 641, 738–739; [Model.php](src/Data/Model.php), Z. 47–52, 73–78.

**Befund:** `encapsulate()` umschließt Identifier lediglich mit Quotes, ohne eingebettete Quotezeichen zu behandeln. INSERT-/UPDATE-Feldnamen, SELECT-Ausdrücke, ORDER-BY-Namen und Richtungen werden teilweise unverändert eingefügt. Das ist bei bewusstem Roh-SQL nachvollziehbar, bei normalen Buildermethoden aber eine nicht dokumentierte Vertrauensgrenze.

**Auswirkung:** Nutzergesteuerte Sortierfelder, Feldnamen oder ungefilterte Eingabearrays können SQL-Struktur beeinflussen. Die genaue Ausnutzbarkeit hängt von Treiber und Aufrufstelle ab und wurde nicht als vollständiger Angriff nachgestellt. Normale `where('id', $value)`-Wertbindung ist davon zu unterscheiden.

**Vorschlag:** Begrenzte Identifier-API mit nachvollziehbarer Grammatik beziehungsweise Mapping auf erlaubte Felder; Richtung ausschließlich ASC/DESC. Dotted Identifier komponentenweise quoten. Freie SQL-Ausdrücke über ausdrücklich benannte Raw-Methoden verfügbar lassen. Anwendungen müssen Requestschlüssel weiterhin auf erlaubte Felder abbilden.

#### ML-007 – `findOneById()` hydriert ein bereits hydriertes Model erneut

**Kategorie:** Bug · **Schweregrad:** Hoch · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch

**Positionen:** [DatabaseAbstractionModel.php](src/Data/Database/SQL/DatabaseAbstractionModel.php), Z. 519–530, 543–545; [ModelRepository.php](src/Data/Database/SQL/ModelRepository.php), Z. 56–63, 75–82; [Model.php](src/Data/Model.php), Z. 47–52.

**Befund:** `repository()` konfiguriert `ModelRepository` auf die Modelklasse. `read()` liefert deshalb Modelobjekte. `findOneById()` übergibt anschließend `$rows[0]` erneut an `new $c(...)`. Der Modelkonstruktor castet das Objekt in ein Array mit geschützten internen Eigenschaften statt in seine Nutzdaten.

**Laufzeitnachweis:** Ein vorhandener Datensatz `id=1, x='A'` ergibt `getId() = null`, `x = null`, `isNew() = true`; Feldnamen enthalten `\0*\0data` und weitere interne Eigenschaften.

**Auswirkung:** ID-basierte Zugriffe, Konfigurationsbeziehungen und Job-Lookups sind defekt. Erneutes Speichern kann einen INSERT versuchen statt eines Updates.

**Vorschlag:** Bereits gelieferte Modelinstanz direkt zurückgeben; eindeutig festlegen, welche Repositorymethoden Zeilen und welche Models liefern. Objekte anderer Art nicht still als Modeldaten akzeptieren.

#### ML-008 – Benannte Model-Verbindungen werden ignoriert; Tippfehler fallen auf Default zurück

**Kategorie:** Bug · **Schweregrad:** Hoch · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch

**Positionen:** [DatabaseAbstractionModel.php](src/Data/Database/SQL/DatabaseAbstractionModel.php), Z. 543–550; [BaseRepository.php](src/Data/Database/SQL/BaseRepository.php), Z. 129–150; [ConnectionManager.php](src/Data/Database/SQL/ConnectionManager.php), Z. 43–48.

**Befund:** Die benannte Verbindung wird auf `$c::$repository` gesetzt, nicht auf das neu erzeugte `$repository`. Dieses separate statische Feld ist standardmäßig `null`, und der Nullsafe-Aufruf tut nichts. `switchConnection()` akzeptiert außerdem eine unbekannte Verbindung als `null`; `getConnection()` ersetzt sie anschließend durch Default.

**Laufzeitnachweis:** Ein Model mit `$connectionName = 'named-review'` liest den Marker `default` statt `named`. `switchConnection('missing')->readOne()` verwendet ebenfalls die Defaultdatenbank.

**Auswirkung:** Reads und Writes können die falsche Datenbank treffen. Kritisch bei bewusst getrennten Mandanten-/Test-/Produktionsverbindungen; eine konkrete produktive Vermischung ist nicht geprüft.

**Vorschlag:** Benannte Verbindung auf der tatsächlich zurückgegebenen Repositoryinstanz setzen; unbekannte Namen sofort mit klarer Exception ablehnen. Kein stiller Fallback nach expliziter Auswahl.

#### ML-009 – Repositoryinitialisierung ersetzt bestehende PDO-Verbindungen

**Kategorie:** Bug · **Schweregrad:** Hoch · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch

**Positionen:** [DatabaseAbstractionModel.php](src/Data/Database/SQL/DatabaseAbstractionModel.php), Z. 549; [BaseRepository.php](src/Data/Database/SQL/BaseRepository.php), Z. 153–155; [Connection.php](src/Data/Database/SQL/Connection.php), Z. 66–98.

**Befund:** Beim ersten Zugriff jeder Modelklasse wird `connect()` ausgeführt. `Connection::connect()` erzeugt jedes Mal ein neues PDO-Objekt, auch wenn schon eine Verbindung existiert.

**Laufzeitnachweis:** Nach `beginTransaction()` und erneutem `connect()` ist PDO ausgetauscht; die neue Verbindung hat keine aktive Transaktion. Bei SQLite `:memory:` ist auch die Datenbank pro Verbindung neu.

**Auswirkung:** Transaktionen können über mehrere Modelklassen auseinanderfallen; Session-/Verbindungszustand geht verloren. Bei MySQL ist zusätzlich unnötiger Verbindungsaufbau technisch begründet, aber zeitlich nicht gemessen.

**Vorschlag:** Bestehende Verbindung erhalten; bewussten Wiederaufbau separat anbieten. Mehrere Models innerhalb einer Transaktion und SQLite-In-Memory-Verwendung absichern. Keine persistenten PDO-Verbindungen als Ersatz für diesen Fix.

#### ML-010 – Gemeinsame mutable Queryzustände bleiben nach Fehlern erhalten

**Kategorie:** Architektur · **Schweregrad:** Mittel · **Evidenz:** N/R · **Aufwand:** Mittel · **Nutzen:** Hoch

**Positionen:** [DatabaseAbstractionModel.php](src/Data/Database/SQL/DatabaseAbstractionModel.php), Z. 539–552; [BaseRepository.php](src/Data/Database/SQL/BaseRepository.php), Z. 774–816, 855–871; [ModelRepository.php](src/Data/Database/SQL/ModelRepository.php), Z. 75–84.

**Befund:** Eine Repositoryinstanz pro Modelklasse enthält alle Querybedingungen. `clearConditions()` läuft üblicherweise nach erfolgreicher Ausführung, nicht in einem `finally`. Eine PDOException hinterlässt WHERE-/Parameter-/Limit-/Joinzustände. Interleavte vorbereitete Queries derselben Klasse verändern dieselbe Instanz.

**Auswirkung:** Nachfolgende Zugriffe können alte Bedingungen enthalten. Reentrante Callbacks und lang laufende Worker machen die implizite Exklusivität besonders schwer verständlich. Normale sequenzielle erfolgreiche Calls funktionieren oft, was den Fehler verdeckt.

**Vorschlag:** Als erster Schritt Reset im garantierten Abschluss und klar dokumentierter Querylebenszyklus. Danach leichte neue Queryinstanzen mit derselben Connection erwägen; keine komplette immutable Query-DSL nötig. Tests für Fehler → Folgetransaktion und zwei vorbereitete Queries derselben Klasse.

#### ML-011 – JOIN, COUNT und Raw-`readOne()` sind inkonsistent

**Kategorie:** Bug · **Schweregrad:** Mittel · **Evidenz:** N · **Aufwand:** Mittel · **Nutzen:** Hoch

**Positionen:** [BaseRepository.php](src/Data/Database/SQL/BaseRepository.php), Z. 513–524, 561–564, 580–585, 604–625; [ModelRepository.php](src/Data/Database/SQL/ModelRepository.php), Z. 91–107.

**Befund:** JOIN-Defaultauswahl verwendet `spl_object_hash($this).*` ohne passenden Tabellenalias; vor FROM fehlt in diesem Pfad ein verlässlicher Trenner. ON quotet `jnd0.` als Gesamtnamen statt Alias und Feld. COUNT übernimmt keine JOINs und verwendet beim OFFSET fälschlich `$limit`; ein OFFSET auf einer aggregierten Ein-Zeilen-Antwort kann das Ergebnis komplett entfernen. `ModelRepository::readOne()` ohne Modelklasse behandelt die einzelne Zeile von `parent::readOne()` anschließend als Zeilenliste.

**Laufzeitnachweis:** Default-JOIN scheitert mit SQL-Syntaxfehler; `count()` mit `limit(1)->offset(1)` ergibt `null` trotz vorhandener Daten; ein nicht auf Models konfiguriertes `ModelRepository::readOne()` liefert `null` statt der Zeile.

**Vorschlag:** JOIN-Aliase und qualifizierte Spalten explizit konsistent erzeugen; COUNT-Semantik von Pagination trennen; Raw- und Model-Rückgabeverträge vereinheitlichen. Die Dialektgrenze aus ML-002 beachten.

#### ML-012 – Modelcache bleibt nach Löschung gültig und wächst unbegrenzt

**Kategorie:** Bug · **Schweregrad:** Hoch · **Evidenz:** N/R · **Aufwand:** Mittel · **Nutzen:** Hoch

**Positionen:** [DatabaseAbstractionModel.php](src/Data/Database/SQL/DatabaseAbstractionModel.php), Z. 91–133, 404–495, 510–530, 383–385.

**Befund:** Der statische ID-Cache hat keinen Reset, keine Begrenzung und keine Invalidierung bei Löschung oder anderen Schreibwegen. Klassenname plus ID berücksichtigt keinen Verbindungs-/Mandantenkontext. Leere Beziehungsergebnisse gelten über `count(...) > 0` als noch nicht geladen. Änderungen eigener Relation-Schlüssel invalidieren bereits geladene Beziehungen nicht.

**Laufzeitnachweis:** Eine bewusst in den Cache gelegte gültige Modelinstanz wird gelöscht; `findOneById(1)` gibt weiterhin das gecachte Model zurück, obwohl die Tabelle leer ist. Zweimaliger Zugriff auf eine leere Beziehung verursacht zwei SELECTs.

**Auswirkung:** Veraltete Daten und wachsende Objektbestände in Jobworkern; für kurze PHP-FPM-Requests ist das Lebenszeitrisiko geringer. RAM-Wachstum wurde nicht quantitativ gemessen. ML-007 muss behoben werden, bevor der reguläre Cachepfad zuverlässig bewertet werden kann.

**Vorschlag:** Identitätscache zunächst opt-in oder klar request-/batchbezogen; Reset und Invalidierung. Beziehungsladezustand getrennt vom Ergebnisinhalt speichern. Für Worker klare Batchgrenzen statt sofort komplexer TTL-/LRU-Infrastruktur.

### 3.3 HTTP, CLI und Sicherheitsgrenzen

#### ML-013 – Öffentliche Actions umgehen registrierte Middleware

**Kategorie:** Sicherheit · **Schweregrad:** Hoch · **Evidenz:** N · **Aufwand:** Mittel · **Nutzen:** Hoch

**Positionen:** [Caller.php](src/Controlling/Caller.php), Z. 32–35; [BaseController.php](src/Controlling/BaseController.php), Z. 113–135; [Middleware.php](src/Controlling/Middleware.php), Z. 112.

**Befund:** Middleware läuft ausschließlich in `__call()`, das PHP für direkt erreichbare öffentliche Actions nicht aufruft. Es existiert außerdem kein expliziter Actionvertrag: Der Caller prüft primär Aufrufbarkeit und BaseController-Abstammung. Die feste `bool`-Rückgabe von `Middleware::process()` verhindert einen passenden Responsebody bei Ablehnung.

**Laufzeitnachweis:** Mit derselben Deny-Middleware wird eine öffentliche Action ausgeführt, während der Middlewarezähler bei 0 bleibt. Eine geschützte Action ruft Middleware auf und liefert `false`, worauf der HTTP-Router keinen String erhält.

**Auswirkung:** Authentifizierungs-/Autorisierungsmiddleware bietet bei gewöhnlich öffentlich geschriebenen Actions keinen Schutz. Nur relevant, wenn Anwendungen diese Middleware als Sicherheitsgrenze verwenden; kein Nachweis eines extern erreichbaren konkreten Adminendpunkts.

**Vorschlag:** Ein expliziter Dispatchpfad, der Middleware unabhängig von Action-Sichtbarkeit ausführt, sowie klare Regeln für registrierbare Actions. Zunächst ein kleiner Controller-Dispatcher und definierter Ablehnungsvertrag; kein PSR-Middleware-Stack oder allgemeiner Container nötig.

#### ML-014 – Exceptionwrapping zerstört Fehlerstatus und Ursache

**Kategorie:** Bug · **Schweregrad:** Mittel · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch

**Positionen:** [Caller.php](src/Controlling/Caller.php), Z. 37–40; [HTTP-Router](src/Routing/HTTP/Router.php), Z. 169–177; [CLI-Router](src/Routing/CLI/Router.php), Z. 134–170.

**Befund:** Der Caller ersetzt jede Throwable durch eine neue RuntimeException ohne Code und ohne `previous`. Argumente werden vollständig in die Fehlermeldung aufgenommen. Der HTTP-Router nutzt ansonsten beliebige Exceptioncodes als HTTP-Status. CLI-Fehler werden abgefangen, ohne einen Fehler-Exitcode zurückzugeben oder verlässlich an den Prozesseinstieg weiterzureichen.

**Laufzeitnachweis:** Eine Actionexception mit Code 403 kommt als Code 0 und `previous = null` an; der Router macht daraus 500.

**Auswirkung:** Falsche Clientstatus, erschwerte Fehlersuche, potenziell sensitive Argumente in CLI-/Debugausgabe und erfolgreiche Prozessbeendigung trotz Fehlern. Die vollständige Offenlegung hängt von aktivierter Fehlerausgabe beziehungsweise Logs ab.

**Vorschlag:** Ursache erhalten oder unverändert weiterreichen; HTTP-Status bewusst validieren beziehungsweise über einen kleinen bekannten Fehlervertrag abbilden. Parameterdaten redigieren. CLI-Erfolg/Fehler an den Anwendungseinstieg zurückgeben, dort Exitcode setzen.

#### ML-015 – CRC32-Routenindex kollidiert

**Kategorie:** Bug · **Schweregrad:** Mittel · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch

**Positionen:** [HTTP-Router](src/Routing/HTTP/Router.php), Z. 38–44, 53–55, 134–137.

**Befund:** Registrierungen und Lookups verwenden nur einen 32-Bit-Hash aus Verb und Route. Die Originalroute wird beim Lookup nicht verglichen. Kollisionen überschreiben vorherige Registrierungen oder lassen andere Pfade dieselbe Route treffen.

**Laufzeitnachweis:** GET `/probe/b97186618aa1434e` und GET `/probe/2f6843fd71907689` ergeben beide `f72d28e8`. Nach Registrierung beider Pfade findet ein Lookup des ersten die zweite Route. Diese Pfade wurden lokal deterministisch erzeugt.

**Vorschlag:** Direkter Schlüssel aus Verb plus eindeutigem Trenner plus Pfad, oder zwei verschachtelte Maps. Das ist einfacher und exakt. Sicherheitsfolgen hängen von der Anwendung ab; kein allgemeiner Auth-Bypass wird daraus behauptet.

#### ML-016 – Ausführliche HTTP-Fehler ermöglichen reflektiertes HTML

**Kategorie:** Sicherheit · **Schweregrad:** Hoch · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch

**Positionen:** [HTTP-Router](src/Routing/HTTP/Router.php), Z. 66–106, 156, 177.

**Befund:** Bei `processRequest(false)` und `Accept: text/html` landet die Fehlermeldung ohne Escaping im `<h1>`. Nicht registrierte Requestpfade werden in diese Meldung übernommen. Interne Exceptionmeldungen können ebenfalls offengelegt werden. Ein fehlender Accept-Header wird im Fehlerhandler ungeprüft gelesen und kann einen weiteren Fehler auslösen.

**Laufzeitnachweis:** Request-URI `/<script>alert(1)</script>` ergibt den Body `<h1>No route registered for GET /<script>alert(1)</script></h1>` mit Status 404. Die Probe hat HTML erzeugt, keinen Browserangriff durchgeführt.

**Auswirkung:** Reflektiertes XSS beziehungsweise Informationspreisgabe bei öffentlich aktiviertem ausführlichem Fehlermodus. Der vorhandene Standard `silentError = true` reduziert diese Exposition und ist positiv zu bewerten.

**Vorschlag:** HTML-Text konsequent escapen; öffentliche Fehlermeldung von interner Diagnose trennen; Accept-Fallback und einen nicht erneut scheiternden Fehlerpfad definieren. Kleine Callback-/Logging-Hooks reichen.

#### ML-017 – HTTP-Response- und JSON-Verträge widersprechen den Namen

**Kategorie:** Bug · **Schweregrad:** Mittel · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch

**Positionen:** [HTTPController.php](src/Controlling/HTTP/HTTPController.php), Z. 82–98, 152–190, 201–287.

**Befund:** `enableResponseWithMetaData === false` erzeugt Metadaten; `true` entfernt sie. `jsonBody()` trennt fehlerhaftes JSON nicht von gültigem JSON `null`; `getBodyDataContainer()` setzt Array/Objekt voraus, obwohl JSON auch Skalare erlaubt. Plaintextantworten behandeln `''` und `'0'` durch losen Vergleich als Konvertierungsfehler. XML akzeptiert im Gegensatz zur allgemeinen Response-Signatur nicht beliebige Skalarwerte.

**Laufzeitnachweis:** Nach bewusstem direkten Include des fehlerhaft benannten Controllers liefert Flag `false` die Schlüssel `meta,data`, Flag `true` nur die Nutzdaten. Ein JSON-Stringbody führt beim DataContainer-Aufbau zu TypeError.

**Vorschlag:** Flagsemantik korrigieren und den bisherigen Default als Kompatibilitätsfrage dokumentieren. JSON-Parsing mit explizitem Fehlerstatus; Containerbody als objekt-/arrayförmigen Vertrag validieren. Erfolgreiche Stringkonvertierung strikt prüfen. Häufige Statuscodes wie 201/204 erst anschließend als kleine API-Ergänzung prüfen.

#### ML-018 – Renderer-Daten können den auszuführenden Code überschreiben

**Kategorie:** Sicherheit · **Schweregrad:** Hoch · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch

**Positionen:** [Renderer.php](src/Helper/Renderer.php), Z. 22–31, 45–54.

**Befund:** `extract($data)` verwendet standardmäßig `EXTR_OVERWRITE`. Ein Datenschlüssel `filename` überschreibt vor `require` den Templatepfad; `html` überschreibt vor `eval` den Templateinhalt. Der Aufrufer kann also einen festen vertrauenswürdigen Templatepfad wählen und ihn trotzdem durch View-Daten verlieren. Die überschreibende PHP-Semantik ist dokumentiert: [PHP `extract`](https://www.php.net/manual/en/function.extract.php).

**Laufzeitnachweis:** `renderFile(safe.php, ['filename' => other.php])` führt die andere temporäre Testdatei aus. `renderHtml('SAFE', ['html' => '<?php echo "DATA_EXECUTED"; ?>'])` führt den PHP-Code aus den Daten aus.

**Auswirkung:** Lokale Dateiausführung beziehungsweise Codeausführung, **wenn unvertrauenswürdige Schlüssel/Werte als Renderer-Daten weitergegeben werden**. Das ist eine Verletzung der Grenze zwischen Templatecode und Daten. `renderHtml()` ist unabhängig davon bewusst eine PHP-Code-API und darf niemals unvertrauenswürdige Templateinhalte ausführen. Keine Aussage über einen vorhandenen produktiven Upload-/Requestpfad.

**Vorschlag:** Mindestens `EXTR_SKIP`, besser isolierter Templatescope mit reservierten internen Parametern. Zulässige View-Daten explizit auswählen. Die Codeausführung von `renderHtml()` klar benennen/dokumentieren oder zugunsten einfacher Interpolation optional auslaufen lassen; native PHP-Dateitemplates können bleiben.

#### ML-019 – Renderingfehler hinterlassen Buffer; Interpolation verfälscht Text

**Kategorie:** Bug · **Schweregrad:** Mittel · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch

**Positionen:** [Renderer.php](src/Helper/Renderer.php), Z. 24–36, 47–59, 71–85.

**Befund:** Bei einer Exception aus `require`/`eval` wird der neu gestartete Outputbuffer nicht geschlossen. Interpolation verwendet ungequotete Kontextschlüssel als Regex und Kontextwerte als Regex-Replacementstrings; `$1` oder Backslashes haben damit Sonderbedeutung. Mehrere Ersetzungen erfolgen nacheinander und können vorher eingefügten Text erneut bearbeiten. Die Extensionprüfung `extension_loaded('gzip')` entspricht nicht der nativen `zlib`-Extension; Responsekompression gehört ohnehin an die Ausgabeschicht.

**Laufzeitnachweis:** Ein Templatewurf erhöht nach Catch `ob_get_level()` um 1. `interpolate('{{money}}', ['money' => '$1 USD'])` liefert `' USD'`.

**Auswirkung:** Falsche Ausgaben, möglicher Fremdinhalt im späteren Buffer und problematische lange Prozesse. Die normale File-Rendering-Leistung wurde nicht gemessen.

**Vorschlag:** Eigenen Buffer bis zum ursprünglichen Level im garantierten Abschluss bereinigen; Kontextwerte per Callback literal einsetzen, Schlüssel quoten oder festen einfachen Platzhaltervertrag ohne Regex-Replacements nutzen. Rendering und HTTP-Kompression trennen.

#### ML-020 – GCM-Taglänge und Cipherformat werden nicht validiert

**Kategorie:** Sicherheit · **Schweregrad:** Hoch · **Evidenz:** N/R · **Aufwand:** Mittel · **Nutzen:** Hoch

**Positionen:** [Crypter.php](src/Security/Encryption/OpenSSL/Crypter.php), Z. 43–60, 154–162, 179–197, 214–223.

**Befund:** Das vierteilige Paket wird ohne Segmentanzahl-/Strict-Base64-/IV-/Salt-/Tagprüfung entpackt. Die vom Angreifer gelieferte Taglänge wird an OpenSSL weitergegeben. PHP weist ausdrücklich darauf hin, dass der Aufrufer die vollständige erwartete Taglänge prüfen muss: [PHP `openssl_decrypt`](https://www.php.net/manual/en/function.openssl-decrypt.php).

**Laufzeitnachweis:** Der Standardcipher erzeugt einen 16-Byte-GCM-Tag. Nach Verkürzung auf sein erstes Byte entschlüsselt der Helper den unveränderten Ciphertext trotzdem erfolgreich. Das belegt die fehlende Prüfung; ein vollständiger Fälschungsangriff wurde nicht durchgeführt.

**Weitere Risiken:** Die API erlaubt auch nicht authentifizierende Cipher ohne eigenen MAC. Das Paket enthält keine Cipher-/KDF-/Formatversion. PBKDF2 hat fest 10.000 Iterationen; die Widerstandsfähigkeit schwacher Passwörter ist damit ein begründetes Risiko, aber kein hier gemessener Brute-Force-Nachweis. Ciphertext wird durch OpenSSL und danach beim Packing nochmals Base64-kodiert.

**Vorschlag:** Zuerst strikte Paket-, IV- und insbesondere 16-Byte-Tagprüfung für den Standardcipher; fehlerhafte Eingaben einheitlich ablehnen. Unterstützte sichere Cipher ausdrücklich begrenzen. Formatversion und konfigurierbare, gemessene KDF-Parameter erst mit Lesekompatibilität für bestehende Daten einführen. Kein pauschaler Iterationswert ohne Zielsystemmessung.

#### ML-021 – JWT-API ist nicht interoperabel und vertraut der Algorithmuswahl des Tokens

**Kategorie:** Sicherheit · **Schweregrad:** Hoch · **Evidenz:** N/R · **Aufwand:** Mittel · **Nutzen:** Hoch

**Positionen:** [JWTManager.php](src/Security/JWT/JWTManager.php), Z. 26–33, 94–141, 151–160; [HMAC.php](src/Security/HMAC.php), Z. 24, 32–34, 47–52; [JWT.php](src/Security/JWT/JWT.php), Z. 99–101, 120–143, 204–206.

**Befund:** JWT-Header enthalten PHP-Algorithmenamen wie `sha512`; standardisierte JOSE-Namen lauten unter anderem HS256/HS384/HS512. Ein HS256-Token kann die API nicht signieren. [RFC 7518, Abschnitt 3](https://www.rfc-editor.org/rfc/rfc7518.html#section-3) definiert diese Zuordnung.

Der Verifier übernimmt `alg` aus der Eingabe und akzeptiert alle lokalen HMAC-Algorithmen statt einer vom Aufrufer festgelegten Auswahl. Er vergleicht binäre MACs mit `!=` statt `hash_equals()`. Base64 wird nicht strikt geprüft; Claimtypen und erwartete Issuer/Audience werden nicht validiert. RFC 8725 fordert die Möglichkeit einer vorgegebenen Algorithmusauswahl: [RFC 8725, Abschnitt 3.1](https://www.rfc-editor.org/rfc/rfc8725.html#section-3.1).

**Laufzeitnachweis:** Ein mit bekanntem Testkey signierter `md5`-Token wird akzeptiert. `exp = 'never'` passiert den Verifier, scheitert erst am typisierten Getter. Dies belegt fehlende Policy-/Typprüfung, **keine Signaturfälschung ohne Schlüssel**. Ein `none`-Bypass ist hier nicht nachgewiesen; `none` wird vom HMAC-Helper abgelehnt.

**Vorschlag:** Algorithmus explizit konfigurieren, kleine feste JOSE→HMAC-Zuordnung, konstanter Vergleich, striktes Parsing und NumericDate-Verträge. Anwendung muss gewünschte Claims/Issuer/Audience festlegen können; `exp` ist nicht allgemein zwingend für jeden JWT-Anwendungsfall. Legacytokens bei einer Formatänderung bewusst migrieren. `getNotBefore()` sollte fehlendes nbf nicht widersprüchlich zu anderen Gettern als 0 zurückgeben.

Der `?string`-Vertrag von `getAudience()` unterstützt außerdem keine Audience-Liste, obwohl `aud` standardmäßig eine Stringliste oder bei einem einzelnen Empfänger ein String sein darf. Dieses Interoperabilitätsdetail gehört in denselben Claimvertrag: [RFC 7519, Abschnitt 4.1.3](https://www.rfc-editor.org/rfc/rfc7519.html#section-4.1.3).

### 3.4 Datenmodelle, Validierung, Templates und Ausgabe

#### ML-022 – Filterketten wenden alle Regeln auf denselben Ausgangswert an

**Kategorie:** Bug · **Schweregrad:** Mittel · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch

**Positionen:** [FilterTrait.php](src/Data/Filter/FilterTrait.php), Z. 56–68; [DatabaseAbstractionModel.php](src/Data/Database/SQL/DatabaseAbstractionModel.php), Z. 150–159, 409–414, 458–470.

**Befund:** `$value` wird einmal vor der Regelschleife gelesen und nach einer Transformation nicht aktualisiert. Die letzte Regel überschreibt dadurch Ergebnisse früherer Regeln. Unbekannte Filter werden still ignoriert; fehlende Felder führen bei stringtypisierten Filtern zu TypeError. Ein Model kann außerdem vor dem Speichern nach erfolgreicher Validierung nochmals verändert werden, während die Validierung noch den vorherigen Zustand bewertet hat.

**Laufzeitnachweis:** Strip-HTML gefolgt von einem Custom-Suffix ergibt für `<b>A</b>` den Wert `<b>A</b>!` statt `A!`.

**Auswirkung:** Transformationen entsprechen nicht der erwarteten Kettensemantik; Validierung und tatsächlicher Speicherwert können auseinanderfallen. Wenn eine Anwendung einen Sicherheitsfilter in einer Kette voraussetzt, entsteht eine zusätzliche Sicherheitswirkung.

**Vorschlag:** Ergebnis jeder Regel weiterreichen, unbekannte Konfigurationen früh melden und Verhalten fehlender/null Felder festlegen. Normalisierung → Validierung → Persistenz als konsistenten Ablauf definieren; Output-Escaping nicht in diesen Speicherzyklus mischen.

#### ML-023 – HTML-Filter ist kein allgemeiner sicherer Output-Escaper

**Kategorie:** Sicherheit · **Schweregrad:** Hoch · **Evidenz:** N/R · **Aufwand:** Klein · **Nutzen:** Hoch

**Positionen:** [Filter.php](src/Data/Filter/Filter.php), Z. 26–40; [FilterTrait.php](src/Data/Filter/FilterTrait.php), Z. 28; [Renderer.php](src/Helper/Renderer.php), Z. 22–85; [Templatefixture](tests/assets/Renderer/template.test.php), Z. 21.

**Befund:** `filterEncodeHtml()` nutzt `ENT_COMPAT`, das einfache Anführungszeichen nicht encodiert, und kein `ENT_SUBSTITUTE`. Die Library bietet keine deutlich dokumentierte Ausgabegrenze. `strip_tags()` mit erlaubten Tags entfernt nicht deren gefährliche Attribute. Filtermode BOTH kann Präsentationskodierung beim Lesen und Speichern auf Daten anwenden. Native PHP-Templates escapen absichtlich nicht automatisch; das ist legitim, verlangt aber einen expliziten Vertrag.

**Laufzeitnachweis:** Der Eingabewert `' onfocus='alert(1)` bleibt beim HTML-Filter unverändert. Er kann damit ein mit einfachen Anführungszeichen eingefasstes Attribut verlassen, wenn die Anwendung den Filter dafür verwendet. [PHP `htmlspecialchars`](https://www.php.net/manual/en/function.htmlspecialchars.php) beschreibt die Quote-Flags.

**Auswirkung:** XSS bei falscher Anwendung als universeller Schutz. Kein allgemeines XSS in jedem Template: Entscheidend sind tatsächlicher Ausgabekontext und Datenherkunft. URL-/JS-/CSS-Kontexte benötigen andere Behandlung als HTML-Text.

**Vorschlag:** Kleinen eindeutigen UTF-8-Escaper für HTML-Text und korrekt gequotete Attribute mit ENT_QUOTES/ENT_SUBSTITUTE anbieten oder konsistent empfehlen. Rohdaten speichern, bei Ausgabe escapen. Erlaubte HTML-Tags nicht als HTML-Sanitizer bewerben; einen vollständigen Sanitizer nicht nebenbei selbst entwickeln.

#### ML-024 – Acht veröffentlichte ValidatorRule-Konstanten zeigen auf fehlende Methoden

**Kategorie:** Bug · **Schweregrad:** Hoch · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch

**Positionen:** [ValidatorRule.php](src/Data/Validation/ValidatorRule.php), Z. 25–27, 44–46, 62–63; [Validator.php](src/Data/Validation/Validator.php), Z. 85–97, 210–223, 452–467; [ValidatorTrait.php](src/Data/Validation/ValidatorTrait.php), Z. 102–119.

**Befund:** IS_ARRAY/IS_OBJECT/IS_OBJECT_OR_ARRAY referenzieren `checkArray`/`checkObject`/`checkObjectOrArray`, STR_BEGINS_WITH/STR_ENDS_WITH/STR_CONTAINS referenzieren `checkStr...`, IS_VALID_BASE64/IS_VALID_JSON referenzieren `checkBase64`/`checkJson`. Die Implementierung verwendet jeweils andere Methodennamen. `IS_REGEX` ist wegen PHPs case-insensitiver Methodennamen dagegen **kein** entsprechender Fehler.

**Laufzeitnachweis:** Reflection über die Konstanten findet genau diese acht nicht vorhandenen Methoden. Ein `ValidationModel` mit IS_ARRAY wirft die klare, aber sachlich vermeidbare Exception `Validation rule method "checkArray" cannot be found.`

**Auswirkung:** Die dokumentierbarste Validierungs-API funktioniert für diese Regeln nicht. Bestehende Tests rufen Validator-Methoden direkt auf und prüfen dadurch die Konstanten-/Traitintegration nicht.

**Vorschlag:** Zuordnung korrigieren, bisherigen Konstantenvertrag erhalten und alle Konstanten in einem tatsächlichen Trait-Aufruf absichern.

#### ML-025 – Validierung ist für rohe Formulardaten und Grenzfälle nicht robust

**Kategorie:** Bug · **Schweregrad:** Mittel · **Evidenz:** N · **Aufwand:** Mittel · **Nutzen:** Hoch

**Positionen:** [Validator.php](src/Data/Validation/Validator.php), Z. 22–28, 50–82, 128–164, 195–202, 235–248, 287–299, 422–436, 452–467; [ValidatorTrait.php](src/Data/Validation/ValidatorTrait.php), Z. 84–106.

**Befund:** REQUIRED akzeptiert Integer 0, aber nicht `'0'` oder 0.0. Intregeln erwarten PHP-Integer, während normale Formulare Strings liefern; das kann eine bewusste Typprüfung sein, ist aber nicht als Eingabe-/Normalisierungsvertrag erklärt. Nach einem fehlgeschlagenen Stringtypcheck werden Längenregeln trotzdem auf Arrays/Objekte angewendet und können TypeError auslösen. `checkDate()` verwirft Zeitstempel 0; Datumsvergleiche prüfen `strtotime()` nicht auf `false`. `strlen()` zählt Bytes. IN_ARRAY nutzt lose Typvergleiche. Die Base64-Regel prüft Alphabet, nicht vollständige Kodierung; JSON-Regel akzeptiert nur Arrays/Objekte trotz allgemeinem Namen. IBAN-Prüfung benötigt BCMath und prüft Zeichen vor Mapping nicht vollständig.

**Laufzeitnachweis:** REQUIRED ergibt `[true,false,false,false]` für `[0,'0',0.0,false]`; `checkDateIsBefore('not-a-date', '2026-01-01')` ergibt `true`.

**Auswirkung:** Gewöhnliche Formularwerte werden unerwartet abgelehnt; malformed Eingaben können interne Fehler statt geordneter Validierungsfehler erzeugen. Falsche Datumsannahmen betreffen Geschäftslogik.

**Vorschlag:** Kleine klare Trennung von Normalisierung, Anwesenheit und Typprüfung; jede Regel soll für unpassende Daten `false` liefern statt unbeabsichtigt abzustürzen. Byte-/Zeichenlänge und strikte Mitgliedschaft bewusst festlegen. Unbekannte Scopes kontrolliert melden; bestehende Semantiken nicht still brechen.

#### ML-026 – Model-Feldverträge sind offener als Dokumentation und Typen vermuten lassen

**Kategorie:** Developer Experience · **Schweregrad:** Mittel · **Evidenz:** N/R · **Aufwand:** Mittel · **Nutzen:** Hoch

**Positionen:** [Model.php](src/Data/Model.php), Z. 9–14, 47–52, 73–78, 149–158; [DataContainer.php](src/Data/DataContainer.php), Z. 30–35, 55–60; [DatabaseAbstractionModel.php](src/Data/Database/SQL/DatabaseAbstractionModel.php), Z. 418, 434.

**Befund:** Der Model-Kommentar suggeriert Schutz vor unerwünschten Feldern; Konstruktor und `__set()` erlauben tatsächlich jeden Schlüssel. `save()` übernimmt sämtliche Daten beziehungsweise Dirty Fields. Eine leere Serialisierungsliste gibt alles aus. Öffentliche deklarierte Properties in einer Modelableitung umgehen `__set()` und damit den internen Datenspeicher/Dirty Tracking. Objectcasts übernehmen auch private/protected Objektinternas. Dirty Tracking vergleicht lose und nutzt `isset()`.

**Laufzeitnachweis:** Modelwert 0 → false ändert den Wert, erzeugt aber keine Dirty Fields. Wiederholtes null-Setzen wird durch die `isset()`-Bedingung als Änderung behandelt.

**Auswirkung:** Falsche Persistenzannahmen, unbemerkte Typänderungen und mögliche Mass-Assignment-/Ausgabeprobleme, wenn Anwendungen ganze Requests/DB-Models verwenden. Offene Feldbehälter sind eine legitime Designentscheidung; sie sind kein automatisch sicheres Schema.

**Vorschlag:** Den offenen Vertrag ehrlich dokumentieren; Anwendungen müssen Eingabefelder und Ausgabefelder auswählen. Ein optionaler kleiner Feld-Allowlist-Hook ist sinnvoller als ein großes Schema-/DTO-System. Strikten Änderungsvergleich und erlaubte Objekte definieren. Magic Fields nicht ohne Übergang mit öffentlichen typisierten Properties ersetzen.

#### ML-027 – CSV-Ausgabe behandelt Quotes und verschachtelte Arrays falsch

**Kategorie:** Bug · **Schweregrad:** Mittel · **Evidenz:** N/R · **Aufwand:** Mittel · **Nutzen:** Mittel

**Positionen:** [CSVHelper.php](src/Helper/CSVHelper.php), Z. 44–119, 145–149, 167–178; [CSVHelperTest.php](tests/Helper/CSVHelperTest.php), Z. 43–59.

**Befund:** Werte und Überschriften werden lediglich in Quotes eingeschlossen; enthaltene Quotes werden nicht verdoppelt. Automatische Spaltenerkennung behandelt verschachtelte Arrays, Ausgabe liest diese jedoch als Objektproperty. Ignorierte explizite Spalten können Header und Daten auseinanderziehen. `$extraFunctions` wird entgegengenommen und dokumentiert, aber nicht verwendet. `save()` ignoriert Schreibfehler. Ausgabe ist fest UCS-2LE mit BOM, obwohl der Kommentar selbst UTF-8 bevorzugt.

**Laufzeitnachweis:** Wert `a"b` wird als `"a"b"` ausgegeben. `[['a' => ['b' => 'nested']]]` ergibt Spalte `a.b`, aber keinen Wert. Der vorhandene Callbacktest mappt auf `a`, während die tatsächlichen Spalten numerische Keys haben; er testet den Callback damit nicht.

**Auswirkung:** Beschädigte Exporte. Zusätzlich können unvertrauenswürdige Werte mit Formelpräfixen bei Öffnung in Tabellenprogrammen als Formeln interpretiert werden; das wurde hier nicht in Excel ausgeführt und hängt vom Zielprogramm ab.

**Vorschlag:** Native CSV-Schreibfunktionen mit expliziten Escapeparametern nutzen, Array-/Objektpfade konsistent behandeln, Encoding und Formelschutz als bewusste Exportoptionen dokumentieren. Streaming erst für tatsächlich große Exporte ergänzen; vorhandene Legacykodierung nicht still ändern.

#### ML-028 – XML-Konverter verliert Text und erzeugt ungültige Listentags

**Kategorie:** Bug · **Schweregrad:** Mittel · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Mittel

**Positionen:** [XMLConverter.php](src/Helper/XMLConverter.php), Z. 28–46; [HTTPController.php](src/Controlling/HTTP/HTTPController.php), Z. 174–176.

**Befund:** `addChild($key, $value)` wird mit unvorbereitetem Text aufgerufen; Ampersands werden als Entities interpretiert. Numerische Arraykeys werden zu Elementnamen `0`, `1` usw. Objectcasts berücksichtigen `JsonSerializable` nicht. Bei jeder Rekursion wird der Teilbaum erneut in XML serialisiert, obwohl das Ergebnis im Elternaufruf ignoriert wird.

**Laufzeitnachweis:** `['name' => 'A & B']` löst eine Warnung aus und erzeugt `<name/>`. Eine Datensatzliste ergibt `<rows><0>...</0><1>...</1></rows>`, was kein wohlgeformter XML-Namensvertrag ist.

**Auswirkung:** Fehlerhafte API-/Fehlerantworten; verschachtelte Ausgabe hat einen technisch begründeten zusätzlichen Serialisierungsaufwand, noch ohne Zeitmessung. Kein ungesicherter allgemeiner XML-Uploadparser wird aus diesem Konverter abgeleitet.

**Vorschlag:** Text als Textnode behandeln, für Listen einen expliziten Itemnamen festlegen, gültige Namen prüfen und die Serialisierung einmal am Ende vornehmen. Unterstützung von JsonSerializable gezielt definieren.

#### ML-029 – ArrayReader verwechselt falsy Werte mit fehlenden Schlüsseln

**Kategorie:** Bug · **Schweregrad:** Mittel · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch

**Positionen:** [ArrayReader.php](src/Helper/ArrayReader.php), Z. 28–30, 55–70.

**Befund:** `?:` ersetzt gespeicherte Werte wie false, 0, `'0'`, `''` und `[]` durch den Fallback. Bei einem existierenden skalaren Zwischenwert ruft die Rekursion die arraytypisierte Methode mit einem Skalar auf.

**Laufzeitnachweis:** `get(['enabled' => false], 'enabled', true)` ergibt `true`; `get(['a' => 1], 'a.b', 'fallback')` wirft TypeError.

**Auswirkung:** Konfigurationsschalter können unerwartet eingeschaltet werden; für Sicherheitsflags ist die Auswirkung anwendungsabhängig. Callable-Fallbacks können trotz vorhandener Werte ausgeführt werden.

**Vorschlag:** Existenzstatus vom Wert trennen und falsy Werte erhalten; an nicht traversierbaren Zwischenknoten den vereinbarten Fallback liefern. Nullsemantik separat festlegen. Der Wrapper `getConfig()` kann bestehen bleiben.

### 3.5 Module und Betriebsrobustheit

#### ML-030 – SQL-Dateiexecutor überspringt die letzte unterminierte Anweisung

**Kategorie:** Bug · **Schweregrad:** Hoch · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch

**Positionen:** [SQLFileExecuter.php](src/Data/Database/SQL/SQLFileExecuter.php), Z. 52–81; [Jobmigration](src/Modules/JobManagement/Migrations/202001281220.sql), Z. 46–53; [JobForProcessingModel.php](src/Modules/JobManagement/Model/JobForProcessingModel.php), Z. 26.

**Befund:** Ausführung erfolgt nur, wenn die letzte Position einer einzelnen getrimmten Zeile ein Semikolon ist. Ein am EOF verbleibender SQL-String wird ignoriert. Die mitgelieferte Jobmigration endet mit einer CREATE-VIEW-Anweisung ohne Semikolon.

**Laufzeitnachweis:** Ein Executorlauf mit einem ausschließlich aufzeichnenden Connection-Testdouble zeigt für die reale Jobmigration nur drei CREATE-TABLE-Anweisungen, kein CREATE VIEW. Eine SQLite-Testdatei mit abgeschlossenem CREATE TABLE und unterminiertem CREATE VIEW meldet Erfolg, enthält danach aber nur die Tabelle.

**Auswirkung:** `vJobsForProcessing` fehlt nach vermeintlich erfolgreicher Migration; der Worker kann keine Jobs darüber laden.

**Vorschlag:** Zuerst das mitgelieferte SQL abschließen und Restinhalt am EOF mindestens als Fehler behandeln. Den unterstützten SQL-Dateivertrag dokumentieren: Mehrere Statements pro Zeile, mehrzeilige Blockkommentare, Semikolons in Literalen, DELIMITER-/Trigger-/Procedure-Syntax werden vom aktuellen Zeilenparser nicht zuverlässig verarbeitet. Ein universeller SQL-Parser wäre für diese Library unverhältnismäßig; lieber ein enger verlässlicher Vertrag.

#### ML-031 – SQL-Exceptions rollen gestartete Transaktionen nicht zurück

**Kategorie:** Bug · **Schweregrad:** Hoch · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch

**Positionen:** [SQLFileExecuter.php](src/Data/Database/SQL/SQLFileExecuter.php), Z. 42–78; [Connection.php](src/Data/Database/SQL/Connection.php), Z. 176–193; [MigrationManager.php](src/Modules/Migration/Lib/MigrationManager.php), Z. 116, 153.

**Befund:** Rollback ist nur bei `executeRaw() === false` vorgesehen. Bei Exception-Errormode verlässt eine SQL-Ausnahme diesen Pfad vorher. Die Dokumentation beschreibt transaktionale Ausführung, der Parameterdefault ist jedoch false, und der MigrationManager aktiviert keine Transaktion.

**Laufzeitnachweis:** SQLite-Testdatei mit gültigem CREATE TABLE und anschließender ungültiger Anweisung; nach Catch bleibt `PDO::inTransaction()` true.

**Auswirkung:** Offene Transaktionen, inkonsistente Folgeschritte und partiell ausgeführte Migrationen. MySQL-DDL kann unabhängig davon implizit committen; ein generelles Alles-oder-nichts-Versprechen wäre dort auch mit Catch falsch.

**Vorschlag:** Besitz einer selbst gestarteten Transaktion verfolgen und bei jeder Throwable kontrolliert zurückrollen. Verhalten innerhalb bestehender Transaktionen festlegen; Statusschreibung und DML möglichst gemeinsam behandeln. DDL-Grenzen in der Dokumentation konkret nennen.

#### ML-032 – Migrationsprüfung und Speicherung verwenden verschiedene Dateidentitäten

**Kategorie:** Bug · **Schweregrad:** Hoch · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch

**Positionen:** [MigrationManager.php](src/Modules/Migration/Lib/MigrationManager.php), Z. 66, 148, 156, 205–215; [Migrationschema](src/Modules/Migration/Migrations/000000000001.sql), Z. 1–7.

**Befund:** Vor Ausführung wird der übergebene Pfad geprüft; gespeichert wird nur `basename($migrationFile)`. Die Modullisten liefern absolute Pfade. `getNonMigratedFilesInModules()` normalisiert im Gegensatz zu `migrate()` bereits auf basename. Kein Unique-Key verhindert doppelte Statuszeilen für Modul und Datei.

**Laufzeitnachweis:** Für denselben gespeicherten Status ergibt `hasFileBeenMigrated('Review', 'file.sql')` true, mit `/review/file.sql` false.

**Auswirkung:** Erneute Einzelmigrationen können bereits ausgeführtes SQL wieder ausführen; parallele Prozesse können dieselbe Migration starten. Wiederholung kann scheitern oder Daten beschädigen, abhängig vom Script.

**Vorschlag:** Eine gemeinsame stabile Identität, idealerweise Modul plus innerhalb des Moduls eindeutiger Dateiname; an sämtlichen Einstiegspunkten identisch normalisieren. Eindeutigkeit in DB ergänzen. Checksumme/Lock sind erst anschließend zu bewerten, nicht Voraussetzung für den kleinen Identitätsfix.

#### ML-033 – Migrationsinitialisierung und Ablauf melden irreführenden Erfolg

**Kategorie:** Bug · **Schweregrad:** Mittel · **Evidenz:** N · **Aufwand:** Mittel · **Nutzen:** Mittel

**Positionen:** [MigrationManager.php](src/Modules/Migration/Lib/MigrationManager.php), Z. 89–98, 105–129, 153–160; [MigrationCommandController.php](src/Modules/Migration/Commands/MigrationCommandController.php), Z. 71–88.

**Befund:** Fehlt die Defaultconnection, ist das nullsafe Executeergebnis `null`; `null !== false` wird als vorhandene Tabelle interpretiert. Nach `loadAndExecute()` wird dessen boolescher Erfolg nicht geprüft, bevor Status geschrieben wird. `migrateAll()` sortiert vollständige Pfade, also primär Modulverzeichnisse statt unbedingt Migrationsversionen. Bei einem false-Ergebnis meldet es „Aborting“, führt die Schleife aber fort. Datenbankfehler und fehlende Tabelle sind bei der Existenzprüfung nicht differenziert.

**Auswirkung:** Irreführende Initialisierung, falsche Reihenfolgen bei Modulabhängigkeiten und Fortsetzung nach Teilfehlern. Nicht jede Modulreihenfolge ist heute falsch; der fehlende Vertrag wird bei Erweiterung relevant.

**Vorschlag:** Fehlende Verbindung explizit melden, Executorresultat prüfen, bei fehlgeschlagenem Lauf tatsächlich stoppen. Reihenfolge bewusst definieren: registrierte Modulreihenfolge plus Dateien oder explizite Versionen/Abhängigkeiten. Kein komplexer Migrationsgraph ohne realen Bedarf.

#### ML-034 – Jobclaim ist nicht atomar und hat keine Crash-Recovery

**Kategorie:** Architektur · **Schweregrad:** Hoch · **Evidenz:** R, Ablauf N · **Aufwand:** Mittel · **Nutzen:** Hoch bei Jobnutzung

**Positionen:** [JobConsumerService.php](src/Modules/JobManagement/Service/JobConsumerService.php), Z. 51–73, 112–133; [WorkerCommandController.php](src/Modules/JobManagement/Commands/WorkerCommandController.php), Z. 120–145; [Jobmigration](src/Modules/JobManagement/Migrations/202001281220.sql), Z. 46–53.

**Befund:** Worker lesen offene Kandidaten, ändern anschließend ein In-Memory-Model auf PROCESSING und speichern ohne konditionales DB-Update/Lock. Zwei Prozesse können dieselbe alte OPEN-Zeile lesen und beide verarbeiten. Status und Historie werden getrennt geschrieben; Speicherrückgaben werden ignoriert. Ein abgestürzter Worker kann PROCESSING-Jobs dauerhaft liegenlassen; die View sucht nur OPEN.

**Auswirkung:** Doppelte externe Nebenwirkungen, verlorene Jobs und inkonsistente Historie. Ein tatsächlicher Zwei-Prozess-Race wurde nicht ausgeführt; das TOCTOU-Muster ist aus dem Ablauf belegbar. Nur für Anwendungen mit mehreren Workern oder Crashanforderungen relevant.

**Vorschlag:** Kleine atomare Claimoperation mit `WHERE id = ... AND status = OPEN` und Prüfung betroffener Zeilen. Besitzer/Lease nur ergänzen, wenn Recovery gebraucht wird; Idempotenz bleibt Anwendungsverantwortung. Status-/Historykonsistenz mit einer erhaltenen Connection behandeln. Vorher ML-007–009, ML-030–031 korrigieren. Keine externe Queue als automatische Voraussetzung.

#### ML-035 – Job-JSON-Getter liefern Objekte trotz Arrayvertrag

**Kategorie:** Bug · **Schweregrad:** Hoch · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch bei Jobnutzung

**Positionen:** [JobModel.php](src/Modules/JobManagement/Model/JobModel.php), Z. 199–219; [JobProducerService.php](src/Modules/JobManagement/Service/JobProducerService.php), Z. 34–45; [JobConsumerService.php](src/Modules/JobManagement/Service/JobConsumerService.php), Z. 98–100; [JobTypeModel.php](src/Modules/JobManagement/Model/JobTypeModel.php), Z. 101–106.

**Befund:** `getPayloadArray()` und `getParameterArray()` verwenden `json_decode()` ohne associative=true. Associative PHP-Payloads werden vom Producer als JSON-Objekt geschrieben und als stdClass zurückgegeben. Invalides JSON kann ebenfalls null statt Array liefern. JSON-Schreibfehler werden nicht konsequent behandelt.

**Laufzeitnachweis:** Payload `{"a":1}` führt zu `Return value must be of type array, stdClass returned`.

**Auswirkung:** Gewöhnliche Jobs und das Wiederanlegen im INFINITE-Modus scheitern; leere JSON-Listen würden den Fehler verdecken.

**Vorschlag:** Arrayvertrag durch associative Decoding und explizite Fehlerbehandlung erfüllen; Producer und Getter auf zulässige Payloadformen einigen. Ein Roundtrip mit einer echten associativen Payload ist wichtiger als zusätzliche reine Gettertests.

#### ML-036 – Worker-Shutdown kann falsche Jobs wieder öffnen

**Kategorie:** Bug · **Schweregrad:** Hoch · **Evidenz:** N/R · **Aufwand:** Mittel · **Nutzen:** Hoch bei Jobnutzung

**Positionen:** [WorkerCommandController.php](src/Modules/JobManagement/Commands/WorkerCommandController.php), Z. 147–183, 194–201, 226–239; [JobConsumerService.php](src/Modules/JobManagement/Service/JobConsumerService.php), Z. 85–89; [JobModel.php](src/Modules/JobManagement/Model/JobModel.php), Z. 181–183.

**Befund:** Shutdown ermittelt den Job über den letzten Listenindex und setzt ihn unabhängig von tatsächlichem Besitz/Status auf OPEN, einschließlich Attemptdekrement. Der Index bleibt nach erfolgreicher Verarbeitung gesetzt. Asynchrone Signale führen DB-Änderungen mitten im laufenden Handler aus. SIGHUP ruft `run()` rekursiv auf, obwohl `loopShouldRun` false bleibt. Nicht-IJobWorker-Instanzen lassen den bereits geclaimten Job ohne Ergebnis zurück. Die View berücksichtigt `activeState` nicht.

**Auswirkung:** Bereits abgeschlossene oder fremd bearbeitete Jobs können erneut freigegeben werden; Abbruch während Verarbeitung kann doppelte Verarbeitung ermöglichen. Restartpfad ist inkonsistent. Diese Lebenszyklusabläufe wurden statisch analysiert, keine Signale an einen produktiven Worker gesendet.

**Vorschlag:** Den tatsächlich geclaimten aktuellen Job separat verfolgen; bei Abschluss sofort freigeben. Signalhandler sollen primär einen Stop-/Restartwunsch setzen, kontrollierte DB-Schritte an sichere Loopgrenzen verlegen. Nur eigene noch PROCESSING-Jobs zurücksetzen. INFINITE-Semantik, Retryanzahl, deaktivierte Jobs und Historienwachstum klar dokumentieren; nutzlose `listTypes()`-Stubfunktion erst bei Bedarf vervollständigen.

#### ML-037 – Konfigurationsschema wird an falscher Stelle und unvollständig geprüft

**Kategorie:** Bug · **Schweregrad:** Hoch · **Evidenz:** N · **Aufwand:** Mittel · **Nutzen:** Hoch bei Modulnutzung

**Positionen:** [ConfigurationService.php](src/Modules/GlobalConfiguration/Service/ConfigurationService.php), Z. 145–176, 186–235, 350–370; [SectorModel.php](src/Modules/GlobalConfiguration/Model/SectorModel.php), Z. 118–120.

**Befund:** Beim Feldspeichern wird `validateSectionIdentifierAgainstSchema($sector, $identifier)` mit dem Feldidentifier aufgerufen, obwohl die Funktion Top-Level-Sectionkeys prüft. `validateFieldAgainstSchema()` ist vollständig auskommentiert. Der Speichercode nutzt `save()` statt durchgehend eigener Modelvalidierung. Das Schema-JSON wird nicht auf Decodefehler/Arrayform geprüft.

**Laufzeitnachweis:** Für `{"appearance":{"color":[]}}` akzeptiert die private Top-Level-Prüfung `appearance`, aber lehnt das zugehörige Feld `color` ab. Diese Prüfung wurde isoliert ohne DB ausgeführt.

**Auswirkung:** Sinnvoll konfigurierte Felder können nicht gespeichert werden; tatsächliche Inhaltsregeln werden nicht durchgesetzt. Die API und ihr Kommentarton versprechen mehr Validierung als implementiert.

**Vorschlag:** Erst entscheiden, ob das Modul Inhaltsvalidierung wirklich braucht. Bei Beibehaltung Section und Field getrennt prüfen, eigene Modelvalidierung ausführen und konkrete Fehler verfügbar machen. Alternativ unvollständiges Schemakonzept als experimentell begrenzen, statt neue Schemaengine zu entwickeln.

#### ML-038 – Konfigurationsidentität und Nullverträge sind inkonsistent

**Kategorie:** Bug · **Schweregrad:** Mittel · **Evidenz:** N/R · **Aufwand:** Mittel · **Nutzen:** Mittel

**Positionen:** [GlobalConfiguration-Migration](src/Modules/GlobalConfiguration/Migrations/20180613152200.sql), Z. 11–35; [ConfigurationService.php](src/Modules/GlobalConfiguration/Service/ConfigurationService.php), Z. 42–56, 326–329, 350–373; [SectionFieldModel.php](src/Modules/GlobalConfiguration/Model/SectionFieldModel.php), Z. 120–151; [SectorModel.php](src/Modules/GlobalConfiguration/Model/SectorModel.php), Z. 61–74.

**Befund:** Sections/Felder haben keine eindeutigen Keys für `(sectorid, identifier)` beziehungsweise `(sectionid, identifier)`, während Existenzprüfungen `count() === 1` erwarten. Check→Create ist ohne atomare Absicherung. Nullable Content/Typeinformation im Schema und den Settern widersprechen string-Gettern. `config()` beschreibt den Fieldteil als optional, destructuriert aber drei Segmente und verlangt im Folgeaufruf einen String. `sectorschemaid` wird im Model angesprochen, existiert aber nicht in der mitgelieferten Migration.

**Laufzeitnachweis:** `SectionFieldModel(['content' => null])->getContent()` wirft TypeError.

**Auswirkung:** Race-bedingte Duplikate, unklare Reads und Laufzeitfehler für erlaubte Daten. Das Mehrprozessrennen wurde nicht nachgestellt.

**Vorschlag:** DB-Eindeutigkeit anhand tatsächlicher Hierarchie ergänzen, bestehende Duplikate vor Schemaänderung prüfen; Pfadformat und Nullverträge angleichen. Mehrstufiges `setConfig()` kontrolliert transaktional beziehungsweise idempotent gestalten. Ungenutzte historische Schemafelder nicht ohne Kompatibilitätsprüfung weitertragen.

#### ML-039 – Einzelner Konfigurationswert benötigt sechs SELECTs

**Kategorie:** Performance · **Schweregrad:** Mittel · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Hoch bei häufiger Nutzung

**Positionen:** [ConfigurationService.php](src/Modules/GlobalConfiguration/Service/ConfigurationService.php), Z. 268–315; [SectorModel.php](src/Modules/GlobalConfiguration/Model/SectorModel.php), Z. 129–131; [SectionModel.php](src/Modules/GlobalConfiguration/Model/SectionModel.php), Z. 119–121.

**Befund:** Pro Hierarchieebene wird zuerst Existenz gezählt und danach die Zeile geladen. Ein vorhandener Wert verursacht drei COUNT- plus drei SELECT-Zeilenabfragen. `getSectorConfig()` lädt Felder zusätzlich je Section einzeln.

**Laufzeitnachweis:** Instrumentierte SQLite-Connection, bereits bestehende Testhierarchie: `getConfig('site', 'appearance', 'color')` liefert `blue` bei genau sechs SELECTs. Die Probe behält die Verbindung bewusst bei, siehe Methodik.

**Auswirkung:** Nachgewiesene unnötige DB-Arbeit; keine behauptete Millisekundenersparnis. Netzwerklatenz wird die Wirkung bei entfernten DBs verstärken. Mehrere Konfigurationszugriffe pro Request vervielfachen sie.

**Vorschlag:** COUNT-before-read entfernen; direkt nullable Zeilen laden, später optional eine klar parametrisierte Joinabfrage. Häufige vollständige Sektoren batchweise laden. Erst danach bedarfsabhängiger Requestcache; keine neue Cacheinfrastruktur als erster Schritt.

### 3.6 Objektlebenszyklen, CLI, Tests und Wartung

#### ML-040 – Factory-/Singleton-Verträge sind implizit und teilweise widersprüchlich

**Kategorie:** Architektur · **Schweregrad:** Mittel · **Evidenz:** N/R · **Aufwand:** Mittel · **Nutzen:** Mittel

**Positionen:** [ObjectFactory.php](src/ObjectHandling/ObjectFactory.php), Z. 38–47, 59–67; [SingletonTrait.php](src/ObjectHandling/SingletonTrait.php), Z. 23–35, 51–53; [AnnotationParser.php](src/ObjectHandling/AnnotationParser.php), Z. 67–82, 119–155; [BaseController.php](src/Controlling/BaseController.php), Z. 33–44; [Mediator.php](src/Event/Mediator.php), Z. 57–62; [ModuleManager.php](src/Moduling/ModuleManager.php), Z. 24–33.

**Befund:** Singleton-Factory ignoriert `$enableAnnotations = false` bei direkter Traitnutzung: `getInstance()` ruft immer `ObjectFactory::create()` mit Default auf. Zwei Speicherwege und fehlende Lifecycle-/Reset-APIs halten Controllerzustand, Handler und Registrierungen pro Prozess. Konstruktorargumente wirken nur beim ersten Singletonzugriff. Der Trait verhindert mit leerem `__wakeup()` das Unserialisieren entgegen Kommentar nicht. Zyklische Injektionen haben keine Erkennung; die Instanz wird erst nach vollständiger Erstellung registriert. Docblock-Erkennung setzt erhaltene Kommentare voraus.

**Laufzeitnachweis:** Eine Traitklasse mit uninitialisierter `@inject`-Property wird trotz `ObjectFactory::singleton(..., [], false)` injiziert. Ein zyklischer Graph wurde aus Vorsicht nicht bis zur Ressourcenerschöpfung ausgeführt.

**Auswirkung:** Überraschende Konfiguration und Testisolation; in langen Prozessen können Request-/Middlewarewerte und Listener weiterleben. Das ist kein Grund, alle statischen APIs sofort abzuschaffen.

**Vorschlag:** Flags konsistent behandeln, kleine gezielte Reset-/Abmeldefunktionen und dokumentierte Lebenszeiten. Zyklusfehler früh erkennen. Explizite Konstruktorparameter oder wenige gezielte Factories als Alternative zur Docblock-Injektion anbieten; einen allgemeinen DI-Container nicht ergänzen. PHP-Attribute erst nach realem Bedarf erwägen.

#### ML-041 – CLI-Optionsreihenfolge beeinflusst PHP-Argumentaufruf

**Kategorie:** Bug · **Schweregrad:** Mittel · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Mittel

**Positionen:** [CLI-Router](src/Routing/CLI/Router.php), Z. 65–108, 134; [Caller.php](src/Controlling/Caller.php), Z. 35.

**Befund:** Parser mischt numerische Positionsargumente und Stringkeys für Optionen. `call_user_func_array()` behandelt Stringkeys unter PHP 8 als Named Arguments. Nach einer Option hinzugefügte Positionsargumente sind daher nicht zulässig. Unbekannte Optionen werden implizit zu unbekannten Parametern; `--` als Ende der Optionen ist nicht definiert, negative Werte und leere Folgestrings werden nicht zuverlässig abgedeckt.

**Laufzeitnachweis:** `probe --flag --value=test positional` führt zu `Cannot use positional argument after named argument`.

**Auswirkung:** Bedienung hängt von Reihenfolge und PHP-Parameternamen ab; Umbenennung eines Actionparameters wird unbemerkt zum CLI-Breaking-Change.

**Vorschlag:** Einen begrenzten klaren Argumentvertrag festlegen und vor dem Aufruf normalisieren/validieren. Kleine Commandbeschreibung mit Beispielen reicht; kein vollwertiges Consoleframework notwendig. Fehlerexitcodes mit ML-014 lösen.

#### ML-042 – Tests prüfen überwiegend kleine Einzelmethoden, kaum kritische Zusammenspielwege

**Kategorie:** Codequalität · **Schweregrad:** Hoch · **Evidenz:** N · **Aufwand:** Groß, schrittweise · **Nutzen:** Hoch

**Positionen:** [tests](tests); konkret [ConnectionTest.php](tests/Data/ConnectionTest.php), Z. 72–73; [MediatorTest.php](tests/Event/MediatorTest.php), Z. 19–22; [ValidationTest.php](tests/Data/Validation/ValidationTest.php), Z. 126–148, 285–312, 463–480; [CSVHelperTest.php](tests/Helper/CSVHelperTest.php), Z. 43–59; [ConnectionManagerTest.php](tests/Data/ConnectionManagerTest.php), Z. 21–38.

**Befund:** Keine Tests für HTTP-/CLI-Router, Caller, Middleware, Base-/ModelRepository-CRUD, DatabaseAbstractionModel, ValidatorTrait-Scopes oder die Fachmodule. Mediator wird nur auf Singletontyp geprüft, nicht auf Registrierung/Dispatch. Validator-Tests umgehen die defekten Konstanten. Ein SELECT-Test assertiert den früheren INSERT-Rückgabewert. CSV-Callbacktest führt den angegebenen Callbackpfad nicht aus. Tests teilen eine feste SQLite-Datei und statische Managerzustände; Tempdateitests räumen nicht auf.

**Auswirkung:** Die 162 erfolgreichen Tests belegen vorhandene geprüfte Fälle, nicht durchgängige Betriebsreife. Eine Prozentabdeckung lässt sich daraus nicht seriös ableiten.

**Vorschlag:** Zuerst Regressionstests pro kritischem Befund, danach kleine Integrationstests entlang der Nutzungspfade. SQLite für portable Builderlogik, gezieltes MySQL für Modul-DDL und parallele Claims. Je Test eigene Verbindungen/Fixtures und Resetzustände. Keine große Testarchitektur oder spiegelbildlichen Gettertests nötig.

#### ML-043 – CI prüft den Git-Checkout nicht reproduzierbar und erzeugt keine Coverage

**Kategorie:** Codequalität · **Schweregrad:** Hoch · **Evidenz:** N/R · **Aufwand:** Mittel · **Nutzen:** Hoch

**Positionen:** [php.yml](.github/workflows/php.yml), Z. 3–8, 16–45; [.gitignore](.gitignore), Z. 2; [composer.json](composer.json), Z. 19–22; [phpstan.neon](phpstan.neon), Z. 2–7.

**Befund:** Workflow startet bewusst nur manuell. Es gibt keine festgelegte PHP-Version/-Matrix oder Extensioneinrichtung, während das Devtoolset eine konkrete moderne Plattform benötigt. `composer.lock` ist lokal vorhanden, aber ignoriert und nicht getrackt; der Cachekey kann im Checkout deshalb nicht nach Dependencyänderungen differenzieren. Ein Coverage-Upload ist konfiguriert, aber kein Schritt erzeugt Coverage und kein entsprechender Treiber wird eingerichtet. PHPCS wird im Workflow nicht aufgerufen.

**Auswirkung:** Dependencyauflösung kann sich zwischen Läufen unterscheiden; Plattform-/Kompatibilitätsprobleme kommen spät ans Licht. Ein tatsächlicher aktueller GitHub-Run wurde nicht geprüft, daher keine pauschale Behauptung eines defekten Builds. Der lokale PHPStan-Erfolg ist zusätzlich durch flexible Modeltypkonfiguration begrenzt.

**Vorschlag:** Bewusste Entscheidung über automatische Trigger respektieren, aber mindestens einen reproduzierbaren manuellen Workflow mit expliziter PHP-/Extensionplattform schaffen. Unterstützte Laufzeit plus Entwicklerplattform testen. Library-Lockfile kann eine bewusste Policy sein; alternativ auf klar definierte Dependency-/Cacheinputs setzen. Coverage nur hochladen, wenn tatsächlich erzeugt. Autoload-Smokechecks und Verhaltensprüfungen ergänzen.

#### ML-044 – Einstieg und öffentliche Konventionen sind kaum dokumentiert

**Kategorie:** Dokumentation · **Schweregrad:** Hoch · **Evidenz:** N · **Aufwand:** Mittel · **Nutzen:** Hoch

**Positionen:** [README.md](README.md), Z. 19–43; [Modules/README.md](src/Modules/README.md), Z. 1–3; [BaseController.php](src/Controlling/BaseController.php), Z. 113–135; [Connection.php](src/Data/Database/SQL/Connection.php), Z. 50–57; [Model.php](src/Data/Model.php), Z. 9–14.

**Befund:** README erklärt Motivation und Abgrenzung gut, aber keine Installation, lauffähige kleine Anwendung, DB-Einrichtung, Action-Sichtbarkeit, Migration-/Jobabläufe oder stabile API-/Releasegrenzen. Docblocks wiederholen oft nur Typen; Semantik, Zustandsverhalten und Nebenwirkungen bleiben offen. Der doppelte „What it includes“-Titel ist geringfügig, das fehlende praktische Beispiel ist wesentlich.

**Auswirkung:** Neue Nutzer müssen intern lesen, bevor die vermeintlich kurze API sicher bedienbar ist. Fehlerumgehungen können sich als lokale Konventionen verfestigen.

**Vorschlag:** Nach Stabilisierung drei kleine getestete Anwendungsrezepte: HTML-Seite, Formular, DB-Liste/Bearbeitung; anschließend Modulrezepte. Voraussetzungen, Fehlerverträge, Side Effects, Vertrauensgrenzen, Raw-APIs und Lifecycle dokumentieren. Kleine Kompatibilitäts-/Changelog-Policy für Namens-/Verhaltensänderungen; kein umfangreiches Dokumentationsportal erforderlich.

#### ML-045 – Tempdateien und Dateihelper melden Fehler inkonsistent

**Kategorie:** Bug · **Schweregrad:** Niedrig · **Evidenz:** N · **Aufwand:** Klein · **Nutzen:** Mittel

**Positionen:** [TempFileHelper.php](src/Helper/TempFileHelper.php), Z. 25–35; [CSVHelper.php](src/Helper/CSVHelper.php), Z. 178; [TempFileHelperTest.php](tests/Helper/TempFileHelperTest.php), Z. 22–45; [EmbedImageHelper.php](src/Helper/EmbedImageHelper.php), Z. 28–43.

**Befund:** `TempFileHelper::write('')` legt erfolgreich eine leere Datei an, liefert aber wegen des 0-Byte-Ergebnisses null und verliert damit den Pfad. Auch nach tatsächlichem Schreibfehler bleibt die zuvor angelegte Datei zurück. CSV-Save ignoriert bool/Byteergebnis. Bildhelper lädt Datei vollständig und detektiert ihren MIME-Typ bei Bedarf zusätzlich; Dateipfade sind freie Aufruferparameter, keine uploadbezogene Sicherheits-API.

**Auswirkung:** Unnötige Tempdateien und unbemerkte Exportfehler. Freie Dateipfade sind nur bei Übergabe unvertrauenswürdiger Pfade ein Anwendungsrisiko; keine vorhandene Path-Traversal-Route wurde gefunden.

**Vorschlag:** `file_put_contents() === false` unterscheiden, Fehlerdatei kontrolliert bereinigen, Rückgabeverträge vereinheitlichen und Tests aufräumen. Kein generelles Dateiverwaltungsmodul nötig.

#### ML-046 – Kleine Legacy- und Stilreste erhöhen die Pflegefläche

**Kategorie:** Codequalität · **Schweregrad:** Niedrig · **Evidenz:** N · **Aufwand:** Klein für Deprecations, Mittel für Bereinigung · **Nutzen:** Mittel

**Positionen:** [AnnotationParser.php](src/ObjectHandling/AnnotationParser.php), Z. 97, 100–109, 124; [EmbedImageHelper.php](src/Helper/EmbedImageHelper.php), Z. 43; [DatabaseAbstractionModel.php](src/Data/Database/SQL/DatabaseAbstractionModel.php), Z. 23, 52, 440; [BaseRepository.php](src/Data/Database/SQL/BaseRepository.php), Z. 23–61; [StringHelper.php](src/Helper/StringHelper.php), Z. 20–56; [phpcs.xml](phpcs.xml).

**Befund:** PHP 8.5 meldet `ReflectionProperty::setAccessible()` und `finfo_close()` als deprecated; die Suite bestätigt beide Ursachen. Unbenutzte Variablen/Imports, auskommentierte Experimente, doppelte `array_reverse()`-Operationen, trivial benannte Stringkonstanten und einfache PHP-8-Stringwrapper erschweren punktuell die Übersicht. Umfangreiche manuell kopierte PHPCS-Regeldokumentation wirkt größer als ihr Nutzen. Public API enthält historische Schreibweisen wie `Moduling`, `SQLFileExecuter`, `INACITVE`, `FILTER_MODE_AFTER_AFTER_FETCH`.

**Auswirkung:** Begrenzter direkter Schaden; zusätzliche Ablenkung und riskante spontane Umbenennungen. Weitgehend einheitliche Formatierung und 0 PHPCS-Fehler sprechen gegen einen pauschalen Stilrefactor.

**Vorschlag:** Deprecations im Rahmen der tatsächlich unterstützten PHP-Versionen beseitigen; totes Material bei betroffenen Änderungen entfernen. Wrapper ggf. intern native Funktionen verwenden lassen. Historische öffentliche Namen kompatibel aliasieren/deprecaten statt eines großflächigen Rename. `strict_types` und zusätzliche Typen gezielt an Grenzen einführen, nicht als ungetestete Massenänderung.

### 3.7 Frontend- und UI-Bewertung

MiniLoom stellt **Renderingwerkzeuge**, bisher keine UI-Bibliothek bereit. Das ist für eine PHP-Library ein sinnvoller Umfang, schließt die Zielsetzung „schnell schöne Anwendungen erstellen“ aber erst teilweise ab.

| Bereich | Vorhanden | Bewertung und Grenze |
|---|---|---|
| PHP-Dateitemplates | `renderFile()` mit View-Daten | Direkter Einstieg und OPcache-fähige native Dateien; ML-018/019 zuerst beheben |
| HTML-/PHP-Strings | `renderHtml()` mit eval | Praktisch für vertrauenswürdige Experimente; erhöhte Vertrauens- und Parsinganforderung |
| Platzhalter | `interpolate()` | Kleine API, derzeit Literal-/Regexprobleme; kein Auto-Escaping |
| Partials/Layouts | Native `require` oder weitere Rendercalls möglich | Wiederverwendbar, aber nicht als Rezept oder konsistente kleine API dokumentiert |
| Darstellung vs. Logik | Controller können Viewdaten an Templates übergeben | Keine technische Sperre für DB-/Geschäftslogik in Templates; ein Beispielvertrag genügt zunächst |
| CSS/JavaScript | Keine gebündelten Assets oder Pipeline | Anwendungen können lokale Dateien direkt einbinden; kein Zwang zu Buildtools |
| Responsive Gestaltung | Keine responsive Demo oder Komponenten | Qualitätsziel bleibt Aufgabe der Anwendung; kleines Musterlayout kann Nutzen haben |
| Bildintegration | Data-URI-/Base64-Helper | Für kleine eingebettete Bilder/E-Mails nützlich; große wiederverwendete Webbilder besser normale URLs |
| UI-Komponenten | Keine eigenen Buttons/Form-/Navigation-Komponenten | Keine bestehende Komponentenarchitektur zu bewerten; optionale Vorlagen zuerst erproben |

Eine zusätzliche Templateengine oder ein Frontend-Framework ist nicht begründet. Höherer unmittelbarer Nutzen entsteht durch sicheres Literal-/File-Rendering, einen klaren Escapingvertrag und wenige kopierbare Layout-/Formularbeispiele.

### 3.8 Developer Experience: Aufwand für drei typische kleine Anwendungen

Die folgende Bewertung rekonstruiert den Aufwand anhand der **vorhandenen** APIs. Zeilenzahlen sind grobe Größenordnungen für handgeschriebenen Anwendungs-PHP-Code ohne Imports, Kommentare, Leerzeilen und HTML/CSS, keine gemessenen vollständigen Projekte. Geschäftslogik, Deployment und Contentumfang ändern sie erheblich. Wegen nachgewiesener Kernfehler ist die Zahl nicht mit „heute fehlerfrei sofort nutzbar“ gleichzusetzen.

#### Fall A: Kleine informative Webseite

Ohne Routing kann die Anwendung nach Composer-Einbindung unmittelbar `Renderer::renderFile($fixedTemplate, $selectedData)` aufrufen. Für mehrere feste Seiten genügen Routerregistrierungen und eine `BaseController`-Ableitung. Das folgende **Nutzungsbeispiel im Bericht** illustriert den heutigen Aufrufvertrag, implementiert keine Projektdatei:

```php
require __DIR__ . '/vendor/autoload.php';

class PageController extends \zeroline\MiniLoom\Controlling\BaseController
{
    protected function home(): string
    {
        return \zeroline\MiniLoom\Helper\Renderer::renderFile(
            __DIR__ . '/views/home.php',
            ['title' => 'Meine Seite']
        );
    }
}

$router = new \zeroline\MiniLoom\Routing\HTTP\Router();
$router->on(
    \zeroline\MiniLoom\Routing\HTTP\HTTPVerb::GET,
    '/', PageController::class, 'home'
);
$router->processRequest();
```

Im Template erfolgt HTML-Ausgabe beispielsweise über `htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`. Das Template selbst ist vertrauenswürdiger Anwendungscode.

**Aufwand:** Direkter Renderentry etwa 2–5 PHP-Zeilen; mit Router/Controller etwa 15–25, plus pro Seite eine Registrierung und kurze Action. Serverweiterleitung an den Einstieg und autoloadbare Appklassen sind Anwendungskonfiguration.

**DX-Bewertung:** Gute Eignung; keine DB und keine Module erforderlich. Der Einsatz von BaseController funktioniert als vorhandener Ausweichpfad, sollte aber nicht die fehlerhafte HTTP-Controller-API dauerhaft verdecken. Größtes Reduktionspotenzial: getestetes Grundrezept, klare Templatepfade und kleine dokumentierte Partial-/Layoutnutzung.

#### Fall B: Formularbasierte Anwendung

Erforderlich sind GET-Anzeige, POST-Verarbeitung, explizite Auswahl/Normalisierung der Eingabefelder, `ValidationModel::setFieldsForValidation()`, `isValid()/getErrors()`, erneutes Rendering mit erlaubten Werten und Redirect nach Erfolg. PHP-Sessions und CSRF-Prüfung stellt MiniLoom heute nicht bereit; diese Schritte gehören deshalb in den Anwendungscode. Aktuelle Regel-/Filterfehler und der HTTP-Autoloadfehler erhöhen den Aufwand vor einer verlässlichen Nutzung.

**Aufwandsbild:** etwa 15–25 Zeilen Einstieg/Registrierung, 25–45 Verarbeitung/Validierung, 15–30 CSRF-/Sessionbehandlung, 10–20 Zuordnung von Fehlern/alten Werten zur View: zusammen grob 65–120 PHP-Zeilen für ein kleines Formular, ohne eigentliche Geschäftsaktion und Markup. Die normale POST-API liefert Strings oder Arrays; die Anwendung muss etwa manipulierte Arrayeingaben behandeln, bevor sie Stringregeln nutzt.

**DX-Bewertung:** Die Feldregel-API spart Einzellogik, aber Fehlermeldungstexte, Value-Repopulation und CSRF sind wiederkehrende Arbeit. Zuerst konstante Regelzuordnung, sichere Eingabe-/Ausgabeverträge und ein getestetes Formularrezept. Danach lässt sich mit einem kleinen CSRF-Helper und Fehler-Mapping eventuell mehr gewinnen als mit einem Formbuilder. Eine konkrete Codeersparnis ist erst an demselben Beispiel vor/nach einer Erweiterung zu messen.

#### Fall C: Kleine datenbankgestützte Liste mit Bearbeitung

Connection konstruieren, verbinden und beim Manager registrieren; Tabelle per festem SQL anlegen; Queries über `BaseRepository` oder eine kleine `DatabaseAbstractionModel`-Ableitung; Controller für Liste/POST; Validierung, Fehlerausgabe und Pagination. Ein Active-Record-artiges Model benötigt normalerweise nur Tabellenname und Feldregeln, spart also wiederkehrendes CRUD-Mapping.

**Aufwandsbild:** etwa 10–20 PHP-Zeilen für DB-Setup, 10–25 Model-/Regeldeklaration, 35–70 Controller-/CRUD-Verarbeitung und 15–30 Formular-/Paginationzuordnung: zusammen grob 70–145 PHP-Zeilen zusätzlich zum Seiten-/Formulargrundgerüst, plus SQL-Schema. Nutzung von `BaseRepository` ohne Modelklasse ist für einfache Fälle ebenfalls möglich und umgeht ML-007, hat aber weiter die Buildergrenzen ML-003/004.

**DX-Bewertung:** Nominal kurze APIs, tatsächlich hohe Debuggingkosten im aktuellen Modelpfad. Deshalb erst Hydration, Verbindungsauswahl und Querylebenszyklus stabilisieren. Danach ein einziges lauffähiges Listen-/Bearbeitungsbeispiel und kleine Pagination-/Statuskonventionen. Ein neues ORM würde hier den Aufwand und die Abhängigkeiten erhöhen, ohne die vorhandene Idee sinnvoll zu bewahren.

#### Gemeinsamer Maßstab für spätere Entscheidungen

Für alle drei Rezepte künftig erfassen: Zeit bis zum ersten erfolgreichen Request, Anzahl expliziter Konfigurationsschritte, Anwendungs-PHP-Zeilen, Stellen mit manuellem Escaping/CSRF, Zahl der DB-Abfragen und Zeit zum Verstehen eines absichtlich ausgelösten Fehlers. Eine Erweiterung sollte einen belegbaren wiederkehrenden Schritt entfernen und weniger Pflegecode hinzufügen, als sie dauerhaft spart.

## 4. Quick Wins

Die Reihenfolge priorisiert Sicherheit und Datenkorrektheit vor Komfort. Nicht alle kleinen Änderungen sind automatisch kompatibilitätsneutral.

| Priorität | Maßnahme | Befunde | Aufwand | Nutzen | Erfolgskriterium |
|---|---|---|---|---|---|
| 1 | Leeres IN explizit abbilden | ML-003 | Klein | Hoch | Leere Auswahl liest/ändert/löscht keine Zeilen |
| 2 | Renderer-Steuerparameter vor Datenüberschreibung schützen | ML-018 | Klein | Hoch | `filename`/`html` aus View-Daten ändern kein ausgeführtes Template |
| 3 | Vollständige GCM-Taglänge prüfen | ML-020, begrenzter erster Teil | Klein | Hoch | Verkürzte/fehlende Tags werden vor OpenSSL abgelehnt |
| 4 | Komplexen Beziehungswert binden | ML-005 | Klein | Hoch | Daten ändern niemals SQL-Struktur |
| 5 | Deterministische Platzhalter | ML-004 | Klein | Hoch | Gleiche Feldnamen in WHERE/SET funktionieren |
| 6 | HTTP-PSR-4-Vertrag und Model-Hydration korrigieren | ML-001, ML-007 | Klein je Teil | Hoch | Frischer Autoload; vorhandene Model-ID/Daten korrekt |
| 7 | Benannte Verbindung richtig setzen, unbekannte Namen ablehnen | ML-008 | Klein | Hoch | Default-/Named-Testdaten bleiben getrennt |
| 8 | PDO-Verbindung erhalten | ML-009 | Klein | Hoch | Neue Modelklasse verliert keine laufende Transaktion |
| 9 | ValidatorRule-Zuordnung korrigieren | ML-024 | Klein | Hoch | Sämtliche Regelkonstanten im Trait ausführbar |
| 10 | Job-View-EOF und SQL-Rollback korrigieren | ML-030, ML-031 | Klein je Teil | Hoch | View vorhanden; Fehler hinterlässt keine eigene offene Transaktion |
| 11 | Migrationsidentität normalisieren; Job-JSON associative decodieren | ML-032, ML-035 | Klein je Teil | Hoch | Keine Pfadduplikate; Payload-Roundtrip als Array |
| 12 | Fehler-HTML escapen, Routerkey exakt, Cause erhalten | ML-014–016 | Klein je Teil | Hoch | Literalfehlermeldung, korrekte Route/Status/Ursache |
| 13 | Falsy-Arraywerte erhalten; Filterketten korrekt fortsetzen | ML-022, ML-029 | Klein je Teil | Hoch | false/0 bleiben Werte; jede Regel nutzt das vorige Ergebnis |
| 14 | Buffer-Cleanup und Literalinterpolation | ML-019 | Klein | Hoch | Fehler verändert Bufferlevel nicht; `$1` bleibt literal |
| 15 | COUNT-before-read bei Konfiguration entfernen | ML-039 | Klein | Hoch | Bestehender Wert mit höchstens drei statt sechs SELECTs |

Jede Umsetzung sollte einen kleinen überprüfbaren Auftrag bilden. Insbesondere Middlewaredispatch, Kryptografieformat-/JWT-Policy, globale Zustandsverwaltung und DB-Schemaveränderungen gehören trotz hoher Priorität nicht in einen beiläufigen Sammelrefactor.

## 5. Architektur- und Qualitätsverbesserungen

### 5.1 Eine eindeutige Action-Ausführung

**Bezug:** ML-013/014/017/041 · **Kategorie:** Architektur · **Schweregrad:** Hoch · **Aufwand:** Mittel · **Nutzen:** Hoch.

Ein kleiner gemeinsamer Dispatchpfad sollte registrierte Actions validieren, Middleware ausführen und danach die Action aufrufen. HTTP und CLI können ihre eigenen Ausgabe-/Fehlerregeln behalten. Eine zusätzliche Responseklasse ist nur gerechtfertigt, wenn ein klarer Middleware-Ablehnungsvertrag mit Strings/kleinen Exceptions nicht genügt. Header-/Echo-Seiteneffekte schrittweise an den Rand verlagern, nicht sofort auf vollständige PSR-7-/PSR-15-Infrastruktur wechseln.

**Kompatibilität:** Öffentliche und geschützte Actions, bestehende Middleware und bisherige Statusbehandlung benötigen einen Übergang. Registrierung fremder/internen Methoden bewusst einschränken. Architekturziel ist Vorhersehbarkeit, nicht mehr Schichten.

### 5.2 Connectionlebenszeit vom Queryzustand trennen

**Bezug:** ML-008–012 · **Kategorie:** Architektur · **Schweregrad:** Hoch · **Aufwand:** Mittel · **Nutzen:** Hoch.

Verbindung darf wiederverwendet werden; Querybedingungen sollen auf einen einzelnen Aufruf begrenzt sein. Erst sicheres Reset und idempotentes Connect; anschließend `repository()` mit neuer leichter Queryinstanz oder explizitem Queryfactory-Vertrag. Bestehende Fluentmethoden können erhalten bleiben. Ein Connectionparameter an wenigen Basiskonstruktoren erleichtert Tests, während `ConnectionManager` als Komfortfallback bestehen kann.

**Nicht erforderlich:** allgemeiner DI-Container, Repositoryinterface für jede Modelklasse oder vollständiges neues ORM. Eine abstrakte Schnittstelle ist dort sinnvoll, wo bereits zwei echte Implementierungen beziehungsweise Testgrenzen bestehen.

### 5.3 Model- und Transformationenverträge vereinfachen

**Bezug:** ML-007/022/025/026/037/038 · **Kategorie:** Codequalität · **Schweregrad:** Mittel · **Aufwand:** Mittel · **Nutzen:** Hoch.

Klare Unterscheidung zwischen DB-Zeile, Model und JSON-/Viewprojektion. Eine Datenkonvertierungsfunktion statt beliebiger Objectcasts; Normalisierung vor Validierung; Output-Escaping bei Darstellung. Offene Datenbehälter bleiben erlaubt. Feld-Allowlist und getrennte Ausgabeprojektion optional hinzufügen, wenn konkrete Anwendungen sie benötigen. Kleine, aussagekräftige Typen an Grenzen sind wertvoller als alle Magic Fields gleichzeitig auf deklarierte Properties umzustellen.

### 5.4 Fachmodule mit einem verlässlichen Mindestumfang betreiben

**Bezug:** ML-030–038 · **Kategorie:** Architektur · **Schweregrad:** Hoch · **Aufwand:** Groß, modular · **Nutzen:** Hoch für Nutzer dieser Module.

Jedes Modul braucht einen eigenständigen Installations-/Nutzungstest und einen dokumentierten Unterstützungsumfang. Migration: eindeutige Identität und ehrliche DDL-Grenzen. Configuration: entweder kleines zuverlässiges Lookup/Set oder tatsächlich geprüfte Schemaregeln. Jobs: zunächst verlässlicher Einzelworker; parallele Verarbeitung mit atomarem Claim nur bei definiertem Bedarf. Die bisherigen `IModule`-Listen sind ausreichend; komplexe Modulboot-/Serviceproviderhierarchien sind nicht notwendig.

### 5.5 Zustände für lange Prozesse kontrollieren

**Bezug:** ML-010/012/036/040 · **Kategorie:** Architektur · **Schweregrad:** Mittel · **Aufwand:** Mittel · **Nutzen:** Hoch im Worker, Mittel im Web.

Reset/Abmeldung für Modelcaches, Queryzustand, Middlewaredaten und Eventlistener gezielt anbieten. Die vorhandene API darf für einfache PHP-FPM-Requests kurz bleiben. Lange Prozesse brauchen zusätzlich definierte Batch-/Jobgrenzen. Coroutine-/Fiber- oder mehrere Requests pro Prozess sollten erst als unterstützt gelten, wenn Zustandstrennung tatsächlich geprüft wird.

## 6. Performance-Optimierungen

### 6.1 Nachweis, Risiko und Hypothese getrennt

Es wurden **keine belastbaren Web-Latenz- oder Durchsatzbenchmarks** durchgeführt. Nachgewiesen sind zusätzliche Operationen und Fehlverhalten, nicht pauschale Aussagen wie „MiniLoom ist langsam“ oder eine konkrete prozentuale Beschleunigung.

| Potential | Status | Konkrete Grundlage | Priorität / Aufwand / Nutzen |
|---|---|---|---|
| Konfigurationslookup | Nachgewiesene Zusatzarbeit | ML-039: sechs SELECTs für einen Wert | Hoch / Klein / Hoch |
| Leere Beziehungen | Nachgewiesene Zusatzarbeit | ML-012: zwei SELECTs bei zwei Zugriffen auf dieselbe leere Beziehung | Hoch / Klein / Hoch |
| Connectionaufbau | Nachgewiesener Austausch; Kosten ungemessen | ML-009: jedes neue Modelrepository ersetzt PDO | Sehr hoch wegen Korrektheit / Klein / Hoch |
| Model-Hydration | Nachgewiesene doppelte Konstruktion | ML-007: Model erneut aus Model bauen | Hoch wegen Korrektheit / Klein / Hoch |
| Modelmaterialisierung | Technisch begründetes Speicherrisiko | `Connection::getRows()` sammelt alle Rows; `readModels()` hält Rows plus Models, Z. 77–83 | Mittel / Mittel / bedarfsabhängig |
| Relation-N+1 | Technisch begründetes Queryrisiko | Jede Modelbeziehung lädt separat; Jobliste lädt Jobs und ggf. Typen zusätzlich | Mittel / Mittel / Hoch bei großen Listen |
| Konfigurationsübersicht | Nachweisbarer Queryaufbau, kein Lastbenchmark | Ein Sektorread, je Sektor Sectionread, je Section Fieldread | Mittel / Klein–Mittel / Mittel |
| Unbegrenzte Model-/Eventcaches | Technisch begründetes Langzeitrisiko | ML-012/040: keine Begrenzung/Abmeldung | Hoch im Worker / Mittel / Hoch dort |
| XML-Rekursion | Nachweisbare doppelte Serialisierung | ML-028: `asXML()` an jeder Rekursionsstufe | Niedrig–Mittel / Klein / Mittel bei großen Bäumen |
| Große CSV-Exporte | Technisch begründetes Speicherrisiko | Eingabearray + vollständiger Ausgabestring + Encodingkonvertierung | Mittel bei Bedarf / Mittel / Hoch bei großen Exporten |
| Base64-Bilder | Technisch begründeter Transfer-/Speichertradeoff | Ganze Datei + Base64string; etwa 4/3 Kodierungsgröße vor Kompression | Niedrig / Klein als Nutzungsempfehlung / Mittel |
| Docblock-Reflection | Hypothese für relevante Laufzeitkosten | Kommentare mehrfach geparst; Factory reflected Objekte | Erst messen / Klein–Mittel / ungeklärt |
| Autoloadoptimierung | Optionale Deploymentoptimierung | Composer-PSR-4 statt manueller Loader | Niedrig / Klein / ungeklärt |
| JWT/HMAC-Kosten | Kein Performanceproblem nachgewiesen | Native Hashfunktionen; Parsing kleiner Tokens | Nicht priorisieren |
| PBKDF2-Kosten | Sicherheits-/Performancetradeoff | Iterationszahl bestimmt bewusst CPU-Aufwand | Separat messen; keine Abschwächung zugunsten Speed |

Prepared-Statement-Caching, Hash-Mikrooptimierungen, pauschale Singleton-Vermehrung oder zusätzlicher Redis-Cache sind derzeit nicht begründet. Der CRC32-Routenfix vereinfacht die Logik aus Korrektheitsgründen; ein relevanter Speedgewinn muss nicht behauptet werden.

### 6.2 Sinnvolle Messpunkte

1. **Leerer Bootstrap:** Composer laden, danach einfacher Rendercall beziehungsweise eine feste Route. Laden aller Module ist kein fairer Pflichtbenchmark, weil die Library dies nicht verlangt.
2. **HTTP-Pfad:** feste Route → Caller → geschützte/öffentliche Action → Template; Coldstart und warmen OPcache getrennt messen, nach einheitlichem Dispatch.
3. **Datenzugriff:** Raw Rows gegenüber Modelmaterialisierung für 1/100/1.000/10.000 Zeilen; Queryzahl, Peak-RAM und Hydrationzeit erfassen.
4. **Konfiguration:** 1/10/100 Lookups pro Request, vorhandene/fehlende Werte, lokal und mit realistischer DB-Netzwerklatenz.
5. **Beziehungen:** 100 Eltern, keine/eine/viele Kinder; Ladeanzahl je Zugriff und erneuter Zugriff. Erst danach Batchladebedarf entscheiden.
6. **Renderer/Export:** 10/100 KB Templateausgabe, große CSV-/XML-Daten; Buffer-/Encoding-/Serialisierungskosten getrennt vom DB-Read.
7. **Worker:** mindestens mehrere Tausend Jobs beziehungsweise mehrere Stunden kontrollierter Testlauf; RAM und Cacheeinträge über Zeit, Pollingrate, Historienwachstum, Fehler-/Shutdownverhalten.
8. **KDF:** Passwortverschlüsselung auf Zielservern; Median/p95 für plausible Parameter bei ausreichender Sicherheitsmarge.

**Vorgehen:** feste PHP-/Extension-/DB-Versionen, identische Eingaben und Schema, Warmup, wiederholte Messungen mit `hrtime(true)`, `memory_get_peak_usage(true)`, Query- und Connectzählern. Keine produktive DB verändern. Median/p95 und Streuung angeben; parallele HTTP-Last erst nach stabilen Funktionstests. Messdaten zusammen mit Hardware, OPcache-/DB-Bufferzustand und Commit speichern. Queryreduktion kann sofort als Erfolgskriterium dienen; Zeit-/RAMversprechen benötigen Messungen.

## 7. Erweiterungspotenziale

Alle folgenden Punkte sind **optionale Vorschläge**, keine im Auftrag festgelegten neuen Funktionen. IDs E-01 bis E-08 bezeichnen spätere Entscheidungsoptionen. Das erste Review soll zunächst die bestehende Library stabilisieren.

| Priorität / ID | Vorschlag und konkrete Grundlage | Kategorie / Schweregrad | Nutzen | Aufwand | Wartungskosten | Zusätzliche Komplexität / Voraussetzung |
|---|---|---|---|---|---|---|
| 1 / E-01 | Drei getestete Anwendungsrezepte mit kleinem responsivem Layout und Formularfehlerdarstellung; ML-044 und Kapitel 3.8 | Dokumentation / Mittel | Hoch | Mittel | Niedrig | Niedrig; nach Kernfixes, überwiegend Beispielcode |
| 2 / E-02 | Optionaler kleiner CSRF-Helper mit sessiongebundenem Token und konstantem Vergleich | Funktionale Erweiterung / Mittel | Hoch für Formulare | Klein–Mittel | Mittel | Niedrig; Sessionownership bleibt bei App, kein Authsystem |
| 3 / E-03 | Eindeutiger HTML-Escaper als Templatekomfortfunktion | Funktionale Erweiterung / Mittel | Hoch | Klein | Niedrig | Sehr niedrig; an ML-023 anknüpfen, Kontextgrenzen dokumentieren |
| 4 / E-04 | Kleine Paginationkonvention/-hilfe nach COUNT-Fix, etwa Total/Limit/Offset plus URL-Rezept | Funktionale Erweiterung / Niedrig | Mittel–Hoch für Listen | Klein | Niedrig | Niedrig; kein eigener Collection-/Queryframeworklayer |
| 5 / E-05 | Parametrisierte Raw-Reads und optionaler Rowiterator/Streaming-Export | Funktionale Erweiterung / Mittel | Hoch für sichere Sonderqueries, Mittel sonst | Mittel | Mittel | Niedrig–Mittel; Statementlebenszeit und Fehlerverhalten definieren |
| 6 / E-06 | Kleine feste Pfadparameter, nur wenn reale Apps mehrere `/item/{id}`-Routen benötigen | Funktionale Erweiterung / Niedrig | Mittel | Mittel | Mittel | Mittel; Vorrang/Decoding/404/405 klären, exakte Routen erhalten |
| 7 / E-07 | Optionale Fehler-/Logcallback-Hooks und klare CLI-Ergebnisübergabe | Funktionale Erweiterung / Mittel | Mittel–Hoch | Klein–Mittel | Niedrig | Niedrig; bestehende Callbacks nutzen, kein Loggingframework nötig |
| 8 / E-08 | Kleine Partial-/Layoutkonvention mit lokalen CSS-/JS-Beispielen | Funktionale Erweiterung / Niedrig | Mittel | Klein–Mittel | Niedrig–Mittel | Niedrig; zuerst Beispiele, API nur bei wiederkehrendem Bedarf |

**Modernes PHP als Ideengeber:** Enums für begrenzte Werte sind bereits vorhanden und sinnvoll. Explizite Konstruktorparameter, PDO-Wertbindung, `JSON_THROW_ON_ERROR`, Generatoren für große Resultsets und strenge Vergleiche an Daten-/Sicherheitsgrenzen bringen konkreten Nutzen ohne Frameworkabhängigkeit. Interfaces sollten echte Erweiterungsgrenzen beschreiben, wie `IModule`/`IJobWorker`, nicht jede Klasse duplizieren.

**Derzeit kein belegter Bedarf:** neuer DI-Container, zusätzlicher Event Bus, neues ORM, automatische Service-Discovery, allgemeine Middlewarepipeline, Assetbundler, Frontend-Framework, vollständiger Formbuilder, Benutzer-/Rollen-/Adminsystem. Diese Ergänzungen würden den Umfang und den langfristigen Einzelentwickleraufwand deutlich erhöhen. Vorhandener Mediator und Datenzugriff sollten zunächst korrekt und nachvollziehbar sein.

## 8. Technische Schulden

| Schuld | Befunde | Langfristige Wirkung | Angemessene Behandlung |
|---|---|---|---|
| Ungeprüfte Kernintegration | ML-001/003/004/007/013/024/042 | Fehlerumgehungen in Anwendungen; jeder Release benötigt manuelle Nachprüfung | Kleine Regressionstests und End-to-End-Rezepte zuerst |
| Prozessglobaler Zustand ohne Lebenszeitvertrag | ML-009/010/012/040 | Worker-/Test-/Reentranzprobleme, schwer reproduzierbare Fehler | Queryzustand isolieren, Connection erhalten, gezielte Resets |
| Gemischte Daten-, Ausgabe- und Sicherheitsverträge | ML-005/006/017/018/022/023/026 | Unklare Verantwortlichkeit, Datenverlust/Injectionrisiken | Grenzen dokumentieren und konkret im vorhandenen Code absichern |
| Historische experimentelle Sicherheits-APIs | ML-020/021 | Formatänderungen werden teuer; Anwendungen können falsche Sicherheit annehmen | Kleine sichere unterstützte Teilmenge, explizite Migration |
| Mehr Backendversprechen als Tests | ML-002/011/030/043 | Stetig wachsende Dialekt-/Plattformpflege | Tatsächlichen Supportumfang begrenzen und nachweisen |
| Halb implementierte Fachmodule | ML-030–038 | Zusätzliche Betriebsfläche ohne verlässliche Verhaltensgarantie | Module separat stabilisieren oder klar experimentell markieren |
| Kleine öffentliche Legacy-Namen | ML-046 | Renames werden zu Breaking Changes | Kompatible Aliasse, keine Sammelumbenennung |
| Fehlende praktikable Einstiegspfade | ML-044 | Wissen verbleibt beim ursprünglichen Autor | Wenige getestete Rezepte plus Release-/Kompatibilitätsnotizen |

Die Hauptschuld liegt in unklaren Verträgen und fehlenden Zusammenspieltests, nicht in zu wenig Klassen oder Interfaces. Für einen einzelnen Entwickler ist ein enger geprüfter Funktionsumfang nachhaltiger als ein größerer nomineller Umfang. Core und Fachmodule sollten dabei unterschiedliche Reifegrade ausdrücklich haben dürfen.

## 9. Roadmap

Die folgenden Pakete sind **Vorschläge für spätere einzelne Implementierungsaufträge**, keine angelegten Tickets oder freigegebenen Änderungen. Innerhalb einer Phase haben Sicherheit und Bugs Vorrang vor Struktur, Performance, DX und neuen Funktionen. Tests begleiten jeden Fix; Phase 4 bedeutet kontinuierliche Qualitätssicherung und nicht, Tests erst am Schluss zu beginnen.

### Phase 1 – Stabilisierung

| Reihenfolge / Paket | Umfang | Befunde | Abhängigkeiten | Überprüfbares Ergebnis |
|---|---|---|---|---|
| P1-01 | Gefahr bei leeren IN-/NOT-IN-Listen beseitigen | ML-003 | Keine | SELECT/UPDATE/DELETE-Semantik einschließlich leerer Listen geprüft |
| P1-02 | Renderer-Code-/Datengrenze und Outputbuffer absichern | ML-018/019/023 | Keine; HTML-Helperumfang bewusst entscheiden | Daten überschreiben keine Steuerparameter; Fehler räumen Buffer auf; Literalwerte und Escapingfälle geprüft |
| P1-03 | Sicherheitskritische SQL-/Crypto-Grenzen korrigieren, sinnvoll einzeln bearbeiten | ML-005/006/020/021 | JWT-/Cipher-Legacyformat vor Änderung klären | Gebundene Relationwerte; kontrollierte Identifier; Tag-/Formatprüfungen; explizite Token-Algorithmuspolicy |
| P1-04 | Controller-Dispatch und öffentliche Fehler absichern | ML-001/013–017 | Autoloadvertrag vor HTTP-Integration | Middleware für alle erlaubten Actions; HTMLfehler literal; Status/Ursache erhalten |
| P1-05 | Datenzugriff verlässlich machen | ML-004/007–011/012 | ML-003; Connectionerhalt vor mehrmodeligen Transaktionstests | Hydration, Named Connection, wiederholte Feldbedingungen, JOIN/COUNT und Fehlerreset korrekt |
| P1-06 | Validierungs-/Filter-/Datenverträge korrigieren | ML-022/024–026/029 | Möglichst vor Modulvalidierung; Kompatibilitätssemantik klären | Regeln über Konstanten nutzbar; malformed Daten geordnet abgelehnt; falsy Werte erhalten |
| P1-07 | Migration- und Jobs-Grundpfade stabilisieren | ML-030–036 | P1-05/P1-06; keine echte Jobverarbeitung vor korrekter View/Hydration | Migration wiederholbar erkannt; eigener Rollback; associativer Jobpayload; verlässlicher Einzelworker |
| P1-08 | Konfiguration, CSV/XML und kleine Datei-/Deprecationfehler | ML-027/028/037/038/045/046 | Persistenz-/Validierungsfixes für Configuration | Schema-/Nullverträge stimmen; Exportsonderzeichen/listen korrekt; erlaubte Dateioperationen melden Fehler |

**Abschlusskriterium Phase 1:** Die drei grundlegenden Nutzungspfade lassen sich ohne lokale Bugumgehungen demonstrieren. Sicherheitsgrenzen haben gezielte Negativtests. Nicht fertig stabilisierte Module werden klar als experimentell eingeordnet. Regressionen sind nachvollziehbar, nicht nur neue Codechecks grün.

### Phase 2 – Optimierung

1. **P2-01 – Kleine Architekturvereinfachung:** Queryzustand und Connectionlebenszeit trennen, Model-/Factory-/Cache-Lifecycle festlegen; ML-010/012/026/040. Voraussetzung: P1-05. Aufwand Mittel, Nutzen Hoch. Erst sichere Verträge, dann die gemeinsame Mutable-State-Fläche verkleinern.
2. **P2-02 – Messbare DB-Arbeit reduzieren:** Existenzzählung vor Reads entfernen, leere Relationen einmal laden, typische Konfigurations-/Listenqueryzahlen erfassen; ML-012/039. Aufwand Klein–Mittel, Nutzen Hoch für betroffene Projekte. Vergleich vor/nach mit gleichen Fixtures.
3. **P2-03 – Baselinebenchmarks:** Kapitel 6 mit einfachem Router/Renderer, DB-Rows/Models und Konfiguration umsetzen; danach Export-/Worker-RAM bei realem Bedarf. Aufwand Mittel, Nutzen Mittel–Hoch. Keine vorgezogenen Reflection-/Stringmikrooptimierungen.
4. **P2-04 – DX-Verträge und kurze Rezepte:** Installation, unterstützte PHP-/DB-Plattform, Actions, Daten-/Ausgabegrenzen, Formulare und CRUD dokumentieren; ML-002/017/041/044. Aufwand Mittel, Nutzen Hoch. Beispiele als tatsächliche Integration ausführbar halten.

**Abschlusskriterium Phase 2:** Vorhersehbare APIs und Lebenszeiten; Konfigurations-/Relationsabfragen reduziert und gemessen; Neueinstieg anhand der Beispiele ohne Lesen interner Implementierungen möglich.

### Phase 3 – Weiterentwicklung

1. **P3-01 – Erweiterungen anhand der drei Rezepte auswählen:** E-01/E-03 zuerst, danach CSRF/Pagination nur bei wiederkehrendem Aufwand. Aufwand je Klein–Mittel, Nutzen aus gemessener Code-/Schritt-/Zeitersparnis ableiten.
2. **P3-02 – Jobbetrieb bedarfsabhängig härten:** atomarer Claim, eigener Jobbesitz und kontrollierte Recovery; ML-034/036. Voraussetzung: vollständiger stabiler Jobgrundpfad, Connection-/Lifecyclefixes und isolierte MySQL-Integration. Aufwand Mittel bis Groß je Recoveryumfang. Mehrprozess-Negativtests vor Betriebsfreigabe.
3. **P3-03 – Streaming/Batchladen nur bei Messbeleg:** E-05, Relation-N+1 oder große Exporte. Aufwand Mittel. Bei kleinen Mengen darf die bisherige einfache Array-API erhalten bleiben.
4. **P3-04 – Routing-/UI-Komfort nur nach Nutzung:** E-06/E-08; klare Scopeentscheidung. Keine Erweiterung allein, weil große Frameworks sie besitzen.

**Abschlusskriterium Phase 3:** Jede neue API entfernt belegte wiederkehrende Arbeit, hat klaren Unterstützungsumfang und erhöht den Wartungsaufwand vertretbar. Kein automatischer Zwang zu neuen Abhängigkeiten oder einer vorgegebenen Anwendungsarchitektur.

### Phase 4 – Langfristige Qualitätssicherung

- **P4-01 – Reproduzierbare Qualitätsläufe:** PHP-/Extensionmatrix, bewusste Lock-/Dependencycache-Policy, Lint, Autoload-Smokecheck, PHPUnit, PHPStan und PHPCS; ML-002/042/043. Manuelle oder automatische Trigger als ausdrückliche Projektentscheidung behandeln.
- **P4-02 – Risikoorientierte Abdeckung:** HTTP-/Middlewareablauf, DB-Fehler/-Transaktionen, Validierungsintegration, Migrationen und Workerstatusübergänge. Coverage tatsächlicher kritischer Zweige optional messen; keine beliebige Prozentzahl als Ersatz für Verhaltenstests.
- **P4-03 – Release-/Breaking-Change-Policy:** getestete Beispiele, kurze Changelogs, Deprecations und Format-/Schemamigrationshinweise. Gerade Actiondispatch, JWT, Cipherpakete und Datenbankuniqueness können Anwendungsmigrationen benötigen.
- **P4-04 – Kleine wiederkehrende Pflege:** unterstützte PHP-Versionen prüfen, Devtools gezielt aktualisieren, ungenutzte Experimente im Änderungsumfeld entfernen, Benchmarks bei relevanten Änderungen vergleichen. Keine routinemäßigen großen Rewrites.

**Pflegeprinzip:** Kleine verständliche und geprüfte Bausteine, bewusst begrenzte Zusagen und wenige belastbare Beispiele unterstützen MiniLooms Ziele stärker als zusätzliche Infrastruktur. Sämtliche im Bericht vorgeschlagenen Änderungen bleiben bis zu einer separaten ausdrücklichen Freigabe unimplementiert.
