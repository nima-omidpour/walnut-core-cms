<?php

declare(strict_types=1);

namespace App\Core\Media\Actions;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Writes the media folder's `.htaccess` (docs/07 "Public media folder"): no script runs and no
 * folder is listed there, script extensions and hidden files are refused, and every file is
 * sent with `X-Content-Type-Options: nosniff`. Apache and LiteSpeed (most Iranian shared hosts)
 * read it; on Nginx the same rules belong in the server config (docs/08).
 *
 * No `-ExecCGI`: many shared hosts (DirectAdmin, CloudLinux) do not allow that option in
 * .htaccess and answer every request in the folder with a 500 error. CGI is covered anyway:
 * RemoveHandler drops the CGI handlers and FilesMatch refuses `.cgi`, `.pl`, `.py` and `.sh`.
 * `-Indexes` is allowed wherever Laravel's own public/.htaccess works.
 *
 * Runs before every upload, so a deleted or edited file is put back. The installer calls it too.
 */
final class ProtectMediaFolder
{
    public const FILE = '.htaccess';

    public const RULES = <<<'HTACCESS'
        # Walnut CMS: uploaded files are never run as code (docs/07). Rewritten automatically.
        Options -Indexes

        <IfModule mod_php.c>
            php_flag engine off
        </IfModule>
        <IfModule mod_php7.c>
            php_flag engine off
        </IfModule>

        RemoveHandler .php .php3 .php4 .php5 .php7 .php8 .pht .phtml .phar .phps .shtml .cgi .pl .py .sh
        RemoveType .php .php3 .php4 .php5 .php7 .php8 .pht .phtml .phar .phps .shtml .cgi .pl .py .sh

        <FilesMatch "(?i)(\.(php\d*|pht|phtml|phar|phps|shtml?|cgi|pl|py|sh|exe|html?|xhtml|js|svgz?)(\.|$)|^\.)">
            <IfModule mod_authz_core.c>
                Require all denied
            </IfModule>
            <IfModule !mod_authz_core.c>
                Order allow,deny
                Deny from all
            </IfModule>
        </FilesMatch>

        <IfModule mod_headers.c>
            Header always set X-Content-Type-Options "nosniff"
        </IfModule>
        HTACCESS;

    public function handle(): void
    {
        $name = (string) config('walnut.media.disk', 'media');
        // Only a folder on this server needs it; object storage never runs code.
        if (config("filesystems.disks.{$name}.driver") !== 'local') {
            return;
        }

        $disk = Storage::disk($name);
        $rules = self::RULES."\n";

        if ($disk->exists(self::FILE) && $disk->get(self::FILE) === $rules) {
            return;
        }
        if (! $disk->put(self::FILE, $rules)) {
            // Never store uploads in a folder that might run them.
            throw new RuntimeException('The media folder could not be protected: '.self::FILE.' was not written.');
        }
    }
}
