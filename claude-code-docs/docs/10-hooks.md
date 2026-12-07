# 10 Hooks reference

Hooks let modules react to core actions and change data before it is saved or rendered, WordPress-style, without editing the core. They sit on top of Laravel events.

## Using hooks
```php
use App\Core\Hooks\Facades\Hook;

// Action: run code when something happens. The return value is ignored.
Hook::action('module.enabled', function (ModuleManifest $module) {
    // ...
});

// Filter: change a value. Always return the (possibly changed) value.
Hook::filter('seo.title', fn (string $title) => $title.' | My Site', priority: 20);

// Firing (core and modules)
Hook::doAction('module.enabled', $module);
$title = Hook::applyFilters('seo.title', $title, $entry);

// Removing: pass the id that action()/filter() returned, or the same listener
$id = Hook::filter('seo.title', $listener);
Hook::removeFilter('seo.title', $id);
```

- **Priority:** lower numbers run first; the default is 10. Equal priorities run in the order they were added.
- **Listeners** can be closures, other callables, an invokable class name or `"Class@method"`. Class names are resolved from the container when the hook fires, so registering is cheap.
- **Errors:** a listener that throws is reported to the error log and skipped. The other listeners still run, and a failing filter leaves the value unchanged.
- **Laravel events:** every action also dispatches `App\Core\Hooks\Events\ActionDispatched` (hook name and arguments), so normal Laravel listeners, queued listeners and `Event::fake()` work. Use a queued Laravel listener for slow work.
- **Names** are lower-case dot-separated words: `area.thing` (`seo.title`, `module.enabled`).
- **Register listeners** in a module's service provider `boot()` method.

## Core hooks
The core fires these hooks through the constants in `App\Core\Hooks\CoreHooks`. A test fails if this table, those constants and the code that fires them drift apart, so add a row here whenever a task adds a core hook.

| Hook | Type | Arguments | Fired when |
| --- | --- | --- | --- |
| `modules.loaded` | action | `array<string, ModuleManifest> $modules` | All enabled modules have been loaded during boot |
| `module.enabled` | action | `ModuleManifest $module` | A module was enabled (`EnableModule`, `module:enable`) |
| `module.disabled` | action | `string $name` | A module was disabled (`DisableModule`, `module:disable`) |
| `settings.updated` | action | `string $group`, `list<string> $changedKeys` | Settings in a group changed. Only key names are passed, never values, because values can be secrets |
| `seo.page` | filter | `App\Core\Seo\SeoPage $page`, `string $context` (`entry`, `home`, `list`, `search`) | A public page's SEO head is built (task 1.16). Return the `SeoPage` to print (it is read-only: return a new one). Values are escaped when printed |
| `theme.menu_items` | filter | `list<array{label: string, url: string, new_tab?: bool, children?: list<array>}> $items`, `string $location` | A theme renders a menu location (`primary`, `footer`, ...). Return the links to show; the core drops links without text or with unsafe URL schemes (only `http(s)://`, `/`, `#`, `mailto:` and `tel:` are kept), with their children, and keeps at most three levels. Only fired for locations the active theme declares. The Navigation module (task 1.13) answers with the menu assigned to the location, replacing earlier links; with no menu assigned it passes them through |

## Core events

Normal Laravel events, for reacting to content and media. Listen with `Event::listen()`; use a queued listener for slow work.

| Event | Carries | Fired when |
| --- | --- | --- |
| `App\Core\Content\Events\EntryCreated` | `$entry` | A draft was created |
| `App\Core\Content\Events\EntryUpdated` | `$entry`, `$changed` (attribute names), `$previousSlug` | An entry was saved |
| `App\Core\Content\Events\EntrySubmittedForReview` | `$entry` | An author handed it to the editors |
| `App\Core\Content\Events\EntryPublished` | `$entry` | It was published |
| `App\Core\Content\Events\EntryScheduled` | `$entry` | It was scheduled |
| `App\Core\Content\Events\EntryUnpublished` | `$entry` | It went back to draft |
| `App\Core\Content\Events\EntryTrashed` | `$entry` | It was moved to the trash |
| `App\Core\Content\Events\EntryRestored` | `$entry` | It was restored from the trash |
| `App\Core\Content\Events\TermUpdated` | `$term`, `$previousSlug` | A category or tag changed |
| `App\Core\Content\Events\TermDeleted` | `$term` | A category or tag was deleted |
| `App\Core\Media\Events\MediaUploaded` | `$media` | A file was added to the library |

The entry and term events are dispatched only after the database transaction commits.
