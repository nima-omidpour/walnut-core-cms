<?php

declare(strict_types=1);

namespace App\Core\Installer\Http\Requests;

use App\Core\Installer\Data\DatabaseCredentials;

final class DatabaseRequest extends InstallerRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'host' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9.\-:\[\]]+$/'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'database' => ['required', 'string', 'max:64', 'not_regex:/[\x00-\x1F\x7F\/\\\\]/'],
            'username' => ['required', 'string', 'max:80', 'not_regex:/[\x00-\x1F\x7F]/'],
            // Control characters (line breaks) could not be stored in .env.
            'password' => ['nullable', 'string', 'max:255', 'not_regex:/[\x00-\x1F\x7F]/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'host' => __('the database host'),
            'port' => __('the port'),
            'database' => __('the database name'),
            'username' => __('the database username'),
            'password' => __('the database password'),
        ];
    }

    public function credentials(): DatabaseCredentials
    {
        $data = $this->validated();

        return new DatabaseCredentials(
            host: trim((string) $data['host']),
            port: (int) $data['port'],
            database: trim((string) $data['database']),
            username: trim((string) $data['username']),
            password: (string) ($data['password'] ?? ''),
        );
    }
}
