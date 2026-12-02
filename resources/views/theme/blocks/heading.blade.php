{{-- Heading block (ADR 0007). A theme overrides it with views/blocks/heading.blade.php. --}}
<h{{ $block->integer('level') }} class="wb-block wb-heading"@if ($block->string('anchor') !== '') id="{{ $block->string('anchor') }}"@endif>{{ $block->richText('text') }}</h{{ $block->integer('level') }}>
