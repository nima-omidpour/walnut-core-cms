{{-- A menu's links, nested. $items comes from $theme->menu(), which has already dropped unsafe URLs. --}}
<ul>
    @foreach ($items as $item)
        <li>
            <a href="{{ $item['url'] }}" @if ($item['new_tab']) target="_blank" rel="noopener noreferrer" @endif>{{ $item['label'] }}</a>
            @if ($item['children'] !== [])
                @include('theme::partials.menu-list', ['items' => $item['children']])
            @endif
        </li>
    @endforeach
</ul>
