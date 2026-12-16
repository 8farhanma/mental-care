<?php

namespace Tests\Feature;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Front-end behaviour of the user login and registration pages that a
 * rendered view can show without a browser.
 *
 * @internal
 */
final class AuthFormsTest extends CIUnitTestCase
{
    /**
     * Regression test: the auth layout loads jQuery again after the page
     * content (layout/dash/script.php). The validation plugin used to be
     * loaded before that, so the last jQuery had no validate() and the
     * login page threw "$(...).validate is not a function".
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

    private function lastPositionOf(string $html, string $pattern): ?int
    {
        if (preg_match_all($pattern, $html, $matches, PREG_OFFSET_CAPTURE) === 0) {
            return null;
        }

        return end($matches[0])[1];
    }
}
