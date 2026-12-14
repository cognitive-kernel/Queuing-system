# Mandatory architecture rules

- Route handlers validate requests and authorize access; views render prepared data and must not query the database.
- Business operations belong to services, SQL to repositories, and external integrations to adapters.
- Page assets must be scoped by the page root; shared assets are reserved for reusable primitives.
- Do not weaken security to pass tests. Test both authorized and denied paths.
- Keep changes small, reviewable, and covered by regression tests. No stable release with failed checks.

- Mandatory page asset locations: `public/assets/modules/<module>/{css,js}/<module>.<ext>`, shared primitives `public/assets/shared/{css,js}`. All page behavior remains scoped AJAX without document reload; see `docs/ASSET_MODULE_LAYOUT.fa.md` and CI test `tests/asset-layout.cjs`.
