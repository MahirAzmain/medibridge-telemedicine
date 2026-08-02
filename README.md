# MediBridge

MediBridge is a Laravel 12 telemedicine starter for Bangladesh. It includes a responsive public site, patient and doctor accounts, doctor verification, booking, transparent BDT fee calculation, official SSLCOMMERZ checkout and validation, an idempotent accounting ledger, reviewed doctor payouts, and Google Calendar-created Meet consultations.

## What is included

- Patient, doctor, and administrator roles
- Verified doctor directory with specialty search
- Appointment booking and conflict checks
- Server-calculated doctor and platform fees
- SSLCOMMERZ demo, official sandbox, and live gateway modes
- Order Validation API and IPN handling before an appointment is credited
- Idempotent patient-payment, doctor-earning, and platform-fee ledger entries
- Doctor wallet balance and reviewed bKash, Nagad, or bank payout requests
- Google OAuth connection for a clinic-owned Calendar account
- Calendar events, Meet links, and patient/doctor invitations after verified payment
- Participant-only appointment URLs with time-gated Meet redirects
- Mobile-first Blade interface and seeded demo data
- Feature tests for booking, fee integrity, payments, Meet generation, and authorization

## Local setup

Requirements: PHP 8.2+, Composer, Node.js 20+, and SQLite.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000`.

Demo credentials (password: `password`):

- Patient: `patient@medibridge.test`
- Doctor: `doctor@medibridge.test`
- Admin: `admin@medibridge.test`

Run verification with:

```bash
php artisan test
vendor/bin/pint --test
npm run build
```

## Google Calendar and Meet setup

Meet links are created through the Google Calendar API; the application does not embed a public video provider. The clinic connects one Google account, and that account becomes the organizer of generated consultation events.

1. Create or select a project in Google Cloud Console.
2. Enable **Google Calendar API**.
3. Configure the OAuth consent screen. While the app is in testing, add the clinic account as a test user.
4. Create an OAuth client with application type **Web application**.
5. Add the exact callback URL as an authorized redirect URI. For local development, use `http://127.0.0.1:8000/admin/integrations/google/callback`. For a deployment, use `https://your-domain.example/admin/integrations/google/callback`.
6. Add the credentials to the application:

```dotenv
GOOGLE_CLIENT_ID=your_client_id.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=your_client_secret
GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/admin/integrations/google/callback
GOOGLE_CALENDAR_ID=primary
```

7. Sign in as an administrator, open **Admin operations**, and select **Connect Google**. Approve Calendar event access with the account that should own consultation meetings.

After a payment is validated, MediBridge inserts a Calendar event with `conferenceDataVersion=1`, requests a `hangoutsMeet` conference, and invites the patient and doctor. Google may initially return conference creation as pending; the admin queue can retry the stored event without creating a duplicate.

Google refresh and access tokens are encrypted with Laravel's application key. Keep `APP_KEY` stable and secret—changing it makes stored tokens unreadable. Never commit real Google credentials.

## Official SSLCOMMERZ sandbox setup

Local development defaults to the built-in simulator and never collects real payment details:

```dotenv
SSLCOMMERZ_MODE=demo
```

For the official SSLCOMMERZ sandbox, obtain sandbox merchant credentials and use:

```dotenv
SSLCOMMERZ_MODE=sandbox
SSLCOMMERZ_STORE_ID=your_sandbox_store_id
SSLCOMMERZ_STORE_PASSWORD=your_sandbox_store_password
```

Sandbox mode uses SSLCOMMERZ's official v4 session endpoint and Order Validation API on `sandbox.sslcommerz.com`. Set `APP_URL` to a publicly reachable HTTPS deployment so SSLCOMMERZ can call the success, failure, cancellation, and IPN routes. The IPN listener is:

```text
https://your-domain.example/payments/sslcommerz/ipn
```

For production payments, use separate live credentials and set:

```dotenv
SSLCOMMERZ_MODE=live
```

The application does not trust the browser return alone. It calls [SSLCOMMERZ's Order Validation API](https://developer.sslcommerz.com/doc/v4/), checks transaction ID, amount, currency, validation status, and risk level, then posts ledger entries in one database transaction. Repeated IPN and success callbacks do not credit the doctor twice.

SSLCOMMERZ settles patient payments to the merchant account. Doctor payouts are intentionally separate reviewed requests: an administrator marks one paid only after completing the bKash, Nagad, or bank transfer externally. This project does not claim that SSLCOMMERZ automatically splits funds between the platform and doctor.

## Free hobby deployment on Render and Neon

The included `Dockerfile` and `render.yaml` deploy the Laravel application to a free Render Docker web service. A free Neon PostgreSQL project keeps database data independent of Render's ephemeral web container.

1. Push this repository to GitHub.
2. Create a free Neon PostgreSQL project and copy its pooled connection string with `sslmode=require`.
3. In Render, create a Blueprint from the repository's `render.yaml`.
4. Enter the generated Laravel application key and Neon connection string when Render prompts for `APP_KEY` and `DB_URL`.

The Blueprint supplies these non-secret settings:

```dotenv
APP_NAME=MediBridge
APP_ENV=production
APP_DEBUG=false
APP_URL=https://medibridge-mahir.onrender.com
APP_KEY=base64:paste-output-from-php-artisan-key-generate-show
APP_TIMEZONE=Asia/Dhaka
LOG_CHANNEL=stderr
DB_CONNECTION=pgsql
DB_URL=postgresql://copy-the-neon-pooled-connection-string?sslmode=require
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
CACHE_STORE=database
QUEUE_CONNECTION=database
SSLCOMMERZ_MODE=demo
SEED_DEMO=true
PORT=10000
```

Generate an application key locally with `php artisan key:generate --show`. `SEED_DEMO=true` is useful for a portfolio deployment. Before enabling the external integrations, add the deployed values through Render's environment settings:

```dotenv
SSLCOMMERZ_MODE=sandbox
SSLCOMMERZ_STORE_ID=your_sandbox_store_id
SSLCOMMERZ_STORE_PASSWORD=your_sandbox_store_password
GOOGLE_CLIENT_ID=your_client_id.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=your_client_secret
GOOGLE_REDIRECT_URI=https://medibridge-mahir.onrender.com/admin/integrations/google/callback
GOOGLE_CALENDAR_ID=primary
```

Add the deployed Google callback URL to the OAuth client's authorized redirect URIs before connecting the account. For non-demo use set `SEED_DEMO=false`, deploy, and create the first administrator using a secure operational console:

```bash
php artisan medibridge:create-admin admin@example.com
```

The container runs migrations during startup. Neon persists independently of the free web container. Render's free web service sleeps after inactivity and can take about a minute to wake. Neon Free and Render Free are intended for demos and have usage limits.

## Production warning

Free tiers are suitable for demos, not dependable healthcare operations or storage of real medical records. Before serving real patients, use persistent backups, monitoring, transactional email/SMS, a privacy and security review, local legal and clinical-compliance advice, a support process, and a runtime without free-tier suspension or scale-to-zero delays. Review Google's OAuth app publishing requirements and your Google account's Meet/Calendar capabilities before launch.
