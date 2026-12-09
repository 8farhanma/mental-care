# MentalCare

[![CI](https://github.com/8farhanma/mental-care/actions/workflows/ci.yml/badge.svg)](https://github.com/8farhanma/mental-care/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.1%20%7C%208.2-777BB4?logo=php&logoColor=white)
![CodeIgniter](https://img.shields.io/badge/CodeIgniter-4-EF4223?logo=codeigniter&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-database-4479A1?logo=mysql&logoColor=white)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

**A web-based expert system that screens for depression levels using the Certainty Factor method.**

![MentalCare landing page](screenshots/landing-page.png)

MentalCare was built as my undergraduate final project. It helps people of productive age get an early, private indication of their depression level, explains how the result was reached, and encourages them to seek professional help when needed. The knowledge base (symptoms, conditions and expert certainty values) was validated by a psychology expert.

> **Disclaimer:** MentalCare is a screening and educational tool. It is not a medical diagnosis and does not replace a consultation with a qualified mental health professional.

> The application's user interface is in Indonesian, since it was built for Indonesian users.

---

## Table of Contents

- [Features](#features)
- [How the Diagnosis Works](#how-the-diagnosis-works)
- [Tech Stack](#tech-stack)
- [Project Structure](#project-structure)
- [Getting Started](#getting-started)
- [Configuration](#configuration)
- [Running Tests](#running-tests)
- [Screenshots](#screenshots)
- [Project Documentation](#project-documentation)
- [License](#license)

---

## Features

### For users
- **Interactive diagnosis**: fill in a short profile, then rate how strongly each of 17 symptoms applies to you.
- **Transparent results**: final CF value, percentage, per-symptom calculation breakdown, a description of the condition and first-step recommendations.
- **PDF export** of the diagnosis result.
- **MentalBot**: an AI chatbot (Groq API) that answers questions about mental health only and points users to professionals when needed.
- **Accounts**: registration with **email OTP verification**, hashed passwords, **forgot-password** via emailed token, and **Sign in with Google** (OAuth 2.0).

### For administrators
- **Dashboard** with activity statistics (Chart.js).
- **Knowledge base management**: CRUD for symptoms, conditions, rules (expert MB/MD values, CF computed automatically) and FAQ.
- **Diagnosis reports**: full history, export to **PDF** and **Excel**, print view.
- **User management** with per-user activity logs.
- **Recycle bin**: soft delete with restore and permanent delete.
- **Security**: TOTP-based **two-factor authentication** for admins and login throttling.

---

## How the Diagnosis Works

MentalCare uses the **Certainty Factor (CF)** method to reason under uncertainty.

1. An expert assigns each rule (symptom → condition) a measure of belief (MB) and disbelief (MD). The expert CF is
   `CF_expert = MB − MD`.
2. The user rates each symptom on a six-point certainty scale, from "Not at all" (0) through 0.2, 0.4, 0.6 and 0.8 to "Absolutely certain" (1.0). This is `CF_user`.
3. For every rule that matches a selected symptom: `CF_h = CF_user × CF_expert`.
4. The values are grouped per condition and combined one by one:
   `CF_combine = CF_old + CF_h × (1 − CF_old)`.
5. The condition with the highest combined CF is the result, shown as a percentage. Conditions range from mild to severe major depressive disorder and persistent depressive disorder (dysthymia).

The calculation lives in `app/Controllers/MasterDiagnosisController.php` (`hitung()`).

---

## Tech Stack

| Layer | Technology |
|-------|------------|
| Backend | PHP, [CodeIgniter 4](https://codeigniter.com/) (MVC) |
| Database | MySQL / MariaDB (migrations and seeders included) |
| Frontend | Bootstrap, jQuery, DataTables, Chart.js, Font Awesome |
| Templates | [SB Admin 2](https://startbootstrap.com/theme/sb-admin-2) (admin), [Arsha](https://bootstrapmade.com/arsha-free-bootstrap-html-template-corporate/) (landing page) |
| Libraries | PHPMailer, Google API Client, Dompdf, PhpSpreadsheet, OTPHP, endroid/qr-code |
| AI | [Groq API](https://console.groq.com/) for MentalBot |
| Tooling | Composer, PHPUnit, GitHub Actions |

---

## Project Structure

```
app/
├── Config/          # Routes, database, email and app configuration
├── Controllers/     # Auth, diagnosis, admin master data, MentalBot, 2FA
├── Database/
│   ├── Migrations/  # Table definitions
│   └── Seeds/       # Initial knowledge base and admin account
├── Filters/         # Authentication and CORS filters
├── Models/          # One model per table
└── Views/           # Landing page, user, admin and diagnosis views
public/              # Web root: index.php, CSS, JS, images, front-end vendors
screenshots/         # Images used in this README
tests/               # PHPUnit tests
writable/            # Cache, logs, sessions and uploads (not committed)
```

---

## Getting Started

### Prerequisites

- PHP **8.1 or 8.2** with the `intl`, `mbstring` and `mysqli` extensions
- [Composer](https://getcomposer.org/)
- MySQL or MariaDB
- On Windows, [Laragon](https://laragon.org/) or XAMPP works well

### Installation

```bash
# 1. Clone the repository
git clone https://github.com/8farhanma/mental-care.git
cd mental-care

# 2. Install PHP dependencies
composer install

# 3. Create your environment file
cp .env.example .env
```

4. Create an empty database (for example `mentalcare_db`) and set the connection in `.env`:

   ```dotenv
   database.default.hostname = localhost
   database.default.database = mentalcare_db
   database.default.username = root
   database.default.password =
   ```

5. Create the tables and load the initial data:

   ```bash
   php spark migrate --all
   php spark db:seed AdminSeeder
   php spark db:seed GejalaSeeder
   php spark db:seed PenyakitSeeder
   php spark db:seed AturanSeeder
   php spark db:seed CFSeeder
   php spark db:seed FaqSeeder
   ```

6. Start the development server:

   ```bash
   php spark serve
   ```

   Open <http://localhost:8080>. The admin login page is at `/AdministratorSign-In`. The default admin account is defined in `app/Database/Seeds/AdminSeeder.php`; **change its password after the first login**.

> Serving from Apache/Nginx instead? Point the document root to `public/`, or set `app.baseURL` in `.env` to your URL, for example `http://localhost/mental-care/public/`.

---

## Configuration

All secrets are read from `.env`, which is ignored by Git. Never commit real credentials.

| Feature | `.env` keys | Notes |
|---------|-------------|-------|
| Email (OTP, password reset, feedback) | `email.fromEmail`, `email.SMTPUser`, `email.SMTPPass`, `email.SMTPHost`, `email.SMTPPort` | For Gmail, enable 2-Step Verification and create an [App Password](https://myaccount.google.com/apppasswords). |
| Sign in with Google | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Create an OAuth client ID (Web application) in [Google Cloud Console](https://console.cloud.google.com/apis/credentials) and add `{baseURL}login-google/callback` as an authorized redirect URI. |
| MentalBot | `GROQ_API_KEY`, optional `GROQ_MODEL` | Get a key at [console.groq.com](https://console.groq.com/keys). Defaults to `openai/gpt-oss-20b`. |

---

## Running Tests

```bash
composer test
```

The same checks (composer validation, PHP lint and PHPUnit on PHP 8.1 and 8.2) run on every push and pull request through GitHub Actions.

---

## Screenshots

| Landing page | Login |
|---|---|
| ![Landing page](screenshots/landing-page.png) | ![Login](screenshots/login.png) |

| Diagnosis form | Diagnosis result |
|---|---|
| ![Diagnosis form](screenshots/diagnosis-form1.png) | ![Diagnosis result](screenshots/diagnosis-result1.png) |

| MentalBot | Admin dashboard |
|---|---|
| ![MentalBot](screenshots/mentalbot.png) | ![Admin dashboard](screenshots/admin-dashboard.png) |

<details>
<summary>More screenshots</summary>

**Diagnosis form (continued)**

![Diagnosis form 2](screenshots/diagnosis-form2.png)
![Diagnosis form 3](screenshots/diagnosis-form3.png)

**Diagnosis result (continued)**

![Diagnosis result 2](screenshots/diagnosis-result2.png)

**Knowledge base management: symptoms, conditions and rules**

![Symptoms](screenshots/data-gejala.png)
![Conditions](screenshots/data-penyakit.png)
![Rules](screenshots/data-aturan.png)

</details>

---

## Project Documentation

The project was developed with a documented software engineering process. The documents below are written in Indonesian.

| Document | Contents |
|----------|----------|
| [Final project report](https://drive.google.com/file/d/1FLxjmP1qX4T6F62MKjM7107j5nCck-xi/view?usp=sharing) | Background, problem statement, methodology, implementation and conclusions |
| [Software Requirements Specification (SRS)](https://drive.google.com/file/d/16GuCpCtwc6qgRE_2VGEtaUFvNHT3fEOk/view?usp=sharing) | Functional and non-functional requirements, use cases, constraints |
| [Software Design Document (SDD)](https://drive.google.com/file/d/1rjYgoXvxO-zdoSYCQuAMLWtlqr1OBeCu/view?usp=sharing) | Architecture, ERD, UML diagrams, UI design |
| [Software Test Plan (STP)](https://drive.google.com/file/d/1FjsrCGCnq-Jn878193m4xgQ4-VKBiQYT/view?usp=sharing) | Test strategy, scope, approach and success criteria |
| [Software Test Cases (STC)](https://drive.google.com/file/d/1aLa0iFaV8WickreVYpnPvRmb55Zlkswo/view?usp=sharing) | Test scenarios and steps |
| [Black-box test results](https://drive.google.com/file/d/1hmpmT15nm-wBKSSHGqZbtL_c6Se1mhED/view?usp=sharing) | Functional test results and evaluation |

---

## License

Released under the [MIT License](LICENSE).

Built by [Farhan Maulana](https://github.com/8farhanma).
