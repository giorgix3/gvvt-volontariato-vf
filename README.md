# GVVT Volontariato

Web portal for tracking volunteer hours for [GVVT](https://gvvt.ch) members, powered by the [Vereinsflieger](https://vereinsflieger.de) REST API.

## What it does

- Members log in with their Vereinsflieger credentials
- The portal fetches their volunteer work-hours for the selected year
- Hours are grouped by status: **accepted**, **pending**, and **rejected**
- A running total is shown against the mandatory yearly contribution (Fr. 600.-)
- Admin users (configurable via `VF_ADMIN_UIDS`) can view an overview of all members

## Requirements

- PHP 8.3+
- Composer
- A web host with FTP access and `mod_rewrite` enabled

## Local setup

```bash
git clone https://github.com/giorgix3/gvvt-volontariato-vf.git
cd gvvt-volontariato-vf
composer install
cp .env.example .env   # fill in your values
```

Then point your local web server root at the repo folder and open `index.php`.

## Environment variables

Copy `.env.example` to `.env` and fill in the values. **Never commit `.env`.**

| Variable | Description |
|---|---|
| `VF_BASE_URL` | Vereinsflieger REST API base URL |
| `VF_APP_KEY` | Vereinsflieger application key |
| `VF_CID` | Club ID |
| `VF_ADMIN_UIDS` | Comma-separated UIDs with access to the members overview |
| `APP_MANDATORY_VALUE` | Mandatory volunteer value in CHF (e.g. `600`) |
| `APP_ENV` | `production` or `development` |

## Deployment

Pushing to `main` triggers the GitHub Actions workflow (`.github/workflows/deploy.yml`), which:

1. Installs Composer dependencies (no-dev)
2. Writes a `.env` file from GitHub repository secrets
3. Uploads all files to the configured FTP server

Required GitHub secrets: `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `FTP_REMOTE_DIR`, `VF_BASE_URL`, `VF_APP_KEY`, `VF_CID`, `VF_ADMIN_UIDS`, `APP_MANDATORY_VALUE`.

## Structure

```
├── .env.example            Environment variable template
├── .github/workflows/      GitHub Actions deploy workflow
├── .htaccess               Security rules (blocks .env, composer files)
├── composer.json
├── bootstrap.php           Autoloader + dotenv initialisation
├── index.php               Login page
├── dashboard.php           Personal hours view
├── overview.php            All-members view (admin only)
├── logout.php              Session teardown
├── templates/              HTML view partials
├── config/app.php          Runtime configuration
└── src/                    PHP 8.3 source classes
    ├── VereinsfliegerClient.php
    ├── WorkHourService.php
    ├── WorkHourRecord.php
    └── WorkHourStatus.php
```
