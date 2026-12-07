<?php

declare(strict_types=1);

namespace App\Core\System\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class LogRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        // Which names exist is decided by ReadLog; this only bounds the input.
        return ['file' => ['sometimes', 'string', 'max:100']];
    }
}
