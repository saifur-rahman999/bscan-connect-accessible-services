# B-SCAN Connect on EthioDeploy Free

Create one Free project with `deployment/ethiodeploy-staging` as its project
branch. Use the private GitHub repository and grant the EthioDeploy GitHub
App access only to that repository. The project branch serves the staging
site. It does not use a separate branch preview.

Before starting the app, attach the free MySQL or PostgreSQL add-on and keep
its injected `DB_CONNECTION` and `DB_URL`. Use a new database for the fictional
catalogue. Set the health check path to `/up` and the Start command to
`php deploy/ethiodeploy/prepare.php && ethiodeploy-start`. Keep the default
Laravel build. The startup script runs pending migrations and seeds the
fictional catalogue only when the database is empty.

Set these runtime values in the project dashboard:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<project-slug>.ethiodeploy.app
APP_KEY=<unique Laravel base64 app key>
BSCAN_TESTER_PASSWORD=<unique password of at least 16 characters>
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
LOG_CHANNEL=stderr
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=<authenticated SMTP endpoint>
MAIL_PORT=465
MAIL_USERNAME=<SMTP username>
MAIL_PASSWORD=<SMTP password>
MAIL_FROM_ADDRESS=<verified sender>
```

Keep the app key across deployments and enter secrets only in the project
dashboard. The website tester login is `tester` with the password above.
Member and staff login use their own separate credentials. Use a mail
provider whose verified sender and TLS SMTP port work from the service.
Before sharing the link, confirm the anonymous request is challenged and
test signup verification and password reset with a designated inbox.
