{{-- Divider block: a line, a short line, dots, or empty space. --}}
@if ($block->string('style') === 'space')
<div class="wb-block wb-spacer" aria-hidden="true"></div>
@else
<hr class="wb-block wb-divider wb-divider-{{ $block->string('style') }}">
@endif
