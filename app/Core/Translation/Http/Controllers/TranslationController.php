<?php

declare(strict_types=1);

namespace App\Core\Translation\Http\Controllers;

use App\Core\Content\Models\Entry;
use App\Core\Translation\Actions\MarkTranslationCurrent;
use App\Core\Translation\Actions\RequestTranslation;
use App\Core\Translation\Actions\TestTranslationService;
use App\Core\Translation\Data\TranslationOverviewData;
use App\Core\Translation\Http\Requests\AutomaticTranslationRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/** How an entry's translations stand, and their automatic translation (ADR 0021). */
final class TranslationController
{
    public function index(Entry $entry): JsonResponse
    {
        return $this->overview($entry);
    }

    public function store(AutomaticTranslationRequest $request, Entry $entry, RequestTranslation $translate): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $translate->handle($entry, $request->locales(), $actor);

        return $this->overview($entry->refresh(), 202);
    }

    public function current(Entry $entry, MarkTranslationCurrent $mark): JsonResponse
    {
        $mark->handle($entry);

        return $this->overview($entry);
    }

    public function test(TestTranslationService $test): JsonResponse
    {
        return new JsonResponse(['data' => $test->handle()]);
    }

    private function overview(Entry $entry, int $status = 200): JsonResponse
    {
        return new JsonResponse(['data' => TranslationOverviewData::for($entry)->toArray()], $status);
    }
}
