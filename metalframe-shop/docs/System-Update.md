# BLKBOX Print LLC ordering and fulfillment system

## System overview

BLKBOX Print LLC accepts orders for custom metal photo prints. The website connects the customer’s selected image, frame, size and quantity to the resulting order, payment and delivery record. Customers can return to an order after checkout to verify payment, retrieve a receipt, check a shipment or leave a review.

The business hands finished prints to a courier in person. The system therefore records payment confirmation automatically and assigns production and shipping decisions to named administrators. A successful payment permits printing. A confirmed delivery determines when the dashboard recognizes the sale and when the customer can review it.

## Objectives and scope

| Objective | Implemented capability |
|---|---|
| Maintain an accurate order | Preserve cart items across sessions, validate the selected prints at checkout and retain the purchase price and delivery address. |
| Protect customer information | Restrict access by signed-in identity, keep image files outside the public website and require an additional verification step for administrators. |
| Support physical dispatch | Provide an itemized packing slip for paid orders, require a tracking number at handoff and allow corrections before delivery. |
| Explain changes | Record selected database changes, identify the administrator or service account and show the previous and updated values when available. |
| Support reporting | Display order counts by fulfillment stage and calculate sales from delivered orders using their delivery dates. |

## Boundaries of the implementation

The application uses PHP 8.2, PostgreSQL 17, JavaScript and Bootstrap. The prototype uses PayPal Sandbox and US dollars. No real funds move during testing. The store records the number supplied by the courier and confirms delivery manually. It has no live courier feed. Notifications appear on the website. Staff and customers use separate browser sessions during demonstrations.

The catalog records price and availability for each frame and size combination. It does not maintain a running count of physical materials. Automated refunds, disputes, email notifications, public payment webhooks and high availability remain outside the evaluated scope.
---
# Functional requirements

| ID and function | Required behavior |
|---|---|
| FR-01 Registration | Validate customer details and password confirmation, require agreement to terms, reject duplicate login identifiers regardless of case and display a success message after registration. |
| FR-02 Sign-in | Accept customer email or admin username on one form. Verify the password, require an authenticator or unused recovery code for an admin, then open the appropriate interface. Support logout. |
| FR-03 Print selection | Load available frame types, sizes and prices. Let the customer upload, position, zoom and crop a photo. Require an applied crop before saving a print. |
| FR-04 Cart | Save items by customer. Allow quantity changes and removal. Product checkout selects one print. Full checkout includes all current cart items. |
| FR-05 Checkout | Collect the delivery address, present a USD summary and allow correction. Recheck price and availability, create a Pending order and remove only the purchased items in one transaction. |
| FR-06 Payment | Create or resume a sandbox payment, confirm the provider result on the server, reconcile uncertain results and permit another attempt after cancellation or failure. |
| FR-07 Customer account | Show the owner’s profile, order history, delivery address, payment status and tracking number. Allow a paid customer to print or save an itemized receipt. |
| FR-08 Administration | Display an overview, searchable and paginated orders, order details and a filtered CSV export. Allow administrators to add product variants and update prices and availability. |
| FR-09 Dispatch | Offer a packing slip for paid orders. Permit only the next fulfillment step, require a 3–50 digit tracking number for shipment, support corrections while Shipped and confirm delivery. |
| FR-10 Reviews | Permit one review of 10 to 1,000 characters per delivered order. Show the latest reviews in the gallery without publishing customer names. |
| FR-11 Audit and reports | Let admins search recorded activity by order, actor, table or action. Show selected changes and delivered sales. Separate payment events from fulfillment events. |
| FR-12 Assistance | Provide footer help, specific validation messages, payment recovery, an Edit cart control and links to contact the store. |
---
# Non-functional requirements and controls

## Security and integrity

| ID and quality | Implementation and verification criterion |
|---|---|
| NFR-01 Access control | PHP derives customer identity from the authenticated session. Ownership checks limit order, photo and receipt access. Admin routes require a verified second factor. The packing slip independently checks the order’s payment state. |
| NFR-02 Authentication | Store password hashes, encrypt authenticator seeds and retain recovery codes as hashes. Throttle failed sign-ins. Expire pending verification after five minutes. End customer and admin sessions after 15 minutes of inactivity. Admin sessions also expire after eight hours in total. |
| NFR-03 Data integrity | Use PDO parameters, database constraints, controlled procedures and transactions. Reject stale cart snapshots and cross-customer references. Preserve the agreed price after later catalog changes. |
| NFR-04 Payment reliability | Match the local attempt, provider order, amount, USD currency and capture result. Permit at most one active or paid attempt per order. A retry must never create a second successful charge. |
| NFR-05 Privacy | Store the image file privately. Check ownership before serving a photo. Omit payment details from packing slips. Exclude password hashes and private snapshots from the audit display. |
| NFR-06 Usability | Use responsive Bootstrap layouts, accessible control labels, on-site feedback and recoverable errors. Preserve the customer’s chosen light or dark appearance. |
| NFR-07 Traceability | Retain the database login and the application admin identifier when available. Preserve earlier events and distinguish a service action from a staff action. |
| NFR-08 Performance | Restrict result sizes and use indexed lookup paths for email, customer history, recent orders and delivered revenue. Report observed timings separately from service guarantees. |

## Operational constraints

The cleanup worker queues and removes unreferenced files after a configurable grace period of seven days by default. A scheduler or operator must run the worker. An order reference protects its photo. Cancelling a payment attempt leaves the pending order available for retry.
---
# Entity relationships and data dictionary

The logical model separates print configuration, customer ownership, payment attempts and fulfillment. The following cardinalities describe the stored records. An individual identifier marked PK uniquely identifies its row. FK denotes a reference to a related record.

| Entity or relationship | Key attributes and constraints |
|---|---|
| Customer and address | customer_id (PK) identifies a customer. Each address has an address_id (PK) and customer_id (FK). A customer may own multiple addresses, photos, cart lines and orders. |
| Frame, size and product | A product has product_id (PK), frame_type_id and size_id (FKs), price and is_available. Frame type supplies name and material. Size option supplies the print dimensions. |
| Photo and cart item | photo_id (PK) links the owner to a private file path. A cart item references a customer, photo and product, with its own quantity. A composite key prevents attaching another customer’s photo. |
| Orders and order items | order_id (PK) links customer and address. The order stores the shipping snapshot, checkout request ID, payment requirement, status, total, delivery time and tracking number. Each submitted order contains one or more lines with product, photo, quantity and unit price. |
| Payment | payment_id (UUID PK) identifies an attempt. order_id (FK) allows zero or more attempts per order. Provider, unique PayPal order and capture IDs, amount, currency, status, created_at and paid_at support reconciliation. Only one attempt may be active or paid. |
| Review | order_id serves as both PK and FK. An order has zero or one review. The body and creation time are recorded after delivery. |
| Admin and audit log | admin_id (PK) identifies a staff account. An enrolled admin has a private factor row. Audit entries retain the target table, record, operation, time, database login, optional admin ID and available before-and-after snapshots. |
| Support and maintenance | The schema includes support_ticket. The visible Help page provides guidance and contact links. Login identifiers, sign-in attempts, photo deletion work and demo load records serve internal operations. |

The receipt and packing slip are generated from existing records. Neither requires an additional entity. The administrator’s displayed name identifies the person generating the slip. Printing does not create a packing event in the audit log.
---
# Data flow and process logic

## Context and level 1 data flow diagram

The system boundary contains the storefront, dashboard, PHP application, private image storage and PostgreSQL database. The customer, administrator and PayPal Sandbox exchange information with the application. The courier supplies the waybill and delivery information to staff outside the website.

| Process | Inputs, data stores and outputs |
|---|---|
| 1. Manage access | Registration and sign-in details enter the account and authentication processes. Customer, admin, identifier, throttle and factor records determine the session and available interface. |
| 2. Configure prints | The catalog provides eligible sizes and prices. The browser submits the cropped photo. Private storage holds the file while photo and cart records retain ownership and selection. |
| 3. Submit order | The customer supplies a delivery address and selection. The server checks the cart and catalog, then writes the order, line items and address reference. It returns the order number and total. |
| 4. Process payment | The server sends the order reference, attempt identifier, amount and currency to PayPal. The buyer approves through PayPal. Verified capture details update the payment record and enable the customer receipt. |
| 5. Fulfill order | An administrator reads the paid order and produces a packing slip. Production, tracking and delivery updates modify the order. The customer sees the new stage in My orders after refreshing. |
| 6. Review and report | Delivery permits a review and contributes to delivered sales. The gallery reads eligible reviews. Administrators receive summaries and an authorized view of recorded audit events. |

## Level 2 payment decisions

A new attempt starts as Created. A provider order advances it to Awaiting approval. Approval leads to Verifying. A completed, matching capture records Paid. A cancelled or declined attempt permits another attempt against the same order. If the result is uncertain, the customer can check that attempt before proceeding.

A payment may remain Paid while the order moves from Pending to Processing, Shipped and Delivered. A payment cancellation alone never cancels the local order.
---
# Use cases, classes and activity flow

## Use case diagram

| Actor | Use cases and conditions |
|---|---|
| Visitor and customer | Browse prints, register, sign in, configure a photo, manage the cart, submit checkout, approve or retry payment, view orders, print a receipt, seek help, submit an eligible review and sign out. |
| Administrator | Verify a second factor, view the dashboard, manage products, search orders, inspect a modal, print a paid packing slip, change fulfillment stage, correct tracking, export orders and inspect the audit log. |
| PayPal Sandbox | Create the provider order, obtain buyer approval, process capture and return payment details to the backend. |
| Maintenance and worker | Enroll named administrators, check database state and perform scheduled photo cleanup through separate, authorized connections. |

## Class diagram

Customer owns Address, Photo, CartItem and Order records. Product links FrameType and SizeOption. Order contains OrderItem records and relates to Payment attempts and an optional Review. Admin is associated with the audit events that identify that administrator.

These are conceptual domain classes. The PHP implementation uses Database and AdminDatabase for PDO access. PayPalSandbox creates and retrieves provider orders and submits capture requests. Procedural helpers handle session checks, customer transactions, payment updates and admin views. The receipt and packing slip are separate presentation outputs.

## Flowchart and activity diagram

Use Customer, Shop, Database, PayPal and Administrator lanes. After login, route an administrator through verification. The customer applies a crop and chooses a single print or the entire cart. Failed validation returns the customer to correction. A successful submission creates a pending order and enters the payment decisions.

After payment, the customer receives an itemized receipt. The admin opens View, prints a checklist when needed and records Processing when work begins. At handoff, missing tracking returns the admin to the waybill field. A valid entry records Shipped. The admin may correct the number before confirming Delivered. Delivery enables the review and adds the order total to the corresponding sales period.
---
# Database administration and evaluation

## Administration and controls

PostgreSQL separates object ownership, maintenance, authentication, customer operations, administration, reporting and cleanup. The non-login owner controls project objects. The maintenance login assumes that role for authorized work. Restricted service accounts connect to PHP. Administrative actions also carry the signed-in administrator’s identity.

Stored procedures handle writes such as cart changes, checkout, payment recording, shipment and review submission. Retrieval functions provide authorized result sets. Triggers maintain totals, protect ownership and fulfillment rules, and capture selected changes. An admin can inspect the audit page without direct read access to the underlying audit table.

## Evaluation results on 14 December 2026

| Test area | Evidence and interpretation |
|---|---|
| Local database | The local snapshot contained 1,000,000 historical orders and one new order, with 1,250,001 order lines. The line-total comparison found no mismatches. No new unpaid order had entered production, shipment or delivery. |
| Sales reporting | Delivered orders totaled USD 875,184,496.00 in the demo dataset. This figure includes generated historical records and is not the company’s actual income. The new paid order remained outside that total while Processing. |
| Customer workflow | Isolated tests covered registration, duplicate email rejection, sign-in, crop, retention of other cart items, single-print checkout, recovery, receipt printing, order history and review eligibility. |
| Administration | Tests covered second-factor verification, expiry, order dialogs, restricted packing slips, required tracking, audited corrections, delivery confirmation and role separation. |
| Recovery rehearsal | A PostgreSQL custom archive from a separate test database was restored into a clean database. Role and permission checks passed. The browser tests exercised the restored copy. |

## Observed query performance

In the project’s three-run database benchmarks, median lookup time for order #800000 fell from 449.223 ms to 0.340 ms after migration 004. The deepest tested page still took 835.303 ms. These SQL timings exclude network and browser work.

## Limits of the evidence

The project team observed a successful sandbox payment in the seller account. Repeatable automated tests used simulated PayPal responses, including declines and interrupted confirmations. The tests did not assess production payments, live courier synchronization, concurrent load at scale, automatic failover or recovery of the full million-order backup on every teammate’s computer.
