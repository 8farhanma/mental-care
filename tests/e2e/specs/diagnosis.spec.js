// The user-side screening form, submitted from a real browser (the form had no
// CSRF field, so this used to end in a 403), then the admin's report popup.
const { test, expect } = require('@playwright/test');
const { loginUser, loginAdmin, expectSuccessAlert, openModal, watchResponses } = require('../support/helpers');
const { query, q } = require('../support/db');

test('diagnosis form submits with CSRF on, and the admin can delete the report from its popup', async ({ page }) => {
    const bad = watchResponses(page);
    const job = `E2E-${Date.now().toString(36)}`;

    await loginUser(page);
    await page.goto('user/cek_diagnosis');

    // Step 1: personal details
    await page.fill('#pekerjaan', job);
    await page.selectOption('#jk', 'Perempuan');
    await page.click('#nextBtn');

    // Step 2: background questions
    await expect(page.locator('#p_1')).toBeVisible();
    await page.selectOption('#p_1', { index: 1 });
    await page.check('#p_2_tidak');
    await page.selectOption('#p_3', 'Tidak Ada');
    await page.click('#nextBtn');

    // Step 3: pick three symptoms and a certainty for each
    const items = page.locator('.gejala-item');
    for (let i = 0; i < 3; i++) {
        await items.nth(i).locator('.gejala-checkbox').check();
        await items.nth(i).locator('.cf-radio[data-cf-name="Sangat Pasti"]').check();
    }
    const [response] = await Promise.all([
        page.waitForResponse((r) => r.url().endsWith('/user/hasil_diagnosis') && r.request().method() === 'POST'),
        page.click('#submitBtn'),
    ]);
    expect(response.status(), 'diagnosis POST is not rejected by CSRF').not.toBe(403);
    await page.waitForLoadState('load');
    await expect(page).not.toHaveURL(/cek_diagnosis|wellness/);

    const rows = query(`SELECT id_diagnosis FROM tbl_diagnosis WHERE pekerjaan = ${q(job)}`);
    expect(rows, 'one report stored').toHaveLength(1);
    const id = rows[0][0];

    // Admin side: the report's delete popup moves it to the recycle bin
    await page.context().clearCookies();
    await loginAdmin(page);
    await page.goto('admin/master_laporan');
    const trigger = page.locator(`.delete-btn[data-url$="/delete/${id}"]`);
    if (!(await trigger.isVisible())) {
        await page.locator('.dataTables_filter input').fill(process.env.E2E_USER_EMAIL.split('@')[0]);
    }
    const modal = await openModal(page, trigger, '#deleteModal');
    await modal.locator('button[type="submit"]').click();
    await expectSuccessAlert(page);
    expect(query(`SELECT deleted_at IS NOT NULL FROM tbl_diagnosis WHERE id_diagnosis = ${id}`)[0][0]).toBe('1');
    expect(bad).toEqual([]);
});
