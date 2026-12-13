# Release gates

- Configure production HTTPS, APP_KEY, SMS webhook and CAPTCHA keys/hostname.
- Verify real SMS delivery and CAPTCHA in the deployment country.
- Run browser acceptance tests on mobile and desktop.
- Run concurrent booking tests and verify counters against confirmed bookings.
- Review access control, logs, backups and restoration.
- Do not merge or tag stable until gates pass.

Manager recovery: authorized server operators run `php bin/reset-manager-password.php USERNAME`. Deliver the generated password securely; the manager should change it immediately. This is not a self-service reset.
