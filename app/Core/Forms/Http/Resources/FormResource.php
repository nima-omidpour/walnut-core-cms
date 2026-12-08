<?php

declare(strict_types=1);

namespace App\Core\Forms\Http\Resources;

use App\Core\Api\Http\Resources\ApiResource;
use App\Core\Forms\Data\FormData;
use App\Core\Forms\Models\Form;
use Illuminate\Http\Request;

/** Wraps FormData in the API envelope. */
final class FormResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Form $model */
        $model = $this->resource;

        return FormData::fromModel($model)->toArray();
    }
}
