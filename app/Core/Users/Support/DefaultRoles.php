<?php

declare(strict_types=1);

namespace App\Core\Users\Support;

/**
 * The four system roles and what they may do by default (docs/04, docs/07).
 *
 * Built-in features add their permissions here as they ship (content.* in task 1.4); Admins can
 * change any role's permissions afterwards. Super Admin always holds every registered
 * permission.
 */
final class DefaultRoles
{
    public const SUPER_ADMIN = 'Super Admin';

    public const ADMIN = 'Admin';

    public const EDITOR = 'Editor';

    public const AUTHOR = 'Author';

    /**
     * Roles whose members must set up two-factor authentication, by default (docs/07, task 3.6).
     * An Admin can change this per role afterwards.
     */
    public const REQUIRE_TWO_FACTOR = [self::SUPER_ADMIN, self::ADMIN];

    /** Everything about entries, anyone's (Editor and Admin). */
    private const EDITOR_CONTENT = [
        'content.view', 'content.create', 'content.update', 'content.update_any',
        'content.publish', 'content.delete', 'content.delete_any', 'content.terms',
    ];

    /** The whole media library, anyone's files and the folders (Editor and Admin). */
    private const EDITOR_MEDIA = [
        'media.view', 'media.upload', 'media.update', 'media.update_any',
        'media.delete', 'media.delete_any', 'media.folders',
    ];

    /**
     * @return array<string, array{level: int, permissions: list<string>|null}> null means every permission
     */
    public static function definitions(): array
    {
        return [
            self::SUPER_ADMIN => ['level' => 100, 'permissions' => null],
            self::ADMIN => ['level' => 80, 'permissions' => [
                'users.view', 'users.create', 'users.update', 'users.delete',
                'roles.view', 'roles.create', 'roles.update', 'roles.delete',
                ...self::EDITOR_CONTENT,
                // Raw HTML is full site control: Admin only by default (docs/07).
                'content.html',
                ...self::EDITOR_MEDIA,
                'menus.manage', 'redirects.manage',
                // Forms and what visitors sent (task 3.4).
                'forms.view', 'forms.manage',
                // The theme and its settings (task 3.8).
                'themes.manage',
                // Site settings; header and footer scripts are Admin-only (docs/07).
                'settings.view', 'settings.update', 'settings.scripts',
                // The activity log, read-only (task 2.6).
                'activity.view',
                // Backups: Admin sees and starts them; only Super Admin downloads (task 2.7).
                'backups.view', 'backups.create',
                // System tools: Admin checks health and clears caches; only Super Admin reads logs (task 3.10).
                'system.view', 'system.cache',
            ]],
            self::EDITOR => ['level' => 50, 'permissions' => [
                ...self::EDITOR_CONTENT, ...self::EDITOR_MEDIA, 'menus.manage', 'redirects.manage', 'forms.view',
            ]],
            // Authors write and manage their own entries and submit them for review, and upload
            // and manage their own files.
            self::AUTHOR => ['level' => 20, 'permissions' => [
                'content.view', 'content.create', 'content.update', 'content.delete',
                'media.view', 'media.upload', 'media.update', 'media.delete',
            ]],
        ];
    }
}
