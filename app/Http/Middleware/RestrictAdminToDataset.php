<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictAdminToDataset
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->isAdmin()
            && ! $request->routeIs('admin.plants.*')
            && ! $request->routeIs('profile')
            && ! $request->routeIs('profile.update')
            && ! $request->routeIs('upload-avatar')
            && ! $request->routeIs('account.settings')
            && ! $request->routeIs('account.settings.update')
            && ! $request->routeIs('send-mfa-verification-email')
            && ! $request->routeIs('verify-email-otp')
            && ! $request->routeIs('verify-email-otp.verify')
            && ! $request->routeIs('verify-delete-password')
            && ! $request->routeIs('delete-account')
            && ! $request->routeIs('logout')) {
            return redirect()->route('admin.plants.index');
        }

        return $next($request);
    }
}
