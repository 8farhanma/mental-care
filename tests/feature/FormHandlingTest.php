<?php

namespace Tests\Feature;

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
