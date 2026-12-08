<?php

declare(strict_types=1);

namespace App\Core\Api\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\QueryBuilder\Exceptions\InvalidQuery;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * One error format for the admin API and the admin auth endpoints (docs/04):
 *
 *     { "message": "Human readable text", "code": "machine_code", "errors": { "field": ["..."] } }
 *
 * `errors` appears only for validation failures. Messages never contain stack traces, SQL,
 * file paths or class names; with APP_DEBUG=true a `debug` block is added to 5xx errors for
 * local development only.
 *
 * Exceptions that render themselves (privilege_escalation, edit_conflict, ...) and responses
 * built by middleware (session_expired, password_confirmation_required) already use this format.
 */
final class ApiExceptionRenderer
{
    /** @var array<int, string> */
    private const CODES = [
        400 => 'bad_request',
        401 => 'unauthenticated',
        403 => 'forbidden',
        404 => 'not_found',
        405 => 'method_not_allowed',
        409 => 'conflict',
        413 => 'payload_too_large',
        415 => 'unsupported_media_type',
        419 => 'csrf_token_mismatch',
        422 => 'validation_failed',
        423 => 'locked',
        429 => 'too_many_requests',
        503 => 'service_unavailable',
    ];

    public static function applies(Request $request): bool
    {
        return $request->is('api/*', 'admin', 'admin/*') || $request->expectsJson();
    }

    public static function render(Throwable $e, Request $request): ?JsonResponse
    {
        // An exception that carries its own answer (such as a rate limiter's) keeps it.
        if (! self::applies($request) || $e instanceof HttpResponseException) {
            return null;
        }

        if ($e instanceof ValidationException) {
            return self::json(422, 'validation_failed', $e->getMessage(), $e->errors());
        }

        if ($e instanceof AuthenticationException) {
            return self::json(401, 'unauthenticated', __('You are not signed in.'));
        }

        if ($e instanceof InvalidQuery) {
            // Unknown filter, sort or include names: the message lists the allowed ones.
            return self::json(400, 'invalid_query', $e->getMessage());
        }

        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();

            return self::json(
                $status,
                self::CODES[$status] ?? ($status >= 500 ? 'server_error' : 'http_error'),
                self::messageFor($status, $e->getMessage()),
                headers: $e->getHeaders(),
                exception: $status >= 500 ? $e : null,
            );
        }

        return self::json(500, 'server_error', __('Something went wrong on our side. Please try again.'), exception: $e);
    }

    /**
     * Safe, generic messages. Framework messages for 404 name model classes ("No query results
     * for model [App\Models\User]"), so they are never passed through.
     */
    private static function messageFor(int $status, string $original): string
    {
        return match (true) {
            $status === 401 => __('You are not signed in.'),
            $status === 403 => __('You do not have permission to do this.'),
            $status === 404 => __('Not found.'),
            $status === 405 => __('This method is not allowed here.'),
            $status === 419 => __('Your session has expired or the page is out of date. Refresh and try again.'),
            $status === 429 => __('Too many requests. Please wait a moment and try again.'),
            $status >= 500 => __('Something went wrong on our side. Please try again.'),
            $original !== '' => $original,
            default => Response::$statusTexts[$status] ?? __('Request failed.'),
        };
    }

    /**
     * @param  array<string, array<int, string>>|null  $errors
     * @param  array<string, mixed>  $headers
     */
    private static function json(
        int $status,
        string $code,
        string $message,
        ?array $errors = null,
        array $headers = [],
        ?Throwable $exception = null,
    ): JsonResponse {
        $body = ['message' => $message, 'code' => $code];

        if ($errors !== null) {
            $body['errors'] = $errors;
        }

        if ($exception !== null && config('app.debug') === true) {
            $body['debug'] = [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => array_slice(explode("\n", $exception->getTraceAsString()), 0, 20),
            ];
        }

        return new JsonResponse($body, $status, $headers);
    }
}
