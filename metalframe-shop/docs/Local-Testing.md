# BLKBOX Print LLC — Local testing guide

Use this guide on each Windows computer with the current project and a full **PostgreSQL custom-format archive through migration 008**. Begin after obtaining the code and backup. These instructions cover local testing, including the admin packing slip. They do not create a backup or push code.

## What Denzel provides once

- The matching project version, including the blank `metalframe-shop/.env.example` from the setup ZIP, `database/setup`, `database/migrations`, `scripts`, the new admin packing page and the full `public/assets` directory.
- A trusted full schema-and-data archive with owners, privileges, functions, sequences, schemas and triggers preserved. Use a sanitized test copy. Keep the backup private and outside the web root. Confirm which version the backup contains. The packing slip uses existing functions from the 007 database.
- Fresh disposable test pictures. A database backup stores file references. It does **not** contain the uploaded images. For older thumbnails, copy only permitted test images to the private folder with their original filenames. The simpler test is a new customer, upload and order.
- Give each person this guide. Each teammate supplies their own PostgreSQL passwords, admin login, MFA key, authenticator and sandbox app. Keep the real .env, payment secret, recovery codes and private customer files out of Git and group chat.

## 1. Choose the local environment

Use PostgreSQL 17 with pgAdmin and command-line tools, XAMPP with PHP 8.2, a current browser, PowerShell and an authenticator app with automatic time enabled. The rehearsed combination used PostgreSQL 17.11 and PHP 8.2.12. Use compatible PostgreSQL tools for the supplied archive. The shell commands assume the standard installation paths.

Open Windows PowerShell. Set these variables in every new window used for setup.

```powershell
$shop = 'C:\xampp\htdocs\BlkBoxPrintLLC\metalframe-shop'
$php = 'C:\xampp\php\php.exe'
$pg = 'C:\Program Files\PostgreSQL\17\bin'
Set-Location -LiteralPath $shop
& $php -v
& $php --ini
& $php -m | Select-String 'pdo_pgsql|mbstring|openssl|curl|fileinfo'
& "$pg\pg_isready.exe" -h 127.0.0.1 -p 5432
```

If PHP extensions are absent, open the loaded php.ini and enable the corresponding extension lines. Restart Apache after changes. Start the PostgreSQL Windows service. pgAdmin is only an administration tool and can be closed once setup is finished. MySQL is unused.

**Choose one server option.** Keep Apache stopped while configuring it if it currently exposes the entire htdocs directory.

- **A. Match Denzel’s Apache setup.** If this is a dedicated demo XAMPP installation, save a copy of `C:\xampp\apache\conf\httpd.conf`. Change the existing DocumentRoot and the matching htdocs Directory path to the public directory shown below. Preserve the closing Directory tag and existing unrelated settings. This affects other localhost projects. If you have other projects, use option B instead.

```apache
DocumentRoot "C:/xampp/htdocs/BlkBoxPrintLLC/metalframe-shop/public"
<Directory "C:/xampp/htdocs/BlkBoxPrintLLC/metalframe-shop/public">
    Options FollowSymLinks
    AllowOverride All
    Require local
</Directory>
```

Run `& 'C:\xampp\apache\bin\httpd.exe' -t`. Once the result is Syntax OK, start Apache. Use [the shop](http://localhost/product.php). Leave APP_URL as http://localhost. Check that the old long project URL is no longer used. If an existing virtual host overrides the document root, correct its public path or use option B.

- **B. Isolated development server.** Keep Apache stopped or place the checkout outside htdocs, for example under C:\Projects, and adjust $shop. In a second PowerShell window, set the three variables above and change to $shop. Launch this process and leave it running during testing.

```powershell
& $php -d upload_max_filesize=10M -d post_max_size=12M -d display_errors=0 -S 127.0.0.1:8000 -t public
```

Use http://127.0.0.1:8000/product.php and set APP_URL to http://127.0.0.1:8000. Stay on that same host for all logins. No separate JavaScript build is required.

## 2. Create the local PostgreSQL roles

Use an authorized installation administrator such as the local postgres account **only for provisioning and restore**. The website uses restricted accounts. All roles are local to the PostgreSQL installation, so a database archive alone does not create them.

1. In pgAdmin, connect as the installation administrator. Open the Query Tool for postgres. Open `database/setup/01_local_roles.sql` from the shop. Run the entire file with F5. It includes role_worker and web_worker. On an existing shared installation, review role names and existing memberships first. Changing these passwords affects other local databases using the same roles.
2. In PowerShell, open the PostgreSQL terminal using the command below. Enter your installation administrator password.

```powershell
& "$pg\psql.exe" -X -h 127.0.0.1 -p 5432 -U postgres -d postgres -W
```

3. At the postgres prompt run these [psql password commands](https://www.postgresql.org/docs/17/app-psql.html) one at a time. Supply each new password twice. Use separate strong values and store them in a password manager. Run these only for new roles or accounts you intend to reset. Exit with the last line.

```text
\password metalframe_maintenance
\password web_customer
\password web_auth
\password web_admin
\password web_worker
\password report_user
\q
```

The owner and group roles use NOLOGIN. Do not set application passwords for them. The teammate’s web_admin password is the PHP database password. The administrator's website password is chosen separately in step 7.

## 3. Restore a clean copy

If that computer already has a verified matching copy, skip the restore and continue to verification. Never restore on top of an existing project database. If blkbox_db is taken, use a fresh name such as blkbox_test throughout the following steps and in .env.

1. In pgAdmin as the installation administrator, open the postgres Query Tool. Run this single statement outside a transaction.

```sql
CREATE DATABASE blkbox_db OWNER metalframe_owner ENCODING 'UTF8' TEMPLATE template0;
```

2. In PowerShell, set the archive path to the file actually received. Confirm it exists and inspect the archive listing. A plain SQL script requires a different import route. Use only a trusted archive.

```powershell
$archive = 'C:\setup\blkbox_latest.dump'
Test-Path -LiteralPath $archive
& "$pg\pg_restore.exe" --list $archive | Select-Object -First 18
```

3. Use [pg_restore](https://www.postgresql.org/docs/17/app-pgrestore.html) to load the existing empty database. Keep ownership and grants. Do not add options to clean, create a second database or skip ACLs.

```powershell
& "$pg\pg_restore.exe" -h 127.0.0.1 -p 5432 -U postgres -W -d blkbox_db --single-transaction --exit-on-error $archive
if ($LASTEXITCODE -ne 0) { throw 'Restore failed. Resolve the first error before continuing.' }
```

4. In pgAdmin, open a **new Query Tool on the restored database** as the provisioning user. Run both checks.

```sql
SELECT current_database(), session_user, current_user;
SELECT EXISTS (SELECT FROM pg_constraint WHERE conrelid=to_regclass('public.orders')
               AND conname='shipped_with_numeric_tracking') AS numeric_tracking_008,
       to_regprocedure('public.fn_audit_history(text,integer)') AS audit_007,
       to_regprocedure('public.fn_my_orders(integer,integer,integer)') AS orders_006,
       to_regclass('public.payment') AS payment_005;
```

Expect true for numeric_tracking_008 and three non-null results. With a complete archive, skip migrations 001–008, demo generation, the old schema file and any old admin password SQL. If the backup is through 007 and numeric_tracking_008 is false, follow step 4 and run database/migrations/008_numeric_tracking.sql once as metalframe_maintenance. If the backup is through 006 only, run 007 first and then 008. Check the results again before continuing. For earlier or uncertain versions, obtain a matching full archive. Replaying migrations over an existing schema can produce “already exists” errors.

5. As the provisioning user connected to the restored copy, run the entire `database/setup/02_verify_restore.sql`. This limits database connections to project roles and checks ownership, required routines and permissions. Expect a result with database name, orders, historical orders, paid orders and enrolled admins. Historical orders should be 1,000,000 for the full demo copy. New orders depend on the backup date.

## 4. Connect as maintenance in pgAdmin

Register a second server via Servers → Register → Server. Name it BLKBOX maintenance. Under Connection, set host 127.0.0.1, port 5432, maintenance database blkbox_db, username metalframe_maintenance and its local password. Open the project Query Tool under that registration. Verify the session.

```sql
SELECT current_database(), session_user, current_user;
BEGIN READ ONLY;
SET LOCAL ROLE metalframe_owner;
SELECT count(*) AS total_orders FROM public.orders;
COMMIT;
```

Expect session_user to be metalframe_maintenance. Changing the database’s Owner property does not sign you in. Keep metalframe_owner as owner. For the numbered pgAdmin checks, run a complete file from a fresh Query Tool and close the tab afterwards.

## 5. Configure .env and private uploads

Run in the first PowerShell window. The copy command preserves an existing environment.

```powershell
Set-Location -LiteralPath $shop
New-Item -ItemType Directory -Force -Path 'C:\xampp\blkbox-private\uploads' | Out-Null
if (-not (Test-Path -LiteralPath '.env')) { Copy-Item -LiteralPath '.env.example' -Destination '.env' }
notepad.exe .env
```

Set the database name and port to the restored copy. Use 127.0.0.1 for DB_HOST. On each computer this connects to that machine’s PostgreSQL server. Keep APP_DEBUG=false. Use the APP_URL from step 1. Fill the password keys inside the quotation marks.

| .env setting | Local password from step 2 |
|---|---|
| DB_PASS | web_customer |
| DB_AUTH_PASS | web_auth |
| DB_ADMIN_PASS | web_admin |
| DB_WORKER_PASS | web_worker |

Keep all four username fields as provided. Keep postgres, maintenance, the owner and report_user out of .env. Keep UPLOAD_DIR outside the served directory and grant the PHP process permission to write there. Leave PHOTO_GRACE_SECONDS at 604800 for seven days.

**New independent copy only.** Generate a fresh server key in a private PowerShell window. Copy its output into ADMIN_MFA_KEY. Save .env. Never run this to replace a key on an already configured machine.

```powershell
& $php -r 'echo base64_encode(random_bytes(32)), PHP_EOL;'
```

The restored admin rows may already contain factors encrypted on another computer. A fresh local key cannot decrypt them. Leave those rows alone and create a new, uniquely named admin in step 7. Keep the same local key for all future enrollments on this copy. Existing working installations retain their original key.

## 6. Configure and check PayPal Sandbox

Open [PayPal Developer](https://developer.paypal.com/dashboard/applications/sandbox), choose Sandbox, and open or create a REST application under the teammate’s test business account. Copy the **same app’s** client ID and secret to PAYPAL_CLIENT_ID and PAYPAL_CLIENT_SECRET. Use the [personal sandbox buyer](https://developer.paypal.com/tools/sandbox/accounts/) in the PayPal window. The seller and buyer must be distinct. Keep credentials and screenshots private. [PayPal REST authentication](https://developer.paypal.com/api/rest/)

```powershell
& $php .\scripts\check-local.php
& $php .\scripts\check-paypal.php
```

All local lines should pass. The PayPal check requests an access token and creates no order. The local check tests the CLI’s permission to create and remove a unique empty file. Confirm a real upload in the browser because Apache may run under another Windows account.

Before entering customer data check the chosen site root with /.env and /app/config/config.php. Expect 403 or 404. If either is publicly served, stop that server and correct its document root before continuing.

## 7. Enroll a personal dashboard administrator

Use a new username and email specific to this local copy. Replace the two sample values before running. Run in PowerShell from $shop. The temporary maintenance password is cleared even if enrollment fails.

```powershell
try {
    $env:PGPASSWORD = [System.Net.NetworkCredential]::new(
        '', (Read-Host 'Local maintenance password' -AsSecureString)
    ).Password
    & $php .\scripts\enroll-admin.php alex_local alex.local@example.invalid
} finally {
    Remove-Item Env:PGPASSWORD -ErrorAction SilentlyContinue
}
```

1. Enter a new dashboard password of at least 12 characters at the PHP prompt. Use a private terminal because the PHP prompt can echo input.
2. Add a time-based account in an authenticator using the displayed setup key. Enter the current six-digit code. Save the eight recovery codes privately. Do not upload the terminal output.
3. Wait until the next code appears. Use the normal store Sign in page. Enter the **admin username** and dashboard password, then that fresh code. Customers sign in with email. Enrollment is local to this restored copy.
4. Repeat with another unique name and email to demonstrate attribution with two admins. For an already enrolled admin, sign in directly. Enrollment does not reset its password.

## 8. Test from both sides

Use separate browser profiles so customer and admin sessions do not replace each other. Use disposable names, addresses and images. Record the order number.

| Action | Expected result |
|---|---|
| Customer creates an account, then repeats the email in different capitalization | Success banner on the first signup. Duplicate rejected. |
| Upload, crop and save one print. Check out a second print. | Only the selected print is charged. The first stays in the cart. |
| Submit an address. Inspect the order as admin before payment. | Pending. Production and packing slip unavailable. |
| Cancel in PayPal, then resume the same order from My orders | Same order number. No second order is needed. |
| Approve as sandbox buyer | Payment confirmed. Match the capture and amount to seller activity. Save the customer receipt as PDF. |
| Admin opens All orders → View → Print packing slip | A new tab opens print preview. Verify recipient, quantities and preparing admin. No price, payment identifier or customer photograph. |
| Mark Processing. Try blank and mixed tracking. Enter a numeric test waybill such as 00123456789. | Only 3–50 digits accepted. Leading zeros preserved. Customer sees tracking on refresh. |
| Correct tracking. Confirm Delivered for this demo order. | Updated tracking, one delivered sale and eligibility for a single review. |
| Customer submits a 10–1,000 character review. Attempt a second review. | First published. Duplicate blocked. |
| Admin opens the person icon → Audit log. Search # followed by the order ID. | Separate payment and fulfillment transitions. Verify the acting admin and database login. |
| Try the slip URL from the customer window. Check Help, dark mode and logout. | No admin slip access. Help is in the footer. Theme persists. A guest cannot return to admin pages. |
| Leave the customer tab idle for 15 minutes. | Sign-in is required again. Saved orders and cart items remain available after login. |

## 9. Run the photo cleanup worker

Use only the isolated copy. The worker removes eligible unreferenced files. Check DB_NAME and UPLOAD_DIR before running. Set a schedule only on a computer that should perform cleanup.

```powershell
& $php .\scripts\cleanup-photos.php
```

To automate it, create a daily Windows Task Scheduler task. Use C:\xampp\php\php.exe as the program, the full quoted path to scripts\cleanup-photos.php as the argument, and the shop folder as Start in. Use an account with access to .env and uploads. Save logs privately. For a short classroom demonstration use 60 seconds only on a disposable copy, remove a test cart item, wait over a minute and run the worker. Restore 604800 afterwards. Verify an ordered photo still opens.

## If a check fails

- **Permission denied or function missing.** Verify session_user, database name and restored grants. Run the complete verification script. Check that the archive retained owners and ACLs.
- **Dashboard login fails.** Use your newly enrolled username, dashboard password, local key and next authenticator code. Check automatic clock sync. The PostgreSQL web_admin password belongs only in DB_ADMIN_PASS.
- **No photo.** Use a new test upload. Uploaded files are external to PostgreSQL. Check Apache’s write access and the PHP upload limit.
- **Payment uncertain.** Check My orders and seller activity for the same capture. Avoid creating a second payment while verifying. Confirm test mode, internet access and both credentials. Keep TLS checks enabled.
- **App opens an old page.** Confirm the public directory matches the updated project, restart Apache after config changes and hard-refresh. Avoid switching between localhost and 127.0.0.1 mid-session.
- **Next day.** Start PostgreSQL and the chosen PHP server. Reuse the same .env and database. There is no need to restore or enroll again.
