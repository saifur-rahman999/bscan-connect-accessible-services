# B-SCAN Connect on HelioHost Johnny

Use the Johnny release ZIP from GitHub Actions with the account owner's
HelioHost Plesk dashboard. The ZIP includes locked production dependencies
and leaves the local Windows catalogue database and settings on the original
machine. The staging database contains fictional listings and separate test
accounts.

## Prepare the account

1. Select PHP 8.4 in Plesk if available. Check that the web runtime and
   Laravel Toolkit both use a supported PHP version with PDO MySQL,
   mbstring, intl, and the Laravel-required extensions. The ZIP is built
   with PHP 8.4.
2. Enable a valid Let's Encrypt certificate and redirect HTTP to HTTPS.
   Create a dedicated MariaDB database and a user scoped to it. Set the
   database host and port from Plesk and leave remote database access disabled.
3. In the hosting subscription, set the document root to
   `httpdocs/bscan/public`. Use Plesk Password-Protected Directories to
   protect `/` relative to that document root with a separate tester login
   before making the app available. Verify an anonymous request to `/en`
   gets an authentication challenge.

## Install the release

1. Extract the ZIP in `httpdocs` so the entry point is
   `httpdocs/bscan/public/index.php`. In Plesk Laravel Toolkit, scan for
   the existing app. The dependencies and static assets are already built.
2. Copy `johnny.env.example` to `httpdocs/bscan/.env`, restrict its file
   permissions, then set the HTTPS origin and Plesk database credentials.
   Keep production mode and secure cookies enabled.
3. Run the Artisan tasks below from the Toolkit. Generate the key only on
   the first install. Run the demo seed only for the new, empty staging
   database. The CLI environment option applies to the seed invocation.

   ```text
   key:generate --force
   migrate --force
   demo:seed --env=local
   ```

   Confirm the English and Bangla catalogues load over HTTPS. Confirm
   `/.env` and `/composer.json` return 404 even after tester sign-in.
   For future updates keep the existing `.env`, app key, and database,
   run pending migrations, and clear cached configuration if needed.

## Enable and verify email

1. Create a dedicated mailbox such as `accounts@<staging-subdomain>` in Plesk.
   Use the authenticated outgoing server hostname and TLS port shown in
   its mail settings. The example is for implicit TLS on port 465. Use
   the full mailbox address for both the SMTP username and From address.
2. Check the sender's SPF and DKIM DNS records. Store the mailbox password
   in the private `.env` on the host. Run `config:clear` after changes.
3. Create an account using a designated test inbox. Open its verification
   link, sign out, request a password reset, and sign in with the new password.
   Both email links should use the staging HTTPS hostname. Confirm delivery
   before distributing the link and tester login.

Keep a private backup of the staging database and its corresponding app key.
