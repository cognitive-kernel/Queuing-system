# Architecture

## M15: direct M05 dashboard dispatch (2026-12-15)

`src/Application/Controller/DashboardController.php` now directly renders the customer or superadmin dashboard. Do not recreate `src/pages/dashboard.php`. Preserve authentication-first dispatch, user-scoped bookings/queue/payments, role-gated system metrics and two atomic AJAX regions. Module JS stays at `public/assets/modules/dashboard/js/dashboard.js`; its GET queue refresh and POST cancellation may only replace validated affected regions without a full reload or unsafe mutation retry. Executable PHP contract `tests/dashboard-controller-contracts.php` is part of CI. M15 still has 76 migration-review files, outstanding A01–A08 and global no-reload Issue #33; no component is declared release-complete.



## M15: direct Account/Users controllers and late script initialization (2026-12-15)

M01 user management and M02 account security are now handled directly by `src/Application/Controller/UsersController.php` and `AccountController.php`; the former `src/pages/{users,account}.php` adapters are removed. Preserve the existing CSRF validation, rate limit, password hash compare-and-swap, session regeneration, superadmin-only toggle gate, and user session-version invalidation. The identity-neutral reusable partial loader remains `public/assets/shared/js/partial-actions.js`; the users-specific client remains `public/assets/modules/users/js/users.js` and must initialize both before and after DOMContentLoaded. Added executable isolated PHP and Playwright coverage. The remaining 78 migration-review source files still require analysis; no other modules are accepted as complete.



## Identity controllers and assets (M15 incremental cleanup, 2026-12-15)

OTP and password recovery no longer use `src/pages/{otp,reset}.php` or `src/controllers/{otp,reset,identity-bootstrap}.php`. The PSR-4 `Queue\\Controller\\OtpController` and `ResetController` own GET/POST handling directly; `src/bootstrap.php` loads the remaining global OTP service, pending a future DI migration. The identity-only browser asset is now `public/assets/modules/identity/js/identity.js`, only loaded on the OTP/reset routes. `tests/identity-controllers.php` verifies request and fragment behavior without a database or SMS provider; Playwright continues to protect document identity, CAPTCHA handling and scoped form changes. Existing shared CSS remains for shared visual rules; no new module-specific CSS was necessary. This does not constitute a complete migration of the other 84 Legacy files.



The sole web front controller is `public/index.php`. HTTP session and security bootstrap live in `src/bootstrap.php`, while the shared web/CLI composition root is `src/core/init.php`. The explicit routing allowlist lives in `src/core/routes.php` and is resolved by the namespaced router. Only `src/autoload.php` and `src/bootstrap.php` remain as direct PHP entrypoints below `src/`.

Page handlers in `src/pages/` still render server-side views in `src/views/`. Namespaced domain/application services and repositories live under `src/Application/`. Other repositories, services and legacy controllers have declared owners and lifecycle states in `docs/M15_FILE_OWNERSHIP.json`; this remains an incremental modularization, not complete dependency-injected MVC.

CSS and JavaScript for individual screens must live in `public/assets/modules/<module>/{css,js}/<module>.(css|js)`; genuinely shared assets in `public/assets/shared/{css,js}/`. The layout loads only assets relevant to the active route.

**Mandatory local UI contract:** buttons, forms, filters, and calendar operations use same-origin AJAX to replace only validated `data-ajax-region` elements and dependent panels. No full-document reload on local interactions. Preserve CSRF, tenant/role isolation, focus, scroll and unrelated state; downloads, explicit navigation and external payment redirects are documented exceptions. See `docs/UI_ASYNC_CONTRACT.fa.md` and `docs/ASSET_MODULE_LAYOUT.fa.md`.

**Next architectural gates:** move the remaining 89 `migration-review` files after call-site and dependency analysis, introduce DI for legacy services, split oversized services, and gain end-to-end UI, security and deployment acceptance. Never infer release readiness from CI alone.
