<?php

/**
 * @author Frederik Nieß <miniloom@zeroline.me>
 * @license MIT
 * @package MiniLoom
 * @subpackage Data
 *
 */

namespace zeroline\MiniLoom\Data\Database\SQL;

use PDO;
use PDOException;
use PDOStatement;
use zeroline\MiniLoom\Data\Database\SQL\DatabaseType as DatabaseType;
use RuntimeException;

class Connection
{
    public const ERROR_NO_CONNECTION = "No connection available.";

    private const LIMIT_STYLE_LIMIT = "limit";

    /**
     *
     * @var null|PDOStatement
     */
    private ?PDOStatement $lastStatement = null;

    /**
     *
     * @var null|PDO
     */
    private ?PDO $connection = null;

    /**
     *
     * @param DatabaseType $dbType
     * @param string $databaseName
     * @param null|string $host
     * @param null|int $port
     * @param null|string $username
     * @param null|string $password
     * @param null|array<mixed, mixed> $options
     * @return void
     */
    public function __construct(
        protected DatabaseType $dbType,
        protected string $databaseName,
        protected ?string $host,
        protected ?int $port,
        protected ?string $username,
        protected ?string $password,
        protected ?array $options
    ) {
    }

    /**
     *
     * @return void
     * @throws PDOException
     */
    public function connect(): void
    {
        $isSqlite = $this->dbType === DatabaseType::SQLITE || $this->dbType === DatabaseType::SQLITE3;
        $driver = $isSqlite ? 'sqlite' : $this->dbType->value;
        if (!in_array($driver, PDO::getAvailableDrivers(), true)) {
            throw new RuntimeException('The pdo_' . $driver . ' extension is required for this connection.');
        }

        $defaults = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ];
        if ($isSqlite) {
            $connectionString = 'sqlite:' . $this->databaseName;
        } else {
            $parameters = [];
            if ($this->host !== null) {
                $parameters[] = 'host=' . $this->host;
            }
            if ($this->port !== null) {
                $parameters[] = 'port=' . $this->port;
            }
            $parameters[] = 'dbname=' . $this->databaseName;
            if ($this->dbType === DatabaseType::MYSQL) {
                $parameters[] = 'charset=utf8mb4';
            }
            $connectionString = $driver . ':' . implode(';', $parameters);
            $defaults[PDO::ATTR_EMULATE_PREPARES] = false;
        }

        // Array union preserves numeric PDO attribute keys and explicit caller overrides.
        $this->connection = $this->createPdo($connectionString, ($this->options ?? []) + $defaults);
    }

    /**
     * @param string $dsn
     * @param array<mixed, mixed> $options
     * @return PDO
     */
    protected function createPdo(string $dsn, array $options): PDO
    {
        return new PDO($dsn, $this->username, $this->password, $options);
    }

    /**
     *
     * @return ?PDO
     */
    public function getConnection(): ?PDO
    {
        return $this->connection;
    }

    public function getQuoteIdentifier(): string
    {
        $connection = $this->getConnection();
        if (is_null($connection)) {
            throw new RuntimeException(self::ERROR_NO_CONNECTION);
        }

        switch ($connection->getAttribute(PDO::ATTR_DRIVER_NAME)) {
            case DatabaseType::PGSQL->value:
                return '"';
            case DatabaseType::MYSQL->value:
            case DatabaseType::SQLITE->value:
            case DatabaseType::SQLITE3->value:
            default:
                return '`';
        }
    }

    /**
     *
     * @return string
     */
    public function getLimitStyle(): string
    {
        $connection = $this->getConnection();
        if (is_null($connection)) {
            throw new RuntimeException(self::ERROR_NO_CONNECTION);
        }
        return self::LIMIT_STYLE_LIMIT;
    }

    /**
     *
     * @return null|PDOStatement
     */
    public function getLastStatement(): ?PDOStatement
    {
        return $this->lastStatement;
    }

    /**
     *
     * @param string $query
     * @param array<string, mixed> $parameters
     * @return bool
     * @throws PDOException
     */
    public function execute(string $query, array $parameters = array()): bool
    {
        $connection = $this->getConnection();
        if (is_null($connection)) {
            throw new RuntimeException(self::ERROR_NO_CONNECTION);
        }
        $statement = $connection->prepare($query);
        $this->lastStatement = $statement;
        foreach ($parameters as $key => &$param) {
            if (is_null($param)) {
                $type = PDO::PARAM_NULL;
            } elseif (is_bool($param)) {
                $type = PDO::PARAM_BOOL;
            } elseif (is_int($param)) {
                $type = PDO::PARAM_INT;
            } else {
                $type = PDO::PARAM_STR;
            }

            $statement->bindParam(/*is_int($key) ? ++$key :*/$key, $param, $type);
        }

        $q = $statement->execute();
        return $q;
    }

    /**
     *
     * @param string $query
     * @param array<string, mixed> $parameters
     * @return array<mixed>
     * @throws PDOException
     */
    public function getRows(string $query, array $parameters = array()): array
    {
        $this->execute($query, $parameters);
        $statement = $this->getLastStatement();
        if (is_null($statement)) {
            throw new RuntimeException('No statement available.');
        }
        $rows = array();
        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     *
     * @param string $query
     * @param array<string, mixed> $parameters
     * @return ?PDOStatement
     * @throws PDOException
     */
    public function getExecutedStatement(string $query, array $parameters = array()): ?PDOStatement
    {
        $this->execute($query, $parameters);
        return $this->getLastStatement();
    }
}
