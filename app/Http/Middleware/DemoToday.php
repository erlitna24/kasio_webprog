<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mode demo (dokumen 13.5): "hari ini" = DEMO_TODAY hanya selama halaman diproses.
 * Jam dikembalikan sebelum session dan cookie disimpan, supaya login dan pesan error tidak hilang.
 */
class DemoToday
{
    public function handle(Request $request, Closure $next): Response
    {
        $demo = config('app.demo_today');

        if (! $demo || ! app()->environment(['local', 'demo'])) {
            return $next($request);
        }

        Carbon::setTestNow(Carbon::parse($demo, 'Asia/Jakarta')->setTime(16, 30));

        try {
            return $next($request);
        } finally {
            Carbon::setTestNow();
        }
    }
}