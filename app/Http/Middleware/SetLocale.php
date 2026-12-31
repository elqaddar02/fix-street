<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = session('locale') ?? $request->cookie('locale') ?? app()->getLocale() ?? config('app.locale');
        
        if (in_array($locale, ['en', 'fr', 'ar'])) {
            app()->setLocale($locale);

            // Remembered for emails sent when the person isn't here.
            $user = $request->user();
            if ($user && $user->locale !== $locale) {
                User::whereKey($user->id)->toBase()->update(['locale' => $locale]);
            }
        }
        
        return $next($request);
    }
}
