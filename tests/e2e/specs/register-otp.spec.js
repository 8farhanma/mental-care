// Registration with e-mail OTP: "Kirim ulang" (resend) twice, then verify with
// the newest code. Mail goes to the local SMTP sink, never to a real inbox.
const fs = require('fs');
const path = require('path');
const { test, expect } = require('@playwright/test');
const { watchResponses } = require('../support/helpers');
const { query, q } = require('../support/db');

const MAIL_LOG = path.join(__dirname, '..', '.tmp', 'mail.log');

function mailsTo(email) {
    if (!fs.existsSync(MAIL_LOG)) return 0;
    return fs.readFileSync(MAIL_LOG, 'utf8').split('----- END MESSAGE -----').filter((m) => m.includes(email)).length;
}

function currentOtp(email) {
    const rows = query(`SELECT otp FROM tbl_otp WHERE email = ${q(email)}`);
    expect(rows, 'exactly one OTP stored for the address').toHaveLength(1);
    return rows[0][0];
}

test('resend OTP works twice with CSRF on, and the newest code creates the account', async ({ page }) => {
    const bad = watchResponses(page);
    const email = `e2e-register-${Date.now().toString(36)}@mentalcare.test`;
    // The page's 30-second resend cooldown runs on a fake clock
    await page.clock.install();

    await page.goto('register');
    await page.fill('input[name="nama_lengkap"]', 'E2E Daftar');
    await page.fill('input[name="email"]', email);
    await page.fill('input[name="password"]', 'Rahasia#123');
    await page.fill('input[name="confirm_password"]', 'Rahasia#123');
    await page.click('form[action$="/register"] button[type="submit"]');
    await expect(page).toHaveURL(/verify-otp/);
    expect(mailsTo(email)).toBe(1);
    const seen = [currentOtp(email)];

    for (let round = 1; round <= 2; round++) {
        const [response] = await Promise.all([
            page.waitForResponse((r) => r.url().endsWith('/resend-otp')),
            page.click('#resendBtn'),
        ]);
        expect(response.status()).toBe(200);
        expect(await response.json()).toMatchObject({ success: true });

        await expect(page.locator('#resendTimer')).toContainText('30s');
        await expect(page.locator('#resendBtn')).toBeHidden();
        await page.clock.runFor('00:31');
        await expect(page.locator('#resendBtn')).toBeVisible();

        expect(mailsTo(email)).toBe(1 + round);
        const otp = currentOtp(email);
        expect(seen).not.toContain(otp);
        seen.push(otp);
    }

    // A third resend is refused by the page itself
    // (it sends the user back to /register, which forwards a pending registration to verify-otp)
    let message = '';
    page.once('dialog', (dialog) => { message = dialog.message(); dialog.accept(); });
    await Promise.all([
        page.waitForRequest((r) => r.url().endsWith('/register') && r.method() === 'GET'),
        page.click('#resendBtn'),
    ]);
    expect(message).toContain('batas maksimal');
    expect(mailsTo(email)).toBe(3);
    await page.goto('verify-otp');

    // Only the newest code is valid
    const otp = seen[seen.length - 1];
    // Typed like a user: each key press moves focus to the next box
    await page.locator('.otp-input').first().click();
    await page.keyboard.type(otp, { delay: 50 });
    await expect(page.locator('#otpValue')).toHaveValue(otp);
    await expect(page.locator('#submitBtn')).toBeEnabled();
    await page.click('#submitBtn');
    await expect(page).toHaveURL(/login-user/);
    await expect(page.locator('.alert-success, .swal2-popup').first()).toBeVisible();
    expect(query(`SELECT COUNT(*) FROM tbl_user WHERE email = ${q(email)}`)[0][0]).toBe('1');
    expect(bad).toEqual([]);

    query(`DELETE FROM tbl_user WHERE email = ${q(email)}`);
});
