<?php

declare(strict_types=1);

namespace App\Core\Forms\Http\Controllers;

use App\Core\Forms\Actions\DeleteForm;
use App\Core\Forms\Actions\FindPublicForm;
use App\Core\Forms\Actions\SaveForm;
use App\Core\Forms\Data\FormChoiceData;
use App\Core\Forms\Http\Requests\SaveFormRequest;
use App\Core\Forms\Http\Resources\FormResource;
use App\Core\Forms\Models\Form;
use App\Core\Forms\Support\FormRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** Forms (docs/04). Authorised by the `can:` middleware on each route (FormPolicy). */
final class FormController
{
    /** All forms; a site has a handful, so there are no pages. */
    public function index(FormRegistry $registry, FindPublicForm $find): AnonymousResourceCollection
    {
        $this->addRegistered($registry, $find);

        return FormResource::collection($this->withCounts(Form::query())->orderBy('name')->orderBy('id')->get());
    }

    public function options(FormRegistry $registry, FindPublicForm $find): JsonResponse
    {
        $this->addRegistered($registry, $find);

        $choices = [];
        foreach (Form::query()->orderBy('name')->get() as $form) {
            if ($form->isAvailable()) {
                $choices[] = (new FormChoiceData($form->id, $form->name))->toArray();
            }
        }

        return new JsonResponse(['data' => $choices]);
    }

    public function show(Form $form): FormResource
    {
        return $this->resource($form);
    }

    public function store(SaveFormRequest $request, SaveForm $save): JsonResponse
    {
        return $this->resource($save->handle(null, $request->formData()))->response()->setStatusCode(201);
    }

    public function update(SaveFormRequest $request, Form $form, SaveForm $save): FormResource
    {
        return $this->resource($save->handle($form, $request->formData()));
    }

    public function destroy(Form $form, DeleteForm $delete): Response
    {
        $delete->handle($form);

        return response()->noContent();
    }

    /** A module's form is listed even before a visitor has seen it, so it can be set up. */
    private function addRegistered(FormRegistry $registry, FindPublicForm $find): void
    {
        foreach ($registry->keys() as $key) {
            $find->row($key);
        }
    }

    private function resource(Form $form): FormResource
    {
        return new FormResource($this->withCounts(Form::query())->findOrFail($form->id));
    }

    /**
     * @param  Builder<Form>  $query
     * @return Builder<Form>
     */
    private function withCounts(Builder $query): Builder
    {
        return $query->withCount([
            'submissions',
            'submissions as unread_count' => fn (Builder $unread) => $unread->whereNull('read_at'),
        ]);
    }
}
