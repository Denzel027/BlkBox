# BLKBOX Print | PayPal Sandbox checkout

## Setup on Denzel's machine

The local PostgreSQL database `blkbox_db` already has migrations 005 and 006. Skip SQL setup on this machine. Apache should serve `metalframe-shop/public` at [localhost](http://localhost/product.php). Start Apache and PostgreSQL. The browser and PHP need internet access. PHP needs cURL, PDO PostgreSQL and a working TLS certificate store.

| Credential | Where to use it |
|---|---|
| BLKBOX customer email and password | Sign into the shop and start an order |
| Sandbox business (seller) | Owns the REST app and receives simulated funds |
| Sandbox REST app Client ID and Secret | PHP reads both from the local .env. Only the Client ID goes to the browser SDK |
| Sandbox personal (buyer) email and password | Enter in the PayPal checkout window. Use a different account from the seller |
| BLKBOX admin login and authenticator | Use another browser profile to view the payment and advance the order |

1. Open [PayPal Developer → Apps & Credentials](https://developer.paypal.com/dashboard/applications/sandbox). Choose **Sandbox**. Open the REST app linked to your business test account. If none exists for that seller, create one for it. Copy the app's Client ID and Secret. [PayPal REST authentication](https://developer.paypal.com/api/rest/)
2. In `C:\xampp\htdocs\BlkBoxPrintLLC\metalframe-shop\.env`, fill the two entries at the bottom. Keep the existing database and MFA settings. Replace the sample text inside the quotes. Save the file locally. Never paste secrets into chat, screenshots or Git.

```dotenv
PAYPAL_CLIENT_ID="your sandbox app client ID"
PAYPAL_CLIENT_SECRET="your sandbox app secret"
```

3. Run these commands in PowerShell. The check requests a temporary access token without creating a PayPal order or writing to PostgreSQL.

```powershell
Set-Location 'C:\xampp\htdocs\BlkBoxPrintLLC\metalframe-shop'
& 'C:\xampp\php\php.exe' .\scripts\check-paypal.php
```

4. Look for **PayPal Sandbox authentication passed**. If the check fails, verify that both values belong to the same sandbox app, that cURL is enabled and that PHP can connect to PayPal over HTTPS. Keep TLS verification enabled. Refresh the shop after editing .env.
5. Find your personal account in [Sandbox accounts](https://developer.paypal.com/dashboard/accounts). Open its details for the buyer login. Use only test credentials and dummy addresses. [PayPal test account guide](https://developer.paypal.com/tools/sandbox/accounts/)

## Run the final provider test

1. In a customer browser, upload and crop a disposable image, verify the cart quantity and USD total, enter the address and select **Continue to PayPal Sandbox**. Write down the BLKBOX order number. The cart items have moved into that pending order.
2. In another browser profile sign in as an admin and search for that order using its # number. Confirm there is no Processing button. Record delivered revenue.
3. Click PayPal, then cancel inside the PayPal window. Open **Cart → Resume payment**. Verify the order number and total remain unchanged. If a popup was closed without a callback, use **Cancel payment attempt** while awaiting approval to reset that attempt.
4. Click PayPal again. Sign in using the **personal sandbox buyer**. Check the amount and approve. PHP reads the order from PayPal, captures the payment, verifies the receipt and records the result. Look for **Payment confirmed** and the capture ID. Compare the amount and payment with the business account's activity in [PayPal Sandbox](https://www.sandbox.paypal.com/). [PayPal checkout integration](https://developer.paypal.com/checkout/integrate/)
5. Refresh the receipt and admin orders. Expect one paid attempt for this order, a matching capture ID and an order still marked Pending. The customer can reopen My orders → View receipt → Print or save PDF. Admins start Processing when printing begins. Enter the courier tracking number to mark Shipped. Correct it before delivery if necessary. Confirm Delivered only after courier confirmation. Verify that delivery changes revenue and unlocks the review.
6. Run check 22 as maintenance. Expect zero unpaid fulfillment violations, zero mismatches and three true permission flags. Each new checkout increases new_orders. Only successful captures increase paid_orders. The historical count stays constant.

**Interrupted payment** — Resume the existing order and select **Check payment status**. If PayPal already has approval, this can complete the capture. If the provider still reports a pending result, leave the order in Verifying. Compare the seller activity before taking further action. Never manually mark a payment as paid. PHP uses [PayPal request IDs](https://developer.paypal.com/api/rest/reference/idempotency/) and the database blocks a second active attempt. If an old approval link expired, cancel that attempt while still awaiting approval and retry.

**Scope** — This integration uses the sandbox in USD. BLKBOX retains its own delivery address. PayPal handles the buyer login. Closing the page stops automatic interaction. This localhost flow verifies on checkout and on demand, without a public webhook. Refunds, disputes, automatic expiry of abandoned orders and live money are outside this checkout. A cancelled payment leaves the order and uploaded photo saved for retry.

## Groupmates with a separate local database

- Pull the matching PHP, JS and migration files. Use local database settings and add the two app settings above to each local .env. Every localhost points at that machine's PostgreSQL instance. A shared sandbox seller can receive tests from several copies of the shop. Match receipts using capture IDs.
- In pgAdmin connect as `metalframe_maintenance` to the intended database and run `SELECT current_database(), session_user, to_regclass('public.payment');`. If payment already exists in a backup made after 005, skip the migration. If the result is null, confirm migrations 001–004 are installed and back up the database. On a fresh rebuild, load the original demo dataset before 005.
- Run the entire `database/migrations/005_paypal_sandbox.sql` **once** as maintenance. It adds one table, one orders flag, two functions, two procedures, two triggers and supporting indexes and permissions. It requires no new PostgreSQL login. Do not rerun the demo generator on an upgraded database.
- After 005, check for the new history function with `SELECT to_regprocedure('public.fn_my_orders(integer,integer,integer)');`. If null, run the full `database/migrations/006_order_experience.sql` once as maintenance before using the updated application.
- Run the authentication check and the provider test on each machine that will present.

## Test evidence from 14 December 2026

- The local migration was rehearsed with rollback, then applied. Check 22 returned 1,000,000 historical orders, zero new orders, zero violations and USD 875,184,496.00 delivered revenue. Both enrolled admin factors remained. No demonstration payment entered this database.
- Separate PostgreSQL and PHP instances exercised a simulated PayPal REST service and simulated SDK button. The tests covered missing keys, disabled checkout with a saved cart, CSRF, customer isolation, cancellation, duplicate creation, approval, decline, amount and currency mismatch, pending capture, recovery, replay, admin fulfillment, delivery and reviews. Nine new test orders included two paid orders. Check 22 reported zero mismatches and zero unpaid fulfillment violations.
- Chromium tested widths of 360, 768, 1024 and 1440 pixels. The local simulated checkout completed through review. PHP syntax checks passed for 42 files. The local site returned HTTP 200 for product.php.
- Denzel confirmed the original sandbox payment in the seller account. PostgreSQL confirmed a Paid capture and matching receipt total. Later browser tests used a simulation to avoid another charge.
