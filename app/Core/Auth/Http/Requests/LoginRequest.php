<?php

declare(strict_types=1);

namespace App\Core\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            // Email address or mobile number.
            'login' => ['required', 'string', 'max:255'],
            // Capped so a huge input cannot be used to make hashing slow.
            'password' => ['required', 'string', 'max:1024'],
        ];
    }
}
