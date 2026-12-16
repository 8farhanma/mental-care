<?php

namespace Tests\Feature;

use App\Controllers\RegisterController;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Front-end behaviour of the user login and registration pages that a
 * rendered view can show without a browser.
 *
 * @internal
 */
final class AuthFormsTest extends CIUnitTestCase
{
    /**
     * Regression test: the validation plugin used to load before another
     * copy of jQuery, so the last jQuery had no validate() and the login
     * page threw "$(...).validate is not a function".
     */
    public function testLoginValidationPluginLoadsAfterTheLastJquery(): void
    {
        $html = view('diagnosis/auth/login');

        $lastJquery = $this->lastPositionOf($html, '/<script[^>]+src="[^"]*\/jquery-\d[^"]*\.js"/');
        $plugin     = strpos($html, 'jquery.validate.min.js');
        $call       = strpos($html, '$("#login-form").validate(');

        $this->assertNotNull($lastJquery, 'the page loads jQuery');
        $this->assertNotFalse($plugin, 'the page loads jQuery Validate');
        $this->assertNotFalse($call, 'the page sets up validation');
        $this->assertGreaterThan($lastJquery, $plugin, 'jQuery Validate must load after the last jQuery');
        $this->assertGreaterThan($plugin, $call, 'validate() must run after the plugin is loaded');
        $this->assertSame(1, substr_count($html, 'jquery.validate.min.js'), 'the plugin is loaded once');
    }

    public function testRegisterFormKeepsNameAndEmailAfterARejectedAttempt(): void
    {
        // What redirect()->withInput() leaves for the next request
        session()->setFlashdata('_ci_old_input', [
            'get'  => [],
            'post' => [
                'nama_lengkap'     => 'Siti "Nur" <b>Aini</b>',
                'email'            => 'siti@example.test',
                'password'         => 'Rahasia#123',
                'confirm_password' => 'Rahasia#123',
            ],
        ]);

        $html = view('diagnosis/auth/register');

        $this->assertMatchesRegularExpression(
            '/name="nama_lengkap"[^>]*value="Siti &quot;Nur&quot; &lt;b&gt;Aini&lt;\/b&gt;"/',
            $html,
            'the name is filled in again, escaped once',
        );
        $this->assertMatchesRegularExpression('/name="email"[^>]*value="siti@example\.test"/', $html);
        $this->assertStringNotContainsString('Rahasia#123', $html, 'passwords are never filled in again');
    }

    public function testRegisterFormIsEmptyOnAFirstVisit(): void
    {
        $html = view('diagnosis/auth/register');

        $this->assertMatchesRegularExpression('/name="nama_lengkap"[^>]*value=""/', $html);
        $this->assertMatchesRegularExpression('/name="email"[^>]*value=""/', $html);
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2: array<string, mixed>}>
     */
    public static function flashMessages(): iterable
    {
        yield 'admin login error' => ['admin/auth/login', 'error', []];
        yield 'user login error' => ['diagnosis/auth/login', 'error', []];
        yield 'user login success' => ['diagnosis/auth/login', 'success', []];
        yield 'profile success' => ['user/profile', 'success', ['user' => [
            'nama_lengkap' => 'Uji', 'email' => 'uji@example.test', 'jenis_kelamin' => 'Perempuan', 'pekerjaan' => 'Mahasiswa',
        ]]];
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('flashMessages')]
    public function testFlashMessagesAreEscaped(string $view, string $key, array $data): void
    {
        session()->setFlashdata($key, 'Halo <script>alert(1)</script> & "teman"');

        $html = view($view, $data);

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('Halo &lt;script&gt;alert(1)&lt;/script&gt; &amp; &quot;teman&quot;', $html);
    }

    public function testRegisterPasswordRuleMessageIsNotRepeatedAsItsHint(): void
    {
        $message = 'Password harus memiliki minimal 8 karakter dengan huruf kapital, angka, dan karakter khusus';
        session()->setFlashdata('error', ['password' => $message]);

        $html = view('diagnosis/auth/register');

        $this->assertSame(1, substr_count($html, $message), 'the message is shown once');
        $this->assertStringContainsString(
            'Karakter khusus yang diterima: @ . , ! # $ % ^ &amp; * ( ) - _ + = ? : ; &lt; &gt; { } [ ]',
            $html,
            'the hint lists the accepted special characters instead',
        );
    }

    public function testRegisterShowsTheTakenEmailMessageOnce(): void
    {
        // The shared alert component used to print it too, above the page's own box
        session()->setFlashdata('errorr', RegisterController::EMAIL_TAKEN_MESSAGE);

        $html = view('diagnosis/auth/register');

        $this->assertSame(1, substr_count($html, esc(RegisterController::EMAIL_TAKEN_MESSAGE)));
        $this->assertStringContainsString('Ke halaman login', $html);
    }

    public function testRegisterStillShowsOtherMessagesThroughTheSharedComponent(): void
    {
        session()->setFlashdata('success', 'Kode verifikasi telah dikirim.');

        $html = view('diagnosis/auth/register');

        $this->assertSame(1, substr_count($html, 'Kode verifikasi telah dikirim.'));
        $this->assertStringContainsString('custom-alert-ui', $html);
    }

    public function testRegisterShortPasswordGetsTheFullCriteriaHint(): void
    {
        session()->setFlashdata('error', ['password' => 'Password minimal 8 karakter']);

        $html = view('diagnosis/auth/register');

        $this->assertStringContainsString('<li>Password minimal 8 karakter <small', $html);
        $this->assertStringContainsString('huruf kapital, angka, dan karakter khusus</small>', $html);
    }

    private function lastPositionOf(string $html, string $pattern): ?int
    {
        if (preg_match_all($pattern, $html, $matches, PREG_OFFSET_CAPTURE) === 0) {
            return null;
        }

        return end($matches[0])[1];
    }
}
