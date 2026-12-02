<?php

declare(strict_types=1);

namespace App\Core\Content\Events;

/** An entry went live, by hand or when its scheduled time came. */
final class EntryPublished extends EntryEvent {}
