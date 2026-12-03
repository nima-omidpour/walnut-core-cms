{{-- Columns block: its columns side by side, from the start side (right in Persian). --}}
<div class="wb-block wb-columns wb-layout-{{ $block->string('layout') }} wb-gap-{{ $block->string('gap') }}{{ $block->boolean('stack_on_mobile') ? ' wb-stack' : '' }}">{{ $block->children }}</div>
