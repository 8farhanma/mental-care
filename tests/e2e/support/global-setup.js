// Prepares the database before the run: a known e2e user for the user-side
// specs. The admin account comes from the seeders; its password is passed in
// E2E_ADMIN_PASSWORD.
const { execFileSync } = require('child_process');
const crypto = require('crypto');
const { query, q } = require('./db');

module.exports = async () => {
    if (!process.env.E2E_ADMIN_PASSWORD) {
        throw new Error('Set E2E_ADMIN_PASSWORD to the password of the "admin" account in the e2e database.');
    }

    const email = 'e2e-user@mentalcare.test';
    const password = `E2e!${crypto.randomBytes(9).toString('hex')}`;
    const hash = execFileSync('php', ['-r', 'echo password_hash($argv[1], PASSWORD_DEFAULT);', password], { encoding: 'utf8' });

    query(`DELETE FROM tbl_user WHERE email = ${q(email)}`);
    query(`INSERT INTO tbl_user (nama_lengkap, email, password, role, created_at, updated_at)
           VALUES ('E2E User', ${q(email)}, ${q(hash)}, 2, NOW(), NOW())`);

    process.env.E2E_USER_EMAIL = email;
    process.env.E2E_USER_PASSWORD = password;

};
