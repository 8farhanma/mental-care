// MentalBot chat. The point is that the request gets past the CSRF filter (no
// 403), also for a second question on the same page. Without GROQ_API_KEY in
// .env the server answers 500 and the page must show its friendly error
// bubble; with a key it answers 200 and the page shows the answer.
const { test, expect } = require('@playwright/test');

test('chat sends questions with the CSRF header and shows the answer or the error bubble', async ({ page }) => {
    await page.goto('mentalbot');
    const sendIcon = page.locator('#chat-form button i.fa-paper-plane');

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
        // While an answer is still being shown, Enter stops it instead of
        // sending, so wait until the button is "send" again
        await expect(sendIcon).toBeVisible({ timeout: 30_000 });
    }

    expect(statuses).not.toContain(403);
    const errorBubbles = page.locator('.bot-message', { hasText: 'Maaf, terjadi kesalahan' });
    await expect(errorBubbles).toHaveCount(statuses.filter((s) => s === 500).length);
    for (const status of statuses) {
        expect([200, 500], 'answered, or failed without a key').toContain(status);
    }
    // The typing indicator is gone and the input can be used again
    await expect(page.locator('.typing-dots')).toHaveCount(0);
    await expect(page.locator('#user-input')).toBeEditable();
});
