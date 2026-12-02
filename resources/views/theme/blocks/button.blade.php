{{-- Button block (ADR 0007). A theme overrides it with views/blocks/button.blade.php. --}}
<div class="wb-block wb-buttons wb-align-{{ $block->string('align') }}">
    <a class="wb-button wb-button-{{ $block->string('style') }}" href="{{ $block->string('url') }}"@if ($block->boolean('new_tab')) target="_blank" rel="noopener noreferrer"@endif>{{ $block->string('label') }}</a>
</div>
