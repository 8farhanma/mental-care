// The sign-in, registration, OTP and password pages on phone-sized screens:
// nothing wider than the screen, the corner logo not on top of the card, and
// short links on one line.
const { test, expect } = require('@playwright/test');
const { query, q } = require('../support/db');

const WIDTHS = [375, 320];

/** Problems with the current page's layout, as readable strings. */
async function layoutProblems(page) {
    return page.evaluate(() => {
        const problems = [];
        const width = document.documentElement.clientWidth;
        if (document.documentElement.scrollWidth > width) {
            problems.push(`page scrolls sideways (${document.documentElement.scrollWidth}px > ${width}px)`);
        }
        const name = (el) => el.tagName.toLowerCase() + (el.id ? '#' + el.id : '') + [...el.classList].slice(0, 3).map((c) => '.' + c).join('');
        for (const el of document.querySelectorAll('body *')) {
            const style = getComputedStyle(el);
            if (style.display === 'none' || style.visibility === 'hidden' || style.position === 'fixed') continue;
            const box = el.getBoundingClientRect();
            if (box.width && box.height && (box.left < -1 || box.right > width + 1)) {
                problems.push(`${name(el)} is outside the screen (${Math.round(box.left)}..${Math.round(box.right)})`);
            }
        }
        const logo = document.querySelector('h5.logo');
        const card = document.querySelector('.card');
        if (logo && card) {
            const l = logo.getBoundingClientRect();
            const c = card.getBoundingClientRect();
            if (c.top < l.bottom && c.left < l.right && c.right > l.left) problems.push('the logo is on top of the card');
        }
        return problems;
    });
}

/** Number of lines a short link's text takes. */
async function linesOf(locator) {
    return locator.evaluate((el) => {
        const range = document.createRange();
        range.selectNodeContents(el);
        return new Set([...range.getClientRects()].map((r) => Math.round(r.top))).size;
    });
}

for (const width of WIDTHS) {
    test.describe(`${width}px wide`, () => {
        test.use({ viewport: { width, height: 740 } });

        for (const path of ['login-user', 'AdministratorSign-In', 'register', 'forgot-password']) {
            test(`${path} fits the screen`, async ({ page }) => {
                await page.goto(path);
                expect(await layoutProblems(page)).toEqual([]);
            });
        }

        test('the forgot-password link on the login page is on one line', async ({ page }) => {
            await page.goto('login-user');
            const link = page.locator('a', { hasText: 'Lupa password?' });
            await expect(link).toBeVisible();
            expect(await linesOf(link)).toBe(1);
        });

        test('reset-password fits the screen', async ({ page }) => {
            const token = `e2e-mobile-${Date.now().toString(36)}`;
            query(`INSERT INTO tbl_reset_password (id_user, token, expires_at, created_at)
                   SELECT id_user, ${q(token)}, NOW() + INTERVAL 30 MINUTE, NOW() FROM tbl_user WHERE email = ${q(process.env.E2E_USER_EMAIL)}`);
            try {
                await page.goto(`reset-password/${token}`);
                await expect(page).toHaveURL(/reset-password/);
                expect(await layoutProblems(page)).toEqual([]);
            } finally {
                query(`DELETE FROM tbl_reset_password WHERE token = ${q(token)}`);
            }
        });

        test('verify-otp fits the screen, with all six code boxes inside the card', async ({ page }) => {
            const email = `e2e-mobile-${width}-${Date.now().toString(36)}@mentalcare.test`;
            try {
                await page.goto('register');
                await page.fill('input[name="nama_lengkap"]', 'E2E Ponsel');
                await page.fill('input[name="email"]', email);
                await page.fill('input[name="password"]', 'Rahasia#123');
                await page.fill('input[name="confirm_password"]', 'Rahasia#123');
                await page.click('form[action$="/register"] button[type="submit"]');
                await expect(page).toHaveURL(/verify-otp/);

                expect(await layoutProblems(page)).toEqual([]);
                const boxes = page.locator('.otp-input');
                await expect(boxes).toHaveCount(6);
                const card = await page.locator('.card').boundingBox();
                for (const box of await boxes.all()) {
                    const b = await box.boundingBox();
                    expect(b.x).toBeGreaterThanOrEqual(card.x);
                    expect(b.x + b.width).toBeLessThanOrEqual(card.x + card.width);
                    expect(b.width).toBeGreaterThanOrEqual(28);
                }
                expect(await linesOf(page.locator('#resendBtn'))).toBe(1);
            } finally {
                query(`DELETE FROM tbl_otp WHERE email = ${q(email)}`);
            }
        });
    });
}
