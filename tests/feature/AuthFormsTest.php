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

    private function lastPositionOf(string $html, string $pattern): ?int
    {
        if (preg_match_all($pattern, $html, $matches, PREG_OFFSET_CAPTURE) === 0) {
            return null;
        }

        return end($matches[0])[1];
    }
}
