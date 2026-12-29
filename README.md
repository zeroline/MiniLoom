[![MIT License](https://img.shields.io/badge/License-MIT-green.svg)](https://choosealicense.com/licenses/mit/) ![Build and test workflow](https://github.com/zeroline/MiniLoom/actions/workflows/php.yml/badge.svg) [![Quality Gate Status](https://sonarcloud.io/api/project_badges/measure?project=zeroline_MiniLoom&metric=alert_status)](https://sonarcloud.io/summary/new_code?id=zeroline_MiniLoom)

# MiniLoom

MiniLoom is a small PHP library I originally started years ago while learning and experimenting with PHP.

It’s not a framework and doesn’t try to be one. Instead, it’s a collection of pieces that grew over time while I explored different concepts like database access, simple ORM patterns, routing, HTTP handling, JWT, and CLI tooling.

The main goal was (and still is) to have something I understand end-to-end and can use to prototype ideas quickly without pulling in a full stack of dependencies.

# Why it exists

This project started as a way for me to learn PHP beyond just using existing frameworks. Instead of treating things like ORM, routing, or HTTP as black boxes, I wanted to understand how they actually work.

Over time, MiniLoom became my personal toolbox — something I can use to spin up prototypes quickly, test ideas, or just build small projects without overengineering them.

But remember! MiniLoom does not want or wanted to replace the astonishing PHP frameworks out there. It was built to be a solution for specific tasks in a specific way. Neither does it feature a full production ready framework experience nor does it cover current state of the art concepts.

# What it includes

MiniLoom bundles a few practical building blocks:

- basic database access and abstraction
- a lightweight ORM-style approach (nothing fancy, just enough to work with data comfortably)
- simple routing for HTTP-based projects
- helpers for working with requests and responses
- JWT handling for authentication experiments
- some CLI utilities for running scripts and small tools
- general helpers that accumulated over time

# What it includes

MiniLoom is:

- simple
- opinionated in places
- easy to modify if you know PHP

MiniLoom is not:

- a full-featured framework
- production-hardened in every corner
- trying to compete with established ecosystems

# Requirements and database scope

MiniLoom targets **PHP 8.6, starting with 8.6.1** (`~8.6.1` in Composer).
Keep PHP on the latest patched 8.6 release, including its bundled extensions and
system libraries. The minimum includes the December 2026 PHP security fixes;
it is not a permanent guarantee against future vulnerabilities. Check the
[PHP security announcements](https://www.php.net/) when deploying updates.
Development and runtime use the same PHP branch.

The base package requires PDO, mbstring and ctype. Database drivers and these
additional features have separate extension requirements:

| Feature | Extension |
|---|---|
| MySQL / MariaDB | `pdo_mysql` |
| SQLite 3 | `pdo_sqlite` |
| PostgreSQL | `pdo_pgsql` |
| OpenSSL encryption helper | `openssl` |
| XML conversion and XML responses | `simplexml` |
| Automatic image MIME type detection | `fileinfo` |
| IBAN validation | `bcmath` |
| Job worker signal handling on Unix | `pcntl` |

Install the matching extension before using a feature. Composer lists these as
suggestions for consumers; development dependencies require the extensions used
by the test suite, including `sqlite3` for the existing SQLite fixtures.
Optional features report missing extensions when called. Supplying an explicit
image MIME type continues to work without fileinfo.
No database-specific extension is mandatory for a production install using
`composer install --no-dev` unless that database is actually used.

The connection layer supports **MySQL, MariaDB, SQLite 3 and PostgreSQL**.
Use `DatabaseType::MYSQL` for both MySQL and MariaDB, `DatabaseType::SQLITE` for
SQLite 3, and `DatabaseType::PGSQL` for PostgreSQL. `DatabaseType::SQLITE3` remains
a compatibility name for the same PDO SQLite driver. SQLite 2, SQL Server,
DB-Library/MSSQL, Sybase and Firebird are no longer supported enum cases.
All supported backends use `LIMIT`/`OFFSET`; no TOP dialect is maintained.

MySQL/MariaDB connections explicitly use `charset=utf8mb4` in the PDO DSN.
Null hosts and ports are omitted so the PDO driver can use its own defaults.
PDO uses exception errors and native fetch types by default; MySQL/PostgreSQL
also default to native prepared statements. Caller options override individual
defaults without discarding the other defaults or renumbering PDO attribute keys.
Advanced caller options can override connection settings, so do not supply a
conflicting charset initialization command.

The shipped **module migrations are MySQL/MariaDB SQL**. The module schemas and
queries have not been ported to PostgreSQL or SQLite; core connection support
does not imply portable modules. Other known repository/module findings remain
tracked in `MINILOOM_REVIEW.md` and are being addressed separately.

For new module installations, text columns consistently use `utf8mb4`. Existing
MySQL/MariaDB module databases need the following schema upgrades as well as the
connection change:

- `src/Modules/Migration/Migrations/202612292200.sql`
- `src/Modules/GlobalConfiguration/Migrations/202612292200.sql`

Apply each upgrade once to the corresponding existing schema after a backup.
They convert the affected tables to `utf8mb4_unicode_ci`; review index/collation
effects for application data. Merely changing the connection does not convert
existing columns. The migration runner has separate open review findings, so
these SQL files may also be applied directly with the database client.

# Running the tests

Run `composer test` for the complete default suite, including in-memory SQLite
platform tests. The Composer script explicitly loads `vendor/autoload.php`.
Existing tests are not excluded or suppressed.

The same platform tests also cover MySQL, MariaDB and PostgreSQL. Select the
databases with `MINILOOM_TEST_DATABASES=sqlite,mysql,mariadb,pgsql`. For each
server backend set `MINILOOM_TEST_<NAME>_DATABASE`, `_HOST`, `_PORT`, `_USER` and
`_PASSWORD`, where `<NAME>` is `MYSQL`, `MARIADB` or `PGSQL`. Host defaults to
`127.0.0.1`; an omitted port uses the driver's default. Selected backends require
a configured test database and must connect successfully; they are never skipped.

Use dedicated disposable databases. Tests create temporary tables. MySQL/MariaDB
charset tests also create and drop uniquely named `miniloom_ml002_*` schemas,
so their test user needs permission to create and drop those schemas.

For example, against a local PostgreSQL test server:

```sh
MINILOOM_TEST_DATABASES=sqlite,pgsql \
MINILOOM_TEST_PGSQL_DATABASE=miniloom_test \
MINILOOM_TEST_PGSQL_USER=miniloom_test \
MINILOOM_TEST_PGSQL_PORT=5432 \
composer test
```

The GitHub workflow remains manually triggered. It sets up PHP 8.6 and is
configured to run the suite with SQLite, MySQL 8.4, MariaDB 11.4 and PostgreSQL 16
services.
