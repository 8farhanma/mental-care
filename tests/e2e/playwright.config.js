// @ts-check
const fs = require('fs');
const path = require('path');
const { defineConfig, devices } = require('@playwright/test');
const { readAppEnv } = require('./support/app-env');
const { e2eDatabase } = require('./support/db');

const ROOT = path.resolve(__dirname, '..', '..');
const { baseURL } = readAppEnv();
const PORT = Number(new URL(baseURL).port || 80);
const SMTP_PORT = Number(process.env.E2E_SMTP_PORT || 2526);

// Fail fast, before any server starts, if .env points at a real database.
e2eDatabase();
fs.mkdirSync(path.join(__dirname, '.tmp'), { recursive: true });

module.exports = defineConfig({
    testDir: './specs',
    // The specs share one database, so they run one at a time.
    workers: 1,
    fullyParallel: false,
    retries: 0,
    timeout: 60_000,
    reporter: [['list'], ['html', { open: 'never' }]],
    globalSetup: require.resolve('./support/global-setup'),
    use: {
        baseURL,
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
    projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
    webServer: [
        {
            // Local SMTP sink: registration mail never leaves the machine
            command: `php tests/e2e/support/smtp-sink.php ${SMTP_PORT} tests/e2e/.tmp/mail.log`,
            cwd: ROOT,
            port: SMTP_PORT,
            reuseExistingServer: false,
        },
        {
            command: `php spark serve --port ${PORT}`,
            cwd: ROOT,
            url: baseURL,
            // The PHP built-in server logs every request to stderr
            stderr: 'ignore',
            reuseExistingServer: false,
            timeout: 60_000,
            // Send mail to the sink. These values win over the email.* settings in
            // .env; SMTP user and password from .env are accepted by the sink
            env: {
                ...process.env,
                email_protocol: 'smtp',
                email_SMTPHost: '127.0.0.1',
                email_SMTPPort: String(SMTP_PORT),
                email_SMTPCrypto: 'none',
                email_fromEmail: 'noreply@mentalcare.test',
            },
        },
    ],
});
