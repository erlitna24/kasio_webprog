<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias: business.ready. Menu keuangan tidak bisa dibuka sebelum Setup usaha selesai.
 */
class EnsureBusinessProfile
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->businessProfile()->exists()) {
            return redirect()->route('business.setup');
        }

        return $next($request);
    }
}
