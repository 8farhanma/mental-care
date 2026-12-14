# MentalCare

A web-based expert system that screens for depression levels using the Certainty Factor method.

[![CI](https://github.com/8farhanma/mental-care/actions/workflows/ci.yml/badge.svg)](https://github.com/8farhanma/mental-care/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![CodeIgniter 4.7](https://img.shields.io/badge/CodeIgniter-4.7-EF4223?logo=codeigniter&logoColor=white)](https://codeigniter.com/)
[![MySQL](https://img.shields.io/badge/MySQL-MariaDB-4479A1?logo=mysql&logoColor=white)](https://www.mysql.com/)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

![MentalCare landing page](screenshots/landing-page.png)

## About

MentalCare was built as my undergraduate final project. It helps people of productive age get an early, private indication of their depression level: the user answers a symptom questionnaire, rates how sure they are about each symptom, and the system infers a depression level with the Certainty Factor method. The knowledge base (symptoms, conditions and the expert's belief values for each rule) was validated by a psychology expert.

> **Disclaimer:** MentalCare is a screening and educational tool. It does **not** provide a medical diagnosis and is not a substitute for a qualified mental health professional. If you are struggling, please reach out to a psychologist, psychiatrist or local support service.

The application UI is in Indonesian because it was built for Indonesian users.

## Highlights

- Rule-based inference engine implementing the Certainty Factor method, with a per-symptom calculation breakdown shown to the user.
- Security features: role-based access control, CSRF protection, email OTP registration, TOTP two-factor authentication for admins, login throttling, and secrets kept out of source control.
- Full admin back office: knowledge-base CRUD, reports exported to PDF/Excel, soft delete with recycle bin, and per-user activity logs.
- Built with a documented software engineering process (SRS, SDD, test plan, test cases and black-box results).

## Table of contents

- [About](#about)
- [Highlights](#highlights)
- [Features](#features)
- [How the diagnosis works (Certainty Factor)](#how-the-diagnosis-works-certainty-factor)
- [Tech stack](#tech-stack)
- [Project structure](#project-structure)
- [Getting started](#getting-started)
- [Configuration](#configuration)
- [Running tests](#running-tests)
- [Deployment notes](#deployment-notes)
- [Screenshots](#screenshots)
- [Project documentation](#project-documentation)
- [License](#license)

## Features

### For users

- **Landing page** with information about the app and a FAQ section managed by the admin.
- **Diagnosis questionnaire**: biodata, a short pre-screening, then a list of symptoms where the user picks a certainty level for each one.
- **Diagnosis result** showing the detected condition, its description and suggested first steps, the final certainty as a percentage, and a breakdown of the CF calculation per symptom.
- **PDF export** of the diagnosis result (Dompdf).
- **MentalBot**, a mental-health chatbot powered by the Groq API. Its system prompt keeps it to mental-health topics and tells it never to diagnose or prescribe.
- **Registration with email OTP** verification, including OTP resend.
- **Forgot password** via an emailed reset token.
- **Login with Google** (OAuth 2.0).
- **Login throttling**: repeated failed logins trigger a temporary lockout.

### For administrators

- **Dashboard** with an overview of the system data.
- **Knowledge base management (CRUD)** for symptoms (*gejala*), conditions (*penyakit*) and rules (*aturan*). For each rule the admin sets the expert's MB and MD values and the CF is computed automatically.
- **FAQ management (CRUD)** for the landing page.
- **Diagnosis reports**: view every diagnosis and its details, export to **PDF** or **Excel**, or print directly from the browser.
- **User management** for admin and registered user accounts, with a per-user **activity log**.
- **OTP and password-reset token logs**.
- **Recycle bin**: deleted records are soft-deleted and can be restored or permanently deleted, individually or in bulk.
- **Two-factor authentication (TOTP)** for admin accounts, set up by scanning a QR code with an authenticator app.
- **Login throttling** on the admin sign-in page.

## How the diagnosis works (Certainty Factor)

The calculation lives in `MasterDiagnosisController::hitung()` in [`app/Controllers/MasterDiagnosisController.php`](app/Controllers/MasterDiagnosisController.php).

1. **Expert certainty per rule.** Each rule links one symptom to one condition. The expert sets a measure of belief (MB) and a measure of disbelief (MD), and the rule stores
   `CF_expert = MB - MD` (see [`MasterAturanController`](app/Controllers/MasterAturanController.php)).

2. **User certainty per symptom.** For every symptom the user picks one answer from the certainty scale seeded by [`CFSeeder`](app/Database/Seeds/CFSeeder.php):

   | Label in the app      | Meaning           | CF_user |
   | --------------------- | ----------------- | ------- |
   | Tidak Sama Sekali     | Not at all        | 0       |
   | Tidak Yakin           | Not sure          | 0.2     |
   | Mungkin               | Maybe             | 0.4     |
   | Kemungkinan Besar     | Very likely       | 0.6     |
   | Pasti                 | Certain           | 0.8     |
   | Sangat Pasti          | Very certain      | 1.0     |

3. **Evidence per rule.** For every selected symptom and every rule that uses it:
   `CF_h = CF_user × CF_expert`

4. **Combine per condition.** The `CF_h` values are grouped by condition and combined one after another:
   `CF_combine = CF_old + CF_h × (1 − CF_old)`

5. **Result.** The condition with the highest combined CF is the result, shown as a percentage (`CF × 100`). The result and the per-symptom values are stored so they can be reviewed later and exported.

The user must select at least two symptoms; if fewer are selected, or every answer is "Tidak Sama Sekali" (0), the user is sent to a wellness page instead of a result.

## Tech stack

| Layer              | Technology |
| ------------------ | ---------- |
| Backend            | PHP 8.2+, [CodeIgniter 4.7](https://codeigniter.com/) |
| Database           | MySQL / MariaDB |
| Frontend           | Bootstrap, jQuery, DataTables, Font Awesome |
| Templates          | [SB Admin 2](https://startbootstrap.com/theme/sb-admin-2) (admin dashboard), [Arsha](https://bootstrapmade.com/arsha-free-bootstrap-html-template-corporate/) (landing page) |
| Email              | CodeIgniter Email (registration OTP), [PHPMailer](https://github.com/PHPMailer/PHPMailer) (password reset) |
| Authentication     | [Google API Client](https://github.com/googleapis/google-api-php-client) (Login with Google), [OTPHP](https://github.com/Spomky-Labs/otphp) + [endroid/qr-code](https://github.com/endroid/qr-code) (admin TOTP) |
| Documents          | [Dompdf](https://github.com/dompdf/dompdf) (PDF), [PhpSpreadsheet](https://github.com/PHPOffice/PhpSpreadsheet) (Excel) |
| AI chatbot         | [Groq API](https://console.groq.com/) (OpenAI-compatible chat completions) |
| Testing            | PHPUnit 11, GitHub Actions (PHP 8.2, 8.3, 8.4) |

## Project structure

```text
mental-care/
├── app/
│   ├── Commands/       # Custom spark command to purge soft-deleted records
│   ├── Config/         # App, database, routes, filters, email configuration
│   ├── Controllers/    # User, admin, auth, diagnosis and MentalBot controllers
│   ├── Database/
│   │   ├── Migrations/ # Table definitions
│   │   └── Seeds/      # Admin account, knowledge base, CF scale and FAQ data
│   ├── Filters/        # Role-based auth filter for /admin and /user routes
│   ├── Helpers/
│   ├── Language/
│   ├── Libraries/      # PSR-20 system clock used by the TOTP library
│   ├── Models/         # One model per table (soft deletes enabled)
│   ├── Traits/
│   └── Views/          # Landing page, auth, diagnosis, admin and MentalBot views
├── public/             # Web root: index.php, CSS/JS, templates and vendor assets
├── screenshots/        # Images used in this README
├── tests/              # PHPUnit tests (tests/feature) and Playwright browser tests (tests/e2e)
└── writable/           # Cache, logs, sessions, uploads (runtime files are not committed)
```

## Getting started

These steps target Windows with [Laragon](https://laragon.org/), but work on any system with PHP, Composer and MySQL/MariaDB.

### Prerequisites

- PHP 8.2 or newer (Composer resolves dependencies for PHP 8.2 via `config.platform`), with the `intl`, `mbstring` and `mysqli` extensions enabled
- [Composer](https://getcomposer.org/)
- MySQL or MariaDB

### Installation

1. **Clone the repository**

   ```bash
   git clone https://github.com/8farhanma/mental-care.git
   cd mental-care
   ```

2. **Install dependencies**

   ```bash
   composer install
   ```

3. **Create your environment file**

   ```powershell
   Copy-Item .env.example .env      # PowerShell
   # cp .env.example .env           # macOS / Linux
   ```

4. **Edit `.env`**: set the `database.default.*` values for your database server, and uncomment and set `ADMIN_SEED_PASSWORD` (the initial password for the admin account).

5. **Create the database and tables**

   ```bash
   php spark db:create mentalcare
   php spark migrate --all
   ```

6. **Seed the initial data** (run them in this order):

   ```bash
   php spark db:seed AdminSeeder
   php spark db:seed GejalaSeeder
   php spark db:seed PenyakitSeeder
   php spark db:seed AturanSeeder
   php spark db:seed CFSeeder
   php spark db:seed FaqSeeder
   ```

   Optionally, set `DEMO_USER_PASSWORD` in `.env` and run `php spark db:seed UserSeeder` to add a demo user (`demo@mentalcare.test`) so you can try the diagnosis without setting up email for registration. Use it for local development only.

7. **Start the development server**

   ```bash
   php spark serve
   ```

   Open <http://localhost:8080>. The admin sign-in page is at <http://localhost:8080/AdministratorSign-In>; log in with the username `admin` and the password you set in `ADMIN_SEED_PASSWORD`.

### Troubleshooting

| Problem | Fix |
| ------- | --- |
| `Unknown database 'mentalcare'` | The database does not exist yet. Run `php spark db:create mentalcare`, then migrate again. |
| `cURL error 60: SSL certificate problem` (Login with Google, MentalBot) | PHP cannot find a CA bundle. Download [`cacert.pem`](https://curl.se/docs/caextract.html) and set `curl.cainfo` and `openssl.cafile` in `php.ini` to its full path, then restart PHP. |

## Configuration

All settings are read from `.env`. Secrets live only in `.env`, which is git-ignored; never put credentials in source files. See [`.env.example`](.env.example) for every available key.

| Feature | Keys | Notes |
| ------- | ---- | ----- |
| Email (registration OTP, password reset) | `email.fromEmail`, `email.fromName`, `email.SMTPUser`, `email.SMTPPass`, `email.SMTPHost`, `email.SMTPPort`, `email.SMTPCrypto` | For Gmail, turn on 2-Step Verification and use an [App Password](https://support.google.com/accounts/answer/185833) as `email.SMTPPass`. |
| Login with Google | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Create an OAuth client ID (web application) in the [Google Cloud Console](https://console.cloud.google.com/apis/credentials) and add `{baseURL}login-google/callback` as an authorized redirect URI, for example `http://localhost:8080/login-google/callback`. |
| MentalBot | `GROQ_API_KEY`, `GROQ_MODEL` (optional) | Get a key at <https://console.groq.com/keys>. `GROQ_MODEL` defaults to `openai/gpt-oss-20b`. |
| Admin seed | `ADMIN_SEED_PASSWORD` | Required by `AdminSeeder`. |
| Demo user seed | `DEMO_USER_PASSWORD` | Optional. Required by `UserSeeder`. |

## Running tests

```bash
composer test
# or
php vendor/bin/phpunit --no-coverage
```

The feature tests in `tests/feature` cover role-based access to the admin panel and the user area, the 2FA redirect, CSRF rejection, registration and diagnosis form validation, POST-only bulk deletes, the Google login `state` check, output escaping and the MentalBot error responses. They need no database.

### Browser tests (Playwright)

`tests/e2e` holds click-through tests that drive a real Chromium browser with CSRF protection on:

- every admin confirmation popup: delete, recycle-bin restore and permanent delete, the AJAX FAQ delete and the "Hapus Semua" bulk deletes, plus the create and edit forms;
- the diagnosis form from the user side, through to the admin's report popup;
- the MentalBot chat (without `GROQ_API_KEY` it checks the error message);
- registration with "Kirim ulang" (resend OTP) twice, then verification with the newest code.

They need Node.js 18 or newer, the `mysql` client on your `PATH` and a migrated, seeded **throwaway** database. The tests create and delete data and empty the OTP and reset-token tables, so they refuse to run unless `database.default.database` in `.env` ends in `_dev`, `_test` or `_e2e`. Playwright starts `php spark serve` on the port from `app.baseURL`, plus a small local SMTP sink, so no e-mail leaves your machine.

```bash
cd tests/e2e
npm install
npx playwright install chromium
E2E_ADMIN_PASSWORD='password of the seeded "admin" account' npx playwright test
```

Stop any server already running on that port first. On failure, `npx playwright show-report` opens screenshots and traces.

The same checks (Composer validation, a PHP lint of every file and the PHPUnit suite) run automatically on GitHub Actions on PHP 8.2, 8.3 and 8.4 for every push and pull request.

## Deployment notes

- Point the web server's document root at the `public/` folder, set `CI_ENVIRONMENT = production` and `app.baseURL` to the public URL in `.env`.
- If the app has to live in a sub-folder on Apache, set `RewriteBase` in `public/.htaccess` to that folder.
- CSRF protection is on for every POST request. Forms use `csrf_field()` and JavaScript requests send the `X-CSRF-TOKEN` header.
- `php spark maintenance:purge-deleted 30` permanently removes records that have been in the recycle bin for more than 30 days.

## Screenshots

| Landing page | Login |
| :---: | :---: |
| ![Landing page](screenshots/landing-page.png) | ![Login page with email and Google sign-in](screenshots/login.png) |
| **Diagnosis form** | **Diagnosis result** |
| ![Diagnosis questionnaire](screenshots/diagnosis-form1.png) | ![Diagnosis result with Certainty Factor breakdown](screenshots/diagnosis-result1.png) |
| **MentalBot** | **Admin dashboard** |
| ![MentalBot chatbot](screenshots/mentalbot.png) | ![Admin dashboard](screenshots/admin-dashboard.png) |

<details>
<summary>More screenshots</summary>

| Diagnosis form (continued) | Diagnosis form (continued) |
| :---: | :---: |
| ![Diagnosis questionnaire, pre-screening questions](screenshots/diagnosis-form2.png) | ![Diagnosis questionnaire, symptom selection with certainty levels](screenshots/diagnosis-form3.png) |
| **Diagnosis result (continued)** | **Symptom data** |
| ![Diagnosis result, condition description and suggested treatment](screenshots/diagnosis-result2.png) | ![Admin symptom management](screenshots/data-gejala.png) |
| **Condition data** | **Rule data** |
| ![Admin condition management](screenshots/data-penyakit.png) | ![Admin rule management with MB, MD and CF values](screenshots/data-aturan.png) |

</details>

<!--
  Screenshot placeholders: capture these screens, save them in screenshots/
  with the file names below, then move the rows into the table above.

| **Admin 2FA setup** | **Recycle bin** |
| ![Admin two-factor authentication setup with QR code](screenshots/admin-2fa.png) | ![Recycle bin with restore and permanent delete](screenshots/recycle-bin.png) |
| **Diagnosis reports** | **User activity log** |
| ![Diagnosis reports with PDF and Excel export](screenshots/reports.png) | ![Per-user activity log](screenshots/activity-log.png) |
-->

## Project documentation

The project was developed with a full set of software engineering documents. They are hosted on Google Drive and written in Indonesian.

| Document | Description |
| -------- | ----------- |
| [Final project report](https://drive.google.com/file/d/1FLxjmP1qX4T6F62MKjM7107j5nCck-xi/view?usp=sharing) | Background, problem statement, development methodology, implementation, conclusions and future work. |
| [Software Requirements Specification (SRS)](https://drive.google.com/file/d/16GuCpCtwc6qgRE_2VGEtaUFvNHT3fEOk/view?usp=sharing) | Functional and non-functional requirements, use cases, constraints and assumptions. |
| [Software Design Document (SDD)](https://drive.google.com/file/d/1rjYgoXvxO-zdoSYCQuAMLWtlqr1OBeCu/view?usp=sharing) | System architecture, database design (ERD), UML diagrams and UI design. |
| [Software Test Plan (STP)](https://drive.google.com/file/d/1FjsrCGCnq-Jn878193m4xgQ4-VKBiQYT/view?usp=sharing) | Test strategy, scope, approach and acceptance criteria. |
| [Software Test Cases (STC)](https://drive.google.com/file/d/1aLa0iFaV8WickreVYpnPvRmb55Zlkswo/view?usp=sharing) | Test scenarios and steps used to verify each feature against the requirements. |
| [Black-box test results](https://drive.google.com/file/d/1hmpmT15nm-wBKSSHGqZbtL_c6Se1mhED/view?usp=sharing) | Results of the functional tests defined in the STC, with pass/fail status and evaluation. |

## License

Released under the [MIT License](LICENSE).

Built by [Farhan Maulana](https://github.com/8farhanma).
