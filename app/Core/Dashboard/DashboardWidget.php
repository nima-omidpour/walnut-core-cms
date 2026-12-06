<?php

declare(strict_types=1);

namespace App\Core\Dashboard;

use App\Models\User;
use Spatie\LaravelData\Data;

/**
 * A card on the dashboard (task 1.21, docs/05). Core and modules register widgets with
 * `DashboardWidgets::register()`; the admin draws the card whose `key()` has a React component
 * registered with `registerDashboardWidget()`. A widget with a permission is offered only to
 * users who hold it; one without a permission (needs-action) decides for itself what to show.
 */
interface DashboardWidget
{
    /** Unique, lower-case, dash-separated (`drafts`, `shop-orders`). Matches the React component. */
    public function key(): string;

    /** The permission a user needs to see the card, or null when the card filters its own data. */
    public function permission(): ?string;

    /** `main` (wide, first) or `side` (narrow). */
    public function column(): string;

    /** Order within the column, lowest first. Core cards use multiples of 10. */
    public function position(): int;

    /** What the card shows for this user. Keep it to a few queries: it runs on every dashboard visit. */
    public function data(User $user): Data;

    /** How many items in this card wait for the user (the dashboard header says "N things are waiting"). */
    public function waiting(User $user): int;
}
