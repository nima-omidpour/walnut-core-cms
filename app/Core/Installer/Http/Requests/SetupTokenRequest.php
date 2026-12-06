<?php

declare(strict_types=1);

namespace App\Core\Installer\Http\Requests;

final class SetupTokenRequest extends InstallerRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['token' => __('the setup token')];
    }
}
