<?php

declare(strict_types=1);

namespace App\Core\Forms\Http;

use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A file bigger than the server takes arrives as no body at all; a visitor is told what happened.
 * Registered in bootstrap/app.php; everything but the public form endpoint is left alone.
 */
final class FormTooLargePage
{
    public static function render(PostTooLargeException $e, Request $request): ?Response
    {
        if (! $request->is('forms/*')) {
            return null;
        }

        $message = __('The file is too large to send.');

        return $request->expectsJson()
            ? response()->json(['message' => $message], 413)
            : response($message, 413, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
