<?php

declare(strict_types=1);

namespace App\Core\Forms\Actions;

use App\Core\Activity\Support\ActivityLog;
use App\Core\Forms\Models\Form;
use App\Core\Forms\Models\FormSubmission;
use App\Core\Forms\Support\Attachments;

/** Deletes messages of a form, with their files. The log keeps how many, never what they said. */
final class DeleteSubmissions
{
    public function __construct(private readonly Attachments $attachments) {}

    /** @param  list<int>  $ids */
    public function handle(Form $form, array $ids): int
    {
        $submissions = FormSubmission::query()->where('form_id', $form->id)->whereIn('id', $ids)->get();

        foreach ($submissions as $submission) {
            $this->attachments->delete($submission);
            $submission->delete();
        }

        if ($submissions->isNotEmpty()) {
            ActivityLog::record(ActivityLog::FORMS, 'submissions_deleted', $form, $form->name, ActivityLog::diff([], ['count' => $submissions->count()]));
        }

        return $submissions->count();
    }
}
