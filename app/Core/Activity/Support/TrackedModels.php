<?php

declare(strict_types=1);

namespace App\Core\Activity\Support;

use App\Core\Content\Models\Entry;
use App\Core\Content\Models\PageTemplate;
use App\Core\Content\Models\ReusableBlock;
use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Models\Term;
use App\Core\Forms\Models\Form;
use App\Core\Media\Models\Media;
use App\Core\Media\Models\MediaFolder;
use App\Core\Navigation\Models\Menu;
use App\Core\Redirects\Models\Redirect;
use App\Core\Users\Models\Role;
use App\Models\User;

/**
 * Which admin writes reach the activity log, and which of their fields. An attribute that is not
 * listed is never recorded: passwords, remember tokens, 2FA secrets, session data and the body of
 * entries (their blocks are large, and restricted-block changes have their own entries) stay out.
 * The fields go here, in one place, so a reviewer can see what the log holds.
 *
 * Writes that a model cannot show (menu items, role permissions, user roles, settings) are
 * recorded by their Actions, through ActivityLog::record().
 */
final class TrackedModels
{
    /**
     * @return array<class-string, array{module: string, attributes: list<string>, label: string}>
     */
    public static function all(): array
    {
        return [
            User::class => [
                'module' => ActivityLog::USERS,
                'attributes' => ['name', 'email', 'mobile', 'locale', 'is_active'],
                'label' => 'name',
            ],
            Role::class => [
                'module' => ActivityLog::USERS,
                'attributes' => ['name', 'level', 'requires_two_factor'],
                'label' => 'name',
            ],
            Entry::class => [
                'module' => ActivityLog::CONTENT,
                'attributes' => ['title', 'slug', 'type', 'status', 'author_id', 'locale', 'published_at', 'scheduled_at', 'deleted_at'],
                'label' => 'title',
            ],
            // Names only, like entries: changes to raw HTML in them have entries of their own.
            ReusableBlock::class => [
                'module' => ActivityLog::CONTENT,
                'attributes' => ['name'],
                'label' => 'name',
            ],
            PageTemplate::class => [
                'module' => ActivityLog::CONTENT,
                'attributes' => ['name'],
                'label' => 'name',
            ],
            Taxonomy::class => [
                'module' => ActivityLog::CONTENT,
                'attributes' => ['key', 'name', 'hierarchical'],
                'label' => 'name',
            ],
            Term::class => [
                'module' => ActivityLog::CONTENT,
                'attributes' => ['taxonomy_id', 'parent_id', 'name', 'slug', 'position'],
                'label' => 'name',
            ],
            Media::class => [
                'module' => ActivityLog::MEDIA,
                'attributes' => ['folder_id', 'original_name', 'alt', 'caption'],
                'label' => 'original_name',
            ],
            MediaFolder::class => [
                'module' => ActivityLog::MEDIA,
                'attributes' => ['name', 'parent_id'],
                'label' => 'name',
            ],
            Menu::class => [
                'module' => ActivityLog::NAVIGATION,
                'attributes' => ['name', 'location'],
                'label' => 'name',
            ],
            Redirect::class => [
                'module' => ActivityLog::REDIRECTS,
                'attributes' => ['from_path', 'to_path', 'status_code'],
                'label' => 'from_path',
            ],
            // The form's design only; what visitors send is never logged.
            Form::class => [
                'module' => ActivityLog::FORMS,
                'attributes' => ['name', 'settings'],
                'label' => 'name',
            ],
        ];
    }
}
