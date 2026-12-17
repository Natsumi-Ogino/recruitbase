<?php

namespace App\Actions\Fortify;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NormalizeLoginEmail
{
    public function handle(Request $request, Closure $next): mixed
    {
        if ($request->has('email')) {
            $request->merge([
                'email' => Str::lower(trim((string) $request->input('email'))),
            ]);
        }

        return $next($request);
    }
}
