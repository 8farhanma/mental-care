const { expect } = require('@playwright/test');

async function loginAdmin(page) {
    await page.goto('AdministratorSign-In');
    await page.fill('#username', 'admin');
    await page.fill('input[name="password"]', process.env.E2E_ADMIN_PASSWORD);
    await page.click('#loginForm button[type="submit"]');
    await expect(page).toHaveURL(/\/admin\/?$/);
}

async function loginUser(page) {
    await page.goto('login-user');
    await page.fill('#login-form input[name="email"]', process.env.E2E_USER_EMAIL);
    await page.fill('#login-form input[name="password"]', process.env.E2E_USER_PASSWORD);
    await page.click('#login-form button[type="submit"]');
    await expect(page).toHaveURL(/user\/cek_diagnosis/);
}

/** Narrows a DataTables list with its search box and returns the matching row. */
async function findRow(page, text, scope = 'body') {
    const container = page.locator(scope);
    const search = container.locator('.dataTables_filter input').first();
    if (await search.count()) {
        await search.fill(text);
    }
    return container.locator('tbody tr', { hasText: text });
}

async function expectSuccessAlert(page) {
    await expect(page.locator('.alert-success').first()).toBeVisible();
}

/** Opens a Bootstrap modal through its trigger and returns the modal once shown. */
async function openModal(page, trigger, modalSelector) {
    await trigger.click();
    const modal = page.locator(modalSelector);
    await expect(modal).toBeVisible();
    await expect(modal).toHaveClass(/show/);
    return modal;
}

/** Fails the test on any response that is a CSRF rejection or a server error. */
function watchResponses(page) {
    const bad = [];
    page.on('response', (res) => {
        if (res.status() === 403 || res.status() >= 500) {
            bad.push(`${res.status()} ${res.request().method()} ${res.url()}`);
        }
    });
    return bad;
}

module.exports = { loginAdmin, loginUser, findRow, expectSuccessAlert, openModal, watchResponses };
