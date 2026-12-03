<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

/**
 * Overrides Fortify's default post-login redirect.
 *
 * Super admins land on the platform dashboard; everyone else follows the
 * configured fortify.home path (typically /dashboard).
 */
class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): mixed
    {
        $url = $request->user()->is_super_admin
            ? route('super-admin.dashboard')
            : config('fortify.home', '/dashboard');

        return $request->wantsJson()
            ? response()->json(['two_factor' => false])
            : redirect()->intended($url);
    }
}
