<?php

declare(strict_types=1);

namespace App\Core\Content\Events;

/** An author handed a draft to the editors (draft → pending). */
final class EntrySubmittedForReview extends EntryEvent {}
