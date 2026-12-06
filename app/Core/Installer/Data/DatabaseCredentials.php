<?php

declare(strict_types=1);

namespace App\Core\Installer\Data;

use PDO;

/**
 * The database the installer connects to. Kept in the installer's encrypted session between the
 * database step and the final step; never logged.
 */
final readonly class DatabaseCredentials
{
    public function __construct(
        public string $host,
        public int $port,
        public string $database,
        public string $username,
        #[\SensitiveParameter] public string $password,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            host: (string) ($data['host'] ?? ''),
            port: (int) ($data['port'] ?? 3306),
            database: (string) ($data['database'] ?? ''),
            username: (string) ($data['username'] ?? ''),
            password: (string) ($data['password'] ?? ''),
        );
    }

    /**
     * @return array{host: string, port: int, database: string, username: string, password: string}
     */
    public function toArray(): array
    {
        return [
            'host' => $this->host,
            'port' => $this->port,
            'database' => $this->database,
            'username' => $this->username,
            'password' => $this->password,
        ];
    }

    /**
     * The app's mysql connection settings with these credentials and a short connect timeout.
     *
     * @return array<string, mixed>
     */
    public function connectionConfig(): array
    {
        /** @var array<string, mixed> $base */
        $base = (array) config('database.connections.mysql', []);
        /** @var array<int, mixed> $options */
        $options = (array) ($base['options'] ?? []);

        return [
            ...$base,
            'driver' => 'mysql',
            'url' => null,
            'host' => $this->host,
            'port' => (string) $this->port,
            'database' => $this->database,
            'username' => $this->username,
            'password' => $this->password,
            'unix_socket' => '',
            'options' => $options + [PDO::ATTR_TIMEOUT => 5],
        ];
    }
}
