# Build a module

A module is a folder that a site can switch on and off. `app/Modules/Portfolio` is a complete, working example.

`app/Modules` holds the core's modules. Your own go in `extensions/modules/<Name>/`, which core updates never touch ([ADR 0018](../adr/0018-extensions-folder.md)). There the namespace is `Extensions\<Name>` in place of `App\Modules\<Name>`, also in `module.json`'s `provider`, and no Composer step is needed.

## 1. Folder and manifest

```
app/Modules/Events/
├── module.json
├── EventsServiceProvider.php
├── database/migrations/      (optional, loaded automatically)
├── routes/web.php            (optional, loaded automatically with the `web` middleware)
└── lang/fa.json              (optional, load it in the provider)
```

```json
{
    "name": "Events",
    "version": "1.0.0",
    "requires": { "core": "^0.1" },
    "dependencies": {},
    "provider": "App\\Modules\\Events\\EventsServiceProvider",
    "permissions": ["events.view", "events.manage"]
}
```

| Key | Rule |
| --- | --- |
| `name` | Required. StudlyCase, the same as the folder name |
| `version` | Required. Semantic version (`1.0.0`) |
| `requires.core` | Required. Version constraint against `walnut.version` |
| `dependencies` | Optional. Module name => version constraint. They must be enabled first |
| `provider` | Optional. A Laravel service provider |
| `permissions` | Optional. `module.action` names that start with the module name in snake case |

A module with an invalid manifest, a missing dependency or a failing registration is logged and skipped, so it cannot take the site down. Check `storage/logs` when a module does nothing.

## 2. Enable it

```bash
php artisan module:list
php artisan module:enable Events
php artisan migrate
php artisan module:disable Events
```

Enabling syncs the module's permissions and gives them to Super Admin. Give them to other roles on the admin's roles screen. Disabling keeps the module's data.

## 3. The service provider

```php
final class EventsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Content types and settings groups.
    }

    public function boot(): void
    {
        $this->loadJsonTranslationsFrom(__DIR__.'/lang');
        $this->loadViewsFrom(__DIR__.'/views', 'events');
        // Blocks, hooks, event listeners, gates, API routes, dashboard widgets.
    }
}
```

## What a module can add

### A content type

Entries of a custom type get slugs, SEO, media, revisions, search, a list and an editor in the admin.

```php
$this->app->make(ContentTypeRegistry::class)->register(new ContentType(
    name: 'event',
    label: 'Events',
    singularLabel: 'Event',
    prefix: 'events',                 // /events and /events/{slug}
    archive: true,
    fields: [
        ContentField::text('venue', 'Venue', required: true),
        ContentField::date('starts_on', 'Starts on'),
    ],
    taxonomies: ['event_type'],
    icon: 'Briefcase',
));
```

- Field types: `text`, `textarea`, `number`, `boolean`, `select`, `url`, `date`, `media`, `list`, `reference`.
- Required fields block publishing and scheduling, not saving a draft.
- Taxonomies are database rows: create them in a module migration with `insertOrIgnore` (see the Portfolio migration).
- `quickCreate: true` puts a "New Event" button on the dashboard. Use it for the one type editors add to most.
- A text field can warn about a value that looks wrong, without refusing it: `ContentField::text('code', 'Code', pattern: '[A-Z]{2}\d{4}', warning: 'A code looks like AB1234.')`. The pattern has no delimiters or anchors, must work in both PHP and JavaScript, and is tested with Latin digits. Not for the fields of a list's rows.
- A place can be picked on a map: `ContentField::text('position', 'Position', map: VenueMap::class, fills: ['address'])`. The value becomes `37.28080, 49.58320` (latitude, longitude). `VenueMap` implements `App\Core\Content\Types\MapSource`: `map()` returns a `MapView` (address of the pictures with `{z}`, `{x}`, `{y}`, credit, centre), and `valuesAt()` returns texts for the fields in `fills`, such as `['address' => '...']`, or `[]`. Ask other sites there with a short timeout, and keep their answers in the cache. Not for the fields of a list's rows.
- Labels are source strings passed through `__()`; translate them in `lang/fa.json`.
- Content types use the shared `content.*` permissions.
- When the module is off, its entries stay in the database but leave the public site, sitemaps and search.

A **list** holds rows with fields of their own, and a **reference** chooses one of those rows (ADR 0022):

```php
ContentField::list('halls', 'Halls', [
    ContentField::text('name', 'Name', required: true),
    ContentField::media('map', 'Map'),
]),
ContentField::list('seats', 'Seats', [
    ContentField::text('number', 'Number', required: true, max: 20),
    ContentField::number('row', 'Row', min: 0, max: 100),
    ContentField::reference('hall', 'Hall', of: 'halls'),
    ContentField::select('state', 'State', ['free' => 'Free', 'sold' => 'Sold'], required: true),
], max: 500, numbering: new ListNumbering(group: 'row', number: 'number')),
```

- Rows are stored in `$entry->fields['seats']` as `['id' => '…', 'number' => '201', 'row' => 2, …]`; an empty value has no key. `hall` holds the `id` of a hall.
- The public view's `$fields` leaves lists out, so show them in your own template.
- The first text field names a row where it is chosen. A required select in a row starts at its first option.
- `numbering` adds an "Add many" button: rows 2 to 8 with 4 seats each become 201 to 804.
- A list holds 50 rows unless `max` says otherwise, 1000 at most.

A type with many fields should put them in **groups** (ADR 0023). Each group is a section in the middle of the editor, above the text; without groups every field is in the narrow side panel:

```php
groups: [
    new ContentFieldGroup('Event', ['starts_on', 'state']),
    new ContentFieldGroup('Place', ['venue', 'address']),
],
```

- Groups and their fields are shown in the order you give. A field can be in one group only; one in no group stays in the side panel.
- Groups only change the editor. Values are stored, checked and sent as before.

### A block

See [Build a block](building-a-block.md).

### Settings

```php
final class EventsSettings extends SettingsGroup
{
    public static function name(): string
    {
        return 'events';   // prefix with the module name so it cannot clash
    }

    public static function definitions(): array
    {
        return [
            'per_page' => SettingDefinition::integer(10, ['min:1', 'max:50'], 'number'),
            'api_key' => SettingDefinition::string(null, ['nullable', 'max:200'], secret: true),
        ];
    }
}

// register()
$this->app->make(SettingsRegistry::class)->register(EventsSettings::class);

// reading
app(SettingsManager::class)->get('events', 'per_page');
```

- Secrets are stored encrypted and never returned by the API.
- A group appears on the settings screen and uses `settings.view` / `settings.update`.
- The screen takes its titles from the admin's translation files (`settings.sections.<group>`, `settings.fields.<group>.<key>`). Without a rebuild of the admin it shows those key names. Return `true` from `internal()` to keep a group off the screen and manage it yourself.

### A form

For a form your theme draws itself. Editors set its recipients and wording in the admin; the fields stay yours.

```php
// boot()
$this->app->make(FormRegistry::class)->register('events.signup', fn (): RegisteredForm => new RegisteredForm('events.signup', __('Event sign-up'), [
    new FormFieldData('name', FormFieldType::Text, __('Name')),
    new FormFieldData('phone', FormFieldType::Tel, __('Mobile number'), required: true),
]));
```

In a block, hand the form to the view with `app(FindPublicForm::class)->byKey('events.signup')`, and in Blade:

```blade
<form method="post" action="{{ $form->action() }}">
    {{ $form->hiddenFields() }}
    {{ $form->captchaFields() }}
    <input type="tel" name="phone" required>
    <button type="submit">{{ $form->submitLabel() }}</button>
</form>
```

`captchaFields()` draws the form's security question (nothing when the editor turned it off); a theme with its own design uses `$form->captcha()` instead, see the theme guide. Pass `successMessage:` to `RegisteredForm` for your own thank-you text; an editor's wording in the admin replaces it. Use the declared names. Add `enctype="multipart/form-data"` for a file field. A field with `only_when: new FormConditionData('type', 'job')` is read only when `type` was sent as `job`; do not mark its input `required` unless your script also disables it. A block that draws a form must return `true` from `isDynamic()`. `FormSubmitted` fires after a message is saved.

### Permissions and policies

Declare permissions in `module.json`, then define who passes:

```php
Gate::define('events.manage', fn (User $user): bool => $user->checkPermissionTo('events.manage'));
```

### Admin API endpoints

Register routes through `AdminApi::routes()` so they get the prefix, session authentication, the two-factor rule and the rate limit. Every route needs its own `can:` middleware.

```php
// boot()
if (! $this->app->routesAreCached()) {
    AdminApi::routes(function (): void {
        Route::get('events/summary', EventSummaryController::class)
            ->middleware('can:events.view')
            ->name('events.summary');
    });
}
```

Validate input with a Form Request, never `$request->all()`. Return laravel-data objects. See the [Admin API guide](admin-api.md).

### Hooks and events

```php
Hook::filter('seo.page', fn (SeoPage $page, string $context) => $page);
Event::listen(EntryPublished::class, NotifySubscribers::class);
```

Put slow work in a queued listener or job. The list is in [Hooks and events](../10-hooks.md).

### Public pages

Pages are cached for guests. If your data appears on them, add tags while rendering with `PageCacheTags::add()` and call `PageCache::invalidate()` (or `flush()`) after it changes. Public views must not use the session, `auth()` or `@csrf`, and must work without JavaScript.

Register public routes inside `SiteRoutes::localized()`, so they also exist under `/ar` and `/en` when the site has those languages ([ADR 0020](../adr/0020-multilingual-content.md)):

```php
SiteRoutes::localized(function (): void {
    Route::get('/projects/map', ProjectMapController::class)->name('projects.map');
});
```

Build addresses with `SiteUrl::to('/projects/map')` or `route(SiteRoutes::name('projects.map'))`; both follow the language of the page. A query for public entries filters on `locale` (`SiteLanguages::current()`), and one that selects columns to build an entry's address must include `locale`.

### Dashboard card

Implement `App\Core\Dashboard\DashboardWidget` and register it with `DashboardWidgets::register()`. The card also needs a React component registered with `registerDashboardWidget()`, which means rebuilding the admin.

## Checklist

- `composer lint` and `composer analyse` pass.
- Every route has an authorisation check.
- No `{!! !!}` on user content; no input inside raw SQL.
- Migrations never delete data editors created.
- Persian strings in `lang/fa.json`.
