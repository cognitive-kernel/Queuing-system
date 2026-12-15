# Architecture

The sole web front controller is `public/index.php`. HTTP session and security bootstrap live in `src/bootstrap.php`, while the shared web/CLI composition root is `src/core/init.php`. The explicit routing allowlist lives in `src/core/routes.php` and is resolved by the namespaced router. Only `src/autoload.php` and `src/bootstrap.php` remain as direct PHP entrypoints below `src/`.

Page handlers in `src/pages/` still render server-side views in `src/views/`. Namespaced domain/application services and repositories live under `src/Application/`. Other repositories, services and legacy controllers have declared owners and lifecycle states in `docs/M15_FILE_OWNERSHIP.json`; this remains an incremental modularization, not complete dependency-injected MVC.

CSS and JavaScript for individual screens must live in `public/assets/modules/<module>/{css,js}/<module>.(css|js)`; genuinely shared assets in `public/assets/shared/{css,js}/`. The layout loads only assets relevant to the active route.

**Mandatory local UI contract:** buttons, forms, filters, and calendar operations use same-origin AJAX to replace only validated `data-ajax-region` elements and dependent panels. No full-document reload on local interactions. Preserve CSRF, tenant/role isolation, focus, scroll and unrelated state; downloads, explicit navigation and external payment redirects are documented exceptions. See `docs/UI_ASYNC_CONTRACT.fa.md` and `docs/ASSET_MODULE_LAYOUT.fa.md`.

**Next architectural gates:** move the remaining 89 `migration-review` files after call-site and dependency analysis, introduce DI for legacy services, split oversized services, and gain end-to-end UI, security and deployment acceptance. Never infer release readiness from CI alone.
