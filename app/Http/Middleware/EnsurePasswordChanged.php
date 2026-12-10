<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::user()->must_change_password)
        {
            return $next($request);
        }

        if ($request->expectsJson())
        {
            return response()->json(['message' => 'Ganti password Anda dulu.'], 403);
        }

        return redirect()->route('password.edit');
    }
}
