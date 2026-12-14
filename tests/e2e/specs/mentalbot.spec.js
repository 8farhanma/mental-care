// MentalBot chat. Without GROQ_API_KEY the server answers 500 and the page must
// show its friendly error bubble. The point is that the request gets past the
// CSRF filter (no 403), also for a second question on the same page.
const { test, expect } = require('@playwright/test');

test('chat sends questions with the CSRF header and shows the error bubble without an API key', async ({ page }) => {
    await page.goto('mentalbot');

    const statuses = [];
    for (const question of ['Apa itu depresi?', 'Bagaimana cara mengelola stres?']) {
        const [response] = await Promise.all([
            page.waitForResponse((r) => r.url().endsWith('/mentalbot/ask')),
            (async () => {
                await page.fill('#user-input', question);
                await page.press('#user-input', 'Enter');
            })(),
        ]);
        statuses.push(response.status());
        expect(response.request().headers()['x-csrf-token'], 'CSRF header sent').toBeTruthy();
        await expect(page.locator('.chat-message.user-message', { hasText: question })).toBeVisible();
    }

    expect(statuses).not.toContain(403);
    if (!process.env.GROQ_API_KEY) {
        expect(statuses).toEqual([500, 500]);
        await expect(page.locator('.bot-message', { hasText: 'Maaf, terjadi kesalahan' })).toHaveCount(2);
    }
    // The typing indicator is gone and the input can be used again
    await expect(page.locator('.typing-dots')).toHaveCount(0);
    await expect(page.locator('#user-input')).toBeEditable();
});
