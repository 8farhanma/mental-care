<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Optional demo user for local development, so the diagnosis can be tried
 * without setting up email for registration.
 */
class UserSeeder extends Seeder
{
    public function run()
    {
        // The password is read from .env so it never lives in source control
        $password = (string) env('DEMO_USER_PASSWORD', '');

        if ($password === '') {
            throw new \RuntimeException(
                'DEMO_USER_PASSWORD is not set. Add DEMO_USER_PASSWORD to your .env file before running UserSeeder.'
            );
        }

        $data = [
            [
                'email'        => 'demo@mentalcare.test',
                'nama_lengkap' => 'Demo User',
                'password'     => password_hash($password, PASSWORD_DEFAULT),
                'role'         => 2, // 2 = user
            ],
        ];

        $this->db->table('tbl_user')->insertBatch($data);
    }
}
