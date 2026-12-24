# Utility Businesses
Laravel 13, PHP 8.3, Blade, Alpine CSP, Tailwind 4 and Vite. Local foundation build. Read IMPLEMENTATION_PROGRESS.md before evaluating for deployment.

## Fresh local install
Use PHP with SQLite, Composer 2 and Node 24. From the project root in PowerShell run
```powershell
composer install
Copy-Item .env.example .env
New-Item database/database.sqlite -ItemType File
php artisan key:generate
php artisan migrate --seed
npm ci
npm run build
php artisan serve
```
Keep existing keys and databases when upgrading. Set APP_URL to the exact server origin for signed links. The local log mailer writes verification and reset links into storage/logs/laravel.log. Keep this file private. Configure SMTP before inviting real users.

Create a platform owner using `php artisan platform:create your-address@example.org` with an unused email. Enter the password at the hidden prompt. No default accounts are seeded. Use separate browser profiles to register a business and review it at /platform. Verification is required before approval. Approval opens a 14-day workspace trial.

See ARCHITECTURE.md, DATABASE_DESIGN.md, MULTI_TENANCY.md, SECURITY.md, DYNAMIC_ENGINE.md, API_DOCUMENTATION.md, TESTING.md, PERFORMANCE.md and DEPLOYMENT.md.

## Media
Use App\Services\CompressedImages for every image upload. Only the re-encoded WebP is persisted. Require GD with WebP support and enable EXIF for JPEG orientation. JPG, PNG and WebP inputs are limited to 8 MiB, 16 million pixels and 10,000 pixels per side. Logos are capped at 400 px and 64 KiB. Product photos are capped at 1200 px and covers at 1440 px, both with a 240 KiB ceiling. The encoder reduces quality and dimensions as needed. Keep originals separately if you need print quality.
Super Admin manages blog articles at /platform/posts. Approved owners open Products from their workspace. The catalog supports adding products and defining custom fields.

## Local market installation
On this workstation use http://127.0.0.1:8018/login with Laragon MySQL running. If the PHP server is stopped, start it with php artisan serve --host=127.0.0.1 --port=8018. The local database is utility_businesses. See LOCAL_TEST_REPORT.md and LOCAL_LOGIN_DIRECTORY.md. Never run migrate:fresh on it. Do not publish the fixture database, local environment files, reports or demo sign-ins. The original SQLite file was preserved.

## Owner invoices
Open the workspace and select Invoices. Edit the business profile before issuing to set the logo, name, phone, address, contact email and footer. Use New invoice to add catalog items or custom descriptions. Verify unit prices. The catalog price suggestion uses the first active amount field. Printing uses the browser print dialog. Invoices are final and do not post stock or financial entries.
