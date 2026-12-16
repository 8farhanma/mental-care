// Admin CRUD screens: edit pages and every confirmation popup, with CSRF on.
const { test, expect } = require('@playwright/test');
const { loginAdmin, findRow, expectSuccessAlert, openModal, watchResponses } = require('../support/helpers');
const { query, q } = require('../support/db');

const run = Date.now().toString(36);
let badResponses;

test.beforeEach(async ({ page }) => {
    badResponses = watchResponses(page);
    await loginAdmin(page);
});

test.afterEach(() => {
    expect(badResponses, 'no 403 (CSRF) or 5xx responses').toEqual([]);
});

test('gejala: create, edit, delete popup, restore and permanent delete from the recycle bin', async ({ page }) => {
    const name = `E2E gejala ${run}`;
    const edited = `${name} "edited"`;

    await page.goto('admin/master_gejala/new');
    await page.fill('input[name="nama_gejala"]', name);
    await page.click('form button[type="submit"]');
    await expectSuccessAlert(page);

    // Edit page keeps the value (quotes included) and saves it
    let row = await findRow(page, name);
    await row.locator('a.btn-warning').click();
    await expect(page.locator('input[name="nama_gejala"]')).toHaveValue(name);
    await page.fill('input[name="nama_gejala"]', edited);
    await page.click('form button[type="submit"]');
    await expectSuccessAlert(page);
    await page.goto('admin/master_gejala/edit/' + query(`SELECT id_gejala FROM tbl_gejala WHERE nama_gejala = ${q(edited)}`)[0][0]);
    await expect(page.locator('input[name="nama_gejala"]')).toHaveValue(edited);

    // Delete popup shows the name and moves the row to the recycle bin
    await page.goto('admin/master_gejala');
    row = await findRow(page, edited);
    const modal = await openModal(page, row.locator('.delete-btn'), '#deleteModal');
    await expect(modal.locator('#gejalaName')).toHaveText(edited);
    await modal.locator('button[type="submit"]').click();
    await expectSuccessAlert(page);
    await expect(await findRow(page, edited)).toHaveCount(0);

    // Recycle bin: restore popup
    await page.goto('admin/recycle_bin');
    await page.click('#gejala-tab');
    let binRow = await findRow(page, edited, '#gejala');
    let binModal = await openModal(page, binRow.locator('.restore-btn'), '#restoreModal');
    await binModal.locator('button[type="submit"]').click();
    await expectSuccessAlert(page);
    await page.goto('admin/master_gejala');
    await expect(await findRow(page, edited)).toHaveCount(1);

    // Delete again, then delete permanently from the recycle bin
    row = await findRow(page, edited);
    await (await openModal(page, row.locator('.delete-btn'), '#deleteModal')).locator('button[type="submit"]').click();
    await expectSuccessAlert(page);
    await page.goto('admin/recycle_bin');
    await page.click('#gejala-tab');
    binRow = await findRow(page, edited, '#gejala');
    binModal = await openModal(page, binRow.locator('.delete-permanent-btn'), '#deletePermanentModal');
    await binModal.locator('button[type="submit"]').click();
    await expectSuccessAlert(page);
    expect(query(`SELECT COUNT(*) FROM tbl_gejala WHERE nama_gejala = ${q(edited)}`)[0][0]).toBe('0');
});

test('penyakit: create, edit and delete popup', async ({ page }) => {
    const name = `E2E penyakit ${run}`;

    await page.goto('admin/master_penyakit/new');
    await page.fill('input[name="nama_penyakit"]', name);
    await page.fill('textarea[name="deskripsi_penyakit"]', 'Deskripsi <b>uji</b> & "kutip"');
    await page.fill('textarea[name="solusi_penyakit"]', 'Solusi uji');
    await page.click('form button[type="submit"]');
    await expectSuccessAlert(page);

    let row = await findRow(page, name);
    await row.locator('a.btn-warning').click();
    await expect(page.locator('textarea[name="deskripsi_penyakit"]')).toHaveValue('Deskripsi <b>uji</b> & "kutip"');
    await page.fill('textarea[name="solusi_penyakit"]', 'Solusi diperbarui');
    await page.click('form button[type="submit"]');
    await expectSuccessAlert(page);

    await page.goto('admin/master_penyakit');
    row = await findRow(page, name);
    const modal = await openModal(page, row.locator('[data-target="#deleteModal"]'), '#deleteModal');
    await expect(modal.locator('#penyakitName')).toHaveText(name);
    await modal.locator('button[type="submit"]').click();
    await expectSuccessAlert(page);
    await expect(await findRow(page, name)).toHaveCount(0);
    expect(query(`SELECT COUNT(*) FROM tbl_penyakit WHERE nama_penyakit = ${q(name)} AND deleted_at IS NOT NULL`)[0][0]).toBe('1');
});

test('aturan: create, edit and delete popup', async ({ page }) => {
    // A throwaway symptom, so the rule cannot clash with an existing one
    const gejalaName = `E2E aturan ${run}`;
    query(`INSERT INTO tbl_gejala (kode_gejala, nama_gejala) VALUES (${q('X' + run.slice(-6))}, ${q(gejalaName)})`);
    const [[gejalaId]] = query(`SELECT id_gejala FROM tbl_gejala WHERE nama_gejala = ${q(gejalaName)}`);
    const [[penyakitId]] = query('SELECT id_penyakit FROM tbl_penyakit WHERE deleted_at IS NULL ORDER BY id_penyakit LIMIT 1');

    await page.goto('admin/master_aturan/new');
    await page.selectOption('#penyakit', penyakitId);
    await page.selectOption('#gejala', gejalaId);
    await page.selectOption('#mb', '0.1');
    await page.selectOption('#md', '0.1');
    await page.click('form button[type="submit"]');
    await expectSuccessAlert(page);

    const [[aturanId]] = query(`SELECT id_aturan FROM tbl_aturan WHERE id_gejala = ${q(gejalaId)} AND id_penyakit = ${q(penyakitId)} AND deleted_at IS NULL ORDER BY id_aturan DESC LIMIT 1`);
    await page.goto(`admin/master_aturan/edit/${aturanId}`);
    await page.selectOption('#md', '0.2');
    await page.click('form button[type="submit"]');
    await expectSuccessAlert(page);
    expect(query(`SELECT md FROM tbl_aturan WHERE id_aturan = ${aturanId}`)[0][0]).toMatch(/^0\.2/);

    await page.goto('admin/master_aturan');
    const trigger = page.locator(`.delete-btn[data-url$="/${aturanId}"]`);
    if (!(await trigger.isVisible())) {
        await page.locator('.dataTables_filter input').fill(gejalaName);
    }
    const modal = await openModal(page, trigger, '#deleteModal');
    await modal.locator('button[type="submit"]').click();
    await expectSuccessAlert(page);
    expect(query(`SELECT deleted_at IS NOT NULL FROM tbl_aturan WHERE id_aturan = ${aturanId}`)[0][0]).toBe('1');
    query(`DELETE FROM tbl_aturan WHERE id_aturan = ${aturanId}`);
    query(`DELETE FROM tbl_gejala WHERE id_gejala = ${gejalaId}`);
});

test('faq: create, edit and AJAX delete popup', async ({ page }) => {
    const question = `E2E pertanyaan ${run}?`;

    await page.goto('admin/master_faq/new');
    await page.fill('input[name="pertanyaan"]', question);
    await page.fill('textarea[name="jawaban"]', 'Jawaban uji');
    await page.click('form button[type="submit"]');
    await expectSuccessAlert(page);

    let row = await findRow(page, question);
    await row.locator('a.btn-warning').click();
    await expect(page.locator('input[name="pertanyaan"]')).toHaveValue(question);
    await page.fill('textarea[name="jawaban"]', 'Jawaban diperbarui');
    await page.click('form button[type="submit"]');
    await expectSuccessAlert(page);

    // The FAQ delete runs over AJAX: open it twice to check repeated use, then confirm
    await page.goto('admin/master_faq');
    row = await findRow(page, question);
    let modal = await openModal(page, row.locator('.delete-btn'), '#deleteModal');
    await modal.locator('[data-dismiss="modal"]').first().click();
    await expect(modal).toBeHidden();
    modal = await openModal(page, row.locator('.delete-btn'), '#deleteModal');
    const [response] = await Promise.all([
        page.waitForResponse((r) => r.url().includes('/admin/master_faq/delete/')),
        modal.locator('button[type="submit"]').click(),
    ]);
    expect(response.status()).toBe(200);
    await expect(page.locator('.alert-success').first()).toBeVisible();
    await page.waitForLoadState('load');
    await expect(await findRow(page, question)).toHaveCount(0);
});

test('otp and token lists: delete popup and the POST-only "Hapus Semua" popup', async ({ page }) => {
    for (const { table, url, value } of [
        { table: 'tbl_otp', url: 'admin/master_otp', value: `e2e-otp-${run}@mentalcare.test` },
        { table: 'tbl_reset_password', url: 'admin/master_token', value: `e2e-token-${run}@mentalcare.test` },
    ]) {
        if (table === 'tbl_otp') {
            query(`INSERT INTO tbl_otp (email, otp, created_at) VALUES (${q(value)}, 'ABC123', NOW()), (${q(value.replace('e2e-', 'e2e-other-'))}, 'DEF456', NOW())`);
        } else {
            // Reset tokens belong to users: make two throwaway ones
            for (const email of [value, value.replace('e2e-', 'e2e-other-')]) {
                query(`INSERT INTO tbl_user (nama_lengkap, email, password, role, created_at, updated_at) VALUES ('E2E Token', ${q(email)}, 'x', 2, NOW(), NOW())`);
                query(`INSERT INTO tbl_reset_password (id_user, token, expires_at, created_at, updated_at)
                       SELECT id_user, ${q('tok-' + email)}, NOW() + INTERVAL 1 HOUR, NOW(), NOW() FROM tbl_user WHERE email = ${q(email)}`);
            }
        }

        await page.goto(url);
        const row = await findRow(page, value);
        const modal = await openModal(page, row.locator('[data-target="#deleteModal"]').first(), '#deleteModal');
        await modal.locator('button[type="submit"]').click();
        await expectSuccessAlert(page);
        const left = table === 'tbl_otp'
            ? `SELECT COUNT(*) FROM tbl_otp WHERE email = ${q(value)}`
            : `SELECT COUNT(*) FROM tbl_reset_password r JOIN tbl_user u USING (id_user) WHERE u.email = ${q(value)}`;
        expect(query(left)[0][0]).toBe('0');

        await page.click('.card-header button.dropdown-toggle');
        const all = await openModal(page, page.locator('[data-target="#deleteAllModal"]'), '#deleteAllModal');
        await all.locator('button[type="submit"]').click();
        await expectSuccessAlert(page);
        expect(query(`SELECT COUNT(*) FROM ${table}`)[0][0]).toBe('0');
    }
    query(`DELETE FROM tbl_user WHERE email LIKE ${q('%token-' + run + '@mentalcare.test')}`);
});

test('users: delete popup moves the user to the recycle bin', async ({ page }) => {
    const email = `e2e-delete-${run}@mentalcare.test`;
    query(`INSERT INTO tbl_user (nama_lengkap, email, password, role, created_at, updated_at) VALUES ('E2E Hapus', ${q(email)}, 'x', 2, NOW(), NOW())`);

    await page.goto('admin/master_user');
    const row = await findRow(page, email);
    const modal = await openModal(page, row.locator('[data-target="#deleteModal"]'), '#deleteModal');
    await modal.locator('button[type="submit"]').click();
    await expectSuccessAlert(page);
    expect(query(`SELECT deleted_at IS NOT NULL FROM tbl_user WHERE email = ${q(email)}`)[0][0]).toBe('1');
    query(`DELETE FROM tbl_user WHERE email = ${q(email)}`);
});
