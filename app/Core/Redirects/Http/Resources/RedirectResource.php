<?php

declare(strict_types=1);

namespace App\Core\Redirects\Http\Resources;

use App\Core\Api\Http\Resources\ApiResource;
use App\Core\Redirects\Data\RedirectData;
use App\Core\Redirects\Models\Redirect;
use Illuminate\Http\Request;

/** Wraps RedirectData in the API envelope. */
final class RedirectResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Redirect $redirect */
        $redirect = $this->resource;

        return RedirectData::fromModel($redirect)->toArray();
    }
}
