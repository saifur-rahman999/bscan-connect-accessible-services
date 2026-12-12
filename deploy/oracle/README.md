# Private Oracle Cloud staging

This configuration serves the existing B-SCAN Connect application on a
dedicated VM. Caddy serves only the public directory and gates the whole
site with a tester login. The app, database, and mail settings are separate
from the local Windows installation.

## Oracle resources

- Use an Always Free eligible Linux VM when free capacity is available.
- Point the staging hostname to the VM. Allow inbound TCP 80 and 443 for
  Caddy. Restrict SSH to authorized administrators. MariaDB and PHP-FPM
  only listen inside Compose.
- In OCI Email Delivery, configure the sender domain and approved From
  address. Complete the SPF and DKIM DNS changes and obtain the regional
  SMTP endpoint and scoped SMTP credentials. Use implicit TLS on port 465.
- Keep the filled environment file on the VM and outside the checkout.
  Keep its app key with the staging database backups.

## Start the site

Install Docker Engine and the Compose plugin on the VM. Check out this
deployment branch. Copy `deploy/oracle/staging.env.example` to
`/etc/bscan/staging.env` with owner-only access. Fill the settings, using an
independent Laravel app key and database password. Use
`docker run --rm -it caddy:2 caddy hash-password` to generate the tester
password hash interactively. Do not commit the environment file.

Build and start the database and PHP service before opening the gateway.

```sh
docker compose --env-file /etc/bscan/staging.env -f compose.oracle.yaml up --build -d db app
docker compose --env-file /etc/bscan/staging.env -f compose.oracle.yaml exec -u www-data app php artisan migrate --force
```

For a new, empty staging database intended for fictional listings, run the
local seeder once using a process-level environment override. This does not
change the running application's environment.

```sh
docker compose --env-file /etc/bscan/staging.env -f compose.oracle.yaml exec -u www-data -e APP_ENV=local app php artisan demo:seed
docker compose --env-file /etc/bscan/staging.env -f compose.oracle.yaml up --build -d gateway
```

Create an individual staff account through `php artisan staff:add` if staff
testing is needed. Share only the gateway login with ordinary directory testers.
Verify HTTPS, the gateway access prompt, the catalogue, and verification and
password-reset messages with a designated test inbox before distributing the
link. Check that links use the staging hostname.

The named volumes retain the database, sessions, and TLS state across
restarts. Back up the database separately. Avoid removing the volumes when
restarting or updating the stack.
