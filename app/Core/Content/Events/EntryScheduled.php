<?php

declare(strict_types=1);

namespace App\Core\Content\Events;

/** An entry was set to go live at a future time (its published_at). */
final class EntryScheduled extends EntryEvent {}
