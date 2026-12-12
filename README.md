# B-SCAN Connect

A bilingual directory for discovering services at individual locations. The
database connects organizations, places, services, offerings, and approved
assessment revisions. Public search uses only consented, active offerings
and current findings for the same service and place.

## Internship defense

With Docker and the Compose plugin installed, start the defense environment:

```sh
docker compose -f compose.defense.yaml up -d --build --wait
```

Open http://127.0.0.1:8000/ for the visitor directory or
http://127.0.0.1:8000/staff for the staff workspace. The setup creates a separate
MariaDB database, fictional listings and a reviewer account. The username is
`reviewer@example.test`. Read its generated password locally when rehearsing
the staff portion:

```sh
docker compose -f compose.defense.yaml exec -T web cat /defense/reviewer-password
```

For the visitor portion, select Training, then require both a step-free route
and an accessible toilet. The East Branch qualifies. Open its detail page to
read the 4.5-star rating, the audit method and the written arrival details. For
the staff portion, review the same branch, record a new assessment that requires
prior arrangement for the toilet, and check how the public search changes.

Stop the environment with `docker compose -f compose.defense.yaml down`.
The database and local credentials persist. Start it again with the same command.
The first image build needs connectivity. Once the images are cached, start
the existing installation with `docker compose -f compose.defense.yaml up -d --wait`.
The defense services are bound to the local computer and use fictional records.

The public area picker lists Dhaka North and South neighbourhoods and both city
corporations' numbered wards. It also covers upazilas and selected localities
in Dhaka district, Gazipur and Narayanganj. Site editors can use the English
or Bangla area name. The list also includes any additional areas with published
services. The location filter uses the area recorded for each place.

For the guided search, choose **Describe what you need** and try
`আমি আমার ৬ বছরের অন্ধ মেয়েকে স্কুলে ভর্তি করাতে চাই` on the Bangla page.
Choose an area or search all areas, then optionally require Braille instruction.
The fictional East Branch lists ages 5–8 and has an approved Braille finding.
If a browser offers speech recognition, **Speak** fills the same editable text
field. Voice may need internet access and microphone permission. The browser
may send audio to its speech provider. Typed guided search runs locally.

## Portable Windows defense ZIP

Extract the entire Windows defense ZIP and open `Start-BSCAN.cmd`. The window
prints the local website address and reviewer sign-in. Keep it open while
using the website, and press Ctrl+C when finished. The included runtime and
dependencies allow startup offline, using a separate local SQLite database.
The database and credentials stay in the extracted folder across restarts.

The bundle uses PHP's Windows x64 build. If Windows reports a missing Visual C++
runtime DLL, install the Microsoft Visual C++ x64 Redistributable linked from the
[PHP Windows downloads page](https://www.php.net/downloads.php?os=windows&version=8.4).
The Docker defense setup above uses MariaDB.

## Local installation

Use PHP 8.4, Composer and MariaDB 10.11. Copy `.env.example` to `.env`, set the
database connection and run the following commands from the project directory.

```sh
composer install
php artisan key:generate
php artisan migrate
php artisan staff:add reviewer@example.test "Local reviewer" reviewer
php artisan serve --host=127.0.0.1
```

Open the directory at http://127.0.0.1:8000/ and the staff workspace at
http://127.0.0.1:8000/staff. Run `php artisan demo:seed` only against an
empty local database intended for fictional defense data.

## Review and publishing

Create an organization, a place, a service and an offering. Place consent and
an active offering control directory visibility. Verify the public contact,
address, map destination and evidence before publication. Reviewers stage
provider response CSVs privately, select the relevant place and review
publication permission. They then record a place assessment with the approved
rubric version and enter applicable findings for each offering. A review expires
on the date shown. To keep a place out of search, withdraw its publication
permission or archive it. To remove its current rating and feature matches
while keeping the public listing, suspend its approved assessment.

The CSV stage supports the published B-SCAN form, including duplicate
question headers used in different service branches. It keeps the original
answers private, summarizes the primary service and consent, and suggests
step-free and toilet findings for staff review. Reviewers assign ratings from
the authorized rubric and enter only verified findings in public assessments.
Other questions remain available in the private source for assessment.

Enter provider-supplied age limits on the offering record when available.
Guided search excludes explicitly incompatible ages, ranks matching listed
limits first, and flags records with unknown limits. Record Braille instruction
and accessible learning materials as separate findings after review, with a
note when access requires an arrangement.

## Container setup

Set `BSCAN_DB_PASSWORD` and a Laravel-format `BSCAN_APP_KEY` in the environment.
Run `docker compose up -d --build`, then `docker compose exec web php artisan migrate --force`.
Create the first staff account with `docker compose exec web php artisan staff:add`
using the arguments in the native setup. The Compose port is bound to localhost.

## Checks

The workflow in `.github/workflows/checks.yml` runs the HTTP and browser suites
against MariaDB. The same suites accept `BSCAN_TEST_URL` for a running isolated
installation with fixture data. Create a fresh test database for each suite
and use `APP_ENV=testing` with `php artisan demo:seed` and
`php tests/fixture-staff.php`. The suites modify their fixtures.

## Deployment

Serve only `public/` and set `APP_ENV=production`, `APP_DEBUG=false`,
`SESSION_SECURE_COOKIE=true` and `APP_URL` to the HTTPS origin. Keep the
environment file and backups outside the web document root. Set a separate
application key for each environment and retain the production key securely
for recovery of encrypted evidence and correction contacts. The optional
fictional dataset belongs in a separate local database. Run schema migrations
and the browser checks on a staging copy before switching a live release.

## Directory accounts

Use **Sign In** and select **Directory user** or **B-SCAN staff**. Public registration creates a directory account. Existing staff credentials and the staff workspace are shared with the main sign-in page.

Run `php artisan migrate --force` to add the account tables to an existing installation. Keep the installation's database and application key together when backing it up. The portable and Docker launchers run pending migrations automatically.

For a public installation, set `APP_URL` to the HTTPS address visitors use and configure `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, and `MAIL_FROM_ADDRESS`. Set `MAIL_SCHEME=smtps` if your provider requires implicit TLS. Local installs use the private application log for verification and password reset messages by default. Reviewers and administrators can publish community reviews from **Moderate community reviews** in the staff dashboard.
