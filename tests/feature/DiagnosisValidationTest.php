<?php

namespace Tests\Feature;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Server-side validation of the diagnosis form (MasterDiagnosisController::hitung).
 * Invalid requests are rejected before any database query, so no database is needed.
 *
 * @internal
 */
final class DiagnosisValidationTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private const USER_SESSION = ['login_diagnosis' => true, 'role' => 2, 'user_id' => 2];

    /**
     * @return array<string, mixed>
     */
    private function validForm(): array
    {
        return [
            'nama'          => 'Test User',
            'jk'            => 'Perempuan',
            'pekerjaan'     => 'Mahasiswa',
            'tgl_diagnosis' => '2026-12-14',
            'p_1'           => '15-24 Tahun (Remaja hingga Awal Dewasa)',
            'p_2_radio'     => 'Tidak',
            'p_3'           => 'Tidak Ada',
            csrf_token()    => csrf_hash(),
        ];
    }

    /**
     * @param array<string, mixed> $form
     *
     * @return array<string, string>
     */
    private function submitAndGetErrors(array $form): array
    {
        $result = $this->withSession(self::USER_SESSION)->post('user/hasil_diagnosis', $form);

        $result->assertRedirectTo(site_url('user/cek_diagnosis'));
        $errors = session('error');
        $this->assertIsArray($errors);

        return $errors;
    }

    /**
     * Regression test: missing fields used to reach the INSERT and fail with a 500.
     */
    public function testMissingRequiredFieldsAreReported(): void
    {
        $form = $this->validForm();
        unset($form['pekerjaan'], $form['jk'], $form['p_2_radio']);

        $errors = $this->submitAndGetErrors($form);

        $this->assertArrayHasKey('pekerjaan', $errors);
        $this->assertArrayHasKey('jk', $errors);
        $this->assertArrayHasKey('p_2_radio', $errors);
    }

    public function testOccupationLongerThanTheColumnIsRejected(): void
    {
        $form              = $this->validForm();
        $form['pekerjaan'] = str_repeat('a', 26);

        $this->assertArrayHasKey('pekerjaan', $this->submitAndGetErrors($form));
    }

    public function testInvalidDateAndGenderAreRejected(): void
    {
        $form                  = $this->validForm();
        $form['tgl_diagnosis'] = '14/12/2026';
        $form['jk']            = 'X';

        $errors = $this->submitAndGetErrors($form);

        $this->assertArrayHasKey('tgl_diagnosis', $errors);
        $this->assertArrayHasKey('jk', $errors);
    }

    public function testFollowUpAnswersAreRequiredWhenChosen(): void
    {
        $form              = $this->validForm();
        $form['p_2_radio'] = 'Ya';
        $form['p_3']       = 'lainnya';

        $errors = $this->submitAndGetErrors($form);

        $this->assertArrayHasKey('p_2_detail', $errors);
        $this->assertArrayHasKey('p_3_lainnya', $errors);
    }

    /**
     * Regression test: no selected symptom used to crash with count(null).
     */
    public function testValidFormWithoutSymptomsGoesToWellnessPage(): void
    {
        $this->withSession(self::USER_SESSION)
            ->post('user/hasil_diagnosis', $this->validForm())
            ->assertRedirectTo(site_url('user/diagnosis/wellness'));
    }
}
