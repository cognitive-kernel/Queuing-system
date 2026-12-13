# Security review (incremental, not certification)

Implemented: CSRF, tenant checks, password hashing, session fingerprint, OTP purpose and expiry, IP and global mobile throttling, CAPTCHA server validation, prepared statements, transaction capacity checks.

Open: HTTP load testing, full authorization matrix, production HTTPS and secrets, actual SMS delivery, real CAPTCHA validation, upload content re-encoding, dependency review and independent penetration testing.

## Additional hardening
Login session fingerprint uses the exact verified password hash, preventing a concurrent password change from authorizing a stale password. OTP resend invalidates the previous challenge before delivery. Logo upload uses the explicit service argument and rejects dimensions above 4096 pixels. Manager write limits are keyed by account rather than IP. These changes require regression verification before release.
