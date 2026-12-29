<?php

/**
 * @author Frederik Nieß <miniloom@zeroline.me>
 * @license MIT
 * @package MiniLoom
 * @subpackage Data
 *
 */

namespace zeroline\MiniLoom\Data\Database\SQL;

enum DatabaseType : string
{
    case MYSQL = 'mysql';
    case SQLITE = 'sqlite';
    /** Compatibility name for SQLite 3; PDO uses the sqlite driver. */
    case SQLITE3 = 'sqlite3';
    case PGSQL = 'pgsql';
}
