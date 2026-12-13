# B-SCAN Connect on Vercel Hobby

Use the private repository's `deployment/vercel-staging` branch. Deploy the
tracked source with the Vercel CLI and decline Git repository integration.
This branch serves the fictional catalogue behind a separate tester login.

Use a free Neon PostgreSQL database. The Vercel integration supplies
`DATABASE_URL` for requests and `DATABASE_URL_UNPOOLED` for initialization.
Set `DB_POOLED=true` with this integration so Laravel uses pooled-connection
compatible query preparation. The container maps `PGHOST_UNPOOLED` to
`DB_DIRECT_HOST` for Laravel's direct endpoint.
For a manual connection, set the TLS-enabled direct DSN as `DB_URL`. If
manually setting a pooled DSN for `DB_URL`, also set a direct DSN as
`BSCAN_MIGRATION_DB_URL` so the initializer can use a session-level lock.
The container runs pending migrations and seeds an empty staging catalogue
before serving requests. It uses the database for sessions and cache.

Set these Vercel project variables for the deployment environment:

```dotenv
APP_URL=https://<project>.vercel.app
APP_KEY=<unique Laravel base64 key>
BSCAN_TESTER_PASSWORD=<unique password of at least 16 characters>
DB_URL=<TLS-enabled Neon DSN>
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=<verified SMTP relay>
MAIL_PORT=465
MAIL_USERNAME=<SMTP username>
MAIL_PASSWORD=<SMTP password>
MAIL_FROM_ADDRESS=<verified sender>
```

Keep the app key and database persistent across releases. Store secrets using
Vercel environment variables. Use a temporary clean export of the reviewed
commit for the CLI upload so local settings and databases stay private.

Before sharing the stable HTTPS deployment alias, check `/up`, confirm
`/en` and `/bn` both require the tester login, and verify the fictional
catalogue. The tester username is `tester`. The app's member and staff
sign-ins use their own credentials. Confirm that verification and reset
messages reach a designated test inbox and link to the HTTPS alias.
