# Release gates

- Configure production HTTPS, APP_KEY, SMS webhook and CAPTCHA keys/hostname.
- Verify real SMS delivery and CAPTCHA in the deployment country.
- Run browser acceptance tests on mobile and desktop.
- Run concurrent booking tests and verify counters against confirmed bookings.
- Review access control, logs, backups and restoration.
- Test migration `040_provider_specialties.sql` on a restored copy of a pre-upgrade database before deployment, then apply it to the real database before releasing code that queries specialties. Verify that old `job_title` values become unit-scoped specialties without changing existing bookings or receipts.
- Acceptance test separate business units (e.g. nail salon, cardiology clinic, repair shop): each creates specialties and assigns specialists only within its unit; verify public booking shows the right person and specialization.

- Do not merge or tag stable until gates pass.

Manager recovery: authorized server operators run `php bin/reset-manager-password.php USERNAME`. Deliver the generated password securely; the manager should change it immediately. This is not a self-service reset.
