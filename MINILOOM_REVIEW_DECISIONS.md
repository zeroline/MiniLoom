# MiniLoom – Entscheidungen und Änderungen zum Review

Referenz: [MINILOOM_REVIEW.md](MINILOOM_REVIEW.md). Diese Datei ist das gemeinsame,
fortlaufende Protokoll für Entscheidungen, Änderungen, Prüfungen und offene Punkte.
Der ursprüngliche Review bleibt als Befundstand unverändert erhalten.

## Vereinbarte Arbeitsweise

- Befunde einzeln anhand der Review-Datei prüfen und mit dem Nutzer bearbeiten.
- Entscheidungen und Änderungen ausschließlich in diesem Protokoll sammeln.
- Keine automatischen Commits erstellen.
- Jede Codeänderung durch Tests absichern; fehlende Tests in der vorhandenen
  Teststruktur ergänzen und anschließend die gesamte Suite ausführen.
- Vorhandene Tests nicht ohne Abstimmung verändern, abschwächen oder deaktivieren.
- Bereits bestehende Hinweise und Fehler offen ausweisen.

## ML-001 – HTTP-Controller widerspricht PSR-4

**Datum:** 29. Dezember 2026  
**Status:** Befund bestätigt, Korrektur beauftragt und umgesetzt.

### Auftrag und Entscheidung

Der Nutzer hat klargestellt, dass der PSR-4-Verstoß nicht beabsichtigt war, und die
Prüfung sowie Korrektur von ML-001 beauftragt.

Der vorhandene öffentliche Klassenname
`zeroline\MiniLoom\Controlling\HTTP\Controller` bleibt erhalten. Die Quelldatei
wird passend dazu von `src/Controlling/HTTP/HTTPController.php` nach
`src/Controlling/HTTP/Controller.php` umbenannt. Das entspricht auch dem vorhandenen
Namensmuster des CLI-Controllers.

`zeroline\MiniLoom\Controlling\HTTP\HTTPController` war keine deklarierte Klasse;
daher wird dafür kein neuer Alias oder Wrapper eingeführt. Composer-Mapping,
Namespace und Implementierung bleiben unverändert. Anwendungen mit dem bestehenden
Klassennamen profitieren direkt vom korrigierten Autoloading. Wer die bisherige
Datei manuell eingebunden hat, muss den Dateipfad anpassen oder auf
`vendor/autoload.php` umstellen.

### Prüfung und Umsetzung

- Vor der Korrektur lieferten die beiden im Review genannten `class_exists()`-
  Abfragen in getrennten PHP-Prozessen mit ausschließlich `vendor/autoload.php`
  jeweils `false`. Der Befund ist reproduziert.
- Ausgangssuite: 162 Tests, 224 Assertions, keine Fehler oder fehlgeschlagenen Tests.
- Die Controller-Datei wurde ausschließlich umbenannt; ihr Inhalt ist unverändert.
- Neue Tests: [ControllerTest.php](tests/Controlling/HTTP/ControllerTest.php).
  Sie prüfen das direkte Autoloading einschließlich Basisklasse sowie das
  automatische Laden beim Ableiten und Instanziieren eines Anwendungscontrollers.
- Jeder neue Test läuft in einem eigenen PHP-Prozess mit
  `PreserveGlobalState(false)` und prüft zunächst, dass der HTTP-Controller noch
  nicht geladen ist. Vorherige Includes können den Fehler damit nicht verdecken.
- Rot/Grün-Nachweis: Vor der Umbenennung scheiterten beide neuen Tests
  (eine fehlgeschlagene Assertion, ein Class-not-found-Fehler). Danach bestehen
  beide Tests mit sechs Assertions.
- Nach der Korrektur liefert der direkte Lookup von `…\HTTP\Controller` `true`.
  Ein Lookup von `…\HTTP\HTTPController` liefert weiterhin `false` und lädt den
  eigentlichen Controller nicht mehr als Seiteneffekt; dessen anschließendes
  reguläres Autoloading funktioniert.
- Keine vorhandenen Tests verändert und keinen Commit erstellt.

### Validierung der ersten Korrektur (29. Dezember 2026)

Umgebung: PHP 8.6.1, PHPUnit 13.1.8, Composer 2.11.4.

| Prüfung | Ergebnis |
|---|---|
| `composer --no-plugins run-script test -- --bootstrap vendor/autoload.php --do-not-cache-result` | Exit 0; 164 Tests, 230 Assertions, keine Fehler/Failures, keine übersprungenen Tests |
| Gesamte PHPUnit-Suite nach optimiertem Composer-Autoload | Exit 0; ebenfalls 164 Tests, 230 Assertions |
| `vendor/bin/phpstan analyse --memory-limit=1G --debug --no-progress` | Exit 0; keine Fehler, vorhandenes Level 8 |
| `php -l` für Controller und neuen Test | Beide ohne Syntaxfehler |
| `vendor/bin/phpcs src/Controlling/HTTP/Controller.php tests/Controlling/HTTP/ControllerTest.php` | Exit 0; keine Fehler oder Warnungen |
| `vendor/bin/phpcs src tests` | Keine Fehler; neun bestehende Warnungen zu langen Zeilen in fünf unveränderten Dateien |
| `composer --no-plugins --no-scripts dump-autoload --optimize --strict-psr` | Exit 1 ausschließlich wegen des unten beschriebenen bestehenden Test-Namespace-Problems; keine Beanstandung des korrigierten Controllers |
| `composer --no-plugins --no-scripts dump-autoload` | Exit 0; abschließend wieder reguläres PSR-4-Autoloading hergestellt |

Die Gesamtsuite meldet wie vor der Änderung zwei PHP-Deprecation-Ursachen
(`ReflectionProperty::setAccessible()` und `finfo_close()`) sowie PHPUnit-Notices
in zwei vorhandenen ModuleManager-Tests. Der neue Instanziierungstest erreicht
ebenfalls die bereits bekannte Reflection-Deprecation. Diese Meldungen wurden weder
unterdrückt noch durch Änderungen an bestehenden Tests umgangen; sie sind nicht
Teil der Korrektur von ML-001.

### Zusatzbefund JWT-Test (am 30. Dezember 2026 behoben)

Der strenge Composer-Check entdeckt außerdem einen bereits vorhandenen
PSR-4-Verstoß in [JWTTest.php](tests/Security/JWT/JWTTest.php): Die Datei liegt unter
`tests/Security/JWT/`, deklariert aber den Namespace
`zeroline\MiniLoom\Tests\Security` statt `zeroline\MiniLoom\Tests\Security\JWT`.
Composer überspringt diese Testklasse beim Aufbau der optimierten Classmap;
PHPUnit entdeckt und durchläuft ihre Tests weiterhin über die Dateisuche.

Dieser vorhandene Test blieb zunächst gemäß der Vorgabe zur vorherigen Abstimmung
unverändert. Mit dem Folgeauftrag vom 30. Dezember 2026 hat der Nutzer auch die
vollständige Prüfung und Behebung weiterer PSR-4-Abweichungen freigegeben.
Die Namespace-Korrektur und die erfolgreiche Gesamtprüfung sind unten dokumentiert.

### Nachprüfung aller PSR-4-Zuordnungen (30. Dezember 2026)

**Auftrag:** Weitere Funde auflisten, das Projekt auf zusätzliche
PSR-4-Abweichungen prüfen und diese vollständig beheben. Die Freigabe umfasst
damit auch die notwendige Namespace-Änderung des bestehenden JWT-Tests.

| Befund | Prüfung und Behandlung | Status |
|---|---|---|
| Ursprünglicher HTTP-Controller-Dateiname passte nicht zu `…\HTTP\Controller` | Die bereits korrigierte Datei `src/Controlling/HTTP/Controller.php` erneut geprüft; vorhandene Regressionstests bestehen weiterhin | Behoben |
| JWT-Test deklariert `zeroline\MiniLoom\Tests\Security\JWTTest`, liegt aber unter `tests/Security/JWT/JWTTest.php` | Namespace auf `zeroline\MiniLoom\Tests\Security\JWT` korrigiert; Testmethoden, Assertions und Ablauf unverändert | Behoben |
| Weitere Namespace-, Pfad-, Groß-/Kleinschreibungsabweichungen oder doppelte benannte Deklarationen | Alle gemappten Projektverzeichnisse untersucht; keine zusätzlichen Abweichungen gefunden | Prüfung abgeschlossen |

Untersucht wurden alle 108 PHP-Dateien unter `src` und `tests` einschließlich der
Fixtures. Darin stehen **106 benannte Deklarationen**: 76 im Library-Code und
30 im Testcode, insgesamt 98 Klassen, zwei Interfaces, drei Traits und drei
Enums. Die Bestandsaufnahme wurde zusätzlich mit dem bereits installierten
PHP-Parser unabhängig vom neuen Regressionstest kontrolliert. Funktionen,
Templates und anonyme Klassen unterliegen keiner eigenen PSR-4-Klassenpfadzuordnung.
Diese wurden deshalb nicht als fehlerhafte Klassendeklarationen gewertet.

Neue Tests in `tests/Autoload/Psr4AutoloadTest.php`:

- Ein frischer PHP-Prozess lädt den JWT-Test allein über Composer unter dem zum
  Dateipfad passenden vollständigen Namen und kontrolliert den deklarierten Namen.
- Ein weiterer isolierter Prozess liest sämtliche benannten Deklarationen per
  PHP-Tokenizer und prüft auf doppelte Namen, exakte PSR-4-Dateipfade einschließlich
  Groß-/Kleinschreibung, tatsächliche Ladbarkeit und deklarierte Namensschreibweise.
  Der hierfür neu erzeugte Composer-ClassLoader enthält ausschließlich die
  Projekt-PSR-4-Mappings und keine Classmap; er steht vor dem normalen Loader.
  Abhängigkeiten können weiterhin über den normalen Composer-Loader geladen werden.
- Vor der Namespace-Korrektur scheiterten beide Tests am JWT-Test. Nach der
  Korrektur bestehen beide unverändert mit zusammen 430 Assertions.

Validierung mit PHP 8.6.1, PHPUnit 13.1.8 und Composer 2.11.4:

| Prüfung | Ergebnis |
|---|---|
| `composer --no-plugins --no-scripts dump-autoload --optimize --strict-psr --strict-ambiguous` | Vor Korrektur Exit 1 wegen JWT-Test; danach Exit 0, keine PSR-4- oder Mehrdeutigkeitsmeldungen |
| Neue Autoload-Tests | Zwei Tests, 430 Assertions; erfolgreich |
| Gesamte Suite mit optimiertem Composer-Autoload | Exit 0; 185 Tests, 739 Assertions, keine Fehler/Failures |
| Gesamte Suite mit regulärem Composer-Autoload | Exit 0; ebenfalls 185 Tests, 739 Assertions, keine Fehler/Failures |
| `vendor/bin/phpstan analyse --memory-limit=1G --debug --no-progress` | Exit 0; keine Fehler |
| PHPCS und `php -l` für neuen Autoload-Test und korrigierten JWT-Test | Keine Fehler, keine Warnungen |
| `git diff --check` | Keine Whitespace-Fehler |

Die bekannten zwei PHP-Deprecation-Ursachen und PHPUnit-Notices in zwei bestehenden
Tests bleiben sichtbar. Kein Test wurde abgeschwächt, entfernt, deaktiviert oder
übersprungen. Nur der freigegebene Namespace des bestehenden JWT-Tests wurde
geändert. An den Library-Implementierungen war kein weiterer PSR-4-Fix nötig.
Der lokale Autoloader wurde abschließend wieder regulär ohne optimierte Classmap
erzeugt.
Die zusätzlichen Server-Datenbankprofile wurden für diese reine Autoload-Änderung
nicht erneut gestartet; die gesamte Default-Suite einschließlich SQLite wurde
ausgeführt. Kein Commit erstellt.

## ML-002 – PHP-, Extension- und Datenbankvertrag ist ungenau

**Datum:** 29. Dezember 2026

**Status:** Umsetzung nach Abstimmung freigegeben und durchgeführt. Die lokale
Validierung umfasst SQLite, MySQL und PostgreSQL; ein MariaDB-Lauf steht noch aus.

### Vorgaben des Nutzers während der vorherigen Beratung

- Eine aktuelle stabile PHP-Linie als vorläufige feste Zielplattform wählen und
  dabei die jüngsten kritischen PHP-Sicherheitsfehler berücksichtigen.
- Den Datenbankumfang vereinfachen. Der Verzicht auf SQL Server und die bisher
  aufgeführten DB-Library-/MSSQL-Varianten steht zur Diskussion; der Nutzer hat
  diese Systeme bisher nicht mit PHP eingesetzt.
- Bedeutung und Folgen von `SET NAMES utf8` vor einer Korrektur gemeinsam klären.
- Zunächst nur beraten; keine Änderungen an Library, Tests oder Composer-Vertrag.

### Verifizierter Stand und Vorschläge aus der vorherigen Beratung

- Laut [PHP-Downloadseite](https://www.php.net/downloads.php) und
  [Releaseankündigung](https://www.php.net/index.php) ist PHP 8.6.1 vom
  17. Dezember 2026 aktuell stabil. Lokal ist PHP 8.6.1 installiert. Vorschlag:
  Laufzeit und Entwicklung auf PHP 8.6 festlegen, zunächst ab 8.6.1; mögliche
  Composer-Anforderung `~8.6.1` erlaubt weitere 8.6-Patches, aber keine 8.7.
- Sicherheitsgrundlage: Die kritischen Oktoberfehler
  CVE-2026-109618/CVE-2026-109619 wurden bereits in älteren unterstützten Linien
  behoben. Zusätzlich enthält 8.6.1 die Dezemberkorrekturen, unter anderem für
  Apache-Speicherfehler und mysqlnd. Maßgeblich sind die
  [PHP-Sicherheitshinweise](https://www.php.net/index.php) und das
  [Changelog zu 8.6.1](https://www.php.net/ChangeLog-8.php#8.6.1).
  Eine feste PHP-Linie soll spätere Sicherheitsupdates ausdrücklich zulassen;
  die Mindestversion allein garantiert keinen dauerhaft sicheren Betrieb.
- Vorschlag für Extensions: PDO, mbstring und ctype als Grundanforderungen;
  Datenbanktreiber passend zur verwendeten Datenbank. OpenSSL, SimpleXML,
  fileinfo, BCMath und pcntl ihren konkreten Funktionen zuordnen und fehlende
  Voraussetzungen verständlich melden. Die mit PHP gebündelten Extensions
  zusammen mit PHP und deren Systembibliotheken aktuell halten. Keine
  unabhängigen willkürlichen Versionspins pro Extension.
- Vorschlag für den ersten Datenbank-Zielumfang: MySQL und SQLite 3. MariaDB erst
  nach eigenem Integrationstest ausdrücklich zusagen. PostgreSQL ist gesondert
  zu entscheiden; Sybase und Firebird ebenfalls nicht ohne Nutzung und Tests
  weiter als unterstützte Backends darstellen.
- SQLSRV, DBLIB und MSSQL sind keine drei voneinander unabhängigen
  Datenbanksysteme, sondern unterschiedliche Treiber-/DSN-Bezeichnungen.
  [PDO_DBLIB](https://www.php.net/manual/en/ref.pdo-dblib.connection.php)
  betrifft je nach Anbindung auch Sybase. `getLimitStyle()` hat keine internen
  Aufrufer; der Repository-Builder erzeugt bereits ausschließlich `LIMIT`.
  Der gemeinsame LIMIT-Befehl allein belegt dennoch keine Backend-Kompatibilität.
- Der vorhandene Datenbanktestbestand arbeitet mit SQLite. Die Modulmigrationen
  enthalten MySQL-DDL. Künftige Supportzusagen für MySQL benötigen passende
  Integrationstests; SQLite-Unterstützung des Core bedeutet nicht automatisch
  SQLite-Unterstützung der Module.

### Erläuterung zum Zeichensatz

`SET NAMES` legt die Zeichensätze für die Kommunikation einer MySQL-Verbindung
fest; es ändert keine Tabellen oder Spalten. MySQLs `utf8` ist ein veralteter
Alias für `utf8mb3` und kann keine Unicode-Zeichen außerhalb der Basic Multilingual
Plane übertragen. Das betrifft beispielsweise viele Emojis. `utf8mb4` unterstützt
vollständiges UTF-8 mit bis zu vier Bytes pro Zeichen. Quellen:
[MySQL-Zeichensätze](https://dev.mysql.com/doc/refman/8.4/en/charset.html),
[utf8mb4](https://dev.mysql.com/doc/refman/8.4/en/charset-unicode-utf8mb4.html),
[Verbindungszeichensätze](https://dev.mysql.com/doc/refman/8.4/en/charset-connection.html).

Vorschlag: `charset=utf8mb4` im MySQL-PDO-DSN verwenden, statt den bisherigen
`SET NAMES utf8`-Initialisierungsbefehl zu setzen. Der
[PDO-MySQL-DSN](https://www.php.net/manual/en/ref.pdo-mysql.connection.php)
unterstützt einen eigenen Charset-Parameter. Defaults und übergebene PDO-Optionen
müssen dabei definiert zusammengeführt werden.

Zusätzlich enthalten die Migrationen für MigrationStatus und GlobalConfiguration
explizite `CHARACTER SET utf8`-Angaben an einzelnen Spalten. Diese überschreiben
den jeweiligen Tabellenstandard `utf8mb4`. Eine spätere Korrektur muss daher sowohl
Verbindung als auch Schema berücksichtigen. Neue Installationen und bereits
bestehende Datenbanken sind getrennt zu behandeln; ein geänderter DSN konvertiert
keine vorhandenen Spalten. Eine konkrete Collation ist noch nicht entschieden.

### Zum damaligen Beratungsstand offene Entscheidungen

- PHP 8.6 ab 8.6.1 mit weiter zugelassenen Sicherheits-/Bugfix-Patches bestätigen.
- Datenbank-Zielumfang bestätigen: zunächst MySQL/SQLite oder zusätzlich PostgreSQL?
- Extension-Vertrag und durchgängiges utf8mb4 einschließlich Schema festlegen.

Während der Beratung wurde ausschließlich dieses Protokoll ergänzt. Die folgende
Umsetzung wurde erst durch die anschließende Freigabe des Nutzers vorgenommen.

### Freigabe und endgültige Entscheidungen

Der Nutzer hat die vorgeschlagene Richtung bestätigt und PostgreSQL ausdrücklich
als dauerhaft vorgesehenes Backend ergänzt. Zielportfolio des Core:
**MySQL/MariaDB, SQLite 3 und PostgreSQL**. Die Änderungen an PHP-Anforderung,
Extensions, Verbindungen und Zeichensätzen sind damit freigegeben.

- PHP-Anforderung `~8.6.1`: Laufzeit und Entwicklung auf derselben PHP-Linie,
  weitere 8.6-Patches zulässig, spätere Minor-Versionen bewusst entscheiden.
- Produktionsanforderungen: PDO, mbstring und ctype. Datenbanktreiber sowie
  optionale Funktions-Extensions in Composer `suggest` und README zugeordnet.
  Die für die Tests benötigten Extensions stehen separat in `require-dev`.
- MySQL/MariaDB verwenden weiterhin denselben PDO-Treiber und Enumfall `MYSQL`.
  `PGSQL` bleibt erhalten. `SQLITE` ist der reguläre SQLite-3-Bezeichner;
  `SQLITE3` bleibt kompatibel, damit vorhandene Anwendungen und Tests nicht
  unnötig geändert werden müssen. Die Fälle `SQLITE2`, `SQLSRV`, `DBLIB`, `MSSQL`,
  `SYBASE` und `FIREBIRD` wurden entfernt; das ist für ihre bisherigen Nutzer
  eine inkompatible Änderung und wird in der README benannt.
- Kein TOP-Pfad mehr. Die öffentliche Methode `getLimitStyle()` bleibt aus
  Kompatibilitätsgründen erhalten und liefert nach Verbindung weiterhin `limit`.

### Umgesetzte Änderungen

- `Connection` erzeugt treibergerechte DSNs. Fehlende Hosts/Ports werden
  ausgelassen. Nur MySQL erhält `charset=utf8mb4`; der bisherige
  MySQL-Initialisierungsbefehl wird nicht mehr verwendet.
- PDO-Defaults: Exceptions und keine erzwungene String-Konvertierung auf allen
  drei Treibern; native Prepared Statements auf MySQL/PostgreSQL. Explizite
  Nutzeroptionen überschreiben einzelne Defaults, behalten aber die übrigen
  Defaults und die numerischen PDO-Konstantenschlüssel bei. Die übergebenen
  Optionen werden nicht verändert. Fehlende Treiber werden verständlich gemeldet.
- Ein geschützter `createPdo()`-Aufruf kapselt ausschließlich die PDO-Erzeugung,
  sodass DSN und übergebene Optionen ohne einen Server aufgezeichnet werden können.
- PostgreSQL-Integration zeigte ungequotete CamelCase-Felder bei INSERT/UPDATE.
  Diese Feldnamen und der interne COUNT-Alias werden jetzt mit dem jeweiligen
  Treiberzeichen gequotet. Die sonstigen COUNT-/JOIN-/Identifier-Befunde aus
  ML-006/ML-011 bleiben separat offen.
- Die ursprünglichen Modul-DDLs für MigrationStatus und GlobalConfiguration
  verwenden nun auch für explizite Spaltendefinitionen `utf8mb4`.
  Zusätzliche `202612292200.sql`-Migrationen in beiden Modulen konvertieren
  vorhandene Tabellen nach `utf8mb4_unicode_ci`. Keine vorhandene Datenbank des
  Nutzers wurde geändert; README erläutert die Anwendung der SQL-Dateien.
- Fehlende optionale Extensions für XML, automatische MIME-Erkennung, OpenSSL,
  IBAN und Worker-Signale führen zu verständlichen `RuntimeException`-Meldungen.
  Bei explizit übergebenem MIME-Typ bleibt fileinfo entbehrlich.
- `composer test` enthält nun den benötigten Composer-Bootstrap und deaktiviert
  den Ergebnis-Schreibcache. Keine vorhandenen Tests geändert oder ausgeschlossen.
- Der vorhandene manuelle GitHub-Workflow richtet PHP 8.6 samt Extensions ein
  und enthält MySQL-8.4-, MariaDB-11.4- und PostgreSQL-16-Testdienste neben SQLite.
  Automatische Trigger bleiben deaktiviert. Der Coverage-Upload ist weiterhin
  ein offener Punkt aus ML-043; dieser Schritt behauptet keine Coverage-Messung.
- README und Modul-README beschreiben Anforderungen, Tests und die Backendgrenze:
  Die vorhandenen Fachmodule sind weiterhin nicht auf PostgreSQL/SQLite portiert.

### Tests und Nachweise

- Neue `tests/Data/ConnectionPlatformTest.php`: neun Fälle für Backendumfang,
  sechs DSN-Konfigurationen, PDO-Options-Merging und echtes SQLite-Verhalten.
  Vor der Korrektur: eine Failure und sieben Fehler; danach 45 Assertions erfolgreich.
- Neue `tests/Data/DatabasePlatformTest.php`: identischer Testsatz für SQLite,
  MySQL, MariaDB und PostgreSQL. Default ist SQLite; zusätzliche Profile werden
  ausdrücklich über Umgebungsvariablen gewählt. Ein ausgewähltes, nicht
  erreichbares Backend lässt die Tests scheitern, es wird nicht übersprungen.
- Echtes CRUD einschließlich CamelCase-Feldern und IDs, COUNT ohne Pagination,
  LIMIT/OFFSET, Transaktions-Rollback sowie Unicode mit Umlauten und
  Vier-Byte-Zeichen. Die ursprüngliche PostgreSQL-INSERT-Abfrage scheiterte
  reproduzierbar; nach Korrektur besteht derselbe Testsatz.
- MySQL/MariaDB-Profil prüft zusätzlich die drei Verbindungszeichensätze und in
  jeweils neu erzeugten Schemas sowohl Erstinstallation als auch Upgrade von
  Drei-Byte-Spalten. Alle neun Textspalten werden kontrolliert; vorhandene
  Umlautdaten bleiben erhalten und Emojis können anschließend gespeichert werden.
  Der Test für die Erstinstallation scheiterte vor der Änderung an `utf8mb3`.
- Neue `tests/Helper/OptionalExtensionsTest.php`: sieben isolierte Tests mit
  14 Assertions. Namespaced Testfunktionen simulieren fehlende Extensions nur
  im jeweiligen Kindprozess; keine installierten Extensions werden deaktiviert
  und vorhandene Tests werden dadurch nicht beeinflusst. Sechs Fehlerpfade
  scheiterten vor der Korrektur, anschließend bestehen alle sieben Fälle.
- Lokal: PHP 8.6.1, MySQL 26.10.0 (`SELECT VERSION()`, Homebrew-Paket 26.10.0.1),
  PostgreSQL 16.3 und SQLite 3.55.0 als In-Memory-Datenbank. Vorhandene Binärdateien
  wurden verwendet. MySQL und PostgreSQL wurden eigens unter
  `/private/tmp/miniloom-ml002.pmdAbc` initialisiert. PostgreSQL nutzte ausschließlich
  einen lokalen Unix-Socket, MySQL einen separaten Loopback-Port. Benötigte
  Sandboxfreigaben betrafen nur diese isolierten Testserver und die Testaufrufe.
- MariaDB ist lokal nicht installiert und Docker läuft nicht. Das MariaDB-Profil
  und der manuelle CI-Dienst sind eingerichtet, aber hier nicht ausgeführt.
  Auch der geänderte GitHub-Workflow wurde nicht auf GitHub gestartet.
- Das ignorierte lokale `composer.lock` wurde mit `update --lock --no-install`
  an den neuen Plattformvertrag angepasst. Keine Paketversionen verändert,
  keine Pakete installiert; Composer-Cache ausschließlich im temporären Verzeichnis.

### Abschließende Validierung

| Prüfung | Ergebnis |
|---|---|
| `composer --no-plugins test` mit Defaultprofil SQLite | Exit 0; 183 Tests, 309 Assertions |
| Gesamte Suite mit `MINILOOM_TEST_DATABASES=sqlite,mysql,pgsql` und den isolierten Testservern | Exit 0; **189 Tests, 394 Assertions**, keine Fehler/Failures, keine übersprungenen Tests |
| `vendor/bin/phpstan analyse --memory-limit=1G --debug --no-progress` | Exit 0; Level 8, keine Fehler |
| Syntaxprüfung aller PHP-Dateien unter `src` und `tests` | 107 Dateien, keine Syntaxfehler |
| `composer --no-plugins validate --strict --no-check-publish` | Exit 0; gültiges Manifest und lokales Lockfile |
| `composer --no-plugins check-platform-reqs` | Exit 0; alle Entwicklungsanforderungen erfüllt |
| `composer --no-plugins check-platform-reqs --no-dev` | Exit 0; ausschließlich PHP, ctype, mbstring und PDO erforderlich |
| `vendor/bin/phpcs src tests` | Keine Fehler; neun bereits bestehende Zeilenlängenwarnungen, daher Exit 1 |
| Workflow-YAML mit Ruby/Psych eingelesen und Testdienste/Profilauswahl geprüft | Erfolgreich; SQLite, MySQL, MariaDB und PostgreSQL für den manuellen Lauf ausgewählt; kein GitHub-Ausführungsnachweis |
| `git diff --check` | Keine Whitespace-Fehler |

Die Gesamtsuite meldet weiterhin dieselben zwei PHP-Deprecation-Ursachen und
Notices in zwei bestehenden PHPUnit-Tests. Der neue Worker-Extensiontest erreicht
ebenfalls die bekannte Reflection-Deprecation. Es wurde nichts unterdrückt.
Der zusätzliche PSR-4-Befund am vorhandenen JWT-Test war zum damaligen
Validierungsstand noch offen; er wurde bei der Nachprüfung von ML-001 am
30. Dezember 2026 behoben (siehe oben).

MySQL und PostgreSQL wurden nach den Prüfungen geordnet beendet. Die eigens
angelegten Datenverzeichnisse und der temporäre Composer-Cache sind entfernt;
textuelle Serverlogs bleiben unter dem oben genannten temporären Pfad erhalten.
Keine vorhandenen Tests verändert und keinen Commit erstellt.
