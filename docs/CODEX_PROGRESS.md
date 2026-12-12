# Codex progress

Updated: 2026-11-22

## Current phase

Phase 1 source audit completed. Follow-up work is in progress; changes below are limited to CSRF-protected state changes and available syntax/database checks.

## Completed

- Inventoried stack, application routes, schema/migrations, assets, upload rules, and tests.
- Reviewed authentication/registration, roles, resident approval, certificates, issues, announcements, notifications, dashboards/analytics, logs, uploads, error handling, and deployment defaults.
- Created `docs/SYSTEM_AUDIT.md` with 20 evidenced findings, existing protections, potential improvements, test limitations, and a bounded first-batch recommendation.
- Confirmed the CSRF empty-token defect using a database-free probe.

## Files modified

- `admin/announcements.php`: delete and pin actions now require POST and CSRF; edit uses an explicit posted ID.
- `notifications.php`: marking one/all notifications read now requires POST and CSRF.
- `docs/CODEX_PROGRESS.md`: updated with current limited follow-up status.
- `docs/SYSTEM_AUDIT.md` remains the Phase 1 source audit. No database migrations were run and no resident records or uploaded files were changed.

## Database migrations

None created or executed. Existing SQL and the two migrations were inspected only. Live schema/version and historical data remain unverified.

## Tests executed and results

| Check | Result |
| --- | --- |
| PHP syntax check of all 51 PHP files | Passed: zero failures |
| Database-free registration validation | Passed: valid input/name plus eight invalid cases |
| CSRF missing session token + missing request token | Security expectation failed: accepted, confirming A01 |
| CSRF initialized session token + missing request token | Passed: rejected |
| Existing resident approval and password reset integration scripts | Not executed: no isolated test DB established; reset script performs DDL |
| HTTP permissions, browser checks, concurrency, migration tests, full regression | Not executed |

Local CLI: PHP 8.2.12. A runtime-info shell quoting error was corrected by using standard input; project lint itself passed. Git status was unavailable because the present `.git` directory was not recognized as a repository.

## Known issues

See audit IDs A01-A20. Highest priority: empty-token CSRF acceptance, state-changing GET routes, inconsistent role enforcement, unescaped certificate print content, public tracking disclosure, and unenforced certificate/report transitions. Current `released` records ambiguously mean pickup-ready rather than proven physical release. Do not bulk reinterpret them.

## Remaining tasks

- Phase 2: certificate transition/authorization foundation, then safe additive workflow/history schema and coordinated UI updates.
- Phase 3: report transition rules, assignment, resolution evidence/notes, timestamps, closed-state protection and controlled reopening.
- Phase 4: explicit permission matrix, legacy verification policy, identity-change review and duplicate hints.
- Phase 5: transactional audit completeness and retained history.
- Phase 6: certificate authenticity and event notifications.
- Phase 7: integrity/security hardening and isolated migration tests.
- Phase 8: defined dashboard metrics and targeted UI verification.
- Phase 9: HTTP/concurrency/regression coverage and deployment documentation.

## Follow-up update (2026-12-07)

- Rechecked current code; the prior audit snapshot is partially stale. CSRF validator rejects missing tokens, private payment-proof streaming enforces ownership/role, certificate status processing has locked sequential transitions, certificate printing escapes dynamic values and gates payment/approval, and staff route permissions are enforced. These observations are code review, not end-to-end proof.
- Converted announcement delete/pin and resident notification read actions from GET to CSRF-protected POST forms.
- PHP syntax checks passed for the changed pages. CSRF probe passed: missing/missing false, matching true, missing request false.
- Local application DB is reachable at localhost:3306 and includes governance/payment schema. It contains application records, so integration tests were not run against it. The fixture file names an isolated DB at 127.0.0.1:3307, but that DB is not reachable.
- New resident certificate requests use a free local simulated QR flow; successful test attempts require Treasurer confirmation before Secretary processing. Legacy cash and manual transfer records remain available for reconciliation. See docs/simulated-qr-payments-setup.md.
- Report workflow still accepts arbitrary allowed-state jumps, can update a closed report, can silently ignore failed resolution uploads, updates assignment on every call, and performs update/notification/log as separate operations. A fix was attempted but not applied because patch matching failed; leave this finding open.
- Full browser, HTTP authorization, report regression, payment-provider, and concurrency verification remain outstanding. Do not claim the whole system is fully functional.

## Next recommended action

Resume with: “Read docs/SYSTEM_AUDIT.md and docs/CODEX_PROGRESS.md. Implement only the recommended Phase 2 certificate processing foundation, including the shared CSRF prerequisite. Establish an isolated development database before integration tests; preserve legacy data and update both documents at the checkpoint.”

Do not repeat the complete inventory or automatically advance through later phases. Public tracking and state-changing announcement GET findings remain urgent follow-ups.

## Follow-up update (2026-12-09)

- Hardened `admin/reports.php`: status changes now follow pending -> acknowledged -> in progress -> resolved -> closed, closed reports are immutable, resolving requires a note, priorities and note lengths are validated, and failed resolution-image uploads return an error.
- Report mutation, resident notification, audit event, and activity log now run in one database transaction under a row lock. Existing assignment is preserved; the first staff updater is assigned if none exists. Uploaded evidence is removed if the transaction fails.
- Verification: `php -l` passed for all 87 PHP files. No integration tests, browser checks, or live DB writes were performed. The report transition behavior still needs isolated-database and HTTP verification.
- This is one workflow hardening step, not a claim that the application is fully verified. Current online checkout remains intentionally disabled; deployment configuration, schema consistency, and remaining audit items require separate validation.
