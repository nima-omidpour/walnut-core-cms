<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * Every /api/admin/v1 route and the single permission that protects it (docs/07 "Permission
 * matrix test"). tests/Feature/Users/PermissionMatrixTest.php walks the real routes and fails
 * if one is missing here, then proves each entry: a signed-in user with no permission gets 403,
 * and a user with just that permission gets past the permission check.
 *
 * Adding a route to the API means adding a row here, which forces you to name its permission.
 */
final class PermissionMatrix
{
    /**
     * Routes open to every signed-in user, by design.
     *
     * @return list<string>
     */
    public static function openToSignedInUsers(): array
    {
        // The user's own language (task 4.14) and two-factor settings (task 3.6) act only on the
        // signed-in account.
        return [
            'admin.api.me',
            'admin.api.me.update',
            'admin.api.two-factor.store',
            'admin.api.two-factor.confirm',
            'admin.api.two-factor.recovery-codes',
            'admin.api.two-factor.destroy',
        ];
    }

    /**
     * @return array<string, array{method: string, uri: string, permission: string, body: array<string, mixed>}> route name => details
     */
    public static function routes(): array
    {
        return [
            'admin.api.users.index' => ['method' => 'GET', 'uri' => '/api/admin/v1/users', 'permission' => 'users.view', 'body' => []],
            'admin.api.users.store' => ['method' => 'POST', 'uri' => '/api/admin/v1/users', 'permission' => 'users.create', 'body' => []],
            'admin.api.users.show' => ['method' => 'GET', 'uri' => '/api/admin/v1/users/{user}', 'permission' => 'users.view', 'body' => []],
            'admin.api.users.update' => ['method' => 'PATCH', 'uri' => '/api/admin/v1/users/{user}', 'permission' => 'users.update', 'body' => []],
            'admin.api.users.destroy' => ['method' => 'DELETE', 'uri' => '/api/admin/v1/users/{user}', 'permission' => 'users.delete', 'body' => []],
            'admin.api.users.two-factor.destroy' => ['method' => 'DELETE', 'uri' => '/api/admin/v1/users/{user}/two-factor', 'permission' => 'users.update', 'body' => []],
            'admin.api.roles.index' => ['method' => 'GET', 'uri' => '/api/admin/v1/roles', 'permission' => 'roles.view', 'body' => []],
            'admin.api.roles.store' => ['method' => 'POST', 'uri' => '/api/admin/v1/roles', 'permission' => 'roles.create', 'body' => []],
            'admin.api.roles.show' => ['method' => 'GET', 'uri' => '/api/admin/v1/roles/{role}', 'permission' => 'roles.view', 'body' => []],
            'admin.api.roles.update' => ['method' => 'PATCH', 'uri' => '/api/admin/v1/roles/{role}', 'permission' => 'roles.update', 'body' => []],
            'admin.api.roles.destroy' => ['method' => 'DELETE', 'uri' => '/api/admin/v1/roles/{role}', 'permission' => 'roles.delete', 'body' => []],
            'admin.api.permissions.index' => ['method' => 'GET', 'uri' => '/api/admin/v1/permissions', 'permission' => 'roles.view', 'body' => []],
            // {entry} is an entry written by the user under test, so the "own entry"
            // permissions (content.update, content.delete) are enough on their own.
            'admin.api.blocks.index' => ['method' => 'GET', 'uri' => '/api/admin/v1/blocks', 'permission' => 'content.view', 'body' => []],
            'admin.api.entries.index' => ['method' => 'GET', 'uri' => '/api/admin/v1/entries', 'permission' => 'content.view', 'body' => []],
            'admin.api.entries.store' => ['method' => 'POST', 'uri' => '/api/admin/v1/entries', 'permission' => 'content.create', 'body' => []],
            'admin.api.entries.bulk' => ['method' => 'POST', 'uri' => '/api/admin/v1/entries/bulk', 'permission' => 'content.view', 'body' => []],
            'admin.api.entries.show' => ['method' => 'GET', 'uri' => '/api/admin/v1/entries/{entry}', 'permission' => 'content.view', 'body' => []],
            'admin.api.entries.update' => ['method' => 'PATCH', 'uri' => '/api/admin/v1/entries/{entry}', 'permission' => 'content.update', 'body' => []],
            'admin.api.entries.destroy' => ['method' => 'DELETE', 'uri' => '/api/admin/v1/entries/{entry}', 'permission' => 'content.delete', 'body' => []],
            'admin.api.entries.restore' => ['method' => 'POST', 'uri' => '/api/admin/v1/entries/{entry}/restore', 'permission' => 'content.delete', 'body' => []],
            'admin.api.entries.submit' => ['method' => 'POST', 'uri' => '/api/admin/v1/entries/{entry}/submit', 'permission' => 'content.update', 'body' => []],
            'admin.api.entries.publish' => ['method' => 'POST', 'uri' => '/api/admin/v1/entries/{entry}/publish', 'permission' => 'content.publish', 'body' => []],
            'admin.api.entries.schedule' => ['method' => 'POST', 'uri' => '/api/admin/v1/entries/{entry}/schedule', 'permission' => 'content.publish', 'body' => []],
            'admin.api.entries.unpublish' => ['method' => 'POST', 'uri' => '/api/admin/v1/entries/{entry}/unpublish', 'permission' => 'content.publish', 'body' => []],
            'admin.api.entries.autosave.show' => ['method' => 'GET', 'uri' => '/api/admin/v1/entries/{entry}/autosave', 'permission' => 'content.update', 'body' => []],
            'admin.api.entries.autosave.update' => ['method' => 'PUT', 'uri' => '/api/admin/v1/entries/{entry}/autosave', 'permission' => 'content.update', 'body' => []],
            'admin.api.entries.autosave.destroy' => ['method' => 'DELETE', 'uri' => '/api/admin/v1/entries/{entry}/autosave', 'permission' => 'content.update', 'body' => []],
            'admin.api.system.show' => ['method' => 'GET', 'uri' => '/api/admin/v1/system', 'permission' => 'system.view', 'body' => []],
            'admin.api.system.cache' => ['method' => 'POST', 'uri' => '/api/admin/v1/system/cache', 'permission' => 'system.cache', 'body' => []],
            'admin.api.system.logs' => ['method' => 'GET', 'uri' => '/api/admin/v1/system/logs', 'permission' => 'system.logs', 'body' => []],
            'admin.api.appearance.show' => ['method' => 'GET', 'uri' => '/api/admin/v1/appearance', 'permission' => 'themes.manage', 'body' => []],
            'admin.api.appearance.theme' => ['method' => 'PUT', 'uri' => '/api/admin/v1/appearance/theme', 'permission' => 'themes.manage', 'body' => []],
            'admin.api.appearance.settings' => ['method' => 'PATCH', 'uri' => '/api/admin/v1/appearance/settings', 'permission' => 'themes.manage', 'body' => []],
            'admin.api.content-types.index' => ['method' => 'GET', 'uri' => '/api/admin/v1/content-types', 'permission' => 'content.view', 'body' => []],
            'admin.api.content-types.place' => ['method' => 'GET', 'uri' => '/api/admin/v1/content-types/page/fields/place/place', 'permission' => 'content.create', 'body' => []],
            'admin.api.reusable-blocks.index' => ['method' => 'GET', 'uri' => '/api/admin/v1/reusable-blocks', 'permission' => 'content.view', 'body' => []],
            'admin.api.reusable-blocks.store' => ['method' => 'POST', 'uri' => '/api/admin/v1/reusable-blocks', 'permission' => 'content.create', 'body' => []],
            'admin.api.reusable-blocks.update' => ['method' => 'PATCH', 'uri' => '/api/admin/v1/reusable-blocks/{reusableBlock}', 'permission' => 'content.update_any', 'body' => []],
            'admin.api.reusable-blocks.destroy' => ['method' => 'DELETE', 'uri' => '/api/admin/v1/reusable-blocks/{reusableBlock}', 'permission' => 'content.update_any', 'body' => []],
            'admin.api.page-templates.index' => ['method' => 'GET', 'uri' => '/api/admin/v1/page-templates', 'permission' => 'content.view', 'body' => []],
            'admin.api.page-templates.store' => ['method' => 'POST', 'uri' => '/api/admin/v1/page-templates', 'permission' => 'content.create', 'body' => []],
            'admin.api.page-templates.update' => ['method' => 'PATCH', 'uri' => '/api/admin/v1/page-templates/{pageTemplate}', 'permission' => 'content.update_any', 'body' => []],
            'admin.api.page-templates.destroy' => ['method' => 'DELETE', 'uri' => '/api/admin/v1/page-templates/{pageTemplate}', 'permission' => 'content.update_any', 'body' => []],
            'admin.api.entries.revisions.index' => ['method' => 'GET', 'uri' => '/api/admin/v1/entries/{entry}/revisions', 'permission' => 'content.update', 'body' => []],
            'admin.api.entries.revisions.show' => ['method' => 'GET', 'uri' => '/api/admin/v1/entries/{entry}/revisions/{revision}', 'permission' => 'content.update', 'body' => []],
            'admin.api.entries.revisions.restore' => ['method' => 'POST', 'uri' => '/api/admin/v1/entries/{entry}/revisions/{revision}/restore', 'permission' => 'content.update', 'body' => []],
            'admin.api.languages.index' => ['method' => 'GET', 'uri' => '/api/admin/v1/languages', 'permission' => 'content.view', 'body' => []],
            'admin.api.entries.translations.index' => ['method' => 'GET', 'uri' => '/api/admin/v1/entries/{entry}/translations', 'permission' => 'content.view', 'body' => []],
            'admin.api.entries.translations.automatic' => ['method' => 'POST', 'uri' => '/api/admin/v1/entries/{entry}/translations/automatic', 'permission' => 'content.create', 'body' => ['locales' => ['en']]],
            'admin.api.entries.translations.current' => ['method' => 'POST', 'uri' => '/api/admin/v1/entries/{entry}/translations/current', 'permission' => 'content.update', 'body' => []],
            'admin.api.settings.translation.test' => ['method' => 'POST', 'uri' => '/api/admin/v1/settings/translation/test', 'permission' => 'settings.update', 'body' => []],
            'admin.api.entries.translations.store' => ['method' => 'POST', 'uri' => '/api/admin/v1/entries/{entry}/translations', 'permission' => 'content.create', 'body' => ['locale' => 'en']],
            'admin.api.entries.preview' => ['method' => 'POST', 'uri' => '/api/admin/v1/entries/{entry}/preview', 'permission' => 'content.view', 'body' => []],
            'admin.api.taxonomies.index' => ['method' => 'GET', 'uri' => '/api/admin/v1/taxonomies', 'permission' => 'content.view', 'body' => []],
            'admin.api.taxonomies.store' => ['method' => 'POST', 'uri' => '/api/admin/v1/taxonomies', 'permission' => 'content.terms', 'body' => []],
            'admin.api.taxonomies.update' => ['method' => 'PATCH', 'uri' => '/api/admin/v1/taxonomies/{taxonomy}', 'permission' => 'content.terms', 'body' => []],
            'admin.api.taxonomies.destroy' => ['method' => 'DELETE', 'uri' => '/api/admin/v1/taxonomies/{taxonomy}', 'permission' => 'content.terms', 'body' => []],
            'admin.api.terms.store' => ['method' => 'POST', 'uri' => '/api/admin/v1/taxonomies/{taxonomy}/terms', 'permission' => 'content.terms', 'body' => []],
            'admin.api.terms.reorder' => ['method' => 'PUT', 'uri' => '/api/admin/v1/taxonomies/{taxonomy}/terms/order', 'permission' => 'content.terms', 'body' => []],
            'admin.api.terms.show' => ['method' => 'GET', 'uri' => '/api/admin/v1/terms/{term}', 'permission' => 'content.view', 'body' => []],
            'admin.api.terms.update' => ['method' => 'PATCH', 'uri' => '/api/admin/v1/terms/{term}', 'permission' => 'content.terms', 'body' => []],
            'admin.api.terms.destroy' => ['method' => 'DELETE', 'uri' => '/api/admin/v1/terms/{term}', 'permission' => 'content.terms', 'body' => []],
        ];
    }
}
