// Reads the app's .env. CodeIgniter gives .env values priority over process
// environment variables for the keys it sets, so the e2e run uses the same
// base URL and database as the app itself, and checks them here.
const fs = require('fs');
const path = require('path');

const ENV_FILE = path.resolve(__dirname, '..', '..', '..', '.env');

function readAppEnv() {
    const values = {};
    if (fs.existsSync(ENV_FILE)) {
        for (const line of fs.readFileSync(ENV_FILE, 'utf8').split(/\r?\n/)) {
            const m = line.match(/^\s*([A-Za-z0-9_.]+)\s*=\s*(.*?)\s*$/);
            if (m) values[m[1]] = m[2].replace(/^(['"])(.*)\1$/, '$2');
        }
    }
    return {
        baseURL: values['app.baseURL'] || 'http://localhost:8080/',
        db: {
            host: values['database.default.hostname'] || 'localhost',
            name: values['database.default.database'] || '',
            user: values['database.default.username'] || 'root',
            password: values['database.default.password'] || '',
        },
    };
}

module.exports = { readAppEnv };
