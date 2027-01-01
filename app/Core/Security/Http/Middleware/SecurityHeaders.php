<?php

declare(strict_types=1);

namespace App\Core\Security\Http\Middleware;

use App\Core\Content\Types\ContentTypeRegistry;
use App\Core\Installer\Installation;
use App\Core\Settings\Groups\SecuritySettings;
use App\Core\Settings\SettingsManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * The headers docs/07 "HTTP headers and transport" asks for, on every response the app sends
 * (task 2.5). Files Apache serves directly (public/build, public/media) never reach PHP: the media
 * folder's own .htaccess sends nosniff for them (ProtectMediaFolder).
 *
 * - All responses: nosniff, a referrer policy, same-origin framing only, no camera, microphone
 *   or location access.
 * - The admin (`/admin`, the installer and the admin API) gets the strict CSP: only the site's own
 *   scripts, no inline script, no eval, never framed. The Vite build emits no inline script and the
 *   admin turns zod's eval-based parser off (main.tsx), so nothing is blocked. While `npm run dev`
 *   runs (public/hot), scripts come from the dev server, so the CSP is left out.
 * - The public site gets the minimum: no plugins, no `<base>` rewrites, framed only by the site
 *   itself. A full public CSP is not set, because header and footer scripts (`settings.scripts`)
 *   let site owners add third-party code (ADR 0010).
 * - With the `security.hsts` setting, HTTPS responses carry Strict-Transport-Security (one
 *   year, no preload). The `security.force_https` redirect is ForceHttps.
 *
 * The outermost global middleware, so installer redirects and early refusals get the headers
 * too. A header a route set itself (for example a stricter CSP) is kept.
 */
final class SecurityHeaders
{
    public const ADMIN_CSP = "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; "
        ."img-src 'self' data: blob:%s; font-src 'self'; connect-src 'self'; frame-src 'self'; "
        ."object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'";

    public const PUBLIC_CSP = "object-src 'none'; base-uri 'self'; frame-ancestors 'self'";

    public const HSTS = 'max-age=31536000';

    public function __construct(
        private readonly Installation $installation,
        private readonly SettingsManager $settings,
        private readonly ContentTypeRegistry $types,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        // Asked after the inner middleware ran: TrustConfiguredProxies has decided by then whether
        // a proxy's X-Forwarded-Proto counts, so isSecure() is right behind a CDN too.
        $hsts = $request->isSecure()
            && $this->installation->isInstalled()
            && $this->settings->get(SecuritySettings::name(), 'hsts') === true;

        return $this->withHeaders($response, $request, $hsts);
    }

    private function withHeaders(Response $response, Request $request, bool $hsts): Response
    {
        $headers = $response->headers;

        $defaults = [
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        ];

        $csp = $this->contentSecurityPolicy($request);
        if ($csp !== null) {
            $defaults['Content-Security-Policy'] = $csp;
        }

        foreach ($defaults as $name => $value) {
            if (! $headers->has($name)) {
                $headers->set($name, $value);
            }
        }

        if ($hsts) {
            $headers->set('Strict-Transport-Security', self::HSTS);
        }

        // PHP adds it with expose_php=On; it only tells attackers the PHP version.
        $headers->remove('X-Powered-By');
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        return $response;
    }

    private function contentSecurityPolicy(Request $request): ?string
    {
        if (! $request->is('admin', 'admin/*', 'api/admin/*', 'install', 'install/*')) {
            return self::PUBLIC_CSP;
        }

        // The dev server's scripts and its React refresh preamble (inline) would be refused.
        if (Vite::isRunningHot()) {
            return null;
        }

        return sprintf(self::ADMIN_CSP, $this->mediaOrigin().$this->mapOrigins($request));
    }

    /** The pictures of the maps in the entry editor (ADR 0024). Only the page needs them, not the API. */
    private function mapOrigins(Request $request): string
    {
        if (! $request->is('admin', 'admin/*') || ! $this->installation->isInstalled()) {
            return '';
        }

        try {
            return implode('', array_map(fn (string $origin): string => ' '.$origin, $this->types->mapOrigins()));
        } catch (Throwable $e) {
            // A module's broken map must not take the whole admin down with it.
            report($e);

            return '';
        }
    }

    /**
     * When media is served from another host (object storage or a CDN on a VPS), the admin
     * must still show its thumbnails.
     */
    private function mediaOrigin(): string
    {
        $disk = (string) config('walnut.media.disk', 'media');
        $url = config("filesystems.disks.{$disk}.url");

        if (! is_string($url) || ! preg_match('#^https?://#i', $url)) {
            return '';
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        $host = parse_url($url, PHP_URL_HOST);
        $port = parse_url($url, PHP_URL_PORT);

        if (! is_string($scheme) || ! is_string($host) || preg_match('/^[A-Za-z0-9.\-]+$/', $host) !== 1) {
            return '';
        }

        $origin = strtolower($scheme).'://'.strtolower($host).(is_int($port) ? ':'.$port : '');
        $own = rtrim((string) config('app.url'), '/');

        return strcasecmp($origin, $own) === 0 ? '' : ' '.$origin;
    }
}
