<?php

declare(strict_types=1);

namespace App\Core\Forms\Actions;

use App\Core\Forms\Models\Form;
use App\Core\Forms\Models\FormSubmission;
use App\Core\Forms\Support\Attachments;
use Illuminate\Validation\ValidationException;

/** Deletes a form with its messages and their files. */
final class DeleteForm
{
    public function __construct(private readonly Attachments $attachments) {}

    /** @throws ValidationException for a module's form: it would only come back */
    public function handle(Form $form): void
    {
        if ($form->isRegistered() && $form->isAvailable()) {
            throw ValidationException::withMessages(['form' => __('This form belongs to a module and cannot be deleted.')]);
        }

        // The database removes the rows with the form; the files have to be removed here.
        foreach (FormSubmission::query()->where('form_id', $form->id)->whereNotNull('files')->lazyById(200) as $submission) {
            $this->attachments->delete($submission);
        }

        $form->delete();
    }
}
