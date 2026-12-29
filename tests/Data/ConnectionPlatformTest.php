<?php

namespace zeroline\MiniLoom\Tests\Data;

use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use zeroline\MiniLoom\Data\Database\SQL\Connection;
use zeroline\MiniLoom\Data\Database\SQL\DatabaseType;

final class ConnectionPlatformTest extends TestCase
{
    public function testOnlySupportedDatabaseTypesAreExposed(): void
    {
        $this->assertSame(['mysql', 'sqlite', 'sqlite3', 'pgsql'], array_column(DatabaseType::cases(), 'value'));
    }

    public static function connectionConfigurations(): array
    {
        return [
            'mysql and mariadb' => [DatabaseType::MYSQL, '127.0.0.1', 3307,
                'mysql:host=127.0.0.1;port=3307;dbname=miniloom;charset=utf8mb4'],
            'postgresql' => [DatabaseType::PGSQL, '127.0.0.1', 5433,
                'pgsql:host=127.0.0.1;port=5433;dbname=miniloom'],
            'mysql defaults' => [DatabaseType::MYSQL, null, null, 'mysql:dbname=miniloom;charset=utf8mb4'],
            'postgresql defaults' => [DatabaseType::PGSQL, null, null, 'pgsql:dbname=miniloom'],
            'sqlite' => [DatabaseType::SQLITE, null, null, 'sqlite:miniloom'],
            'sqlite3 compatibility' => [DatabaseType::SQLITE3, null, null, 'sqlite:miniloom'],
        ];
    }

    #[DataProvider('connectionConfigurations')]
    public function testDriverSpecificConnectionConfiguration(
        DatabaseType $type,
        ?string $host,
        ?int $port,
        string $expectedDsn
    ): void {
        $connection = $this->recordingConnection($type, $host, $port, [PDO::ATTR_TIMEOUT => 2]);
        $connection->connect();

        $this->assertSame($expectedDsn, $connection->dsn);
        $this->assertSame(2, $connection->pdoOptions[PDO::ATTR_TIMEOUT]);
        $this->assertSame(PDO::ERRMODE_EXCEPTION, $connection->pdoOptions[PDO::ATTR_ERRMODE]);
        $this->assertFalse($connection->pdoOptions[PDO::ATTR_STRINGIFY_FETCHES]);
        if ($type === DatabaseType::MYSQL || $type === DatabaseType::PGSQL) {
            $this->assertFalse($connection->pdoOptions[PDO::ATTR_EMULATE_PREPARES]);
        } else {
            $this->assertArrayNotHasKey(PDO::ATTR_EMULATE_PREPARES, $connection->pdoOptions);
        }
        $this->assertCount($type === DatabaseType::MYSQL || $type === DatabaseType::PGSQL ? 4 : 3, $connection->pdoOptions);
    }

    public function testExplicitOptionOverridesPreserveOtherDefaultsAndNumericKeys(): void
    {
        $connection = $this->recordingConnection(DatabaseType::MYSQL, '127.0.0.1', 1, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT,
            PDO::ATTR_EMULATE_PREPARES => true,
        ]);
        $connection->connect();

        $this->assertSame(PDO::ERRMODE_SILENT, $connection->pdoOptions[PDO::ATTR_ERRMODE]);
        $this->assertTrue($connection->pdoOptions[PDO::ATTR_EMULATE_PREPARES]);
        $this->assertFalse($connection->pdoOptions[PDO::ATTR_STRINGIFY_FETCHES]);
    }

    public function testSqliteDefaultsWorkWithAnExplicitEmptyOptionsArray(): void
    {
        $connection = new Connection(DatabaseType::SQLITE, ':memory:', null, null, null, null, []);
        $connection->connect();
        $pdo = $connection->getConnection();

        $this->assertInstanceOf(PDO::class, $pdo);
        $this->assertSame(PDO::ERRMODE_EXCEPTION, $pdo->getAttribute(PDO::ATTR_ERRMODE));
        $this->assertFalse($pdo->getAttribute(PDO::ATTR_STRINGIFY_FETCHES));
        $this->assertSame('limit', $connection->getLimitStyle());
        $this->assertSame([['value' => 'Grüße 🌍']], $connection->getRows('SELECT :value AS value', [':value' => 'Grüße 🌍']));
    }

    private function recordingConnection(DatabaseType $type, ?string $host, ?int $port, array $options): Connection
    {
        return new class ($type, 'miniloom', $host, $port, null, null, $options) extends Connection {
            public string $dsn;
            public array $pdoOptions;

            protected function createPdo(string $dsn, array $options): PDO
            {
                $this->dsn = $dsn;
                $this->pdoOptions = $options;
                return new PDO('sqlite::memory:');
            }
        };
    }
}
