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

### Validierung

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

### Offener Zusatzbefund

Der strenge Composer-Check entdeckt außerdem einen bereits vorhandenen
PSR-4-Verstoß in [JWTTest.php](tests/Security/JWT/JWTTest.php): Die Datei liegt unter
`tests/Security/JWT/`, deklariert aber den Namespace
`zeroline\MiniLoom\Tests\Security` statt `zeroline\MiniLoom\Tests\Security\JWT`.
Composer überspringt diese Testklasse beim Aufbau der optimierten Classmap;
PHPUnit entdeckt und durchläuft ihre Tests weiterhin über die Dateisuche.

Dieser vorhandene Test bleibt gemäß der Vorgabe zur vorherigen Abstimmung
unverändert. Seine Namespace-Korrektur ist separat zu entscheiden. Deshalb ist
der projektweite strenge Composer-Check noch nicht erfolgreich, obwohl ML-001 am
Library-Controller behoben ist und alle 164 Tests bestehen.
