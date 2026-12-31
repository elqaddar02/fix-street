<?php

namespace App\Http\Middleware;

use App\Services\StatusEmails;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SendDueStatusEmails
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    /** Runs once the page has been sent. */
    public function terminate(): void
    {
        app(StatusEmails::class)->sendNextDue();
    }
}
