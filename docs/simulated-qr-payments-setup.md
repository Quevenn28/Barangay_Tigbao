# Barangay Tigbao simulated QR payments

This workflow is local and test-only. It does not connect to PayMongo, Stripe, GCash, Maya, a bank, or any payment API, and it never collects real money.

## Apply the migration

Back up the database first. Apply `migrations/simulated-qr-payments.sql` once after the existing request-payment and manual-bank migrations. It only extends the payment method enums, adds Treasurer confirmation fields, and creates simulated-payment tables and protection triggers. It does not update or recreate staff accounts, residents, requests, or payment history. The local application database was migrated as part of this change; all four staff account rows remain present and unchanged.

For a fresh install, import `database.sql`; it includes the new simulated QR schema. To scan with a phone on the same local network, set `BARANGAYCONNECT_BASE_URL` to the computer's reachable LAN address, for example `http://192.168.1.20/barangayconnect`. Do not use `localhost` in the QR URL when scanning from another device. No public tunnel or paid service is required for local/LAN testing.

## Workflow

Residents submit certificate requests as before. The fee comes from the existing certificate settings. The system creates a random payment reference, a cryptographically random 256-bit URL token, and an SVG QR code using the vendored MIT-licensed library in `app/Lib/QrCode`. My Requests → Payment details shows the request number, resident, certificate, amount, reference, QR and test status.

Scanning the QR opens `simulated-payment.php`. The successful and failed test buttons only record local results. A success enters the Treasurer review queue and does not clear the certificate payment. The Treasurer must confirm or reject it with remarks. Only Treasurer confirmation records the ledger payment, notifies the Secretary and resident, and clears the server-side gate used by Secretary processing and printing.

Every failed/successful attempt is recorded in `simulated_payment_attempts`. Unique payment references and random tokens are stored in `simulated_payment_intents`; database triggers prevent changing intent/request identity, token, QR, reference, amount and attempt transaction details. Duplicate successes are blocked while one awaits review and after confirmation.

## Local validation

The E2E workflow was exercised against disposable test databases: request and QR generation, QR payment page response, failed attempt, successful attempt, duplicate blocking, pre-confirmation Secretary denial, Treasurer confirmation and rejection, immutable amount/reference, ledger creation, processing after confirmation, and resident/Secretary notifications all passed. The test database on port 3307 was unavailable, so the repository's complete HTTP integration suite was not run.

The QR library is KrivArt Qr-Code, based on Project Nayuki's QR generator, distributed under MIT. Its license is retained at `app/Lib/QrCode/LICENSE`.
