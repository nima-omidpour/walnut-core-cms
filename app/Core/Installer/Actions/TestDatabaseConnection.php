<?php

declare(strict_types=1);

namespace App\Core\Installer\Actions;

use App\Core\Installer\Data\DatabaseCredentials;
use App\Core\Installer\Exceptions\InstallerException;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\QueryException;
use PDOException;

/**
 * Connects with the given credentials on a throwaway connection and checks the server version
 * (MySQL 8.0+ or MariaDB 10.6+, docs/02).
 */
final class TestDatabaseConnection
{
    private const CONNECTION = 'walnut_installer';

    public function __construct(private readonly DatabaseManager $database) {}

    /**
     * @return string the server version
     *
     * @throws InstallerException
     */
    public function handle(DatabaseCredentials $credentials): string
    {
        config(['database.connections.'.self::CONNECTION => $credentials->connectionConfig()]);
        $this->database->purge(self::CONNECTION);

        try {
            $version = (string) $this->database->connection(self::CONNECTION)->scalar('select version()');
        } catch (QueryException|PDOException $e) {
            throw InstallerException::databaseUnreachable($e, $this->errorCode($e));
        } finally {
            $this->database->purge(self::CONNECTION);
        }

        if (! self::isSupported($version)) {
            throw InstallerException::databaseTooOld($version);
        }

        return $version;
    }

    /** "8.0.36", "10.6.16-MariaDB-log" or "5.5.5-10.11.6-MariaDB" (older MariaDB clients). */
    public static function isSupported(string $version): bool
    {
        if (preg_match('/(\d+\.\d+\.\d+)-MariaDB/i', $version, $mariadb) === 1) {
            return version_compare($mariadb[1], '10.6.0', '>=');
        }

        if (preg_match('/^(\d+\.\d+\.\d+)/', $version, $mysql) === 1) {
            return version_compare($mysql[1], '8.0.0', '>=');
        }

        return false;
    }

    /** The MySQL error number (1045, 2002...) when the driver gives one. */
    private function errorCode(QueryException|PDOException $e): int
    {
        $pdo = $e instanceof QueryException ? $e->getPrevious() : $e;

        if ($pdo instanceof PDOException && is_array($pdo->errorInfo) && isset($pdo->errorInfo[1])) {
            return (int) $pdo->errorInfo[1];
        }

        // Connection errors carry the number in the message: "SQLSTATE[HY000] [2002] ...".
        if (preg_match('/\[(\d{4})\]/', $e->getMessage(), $matches) === 1) {
            return (int) $matches[1];
        }

        return (int) $e->getCode();
    }
}
