<?php

declare(strict_types=1);

namespace App\Core\Content\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * The entry cannot move to the requested state from where it is (for example publishing a
 * trashed entry). Answered with 422 and code "invalid_transition".
 */
final class InvalidEntryTransition extends RuntimeException
{
    public static function trashed(): self
    {
        return new self(__('This entry is in the trash. Restore it first.'));
    }

    public static function notTrashed(): self
    {
        return new self(__('This entry is not in the trash.'));
    }

    public static function notDraft(): self
    {
        return new self(__('Only a draft can be submitted for review.'));
    }

    public static function alreadyPublished(): self
    {
        return new self(__('This entry is already published.'));
    }

    public static function notPublished(): self
    {
        return new self(__('This entry is not published, scheduled or waiting for review.'));
    }

    public static function publishedCannotBeScheduled(): self
    {
        return new self(__('This entry is already published. Unpublish it before scheduling it.'));
    }

    public static function scheduleInThePast(): self
    {
        return new self(__('Choose a publish time in the future.'));
    }

    public function render(): JsonResponse
    {
        return new JsonResponse(['message' => $this->getMessage(), 'code' => 'invalid_transition'], 422);
    }
}
