{{-- Site search: a plain GET form to /search, no JavaScript. $query is the current search text. --}}
@php($fieldId = 'search-'.($formId ?? 'main'))
<form class="search-form" role="search" method="get" action="{{ $theme->url('/search') }}">
    <label class="visually-hidden" for="{{ $fieldId }}">{{ __('Search the site') }}</label>
    <input id="{{ $fieldId }}" type="search" name="q" value="{{ $query ?? '' }}" maxlength="100" placeholder="{{ __('Search the site') }}">
    <button type="submit">{{ __('Search') }}</button>
</form>
