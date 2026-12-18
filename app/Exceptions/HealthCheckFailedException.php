<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown by the /up health check and reported to the logs and Sentry. /up itself only shows
 * up/down; the message names the failed checks without connection details.
 */
class HealthCheckFailedException extends RuntimeException
{
    /**
     * @param  non-empty-list<string>  $failedChecks
     */
    public function __construct(public readonly array $failedChecks)
    {
        parent::__construct('Unhealthy: '.implode(', ', $failedChecks));
    }
}
