<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
protected function redirectTo($request)
{
    // Untuk API: jangan redirect, cukup kirim response JSON
    if ($request->expectsJson() || $request->is('api/*')) {
        abort(response()->json([
            'message' => 'Unauthorized. Silakan login terlebih dahulu.'
        ], 401));
    }

    // Untuk web biasa (jika nanti ada halaman login)
    return route('login');
}


}
