<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class MarkHttpActivity
{
    public const REQUEST_ATTRIBUTE = 'activity.http';

    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set(self::REQUEST_ATTRIBUTE, true);

        try {
            return $next($request);
        } finally {
            $request->attributes->remove(self::REQUEST_ATTRIBUTE);
        }
    }

    public static function isActive(): bool
    {
        return request()->attributes->get(self::REQUEST_ATTRIBUTE) === true;
    }
}
