# MyNFC-Scan

CampusGuard manages student vehicles, parking stickers, and fines. Staff can scan and write NFC tags from a supported phone.

## Local development on Windows

Extract the project into its own folder. Open PowerShell in the folder containing `artisan` and run:

~~~powershell
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\development.ps1 -Action Setup
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\development.ps1 -Action Serve
~~~

Open <http://127.0.0.1:8000>. Setup downloads and verifies PHP 8.5, Composer 2, and Node.js 24 into `.tools`. The app uses Laravel 13, Vite, and an SQLite file for a fresh local setup. Setup needs internet access and the [Microsoft Visual C++ x64 runtime](https://learn.microsoft.com/en-us/cpp/windows/latest-supported-vc-redist).

Create a student with the registration page. To create a staff login, run:

~~~powershell
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\development.ps1 -Action Staff
~~~

The staff command prompts for a new password without placing it on the command line. Use synthetic data for local testing.

Run the dependency audits and test suite with:

~~~powershell
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\development.ps1 -Action Verify
~~~

The included `composer.lock` and `package-lock.json` pin the verified dependencies. Use `composer install` and `npm ci` for reproducible installs. Treat audit failures as unresolved until the affected package is updated or replaced.

### Manual setup

With standalone PHP 8.5 or later, Composer 2, and Node.js 24 on PATH, run `composer install`, `npm install` (or `npm ci` when the lockfile exists), and `npm run build`. Enable the PHP extensions `curl`, `fileinfo`, `mbstring`, `openssl`, `pdo_sqlite`, and `zip`. Enable `pdo_mysql` if you use MySQL.

For a new local database only, copy `.env.example` to `.env`, create an empty `database/database.sqlite` file, then run `php artisan key:generate`, `php artisan migrate`, and `php artisan serve --host=127.0.0.1`. The setup script skips database initialization when an existing `.env` is present.

## Existing MySQL deployments

Test the upgrade against a restored copy of the production database before deploying. A standalone [MySQL 8.4 LTS instance](https://dev.mysql.com/doc/refman/8.4/en/mysql-releases.html) can replace the database service from an old bundled stack. Keep the existing server up until the restored copy has passed migration and workflow checks.

- Set `DB_CONNECTION=mysql` and the restored database connection settings in the environment. Inspect `php artisan migrate:status` before running any migrations. The alignment migration expects the current plural-table schema (`users`, `vehicles`, `stickers`, `fines`, and `fine_status`). If historical tables are singular or the migration history is missing, map and test those records before applying the upgrade.
- Replace any deployed database credentials or app key copied from the old committed environment example. Schedule app key rotation with a review of encrypted data and session impact. Treat values previously published in Git history as exposed.
- Use `APP_ENV=production`, `APP_DEBUG=false`, and an HTTPS `APP_URL`. Set `TRUSTED_PROXIES` to the known proxy addresses if TLS terminates upstream. Configure the production mailer for password resets. Student self-registration is off by default in production because a self-entered matric number does not verify enrollment.
- Point the web server document root at `public/`. Run the Laravel scheduler if you rely on periodic fine-status synchronization. The development server is for local use.

## NFC hardware

Test scanning and writing in Chrome on an NFC-enabled Android phone over a trusted HTTPS origin. The local desktop app can still be used to check the manual fine workflow. See [Chrome Web NFC requirements](https://developer.chrome.com/docs/capabilities/nfc).
