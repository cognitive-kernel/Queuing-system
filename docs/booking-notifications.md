# Booking notifications
Apply migration 005_booking_sms.sql to existing databases before deployment. Run php bin/send-booking-sms.php every minute via Task Scheduler or cron. Configure SMS_PROVIDER and credentials; webhook must accept message and idempotency_key. Kavenegar uses ordinary SMS send, not OTP lookup. Pending rows retry up to five times. A worker crash can leave sending rows requiring operator reconciliation; do not blindly resend because provider acceptance may have occurred. Provider acceptance is not delivery confirmation. Company reports aggregate own organization and direct children; individual child reports remain scoped. Cancellation preserves records.

Managers can view the latest 100 notifications for their selected organization and retry failed messages. Sending rows are deliberately not retryable from the tenant UI because provider acceptance may be uncertain.

Apply migration 006 after 005. Enable PHP intl for Persian dates (otherwise explicitly labelled Gregorian fallback). On Windows Task Scheduler create a task repeating every minute, program C:\xampp\php\php.exe, argument C:\xampp\htdocs\Queuing-system\bin\send-booking-sms.php, with no overlapping instances. Linux cron: `* * * * * /usr/bin/php /opt/queue/bin/send-booking-sms.php`. For interrupted sending rows verify provider records, then run `php bin/reconcile-booking-sms.php ID accepted` or `not-accepted`; only the latter allows manager retry. Never infer non-delivery from timeout alone.

Migration 008 adds confirmation templates. Successful reservations enqueue confirmation in the same transaction. New queue rows explicitly use UTC scheduling. Existing installations must apply migrations before running the new code.

Migration 009 enables optional reminders, disabled by default. Schedule bin/queue-reminders.php every minute before the SMS worker. Settings apply to new or moved bookings; cancellation removes scheduled reminders. Already queued or accepted reminders cannot be recalled. Reminders whose due time is already past at booking creation are skipped.

SMS statistics are shown in the existing scoped report page, filtered by current appointment date (not send date). Counts distinguish provider acceptance from handset delivery. Attempts are current counters, not lifetime billing counts; manual retry resets the counter.

Ambiguous dispatch outcomes retain the sending claim for operator reconciliation; only pre-dispatch failures retry automatically.

Migration 015 tracks SMS event type and supersession. Booking changes invalidate unsent reminders and unclassified legacy messages conservatively; superseded messages are excluded from dispatch and manual retry. An external request already in flight cannot be recalled. Existing legacy messages cannot reliably be classified.
