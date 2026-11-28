<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = session('admin_user');

        if (!$user || $user['role'] !== 'admin') {
            return redirect('/admin/login');
        }

        return $next($request);
    }
}
