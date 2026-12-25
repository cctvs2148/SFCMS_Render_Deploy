# SFCMS – Render deployment preparation

## Important architecture decision

This package is prepared for a Render PHP/Apache Docker web service. It does **not** directly connect to the office-LAN eSSL SQL Server. The eSSL connector is disabled by default on Render. Do not expose SQL Server port 1433 to the public internet. A separate authenticated LAN-to-cloud sync bridge is required before eSSL sync can be enabled from the hosted application.

The existing ProFreeHost free MySQL database is **not suitable as the remote database for Render**: ProFreeHost's administrator states that free-hosting MySQL accepts connections only from PHP scripts hosted on ProFreeHost or its phpMyAdmin. You must either:
1. move the SFCMS MySQL database to a provider that explicitly allows remote connections (preferred for keeping Render), or
2. keep both PHP and MySQL on ProFreeHost (then Render is unnecessary).

Do not deploy the Render app with the ProFreeHost free MySQL host and expect it to connect. It will likely fail with a network/host access error.

## Files added/changed
- `Dockerfile`: PHP 8.2 + Apache + PDO MySQL, listens on Render's `$PORT`.
- `docker/`: Apache vhost and Render startup script.
- `config.php`: production requires Render environment variables; no hard-coded DB password; eSSL is off unless an external config file is deliberately provided.
- `.gitignore`, `.dockerignore`: exclude local secrets and database exports.
- `health.php`: Render health-check endpoint.
- `essl.local.sample.php`: disabled template only.

## Before publishing to GitHub
1. Rotate the MySQL password that was included in the previously uploaded ZIP.
2. Rotate the eSSL SQL Server password if the bundled credential was real; use a dedicated read-only SQL account.
3. Confirm the application admin password is strong and unique. Change it before public launch.
4. Keep SQL dumps, `.env` files, and real `essl.local.php` files out of GitHub.

## Render service settings
- New → Web Service → connect the private GitHub repository.
- Runtime/language: Docker.
- Dockerfile path: `./Dockerfile`.
- Health check path: `/health.php`.
- Start command: leave blank (Dockerfile CMD starts Apache).
- Plan: Free for testing only; it sleeps after 15 minutes idle and has an ephemeral filesystem.

## Required environment variables
Set these in Render → service → Environment. Do not commit them to GitHub.
- `SFCMS_ENV` = `production`
- `SFCMS_DB_HOST` = host of the NEW remote-accessible MySQL service
- `SFCMS_DB_NAME` = imported SFCMS database name
- `SFCMS_DB_USER` = dedicated non-root application DB user
- `SFCMS_DB_PASS` = newly rotated database password

Do not set `SFCMS_ESSL_CONFIG` yet. eSSL is on the office LAN and cannot be reached directly by a public Render service without a carefully designed secure network bridge.

## Database migration
1. Export the current ProFreeHost database using phpMyAdmin (SQL format) and keep the export private.
2. Create a MySQL database on a provider that allows remote connections from Render, and import the SQL dump.
3. Create a dedicated application user with only the required runtime privileges. Apply schema changes with a separate admin/migration account.
4. Add the new DB connection details to Render environment variables.
5. Deploy and test login, dashboard, students, campus filters, reports, CSV export, and user permissions.
6. Keep the old ProFreeHost database unchanged as a rollback copy until the new deployment is verified.

## eSSL LAN integration – later phase
Do not set `ESSL_HOST` to `127.0.0.1` on Render; that means the Render container itself. Do not open SQL Server 1433 to the public internet. Implement a small authenticated sync agent on an office PC/server that can access the eSSL SQL Server locally and securely sends only required punch records to a protected SFCMS endpoint. Add authentication, replay protection, strict date/row limits, audit logging, and idempotent import before enabling it.

## Notes
- `setup.php` is disabled automatically in production. Do not expose it in development or production.
- Render free web services sleep after 15 minutes of inactivity and local files are ephemeral. Do not store uploads or persistent data in the container filesystem.
- The package has not been connected to a live database or deployed to Render. Test in staging before production use.
