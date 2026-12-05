<?php

declare(strict_types=1);

namespace App\Core\Redirects\Http\Requests;

use App\Core\Redirects\Models\Redirect;
use App\Core\Redirects\Support\RedirectPath;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /redirects and PATCH /redirects/{redirect}; on update only the fields sent change. The
 * paths' form, duplicates, loops and chains are checked by SaveRedirect.
 */
final class RedirectRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $sometimes = $this->isMethod('POST') ? [] : ['sometimes'];

        return [
            // Room for the percent-encoded form of a long Persian path; SaveRedirect checks the decoded length.
            'from_path' => [...$sometimes, 'required', 'string', 'max:'.RedirectPath::MAX_TO],
            'to_path' => [...$sometimes, 'required', 'string', 'max:'.RedirectPath::MAX_TO],
            'status_code' => ['sometimes', 'integer', Rule::in(Redirect::STATUS_CODES)],
        ];
    }

    /**
     * @return array{from_path?: string, to_path?: string, status_code?: int}
     */
    public function redirectData(): array
    {
        /** @var array<string, mixed> $data */
        $data = $this->validated();
        $result = [];
        if (array_key_exists('from_path', $data)) {
            $result['from_path'] = (string) $data['from_path'];
        }
        if (array_key_exists('to_path', $data)) {
            $result['to_path'] = (string) $data['to_path'];
        }
        if (array_key_exists('status_code', $data)) {
            $result['status_code'] = (int) $data['status_code'];
        }

        return $result;
    }
}
