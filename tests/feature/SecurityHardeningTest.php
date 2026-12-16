<?php

namespace Tests\Feature;

use App\Database\Seeds\UserSeeder;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

/**
 * Destructive admin actions, the Google OAuth state check and the demo seeder.
 * No database or network access is needed.
 *
 * @internal
 */
final class SecurityHardeningTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private const ADMIN_SESSION = ['logged_in' => true, 'role' => 1, 'user_id' => 1];

    /**
     * @var array<string, false|string>
     */
    private array $savedEnv = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['GOOGLE_CLIENT_ID', 'GOOGLE_CLIENT_SECRET', 'DEMO_USER_PASSWORD'] as $name) {
            $this->savedEnv[$name] = getenv($name);
        }
        putenv('GOOGLE_CLIENT_ID=test-client.apps.googleusercontent.com');
        putenv('GOOGLE_CLIENT_SECRET=test-secret');
        putenv('DEMO_USER_PASSWORD');
        unset($_ENV['DEMO_USER_PASSWORD'], $_SERVER['DEMO_USER_PASSWORD']);
    }

    protected function tearDown(): void
    {
        foreach ($this->savedEnv as $name => $value) {
            putenv($value === false ? $name : "{$name}={$value}");
        }

        parent::tearDown();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function truncateRoutes(): iterable
    {
        yield 'OTP codes' => ['admin/master_otp/truncateData'];
        yield 'password-reset tokens' => ['admin/master_token/truncateDataToken'];
    }

    /**
     * Emptying a table must not be possible through a plain link (GET).
     */
    #[DataProvider('truncateRoutes')]
    public function testTruncateIsNotReachableWithGet(string $path): void
    {
        $this->expectException(PageNotFoundException::class);

        $this->withSession(self::ADMIN_SESSION)->get($path);
    }

    public function testGoogleLoginSendsARandomStateThatIsKeptInTheSession(): void
    {
        $result = $this->get('login-google');

        $result->assertRedirect();
        parse_str((string) parse_url($result->getRedirectUrl(), PHP_URL_QUERY), $query);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $query['state'] ?? '');
        $this->assertSame($query['state'], session('google_oauth_state'));
    }

    public function testGoogleCallbackWithWrongStateIsRejected(): void
    {
        $result = $this->withSession(['google_oauth_state' => str_repeat('a', 32)])
            ->get('login-google/callback?code=fake&state=' . str_repeat('b', 32));

        $result->assertRedirectTo(site_url('login-user'));
        $this->assertSame('Sesi login Google tidak valid. Silakan coba lagi.', session('error'));
    }

    public function testGoogleCallbackWithoutStartedLoginIsRejected(): void
    {
        $this->get('login-google/callback?code=fake&state=anything')
            ->assertRedirectTo(site_url('login-user'));
        $this->assertSame('Sesi login Google tidak valid. Silakan coba lagi.', session('error'));
    }

    public function testDemoUserSeederRefusesToRunWithoutPassword(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('DEMO_USER_PASSWORD is not set');

        (new UserSeeder(config(Database::class)))->run();
    }
}
