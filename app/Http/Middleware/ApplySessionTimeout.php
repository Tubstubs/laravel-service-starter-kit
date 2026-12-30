<?php

namespace App\Http\Middleware;

use App\Services\SessionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Use the Super Admin's session timeout in place of SESSION_LIFETIME. Runs before
 * StartSession, which reads session.lifetime when it opens the session.
 */
class ApplySessionTimeout
{
    public function __construct(private SessionService $sessions) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        config(['session.lifetime' => $this->sessions->timeoutMinutes()]);

        return $next($request);
    }
}
