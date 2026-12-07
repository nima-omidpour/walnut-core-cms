<?php

declare(strict_types=1);

namespace App\Core\System\Http\Controllers;

use App\Core\System\Actions\ClearCaches;
use App\Core\System\Actions\DescribeSystem;
use App\Core\System\Actions\ReadLog;
use App\Core\System\Http\Requests\LogRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The system tools endpoints (docs/04). Authorisation is the routes' `can:` middleware. */
final class SystemController
{
    public function show(Request $request, DescribeSystem $describe): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json(['data' => $describe->handle($user)]);
    }

    public function clearCache(Request $request, ClearCaches $clear): Response
    {
        /** @var User $user */
        $user = $request->user();
        $clear->handle($user);

        return response()->noContent();
    }

    public function logs(LogRequest $request, ReadLog $read): JsonResponse
    {
        $file = $request->validated('file');

        return response()->json(['data' => $read->handle(is_string($file) ? $file : null)]);
    }
}
