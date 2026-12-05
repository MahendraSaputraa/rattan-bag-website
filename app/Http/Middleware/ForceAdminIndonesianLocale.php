<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceAdminIndonesianLocale
{
    /**
     * Pastikan panel admin Filament selalu memakai Bahasa Indonesia (FR-22).
     */
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale('id');

        return $next($request);
    }
}
