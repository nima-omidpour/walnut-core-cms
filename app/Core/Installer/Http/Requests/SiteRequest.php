<?php

declare(strict_types=1);

namespace App\Core\Installer\Http\Requests;

use App\Core\Auth\Rules\PasswordPolicy;
use Closure;

final class SiteRequest extends InstallerRequest
{
    protected function prepareForValidation(): void
    {
        $url = $this->input('site_url');
        $email = $this->input('admin_email');

        $this->merge([
            'site_url' => is_string($url) ? rtrim(trim($url), '/') : $url,
            'admin_email' => is_string($email) ? mb_strtolower(trim($email)) : $email,
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'site_name' => ['required', 'string', 'max:100', 'not_regex:/[\x00-\x1F\x7F]/'],
            'site_url' => ['required', 'string', 'max:255', 'url:http,https', $this->sameHost(...)],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'string', 'email', 'max:255'],
            'admin_password' => ['required', 'string', 'confirmed', new PasswordPolicy],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'site_name' => __('the site name'),
            'site_url' => __('the site address'),
            'admin_name' => __('your name'),
            'admin_email' => __('your email'),
            'admin_password' => __('the password'),
        ];
    }

    /**
     * @return array{site_name: string, site_url: string, admin_name: string, admin_email: string, admin_password: string}
     */
    public function siteData(): array
    {
        $data = $this->validated();

        return [
            'site_name' => trim((string) $data['site_name']),
            'site_url' => (string) $data['site_url'],
            'admin_name' => trim((string) $data['admin_name']),
            'admin_email' => (string) $data['admin_email'],
            'admin_password' => (string) $data['admin_password'],
        ];
    }

    /**
     * Once installed, only the site address's host and its subdomains are accepted (trusted
     * hosts), so an address for another host would lock the owner out.
     */
    private function sameHost(string $attribute, mixed $value, Closure $fail): void
    {
        $host = mb_strtolower((string) parse_url((string) $value, PHP_URL_HOST));
        $current = mb_strtolower($this->getHost());

        if ($host === '' || ($current !== $host && ! str_ends_with($current, '.'.$host))) {
            $fail(__('The site address must use the domain you opened the installer with (:host).', ['host' => $current]));
        }
    }
}
