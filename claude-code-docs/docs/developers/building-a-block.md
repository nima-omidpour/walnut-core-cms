# Build a block

A block is declared in PHP: its fields, its version and a Blade view. The editor builds a form from the fields, so a new block needs no JavaScript. This example is a ticket card in an `events` module (see [Build a module](building-a-module.md)).

## 1. The block type

```php
namespace App\Modules\Events\Blocks;

use App\Core\Content\Blocks\BlockType;
use App\Core\Content\Blocks\BlockView;
use App\Core\Content\Blocks\Field;

final class TicketBlock extends BlockType
{
    public function name(): string
    {
        return 'events/ticket';
    }

    public function label(): string
    {
        return __('Ticket');
    }

    public function category(): string
    {
        return 'widgets';
    }

    protected function defineFields(): array
    {
        return [
            Field::string('title')->max(100)->required()->label(__('Title')),
            Field::richText('description')->max(500)->label(__('Description')),
            Field::url('link')->label(__('Link')),
            Field::enum('tone', ['plain', 'accent'])->label(__('Style')),
        ];
    }

    public function isEmpty(BlockView $block): bool
    {
        return trim($block->string('title')) === '';
    }

    public function view(): string
    {
        return 'events::blocks.ticket';
    }
}
```

Names are lower-case words joined by dashes, with a `module/` prefix for blocks outside the core. Categories: `text`, `media`, `design`, `layout`, `widgets`.

## 2. Register it

```php
// in the module's boot()
$this->loadViewsFrom(__DIR__.'/views', 'events');
$this->app->make(BlockRegistry::class)->register(new TicketBlock);
```

The definition is checked on registration, so a broken block fails at boot instead of on a page.

## 3. The view

`app/Modules/Events/views/blocks/ticket.blade.php`:

```blade
<section class="wb-block wb-ticket wb-ticket-{{ $block->string('tone') }}">
    <h3>{{ $block->string('title') }}</h3>
    <div>{{ $block->richText('description') }}</div>
    @if ($block->string('link') !== '')
        <a href="{{ $block->string('link') }}">{{ __('Buy') }}</a>
    @endif
</section>
```

| Accessor | Returns |
| --- | --- |
| `string`, `integer`, `boolean` | The typed value |
| `richText` | Safe HTML built from escaped text |
| `plainText` | Rich text without formatting |
| `image`, `itemImage` | The image of a media field (of the block, or of a list item) as a `MediaImage`, or `null` |
| `items` | The items of a list field |
| `children` (property) | Rendered inner blocks |

Print everything with `{{ }}`. A theme overrides this view with `views/blocks/events/ticket.blade.php`.

## Fields

| Constructor | Default maximum |
| --- | --- |
| `Field::string` | 255 characters |
| `Field::text` (several lines) | 5,000 characters |
| `Field::richText` | 10,000 characters |
| `Field::integer` | none |
| `Field::boolean` | |
| `Field::enum('x', [...])` | the first option is the default |
| `Field::url` | http(s), `mailto:`, `tel:` or a path on the site |
| `Field::media` | one image from the media library (stored as its id) |
| `Field::list('x', [fields])` | 50 items |

Modifiers: `label`, `required`, `default`, `min`, `max`, `pattern` (a regular expression valid in PHP and JavaScript, no delimiters or anchors) and `marks` (rich text: `Bold`, `Italic`, `Underline`, `Strike`, `Code`, `Link`).

A default fills a new block, or a field that is left out of the request. A text, text area or link that the editor empties stays empty, and so does an image the editor removes. A default that has to be looked up (a media item's id) is given as a closure: `->default(fn (): ?int => ...)`.

## Images and lists

The editor's form handles both without any JavaScript of yours: a media picker for `Field::media`, and add, remove and reorder for `Field::list`.

```php
Field::list('members', [
    Field::media('photo')->label(__('Photo')),
    Field::string('name')->max(100)->required()->label(__('Name')),
])->max(12)->label(__('Team'))
```

```blade
@foreach ($block->items('members') as $member)
    @if ($photo = $block->itemImage($member, 'photo'))
        <img src="{{ $photo->url }}" @if ($photo->srcset) srcset="{{ $photo->srcset }}" @endif
             width="{{ $photo->width }}" height="{{ $photo->height }}" alt="{{ $member['name'] }}" loading="lazy">
    @endif
    <p>{{ $member['name'] }}</p>
@endforeach
```

## Optional behaviour

| Method | Use |
| --- | --- |
| `validate($attrs, $children, $path, $errors)` | Checks across fields |
| `prepare($attrs)` | Change values before saving; running it twice must give the same result |
| `viewData($block)` | Extra view variables, such as records loaded from ids |
| `isDynamic()` | Return true when the block shows other content, such as the latest posts: its page is not kept in the rendered-HTML cache, and the guest page cache drops it when content changes |
| `children()` | `new ChildBlocks(allowed: null, max: 4, except: [])` makes a container |
| `parents()` | Restrict where the block may be placed |
| `permission()` | Permission needed to add or change it |

## Changing a block later

Stored content keeps its version. When the attributes change, raise `version()` and add a migration from every older version:

```php
public function version(): int
{
    return 2;
}

public function migrations(): array
{
    return [
        1 => function (array $block): array {
            $block['attrs']['tone'] ??= 'plain';

            return $block;
        },
    ];
}
```

Migrations run on every read of old content, so they must not query the database or call HTTP.

## When it does not appear

An unknown block, invalid stored attributes or a missing view is left out of the page; invalid attributes and missing views are logged. When the module is off, the editor keeps the block unchanged and marks it unavailable.

## A custom editor (needs an admin build)

For more than a form, register a React component under the same name:

```ts
blockRegistry.register({ name: 'events/ticket', Edit: TicketEdit });
```

See `resources/admin/src/features/blocks/registry.ts` for the props.
