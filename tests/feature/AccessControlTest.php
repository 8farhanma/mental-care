<?php

namespace Tests\Feature;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Role-based access to the admin panel and the user area (App\Filters\AuthFilter).
 *
 * These requests are stopped by the filter before any controller runs,
 * so no database is needed.
 *
 * @internal
 */
final class AccessControlTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private const ADMIN_SESSION = ['logged_in' => true, 'role' => 1, 'user_id' => 1];
    private const USER_SESSION  = ['login_diagnosis' => true, 'role' => 2, 'user_id' => 2];

    public function testGuestIsRedirectedFromAdminPanel(): void
    {
        $this->get('admin')->assertRedirectTo(site_url('AdministratorSign-In'));
    }

    public function testGuestIsRedirectedFromUserArea(): void
    {
        $this->get('user/cek_diagnosis')->assertRedirectTo(site_url('login-user'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function adminPages(): iterable
    {
        yield 'dashboard' => ['admin'];
        yield 'users' => ['admin/master_user'];
        yield 'reports' => ['admin/master_laporan'];
        yield 'recycle bin' => ['admin/recycle_bin'];
    }

    /**
     * Regression test: since CodeIgniter 4.4 the request path has a leading
     * slash, which must not let a normal user through the admin prefix check.
     */
    #[DataProvider('adminPages')]
    public function testUserCannotOpenAdminPages(string $path): void
    {
        $this->withSession(self::USER_SESSION)
            ->get($path)
            ->assertRedirectTo(site_url('AdministratorSign-In'));
    }

    public function testAdminCannotOpenUserArea(): void
    {
        $this->withSession(self::ADMIN_SESSION)
            ->get('user/cek_diagnosis')
            ->assertRedirectTo(site_url('login-user'));
    }

    public function testAdminWithUnverifiedTwoFactorIsSentToVerification(): void
    {
        $this->withSession(self::ADMIN_SESSION + ['is_2fa_enabled' => 1])
            ->get('admin')
            ->assertRedirectTo(site_url('admin/verify-2fa'));
    }

    public function testVerifyTwoFactorWithoutPendingLoginGoesToSignIn(): void
    {
        $this->post('admin/verify-2fa', ['code' => '123456', csrf_token() => csrf_hash()])
            ->assertRedirectTo(site_url('AdministratorSign-In'));
    }

    public function testRemovedTruncateAllUsersRouteIsGone(): void
    {
        $this->expectException(PageNotFoundException::class);

        $this->withSession(self::ADMIN_SESSION)->get('admin/master_admin/truncateData');
    }
}
