<?php

namespace Tests\Feature;

use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The pages built on layout/auth load one jQuery and one Bootstrap 5, and
 * nothing from the dashboard script set. Before, the layout also included
 * layout/dash/script.php: a second (or third) jQuery that dropped page
 * plugins, Bootstrap 4 on top of Bootstrap 5, DataTables and jQuery Easing.
 *
 * @internal
 */
final class AuthLayoutTest extends CIUnitTestCase
{
    /**
     * @return iterable<string, array{0: string, 1: array<string, mixed>}>
     */
    public static function authPages(): iterable
    {
        yield 'admin login' => ['admin/auth/login', []];
        yield 'admin 2FA' => ['admin/auth/verify_2fa', []];
        yield 'user login' => ['diagnosis/auth/login', []];
        yield 'forgot password' => ['diagnosis/auth/lupa-password', []];
        yield 'register' => ['diagnosis/auth/register', []];
        yield 'reset password' => ['diagnosis/auth/verifikasi-password', ['token' => 'abc123']];
        yield 'verify OTP' => ['diagnosis/auth/verifikasi', []];
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('authPages')]
    public function testPageLoadsOneJqueryAndOneBootstrap5(string $view, array $data): void
    {
        $scripts = $this->scriptSources(view($view, $data));

        $jquery    = preg_grep('/\/jquery-\d[\d.]*(\.min)?\.js$/', $scripts);
        $bootstrap = preg_grep('/bootstrap(\.bundle)?(\.min)?\.js$/', $scripts);

        $this->assertCount(1, $jquery, 'one jQuery: ' . implode(', ', $jquery));
        $this->assertCount(1, $bootstrap, 'one Bootstrap: ' . implode(', ', $bootstrap));
        $this->assertMatchesRegularExpression('/bootstrap@5\./', reset($bootstrap));
        $this->assertSame([], preg_grep('/dataTables|jquery\.easing|sb-admin/i', $scripts), 'no dashboard scripts');
    }

    /**
     * The pages used to load the whole Bootstrap 4 based SB Admin 2 theme on
     * top of Bootstrap 5; css/auth.css now holds the part of it they use.
     *
     * @param array<string, mixed> $data
     */
    #[DataProvider('authPages')]
    public function testPageLoadsBootstrap5CssAndTheAuthThemeOnly(string $view, array $data): void
    {
        preg_match_all('/<link[^>]+rel="stylesheet"[^>]*>/', view($view, $data), $matches);
        $styles = implode("\n", $matches[0]);

        $this->assertMatchesRegularExpression('/bootstrap@5\.[\d.]+\/dist\/css\/bootstrap\.min\.css/', $styles);
        $this->assertStringContainsString('css/auth.css', $styles);
        $this->assertStringNotContainsString('sb-admin', $styles);
        $this->assertDoesNotMatchRegularExpression('/bootstrap@4|bootstrap\/4\./', $styles);
    }

    public function testAuthThemeFileExists(): void
    {
        $this->assertFileExists(FCPATH . 'css/auth.css');
    }

    /**
     * Regression test: six 60px boxes with 1rem gaps need 440px, wider than a
     * phone, so the first box was cut off and the page scrolled sideways.
     * tests/e2e/specs/mobile-layout.spec.js checks the rendered page.
     */
    public function testOtpBoxesShrinkOnNarrowScreens(): void
    {
        $html = view('diagnosis/auth/verifikasi');

        $this->assertSame(6, substr_count($html, 'otp-input"'), 'six code boxes');
        $this->assertDoesNotMatchRegularExpression('/otp-input"\s*style="[^"]*width:/', $html, 'no fixed box width');
        $this->assertMatchesRegularExpression('/\.otp-input-container \.otp-input \{[^}]*flex: 1 1 0;[^}]*max-width: 60px;/', $html);
        $this->assertStringContainsString('otp-input-container d-flex justify-content-center gap-2 gap-sm-3', $html);
        $this->assertMatchesRegularExpression('/id="resendBtn" class="[^"]*text-nowrap/', $html);
    }

    public function testForgotPasswordLinkHasAFullRowOnPhones(): void
    {
        $html = view('diagnosis/auth/login');

        // It sat in a col-4 column, 93px wide on a phone, and wrapped
        $this->assertMatchesRegularExpression('/<div class="col-12 col-sm-4 text-end">\s*<a href="[^"]*forgot-password"/', $html);
    }

    public function testAdminPasswordToggleHasOneClickHandler(): void
    {
        $html = view('admin/auth/login');

        // The button had an onclick attribute and an event listener, and the
        // dashboard script added a third; three flips looked like one.
        $this->assertStringNotContainsString('onclick="togglePasswordVisibility()"', $html);
        $this->assertSame(1, substr_count($html, "addEventListener('click', togglePasswordVisibility)"));
        // The listener used to end in "})();", which threw a TypeError
        $this->assertStringNotContainsString('})();', $html);
    }

    public function testRegisterTooltipUsesBootstrap5(): void
    {
        $html = view('diagnosis/auth/register');

        $this->assertStringContainsString('data-bs-toggle="tooltip"', $html);
        $this->assertStringNotContainsString('data-toggle="tooltip"', $html);
        $this->assertStringContainsString('bootstrap.Tooltip.getOrCreateInstance', $html);
    }

    public function testAlertCloseButtonWorksWithBootstrap4And5(): void
    {
        session()->setFlashdata('error', 'Email tidak ditemukan.');

        $html = view('diagnosis/auth/lupa-password');

        // The component is also used on dashboard pages, which still run Bootstrap 4
        $this->assertMatchesRegularExpression('/<button[^>]*data-dismiss="alert"[^>]*data-bs-dismiss="alert"/', $html);
    }

    /**
     * @return list<string>
     */
    private function scriptSources(string $html): array
    {
        preg_match_all('/<script[^>]+src="([^"]+)"/', $html, $matches);

        return $matches[1];
    }
}
