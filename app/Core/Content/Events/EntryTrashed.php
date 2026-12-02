<?php

declare(strict_types=1);

namespace App\Core\Content\Events;

/** An entry was moved to the trash (soft deleted). It is no longer public. */
final class EntryTrashed extends EntryEvent {}
