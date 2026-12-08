<?php

declare(strict_types=1);

namespace App\Core\Forms\Events;

use App\Core\Forms\Models\FormSubmission;
use Illuminate\Foundation\Events\Dispatchable;

/** A visitor sent a form. Listeners that do slow work must be queued. */
final class FormSubmitted
{
    use Dispatchable;

    public function __construct(public readonly FormSubmission $submission) {}
}
