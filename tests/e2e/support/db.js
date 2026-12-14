// Small MySQL helper for the e2e specs. It shells out to the mysql CLI so the
// suite needs no extra npm packages. It refuses to touch a database whose name
// does not end in _dev, _test or _e2e: the specs create and delete data.
const { execFileSync } = require('child_process');
const { readAppEnv } = require('./app-env');

function e2eDatabase() {
    const { name } = readAppEnv().db;
    if (!/_(dev|test|e2e)$/.test(name)) {
        throw new Error(`Refusing to run e2e tests against database "${name}" (from .env): `
            + 'point database.default.database at a copy whose name ends in _dev, _test or _e2e.');
    }
    return name;
}

function mysqlArgs() {
    const { db } = readAppEnv();
    const args = ['-h', db.host === 'localhost' ? '127.0.0.1' : db.host, '-u', db.user];
    if (db.password) args.push(`-p${db.password}`);
    return [...args, '--batch', '--skip-column-names', e2eDatabase()];
}

/** Runs SQL and returns the rows as arrays of strings. */
function query(sql) {
    const out = execFileSync(process.env.E2E_MYSQL || 'mysql', [...mysqlArgs(), '-e', sql], {
        encoding: 'utf8',
        stdio: ['ignore', 'pipe', 'pipe'],
    });
    return out.split(/\r?\n/).filter(Boolean).map((line) => line.split('\t'));
}

/** Quotes a value for SQL (test data only). */
function q(value) {
    return `'${String(value).replace(/\\/g, '\\\\').replace(/'/g, "\\'")}'`;
}

module.exports = { e2eDatabase, query, q };
