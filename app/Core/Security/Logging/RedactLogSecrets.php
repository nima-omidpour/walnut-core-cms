<?php

declare(strict_types=1);

namespace App\Core\Security\Logging;

use Illuminate\Log\Logger;
use Monolog\Logger as Monolog;

/**
 * Log channel tap (config/logging.php): adds RedactSensitiveData to the channel. A stack channel
 * takes the processors of the channels it stacks, so tapping those covers it too.
 */
final class RedactLogSecrets
{
    public function __invoke(Logger $logger): void
    {
        $monolog = $logger->getLogger();

        if ($monolog instanceof Monolog) {
            $monolog->pushProcessor(new RedactSensitiveData);
        }
    }
}
