<?php

declare(strict_types=1);

namespace App\Core\Forms\Http\Controllers;

use App\Core\Activity\Support\ActivityLog;
use App\Core\Api\Support\Pagination;
use App\Core\Forms\Actions\DeleteSubmissions;
use App\Core\Forms\Actions\ExportSubmissions;
use App\Core\Forms\Http\Requests\BulkSubmissionsRequest;
use App\Core\Forms\Http\Requests\ListSubmissionsRequest;
use App\Core\Forms\Http\Resources\FormSubmissionResource;
use App\Core\Forms\Models\Form;
use App\Core\Forms\Models\FormSubmission;
use App\Core\Forms\Support\Attachments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * What visitors sent to a form (docs/04). Authorised by the `can:` middleware on each route;
 * a message is only found under its own form.
 */
final class SubmissionController
{
    public function index(ListSubmissionsRequest $request, Form $form): AnonymousResourceCollection
    {
        $query = QueryBuilder::for(FormSubmission::query()->where('form_id', $form->id), $request)
            ->allowedFilters(
                AllowedFilter::callback('search', function (Builder $query, mixed $value): void {
                    $text = is_array($value) ? implode(',', $value) : (string) $value;
                    // The answers are stored as JSON, so the text is looked for as JSON writes it.
                    $stored = substr((string) json_encode($text, JSON_UNESCAPED_UNICODE), 1, -1);
                    $query->where('data', 'like', '%'.addcslashes($stored, '%_\\').'%');
                }),
            )
            ->allowedSorts('created_at')
            ->defaultSort('-created_at')
            ->allowedIncludes();

        $query->getEloquentBuilder()->orderByDesc('id');

        return FormSubmissionResource::collection(Pagination::paginate($query, $request));
    }

    /** Opening a message marks it read. */
    public function show(Form $form, FormSubmission $submission): FormSubmissionResource
    {
        if ($submission->read_at === null) {
            $submission->forceFill(['read_at' => now()])->save();
        }

        return new FormSubmissionResource($submission);
    }

    public function bulk(BulkSubmissionsRequest $request, Form $form, DeleteSubmissions $delete): JsonResponse
    {
        if ($request->validated('action') === 'delete') {
            Gate::authorize('delete', $form);

            return new JsonResponse(['data' => ['affected' => $delete->handle($form, $request->ids())]]);
        }

        $affected = FormSubmission::query()->where('form_id', $form->id)
            ->whereIn('id', $request->ids())->whereNull('read_at')
            ->update(['read_at' => now()]);

        return new JsonResponse(['data' => ['affected' => $affected]]);
    }

    public function export(Form $form, ExportSubmissions $export): StreamedResponse
    {
        // Personal data leaves the site: who took it is recorded.
        ActivityLog::record(ActivityLog::FORMS, 'submissions_exported', $form, $form->name);

        return response()->streamDownload(
            function () use ($form, $export): void {
                $out = fopen('php://output', 'w');
                if ($out !== false) {
                    $export->handle($form, $out);
                    fclose($out);
                }
            },
            'form-'.$form->id.'-'.now()->format('Y-m-d').'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-store'],
        );
    }

    /** An attachment, always as a download: the browser never opens it on this site. */
    public function file(Form $form, FormSubmission $submission, string $index): StreamedResponse
    {
        $file = ($submission->files ?? [])[(int) $index] ?? null;
        abort_if($file === null || ! Storage::disk(Attachments::DISK)->exists($file['path']), 404);

        return Storage::disk(Attachments::DISK)->download($file['path'], $file['name'], [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store',
        ]);
    }
}
