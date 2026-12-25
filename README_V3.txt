SFCMS V3 - XAMPP + MySQL application with read-only eSSL SQL Server / Oracle connector

IMPORTANT
- This is an upgrade package based on the SFCMS V2 project.
- Keep a full backup of your existing SFCMS folder and MySQL database before replacing files.
- V3 does NOT connect to biometric devices directly. It reads records already stored by eSSL in SQL Server or Oracle.
- V3 does not write to, update, or delete eSSL database records.
- The eSSL connection must use a dedicated READ-ONLY database account.
- Student identity: eSSL DeviceLogs.UserId = SFCMS students.student_id.
- DeviceId must be mapped manually to a campus in SFCMS.

INSTALL
1. Stop Apache and make a backup of C:\xampp\htdocs\SFCMS and the student_food_management MySQL database.
2. Extract this ZIP. Copy the contents of SFCMS_XAMPP_V3 into C:\xampp\htdocs\SFCMS, replacing the V2 files. Keep your MySQL database.
3. Open http://localhost:8080/SFCMS/setup.php once. It creates any missing SFCMS tables and keeps existing rows. Run setup again after installing an update that adds a database column.
4. Copy essl.local.sample.php to essl.local.php.
5. Edit essl.local.php:
   - ESSL_ENABLED = true
   - ESSL_DRIVER = 'sqlsrv' OR 'oracle'
   - Enter host, port, database/service, read-only user and password.
   - Confirm schema/table/column names.
6. Install the matching PHP driver:
   - SQL Server: Microsoft ODBC Driver + PHP PDO_SQLSRV extension.
   - Oracle: Oracle Instant Client + PHP PDO_OCI extension.
   Check phpinfo() for pdo_sqlsrv or pdo_oci. Restart Apache after enabling the extension.
7. Login, open eSSL Integration, and test the connection.
8. Open Device Mapping and map every DeviceId to the correct campus.
9. Verify students and meal windows. Sync ONE DAY first.
10. Compare the imported rows with the eSSL source data before enabling routine sync.

PRODUCTION DEPLOYMENT GATE
- Do not publish the XAMPP development server directly to the internet. Deploy behind a maintained HTTPS web server and firewall; configure TLS so PHP detects HTTPS and secure session cookies are enabled.
- Set SFCMS_ENV=production and SFCMS_DB_HOST, SFCMS_DB_NAME, SFCMS_DB_USER and SFCMS_DB_PASS in the Apache service environment. Keep those values in server configuration outside htdocs, never in source control or .htaccess. Production refuses the MySQL root account and missing credentials.
- Create a dedicated MySQL account for this application. Grant only SELECT, INSERT and UPDATE on the application database to the runtime account. Apply schema/index migrations separately with an authorized DBA account.
- When deploying this user-access update in production, have the DBA add `access_profile VARCHAR(32) NOT NULL DEFAULT 'all'` to `app_users` if the column is missing. Development installations can apply this migration by running setup.php.
- Set SFCMS_ESSL_CONFIG to an absolute path outside the web root. Move the current eSSL settings there and rotate the eSSL database password before production because credentials have been stored in the project directory. Use a read-only source account.
- The setup and demo-data endpoints return 404 in production. Existing accounts are retained; change the initial/admin password from Account Security before allowing normal use. New passwords must contain at least 14 characters. Never use the former documented default password.
- Back up and test restore of both MySQL and eSSL configuration. Campus admins are limited to their assigned campus, management accounts are read-only, and system-wide configuration/sync requires a super admin. Review these permissions before onboarding users.
- Super admins can create accounts and set their menu access under User Management. The "Dashboard & Reports only" profile hides and blocks all other application pages; new accounts default to that profile and the management role.
- Restrict network access and monitor authentication failures. Add server-side login rate limiting and centralized audit logging before handling sensitive production workloads.
- The report returns at most 3,000 rows. Student ID filtering is an exact match for predictable indexed lookup. For larger exports, add server-side pagination or a queued export rather than raising the browser row limit.

LOGIN
Use the existing provisioned account and immediately rotate its password under Account Security. setup.php no longer creates a known default password. For a fresh development database, set SFCMS_INITIAL_ADMIN_PASSWORD to a strong password of at least 14 characters before running setup.php; production accounts must be provisioned by an authorized administrator.
Use an existing authorized account. Do not rely on any documented default credentials.
IMPORTANT DATABASE NOTES
- The screenshots supplied earlier show SQL Server table dbo.DeviceLogs with columns DeviceLogId, DeviceId, UserId, LogDate. The sample connector defaults to those names.
- The actual Oracle schema/table/column names must be confirmed by the Oracle DBA. Oracle identifiers are commonly uppercase; adjust ESSL_SCHEMA and the column/table names in essl.local.php.
- Oracle support requires PDO_OCI. If the installed XAMPP PHP build does not have a compatible PDO_OCI extension, use SQL Server as the eSSL source or install a compatible PHP/Oracle client combination.
- This starter connector queries DeviceLogs only. It does not assume Employees or AttendanceLogs contain student master data.
- The current sync is manual/date-range based. Scheduled automatic sync can be added after the first verified test.
- Meal matching uses the four configured SFCMS meal windows. A punch is counted only if it falls within one window.
- Duplicate prevention is based on source_name + source_record_id in punch_imports and student + meal + date in food_transactions.
- Device mapping is essential for campus-wise reports. Unmapped device punches are imported but not counted in campus meal totals.

SECURITY
- Do not expose SQL Server/Oracle ports to the public internet.
- Prefer private LAN/VPN connectivity from the XAMPP server to the eSSL database.
- Never paste database passwords into chat or screenshots.
- Keep the external eSSL configuration file outside the web root and restrict filesystem access to the web-server service account.





