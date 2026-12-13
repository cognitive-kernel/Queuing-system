# SMS configuration

Choose SMS_PROVIDER=kavenegar for the Kavenegar Verify Lookup adapter. Configure KAVENEGAR_API_KEY and KAVENEGAR_TEMPLATE (approved OTP template with token placeholder). Alternatively choose webhook and configure SMS_WEBHOOK_URL and SMS_WEBHOOK_TOKEN. Never commit secrets. Disabled is the default in Docker. A successful provider API response is not proof of handset delivery. Live verification requires a valid account, approved template and test recipient. No automatic fallback or retries are used to avoid duplicate SMS charges.
