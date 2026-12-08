<?php

declare(strict_types=1);

namespace App\Core\Forms\Policies;

use App\Core\Forms\Models\Form;
use App\Models\User;

/**
 * `forms.view` reads forms and what visitors sent (and exports it); `forms.manage` designs forms
 * and deletes. Admin has both by default, Editor the first.
 */
final class FormPolicy
{
    public const PERMISSIONS = ['forms.view', 'forms.manage'];

    public function viewAny(User $actor): bool
    {
        return $actor->checkPermissionTo('forms.view');
    }

    public function view(User $actor, Form $form): bool
    {
        return $actor->checkPermissionTo('forms.view');
    }

    /** The form names for the block picker: writers need them without seeing any messages. */
    public function options(User $actor): bool
    {
        return $actor->checkPermissionTo('forms.view') || $actor->checkPermissionTo('content.view');
    }

    public function create(User $actor): bool
    {
        return $actor->checkPermissionTo('forms.manage');
    }

    public function update(User $actor, Form $form): bool
    {
        return $actor->checkPermissionTo('forms.manage');
    }

    public function delete(User $actor, Form $form): bool
    {
        return $actor->checkPermissionTo('forms.manage');
    }
}
