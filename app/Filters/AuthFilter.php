<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\SiteURI;

/**
 * Role-based access control for the `admin/*` and `user/*` route groups.
 *
 * - `admin/*` requires an admin session (role 1) and, when the admin has
 *   two-factor authentication enabled, a verified 2FA code.
 * - `user/*` requires a user session (role 2).
 */
class AuthFilter implements FilterInterface
{
    private const ROLE_ADMIN = 1;
    private const ROLE_USER  = 2;

    /**
     * Routes that sit inside a protected group but must stay reachable,
     * e.g. the 2FA pages that are shown before the login is complete.
     * The controllers behind them perform their own session checks.
     */
    private const PUBLIC_ROUTES = [
        'admin/verify-2fa',
        'admin/enable-2fa',
    ];

    public function before(RequestInterface $request, $arguments = null)
    {
        $session = service('session');
        $path    = $this->routePath($request);

        if (in_array($path, self::PUBLIC_ROUTES, true)) {
            return null;
        }

        $role    = (int) $session->get('role');
        $section = explode('/', $path, 2)[0];

        if ($section === 'admin') {
            if (! $session->get('logged_in') || $role !== self::ROLE_ADMIN) {
                return redirect()->to('AdministratorSign-In')
                    ->with('error', 'Anda harus login sebagai admin terlebih dahulu');
            }

            // Admins with 2FA enabled must finish the 2FA step first
            if ($session->get('is_2fa_enabled') && ! $session->get('2fa_verified')) {
                return redirect()->to('admin/verify-2fa');
            }

            return null;
        }

        if ($section === 'user') {
            if (! $session->get('login_diagnosis') || $role !== self::ROLE_USER) {
                return redirect()->to('login-user')
                    ->with('error', 'Anda harus login terlebih dahulu');
            }

            return null;
        }

        // Any other route this filter is attached to needs some valid session
        if (! $session->get('logged_in') && ! $session->get('login_diagnosis')) {
            return redirect()->to('login-user')
                ->with('error', 'Anda harus login terlebih dahulu');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    /**
     * Path relative to the site's baseURL, without leading or trailing slashes
     * (e.g. "admin/master_user"). Since CodeIgniter 4.4, URI::getPath() returns
     * the full path with a leading slash, so getRoutePath() must be used instead.
     */
    private function routePath(RequestInterface $request): string
    {
        $uri  = $request->getUri();
        $path = $uri instanceof SiteURI ? $uri->getRoutePath() : $uri->getPath();

        return trim($path, '/');
    }
}
