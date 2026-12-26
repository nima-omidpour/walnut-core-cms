<?php

declare(strict_types=1);

namespace App\Core\Forms\Http\Controllers;

use App\Core\Forms\Actions\FindPublicForm;
use App\Core\Forms\Actions\SubmitForm;
use App\Core\Forms\Support\FormCaptcha;
use App\Core\Forms\Support\FormStamp;
use App\Core\Forms\Support\PublicForm;
use App\Core\I18n\SiteRoutes;
use App\Core\I18n\SiteUrl;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Where public forms are sent (docs/07 "Public forms"). The endpoint has no session and no CSRF
 * token, so that pages with forms can be cached; it is guarded by the signed stamp, the honeypot,
 * the security question, the rate limit and the Origin header. A script gets JSON; a plain browser gets a themed page.
 */
final class PublicFormController
{
    private const NO_CACHE = ['Cache-Control' => 'no-store, max-age=0', 'X-Robots-Tag' => 'noindex'];

    public function __construct(private readonly FindPublicForm $forms) {}

    public function submit(Request $request, string $form, SubmitForm $submit): Response
    {
        abort_unless($this->fromThisSite($request), 403);

        $public = $this->forms->byId((int) $form);
        abort_if($public === null, 404);

        // A bot filled the hidden field: answer as if it worked, and keep nothing. Browser autofill
        // and form-filler extensions fill it too, so a form that asks the security question lets
        // the question decide: a person then sees a real error, and their message is not lost.
        $asksQuestion = $public->captchaEnabled();
        if (! $asksQuestion && filled($request->post(PublicForm::HONEYPOT))) {
            return $this->sent($request, $public);
        }

        $stamp = $request->post(PublicForm::STAMP);
        $check = FormStamp::check($stamp, $public->id());
        if ($check !== FormStamp::VALID) {
            return $this->refused($request, $public, ['form' => $check === FormStamp::TOO_FAST
                ? __('Please wait a few seconds, then send it again.')
                : __('This form could not be sent. Please try again.')]);
        }

        if ($asksQuestion && ! FormCaptcha::check($public->id(), $request->post(FormCaptcha::TOKEN), $request->post(FormCaptcha::ANSWER))) {
            return $this->refused($request, $public, [FormCaptcha::ANSWER => __('The answer to the security question is not right. Try the new question.')]);
        }

        try {
            $submit->handle($public->form, (array) $request->post(), $request->allFiles(), [
                'source' => $this->pagePath($request),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        } catch (ValidationException $e) {
            return $this->refused($request, $public, array_map(fn (array $messages): string => (string) $messages[0], $e->errors()));
        }

        return $this->sent($request, $public);
    }

    /** The page a browser without JavaScript lands on after sending. */
    public function thanks(Request $request, string $form): Response
    {
        $public = $this->forms->byId((int) $form);
        abort_if($public === null, 404);

        return response()->view('theme::form', [
            'publicForm' => $public,
            'sent' => true,
            'back' => $this->pagePath($request) ?? SiteUrl::path('/'),
        ], 200, self::NO_CACHE);
    }

    private function sent(Request $request, PublicForm $public): Response
    {
        if ($request->expectsJson()) {
            // A new question comes with the answer: the old one is used up.
            return response()->json(['message' => $public->successMessage(), 'captcha' => $public->captcha()], 200, self::NO_CACHE);
        }

        // 303: reloading the thank-you page never sends the form again.
        return redirect()->to(route(SiteRoutes::name('forms.sent'), ['form' => $public->id()], false), 303, self::NO_CACHE);
    }

    /** @param  array<string, string>  $errors */
    private function refused(Request $request, PublicForm $public, array $errors): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => reset($errors) ?: __('This form could not be sent. Please try again.'),
                'errors' => $errors,
                'captcha' => $public->captcha(),
            ], 422, self::NO_CACHE);
        }

        // Kept when still good, so a person asked to wait does not have to wait twice.
        $stamp = $request->post(PublicForm::STAMP);

        return response()->view('theme::form', [
            'publicForm' => $public,
            'sent' => false,
            'formErrors' => $errors,
            'old' => array_filter((array) $request->post(), 'is_string'),
            'stamp' => FormStamp::check($stamp, $public->id()) === FormStamp::INVALID ? null : $stamp,
            'back' => $this->pagePath($request) ?? SiteUrl::path('/'),
        ], 422, self::NO_CACHE);
    }

    /** Browsers say where a post comes from; another site's page may not use this one's forms. */
    private function fromThisSite(Request $request): bool
    {
        $origin = $request->headers->get('Origin');

        return $origin === null || $this->isOurHost($request, parse_url($origin, PHP_URL_HOST));
    }

    /** The path of the page the visitor sent from, when it is one of ours. */
    private function pagePath(Request $request): ?string
    {
        $referer = (string) $request->headers->get('Referer');
        $path = parse_url($referer, PHP_URL_PATH);

        if (! is_string($path) || ! $this->isOurHost($request, parse_url($referer, PHP_URL_HOST))) {
            return null;
        }

        // One leading slash and nothing odd: it is printed as a link back.
        return preg_match('#^/(?![/\\\\])[^\s\\\\]{0,499}$#', $path) === 1 && preg_match('#^(/[a-z]{2})?/forms/#', $path) !== 1 ? $path : null;
    }

    private function isOurHost(Request $request, mixed $host): bool
    {
        if (! is_string($host)) {
            return false;
        }

        return in_array(strtolower($host), [
            strtolower($request->getHost()),
            strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)),
        ], true);
    }
}
