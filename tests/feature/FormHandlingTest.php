<?php

namespace Tests\Feature;

use App\Controllers\RegisterController;
use App\Models\UserModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Request handling that does not need a database: CSRF, registration
 * validation and the MentalBot JSON error contract.
 *
 * @internal
 */
final class FormHandlingTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private ?string $groqKey = null;

    protected function setUp(): void
    {
        parent::setUp();

        // Make sure MentalBot never calls the real API from tests
        $this->groqKey = getenv('GROQ_API_KEY') ?: null;
        putenv('GROQ_API_KEY');
    }

    protected function tearDown(): void
    {
        if ($this->groqKey !== null) {
            putenv('GROQ_API_KEY=' . $this->groqKey);
        }

        parent::tearDown();
    }

    public function testPostWithoutCsrfTokenIsRejected(): void
    {
        $this->expectException(SecurityException::class);

        $this->post('login', ['username' => 'admin', 'password' => 'secret']);
    }

    /**
     * Regression test: since CodeIgniter 4.5 getMethod() is uppercase, and the
     * registration form was silently ignored. Invalid input must now be
     * validated and sent back with errors instead of re-rendering the form.
     */
    public function testRegistrationPostIsValidated(): void
    {
        $result = $this->post('register', [
            'nama_lengkap'     => '',
            'email'            => 'not-an-email',
            'password'         => 'short',
            'confirm_password' => 'different',
            csrf_token()       => csrf_hash(),
        ]);

        $result->assertRedirect();
        $errors = session('error');
        $this->assertIsArray($errors);
        $this->assertArrayHasKey('email', $errors);
        $this->assertArrayHasKey('password', $errors);
    }

    /**
     * An address that is already taken (here: by a Google sign-in) is reported
     * first, even when the password is too weak, so the user is not asked to
     * fix a password for an account they cannot create.
     */
    public function testTakenEmailIsReportedBeforePasswordRules(): void
    {
        $users = new class () extends UserModel {
            /** @var list<array{0: mixed, 1: mixed}> */
            public array $lookedUp = [];

            public function where($key = null, $value = null, ?bool $escape = null)
            {
                $this->lookedUp[] = [$key, $value];

                return $this;
            }

            public function first()
            {
                return ['id_user' => 3, 'email' => 'google-user@example.test', 'username' => 'google-user@example.test'];
            }
        };
        Factories::injectMock('models', UserModel::class, $users);

        try {
            $result = $this->post('register', [
                'nama_lengkap'     => 'Pengguna Google',
                'email'            => 'google-user@example.test',
                'password'         => 'lemah',
                'confirm_password' => 'lemah',
                csrf_token()       => csrf_hash(),
            ]);
        } finally {
            Factories::reset('models');
        }

        $result->assertRedirect();
        $this->assertSame(RegisterController::EMAIL_TAKEN_MESSAGE, session('errorr'));
        $this->assertNull(session('error'), 'no password errors when the address is taken');
        $this->assertSame([['email', 'google-user@example.test']], $users->lookedUp);
    }

    public function testMentalBotRejectsNonAjaxRequests(): void
    {
        $this->post('mentalbot/ask', ['question' => 'Apa itu depresi?', csrf_token() => csrf_hash()])
            ->assertStatus(405);
    }

    public function testMentalBotValidatesTheQuestion(): void
    {
        $result = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-CSRF-TOKEN' => csrf_hash()])
            ->withBodyFormat('json')
            ->post('mentalbot/ask', ['question' => '']);

        $result->assertStatus(400);
        $result->assertJSONFragment(['messages' => ['error' => 'Pertanyaan tidak boleh kosong.']]);
    }

    public function testMentalBotReportsMissingApiKeyAsJsonError(): void
    {
        $result = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'X-CSRF-TOKEN' => csrf_hash()])
            ->withBodyFormat('json')
            ->post('mentalbot/ask', ['question' => 'Apa itu depresi?']);

        $result->assertStatus(500);
        $result->assertJSONFragment(['messages' => ['error' => 'Konfigurasi server tidak lengkap. Harap hubungi administrator.']]);
    }
}
