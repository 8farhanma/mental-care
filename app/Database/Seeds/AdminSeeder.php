<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run()
    {
        // The admin password is read from .env so it never lives in source control
        $password = (string) env('ADMIN_SEED_PASSWORD', '');

        if ($password === '') {
            throw new \RuntimeException(
                'ADMIN_SEED_PASSWORD is not set. Add ADMIN_SEED_PASSWORD to your .env file before running AdminSeeder.'
            );
        }

        $data = [
            [
                'username'     => 'admin',
                'nama_lengkap' => 'Admin MentalCare',
                'email'        => 'admin@mentalcare.test',
                'password'     => password_hash($password, PASSWORD_DEFAULT),
                'role'         => 1 // 1 = admin
            ]
        ];

        $this->db->table('tbl_user')->insertBatch($data);
    }
}
