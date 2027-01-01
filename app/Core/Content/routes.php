<?php

use App\Core\Api\AdminApi;
use App\Core\Content\Actions\CreateEntryPreviewLink;
use App\Core\Content\Http\Controllers\BlockTypeController;
use App\Core\Content\Http\Controllers\ContentTypeController;
use App\Core\Content\Http\Controllers\EntryAutosaveController;
use App\Core\Content\Http\Controllers\EntryController;
use App\Core\Content\Http\Controllers\EntryPreviewController;
use App\Core\Content\Http\Controllers\EntryRevisionController;
use App\Core\Content\Http\Controllers\PageTemplateController;
use App\Core\Content\Http\Controllers\PlaceController;
use App\Core\Content\Http\Controllers\ReusableBlockController;
use App\Core\Content\Http\Controllers\TaxonomyController;
use App\Core\Content\Http\Controllers\TermController;
use App\Core\Content\Models\Entry;
use App\Core\Content\Models\PageTemplate;
use App\Core\Content\Models\ReusableBlock;
use App\Core\Content\Models\Taxonomy;
use App\Core\Content\Models\Term;
use Illuminate\Support\Facades\Route;

/*
| Entries API (docs/04). Every route has a `can:` middleware that calls EntryPolicy; the
| object-level check (an Author edits only their own entries) happens there too. Routes on
| one entry also find trashed entries, so they can be read and restored; the actions refuse
| other changes to a trashed entry with 422.
| tests/Support/PermissionMatrix.php lists every route with its permission.
*/

AdminApi::routes(function (): void {
    // The block types the editor can use (ADR 0007); anyone who can read entries may list them.
    Route::get('blocks', BlockTypeController::class)
        ->middleware('can:viewAny,'.Entry::class)->name('blocks.index');

    // The content types (task 3.2): page, post and the ones enabled modules declare.
    Route::get('content-types', ContentTypeController::class)
        ->middleware('can:viewAny,'.Entry::class)->name('content-types.index');
    // What is at a place picked on a field's map (ADR 0024). Limited: it asks another site.
    Route::get('content-types/{type}/fields/{field}/place', PlaceController::class)
        ->middleware(['can:create,'.Entry::class, 'throttle:30,1'])->name('content-types.place');

    // The content library (task 3.3): reusable blocks and page templates (LibraryPolicy).
    Route::get('reusable-blocks', [ReusableBlockController::class, 'index'])
        ->middleware('can:viewAny,'.ReusableBlock::class)->name('reusable-blocks.index');
    Route::post('reusable-blocks', [ReusableBlockController::class, 'store'])
        ->middleware('can:create,'.ReusableBlock::class)->name('reusable-blocks.store');
    Route::patch('reusable-blocks/{reusableBlock}', [ReusableBlockController::class, 'update'])
        ->middleware('can:update,reusableBlock')->name('reusable-blocks.update');
    Route::delete('reusable-blocks/{reusableBlock}', [ReusableBlockController::class, 'destroy'])
        ->middleware('can:delete,reusableBlock')->name('reusable-blocks.destroy');

    Route::get('page-templates', [PageTemplateController::class, 'index'])
        ->middleware('can:viewAny,'.PageTemplate::class)->name('page-templates.index');
    Route::post('page-templates', [PageTemplateController::class, 'store'])
        ->middleware('can:create,'.PageTemplate::class)->name('page-templates.store');
    Route::patch('page-templates/{pageTemplate}', [PageTemplateController::class, 'update'])
        ->middleware('can:update,pageTemplate')->name('page-templates.update');
    Route::delete('page-templates/{pageTemplate}', [PageTemplateController::class, 'destroy'])
        ->middleware('can:delete,pageTemplate')->name('page-templates.destroy');

    Route::get('entries', [EntryController::class, 'index'])
        ->middleware('can:viewAny,'.Entry::class)->name('entries.index');
    Route::post('entries', [EntryController::class, 'store'])
        ->middleware('can:create,'.Entry::class)->name('entries.store');
    // Before {entry}, so "bulk" is never read as an id.
    Route::post('entries/bulk', [EntryController::class, 'bulk'])
        ->middleware('can:viewAny,'.Entry::class)->name('entries.bulk');

    Route::get('entries/{entry}', [EntryController::class, 'show'])
        ->middleware('can:view,entry')->withTrashed()->name('entries.show');
    Route::patch('entries/{entry}', [EntryController::class, 'update'])
        ->middleware('can:update,entry')->withTrashed()->name('entries.update');
    Route::delete('entries/{entry}', [EntryController::class, 'destroy'])
        ->middleware('can:delete,entry')->withTrashed()->name('entries.destroy');

    Route::post('entries/{entry}/restore', [EntryController::class, 'restore'])
        ->middleware('can:restore,entry')->withTrashed()->name('entries.restore');
    Route::post('entries/{entry}/submit', [EntryController::class, 'submit'])
        ->middleware('can:update,entry')->withTrashed()->name('entries.submit');
    Route::post('entries/{entry}/publish', [EntryController::class, 'publish'])
        ->middleware('can:publish,entry')->withTrashed()->name('entries.publish');
    Route::post('entries/{entry}/schedule', [EntryController::class, 'schedule'])
        ->middleware('can:publish,entry')->withTrashed()->name('entries.schedule');
    Route::post('entries/{entry}/unpublish', [EntryController::class, 'unpublish'])
        ->middleware('can:publish,entry')->withTrashed()->name('entries.unpublish');

    // A draft in another language, linked to this entry (ADR 0020). Creating needs content.create.
    Route::post('entries/{entry}/translations', [EntryController::class, 'translate'])
        ->middleware(['can:view,entry', 'can:create,'.Entry::class])->withTrashed()->name('entries.translations.store');

    // The editor (task 1.8): autosave, and a signed preview link for the signed-in user.
    Route::get('entries/{entry}/autosave', [EntryAutosaveController::class, 'show'])
        ->middleware('can:update,entry')->withTrashed()->name('entries.autosave.show');
    Route::put('entries/{entry}/autosave', [EntryAutosaveController::class, 'update'])
        ->middleware('can:update,entry')->withTrashed()->name('entries.autosave.update');
    Route::delete('entries/{entry}/autosave', [EntryAutosaveController::class, 'destroy'])
        ->middleware('can:update,entry')->withTrashed()->name('entries.autosave.destroy');
    Route::post('entries/{entry}/preview', [EntryController::class, 'preview'])
        ->middleware('can:view,entry')->withTrashed()->name('entries.preview');

    // Revisions (task 3.1): list, one to compare, and restore. Restoring is an update.
    Route::get('entries/{entry}/revisions', [EntryRevisionController::class, 'index'])
        ->middleware('can:update,entry')->withTrashed()->name('entries.revisions.index');
    Route::get('entries/{entry}/revisions/{revision}', [EntryRevisionController::class, 'show'])
        ->middleware('can:update,entry')->withTrashed()->name('entries.revisions.show');
    Route::post('entries/{entry}/revisions/{revision}/restore', [EntryRevisionController::class, 'restore'])
        ->middleware('can:update,entry')->withTrashed()->name('entries.revisions.restore');

    // Categories, tags and custom taxonomies with their terms (task 1.10). Reading needs
    // content.view (the editor's pickers); every change needs content.terms.
    Route::get('taxonomies', [TaxonomyController::class, 'index'])
        ->middleware('can:viewAny,'.Taxonomy::class)->name('taxonomies.index');
    Route::post('taxonomies', [TaxonomyController::class, 'store'])
        ->middleware('can:create,'.Taxonomy::class)->name('taxonomies.store');
    Route::patch('taxonomies/{taxonomy}', [TaxonomyController::class, 'update'])
        ->middleware('can:update,taxonomy')->name('taxonomies.update');
    Route::delete('taxonomies/{taxonomy}', [TaxonomyController::class, 'destroy'])
        ->middleware('can:delete,taxonomy')->name('taxonomies.destroy');

    Route::post('taxonomies/{taxonomy}/terms', [TermController::class, 'store'])
        ->middleware('can:create,'.Term::class)->name('terms.store');
    Route::put('taxonomies/{taxonomy}/terms/order', [TermController::class, 'reorder'])
        ->middleware('can:update,taxonomy')->name('terms.reorder');
    Route::get('terms/{term}', [TermController::class, 'show'])
        ->middleware('can:view,term')->name('terms.show');
    Route::patch('terms/{term}', [TermController::class, 'update'])
        ->middleware('can:update,term')->name('terms.update');
    Route::delete('terms/{term}', [TermController::class, 'destroy'])
        ->middleware('can:delete,term')->name('terms.destroy');
});

/*
| The preview page (docs/07): a web route, so the admin's session cookie signs the user in.
| `signed:relative` refuses an expired or altered link with 403; the controller then checks
| that the link was made for this user and that they may still view the entry. `auth.session`
| signs out a session from before a password change, as on every other signed-in route. The limit
| is for a page that is slow to render: previews are never cached.
*/
Route::middleware(['web', 'auth', 'auth.session', 'signed:relative', 'throttle:60,1,preview'])
    ->get('preview/entries/{entry}', EntryPreviewController::class)
    ->withTrashed()
    ->name(CreateEntryPreviewLink::ROUTE);
