<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/** Panel peninjau Shopee Open Platform memakai bahasa Inggris (peninjau Shopee membaca dalam bahasa Inggris) */
class UseEnglishLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale('en');
        Carbon::setLocale('en');

        return $next($request);
    }
}
