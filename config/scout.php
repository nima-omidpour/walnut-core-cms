<?php

/*
| Site search (task 3.5). The database driver searches `entries.search_text` (a FULLTEXT index on
| MySQL and MariaDB), so nothing else has to run on shared hosting. The other settings keep
| Scout's defaults. Set SCOUT_QUEUE=true if the driver is ever an external engine.
*/

return [
    'driver' => env('SCOUT_DRIVER', 'database'),

    'queue' => env('SCOUT_QUEUE', false),
];
