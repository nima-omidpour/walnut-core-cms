<?php

declare(strict_types=1);

namespace App\Core\Forms\Http\Resources;

use App\Core\Api\Http\Resources\ApiResource;
use App\Core\Forms\Data\FormSubmissionData;
use App\Core\Forms\Models\FormSubmission;
use Illuminate\Http\Request;

/** Wraps FormSubmissionData in the API envelope. */
final class FormSubmissionResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var FormSubmission $model */
        $model = $this->resource;

        return FormSubmissionData::fromModel($model)->toArray();
    }
}
