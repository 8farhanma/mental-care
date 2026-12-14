<?php

namespace Tests\Feature;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Text that users type in (their name at registration, the answers in the
 * screening form) is shown again on admin pages. It must come out escaped.
 *
 * @internal
 */
final class OutputEscapingTest extends CIUnitTestCase
{
    private const PAYLOAD = '<script>alert(1)</script>"';

    public function testAdminUserListEscapesNameAndEmail(): void
    {
        $html = view('admin/master_user/index', [
            'title'     => 'Users',
            'dataUsers' => [[
                'id_user'      => 7,
                'nama_lengkap' => self::PAYLOAD,
                'email'        => 'x' . self::PAYLOAD . '@example.test',
                'role'         => 2,
            ]],
        ]);

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testEditFormKeepsQuotesInsideTheValueAttribute(): void
    {
        $html = view('admin/master_gejala/edit', [
            'title'  => 'Edit',
            'gejala' => ['id_gejala' => 3, 'kode_gejala' => 'G03', 'nama_gejala' => 'Sulit "tidur" <b>'],
        ]);

        $this->assertStringContainsString('value="Sulit &quot;tidur&quot; &lt;b&gt;"', $html);
    }
    public function testRegisterPageShowsASingleErrorMessage(): void
    {
        // e.g. "could not send the code": one string, not a validation array
        session()->setFlashdata('error', 'Gagal mengirim <b>kode</b>.');

        $html = view('diagnosis/auth/register');

        $this->assertStringContainsString('<li>Gagal mengirim &lt;b&gt;kode&lt;/b&gt;.', $html);
    }
}
