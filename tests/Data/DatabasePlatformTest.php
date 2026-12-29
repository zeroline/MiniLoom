<?php

namespace zeroline\MiniLoom\Tests\Data;

use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use zeroline\MiniLoom\Data\Database\SQL\BaseRepository;
use zeroline\MiniLoom\Data\Database\SQL\Connection;
use zeroline\MiniLoom\Data\Database\SQL\DatabaseType;

final class DatabasePlatformTest extends TestCase
{
    public static function databases(): array
    {
        $databases = [];
        foreach (explode(',', getenv('MINILOOM_TEST_DATABASES') ?: 'sqlite') as $name) {
            if (!in_array($name, ['sqlite', 'mysql', 'mariadb', 'pgsql'], true)) {
                throw new RuntimeException('Unknown test database: ' . $name);
            }
            $databases[$name] = [$name];
        }
        return $databases;
    }

    private function connection(string $name): Connection
    {
        if ($name === 'sqlite') {
            $connection = new Connection(DatabaseType::SQLITE, ':memory:', null, null, null, null, []);
        } else {
            $prefix = 'MINILOOM_TEST_' . strtoupper($name) . '_';
            $database = getenv($prefix . 'DATABASE');
            if ($database === false || $database === '') {
                throw new RuntimeException($prefix . 'DATABASE must name a disposable test database.');
            }
            $port = getenv($prefix . 'PORT');
            $connection = new Connection(
                $name === 'pgsql' ? DatabaseType::PGSQL : DatabaseType::MYSQL,
                $database,
                getenv($prefix . 'HOST') ?: '127.0.0.1',
                $port === false || $port === '' ? null : (int)$port,
                getenv($prefix . 'USER') ?: null,
                getenv($prefix . 'PASSWORD') ?: null,
                [PDO::ATTR_TIMEOUT => 3]
            );
        }
        $connection->connect();
        return $connection;
    }

    private function repository(Connection $connection, string $table): BaseRepository
    {
        return new class ($connection, $table) extends BaseRepository {
            public function __construct(Connection $connection, string $table)
            {
                $this->currentConnection = $connection;
                $this->setTable($table);
            }
        };
    }

    private function createTable(Connection $connection, string $name): string
    {
        $table = 'miniloom_ml002_' . bin2hex(random_bytes(6));
        $quote = $connection->getQuoteIdentifier();
        $id = match ($name) {
            'sqlite' => 'INTEGER PRIMARY KEY AUTOINCREMENT',
            'pgsql' => 'BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY',
            default => 'BIGINT PRIMARY KEY AUTO_INCREMENT',
        };
        $connection->execute(
            'CREATE TEMPORARY TABLE ' . $quote . $table . $quote .
            ' (id ' . $id . ', ' . $quote . 'displayName' . $quote . ' VARCHAR(255) NOT NULL)'
        );
        return $table;
    }

    #[DataProvider('databases')]
    public function testConnectionDefaultsAndUnicodeRoundTrip(string $name): void
    {
        $connection = $this->connection($name);
        $table = $this->createTable($connection, $name);
        $quote = $connection->getQuoteIdentifier();
        $pdo = $connection->getConnection();
        $this->assertInstanceOf(PDO::class, $pdo);
        $this->assertSame(PDO::ERRMODE_EXCEPTION, $pdo->getAttribute(PDO::ATTR_ERRMODE));
        $this->assertFalse($pdo->getAttribute(PDO::ATTR_STRINGIFY_FETCHES));
        $this->assertSame('limit', $connection->getLimitStyle());
        $this->assertSame($name === 'pgsql' ? '"' : '`', $quote);
        if ($name !== 'sqlite') {
            $this->assertFalse((bool)$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES));
        }
        if ($name === 'mysql' || $name === 'mariadb') {
            $charsets = $connection->getRows(
                'SELECT @@character_set_client AS client, @@character_set_connection AS connection_charset, @@character_set_results AS results'
            );
            $this->assertSame(['client' => 'utf8mb4', 'connection_charset' => 'utf8mb4', 'results' => 'utf8mb4'], $charsets[0]);
            $this->assertModuleCharsets($connection);
        }
        $this->assertTrue($connection->execute(
            'INSERT INTO ' . $quote . $table . $quote . ' (' . $quote . 'displayName' . $quote . ') VALUES (:name)',
            [':name' => 'Grüße 🌍 𝄞']
        ));
        $rows = $connection->getRows('SELECT * FROM ' . $quote . $table . $quote);
        $this->assertSame('Grüße 🌍 𝄞', $rows[0]['displayName']);
    }

    #[DataProvider('databases')]
    public function testRepositoryCrudAndPagination(string $name): void
    {
        $connection = $this->connection($name);
        $repository = $this->repository($connection, $this->createTable($connection, $name));
        $this->assertSame('1', $repository->create(['displayName' => 'Äpfel 🍎']));
        $this->assertSame('2', $repository->create(['displayName' => 'Birnen 🍐']));
        $this->assertSame('3', $repository->create(['displayName' => 'Kirschen 🍒']));
        $this->assertSame(3, $repository->count());
        $rows = $repository->orderByAsc('id')->limit(1)->offset(1)->read();
        $this->assertCount(1, $rows);
        $this->assertSame('Birnen 🍐', $rows[0]['displayName']);
        $this->assertTrue($repository->where('id', 2)->update(['displayName' => 'Birnen 🌱']));
        $this->assertSame('Birnen 🌱', $repository->where('id', 2)->readOne()['displayName']);
        $this->assertTrue($repository->where('id', 2)->delete());
        $this->assertSame(2, $repository->count());
    }

    #[DataProvider('databases')]
    public function testTransactionRollback(string $name): void
    {
        $connection = $this->connection($name);
        $repository = $this->repository($connection, $this->createTable($connection, $name));
        $this->assertTrue($repository->beginTransaction());
        $repository->create(['displayName' => 'Nur im Test 🌱']);
        $this->assertTrue($repository->rollbackTransaction());
        $this->assertSame([], $repository->read());
    }

    private function executeSqlFile(Connection $connection, string $path, bool $legacy = false): void
    {
        $sql = file_get_contents(dirname(__DIR__, 2) . '/src/Modules/' . $path);
        $this->assertIsString($sql);
        if ($legacy) {
            $sql = str_replace('CHARACTER SET utf8mb4', 'CHARACTER SET utf8mb3', $sql);
        }
        foreach (explode(';', $sql) as $statement) {
            if (trim($statement) !== '') {
                $this->assertTrue($connection->execute($statement));
            }
        }
    }

    private function assertModuleCharsets(Connection $connection): void
    {
        $original = $connection->getRows('SELECT DATABASE() AS name')[0]['name'];
        foreach ([false, true] as $legacy) {
            $schema = 'miniloom_ml002_' . bin2hex(random_bytes(6));
            $connection->execute('CREATE DATABASE `' . $schema . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            try {
                $connection->execute('USE `' . $schema . '`');
                $this->executeSqlFile($connection, 'Migration/Migrations/000000000001.sql', $legacy);
                $this->executeSqlFile($connection, 'GlobalConfiguration/Migrations/20180613152200.sql', $legacy);
                $connection->execute(
                    'INSERT INTO migrationstatus (moduleName, migrationFile, migrationDate, migrationData)' .
                    " VALUES ('Test', 'test.sql', '2026-12-29', 'Grüße vorher')"
                );
                if ($legacy) {
                    $this->executeSqlFile($connection, 'Migration/Migrations/202612292200.sql');
                    $this->executeSqlFile($connection, 'GlobalConfiguration/Migrations/202612292200.sql');
                }
                $columns = $connection->getRows(
                    'SELECT CHARACTER_SET_NAME AS charset FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = :schema AND CHARACTER_SET_NAME IS NOT NULL',
                    [':schema' => $schema]
                );
                $this->assertCount(9, $columns);
                foreach ($columns as $column) {
                    $this->assertSame('utf8mb4', $column['charset']);
                }
                $this->assertSame('Grüße vorher', $connection->getRows('SELECT migrationData FROM migrationstatus')[0]['migrationData']);
                $connection->execute('UPDATE migrationstatus SET migrationData = :value WHERE id = 1', [':value' => 'Grüße 🌍']);
                $this->assertSame('Grüße 🌍', $connection->getRows('SELECT migrationData FROM migrationstatus')[0]['migrationData']);
            } finally {
                $connection->execute('USE `' . str_replace('`', '``', $original) . '`');
                $connection->execute('DROP DATABASE `' . $schema . '`');
            }
        }
    }
}
