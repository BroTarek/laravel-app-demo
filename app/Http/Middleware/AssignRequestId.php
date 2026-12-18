<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Sentry\State\Scope;
use Symfony\Component\HttpFoundation\Response;

use function Sentry\configureScope;

/**
 * Give every request a correlation ID.
 *
 * A well-formed incoming `X-Request-Id` (e.g. from a load balancer) is kept; otherwise a UUID is
 * generated. The ID is added to Laravel's Context, so it appears on every log entry and travels with
 * queued jobs, is tagged on Sentry events, and is returned in the response header.
 */
class AssignRequestId
{
    public const string HEADER = 'X-Request-Id';

    public const string CONTEXT_KEY = 'request_id';

    /**
     * Letters, digits, dot, underscore and dash only, so the value is safe to log and echo back.
     */
    private const string ALLOWED_PATTERN = '/^[A-Za-z0-9._-]{8,128}$/';

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = $this->resolveRequestId($request->headers->get(self::HEADER));

        Context::add(self::CONTEXT_KEY, $requestId);
        configureScope(static function (Scope $scope) use ($requestId): void {
            $scope->setTag(self::CONTEXT_KEY, $requestId);
        });

        $response = $next($request);
        $response->headers->set(self::HEADER, $requestId);

        return $response;
    }

    private function resolveRequestId(?string $incoming): string
    {
        if ($incoming !== null && preg_match(self::ALLOWED_PATTERN, $incoming) === 1) {
            return $incoming;
        }

        return (string) Str::uuid();
    }
}
