<?php

declare(strict_types=1);

namespace App\Core\Api\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Someone else saved the record after the client loaded it (docs/04 "Concurrency"). Answered
 * with 409 and code "edit_conflict"; `current_updated_at` lets the admin reload and compare.
 */
final class EditConflict extends RuntimeException
{
    public function __construct(public readonly ?string $currentUpdatedAt)
    {
        parent::__construct(__('Someone else saved this in the meantime. Reload to see their changes, then try again.'));
    }

    public function render(): JsonResponse
    {
        return new JsonResponse([
            'message' => $this->getMessage(),
            'code' => 'edit_conflict',
            'current_updated_at' => $this->currentUpdatedAt,
        ], 409);
    }
}
