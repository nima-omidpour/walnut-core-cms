<?php

use Tests\Support\Browser;
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature');

/**
 * A session-aware test client (see Tests\Support\Browser). Use inside Feature tests.
 */
function browser(): Browser
{
    return new Browser(test());
}
