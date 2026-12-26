## ۲۱ دسامبر ۲۰۲۶ — M10/M16: حسابرسی درخواست‌محور در صورت‌حساب (PR #241)

- `audit()` Database درخواست را اختیاری می‌پذیرد؛ برای ورود صورت‌حساب و رسیدگی به مغایرت، actor lookup و درج رویداد حسابرسی با همان Database سرویس انجام می‌شود.
- `BankStatementImportService` و `BankStatementDisputeService` Database را به `requireManage` می‌دهند تا کنترل tenant/role نیز از همان نمونه استفاده کند.
- تست قراردادی `tests/audit-database-contracts.php` wiring جدید و fallback سازگار قبلی را enforce می‌کند؛ CI چهارگانه PR و main سبز است.
- CSV واردشده همچنان مدرک اپراتور است، نه تأیید بانک. تطبیق زنده با بانک/PSP، رسیدگی خودکار به پرداخت‌های گمشده یا دیررس، و refund واقعی هنوز معیارهای باز P0-01/P0-02 هستند.

---

# Reception and settlement

Migration 017 introduces attendance independent of reservation status, service fee independent of upfront reservation charge, append-only discount and manual receipt records, and organization-scoped payment destinations.

Manual POS and bank transfer receipts require destination, transaction reference and actual payment timestamp (UTC in storage, Tehran local time in UI). Cash has no bank reference requirement. Manual receipts are not bank-verified. The unique request token is intended for idempotency; destination/reference/time uniqueness is a preliminary duplicate guard, not cross-tenant bank reconciliation.

SettlementBalance calculates discounted service fee, net collected after online refunds, outstanding balance and overpayment. No automatic refund is initiated.

Remaining implementation: scoped reception controllers and transactional services, permission and approval policies, account administration, receipt correction and reconciliation, reports, SMS, UI and integration tests. Do not expose these tables for direct operator edits.


## Append-only manual receipt corrections (M10)
Migration 052 records a correction of a mistaken manual collection in `reception_receipt_corrections`; it never deletes or changes the original collection. Unit managers only may append corrections while the booking reception is open; cumulative corrections may not exceed the original manual receipt. Settlement and subsequently issued snapshots subtract corrections. Previously issued snapshots are immutable. This is bookkeeping, NOT proof or execution of a customer refund or bank reversal. Accounting sign-off, cash refunds, reconciliation and correction after completed service remain separate unfinished workflows.


## Independent manual POS/transfer accounting review (M10)
Migration 053 adds one immutable review decision per POS/transfer receipt, with reviewer, reason and an internal evidence reference. A cash receipt counts as internally recorded cash; POS and transfers count toward accepted collections only after a **different unit manager** accepts them. All previously entered POS/transfers remain pending until independently reviewed; migration does not retroactively claim proof. Pending noncash amounts reserve the remaining settlement capacity to prevent duplicate manual collection or discount. A pending manual review blocks final settlement issuance and reception completion, even if other payments cover the balance. A rejected review releases its reserved amount. Existing receipt and correction records are not overwritten. Manager acceptance is a *manual accounting attestation*, not a verified bank API event or proof of transfer. Real bank statement import/matching, independent cash handover, actual refund and post-closure dispute handling are out of scope.


## Manual bank/POS statement file import (M10)
Migration 054 introduced immutable manager-uploaded CSV statements. Migration 066 added a typed refund target and audit revisions; migration 067 adds explicit `credit`/`debit` direction. The header remains `external_id,amount_irr,posted_at,description`; positive integer IRR values are credits (incoming deposits) and negative integer IRR values are debits (outgoing transfers). Zero is invalid; stored `amount_irr` remains the absolute amount and `direction` stores the sign. UTC timestamp format is `YYYY-MM-DD HH:MM:SS`. File limit 2 MiB / 5,000 rows. File hash and external IDs are unique per unit/account; repeats fail atomically. Exact incoming matches may link to independently accepted receipts or verified gateway payments; exact outgoing matches may link only to paid refund obligations with transfer reference, exact amount, paid timestamp and proof. Cross-direction candidates are never matched. Ambiguous/unmatched outcomes do not mutate financial decisions. For an ambiguous debit line, a different manager may manually choose one exact paid refund candidate; the decision and target are retained in the append-only dispute revision ledger and can be reopened. A match is **not proof** of an authenticated bank settlement, only equality to user-supplied CSV. Bank authenticity verification and a dedicated fee-accounting target remain unfinished.

## ۱۹ دسامبر ۲۰۲۶ — M10/M16: تفکیک بارگذار صورت‌حساب و تأییدکننده پیوند دستی

**انجام شد:** در `BankStatementDisputeService` تصمیم `manual_link` توسط همان کاربری که فایل CSV صورت‌حساب را بارگذاری کرده با خطای 403 رد می‌شود. اعتبارسنجی پیش از اتصال دستی علاوه‌بر تطابق سازمان، حساب، مبلغ، تأیید مستقل رسید، نبود اصلاح و عدم ثبت تکراری، اکنون `receipt.method === reception_payment_accounts.method` را نیز الزامی می‌کند. مسیرهای `investigate` و `unmatched_final` همچنان ثبت تصمیم مستند هستند؛ هیچ مسیر انسانی به‌عنوان تأیید واقعی API بانک معرفی نمی‌شود.

**تست یکپارچه MySQL:** در `tests/statement-disputes.php` سه نقش جداگانه (ثبت‌کننده رسید، واردکننده فایل/تأییدکننده رسید، تصمیم‌گیر مستقل) پوشش داده شدند؛ آزمون ثبت تصمیم توسط واردکننده فایل و عدم تطابق POS/transfer اضافه شد و کنترل‌های سابق مبلغ، مستأجر، pending/rejected، تکرار و عدم تغییر اصل سند حفظ شدند. migration لازم نیست.

**همچنان الزامی:** همه اقدامات درون صفحه فقط منطقه `data-ajax-region` مرتبط را بدون reload کامل تغییر دهند؛ ناوبری صریح، PSP، پرینت، دانلود و خروج استثنا هستند. CSS/JS باید تحت `public/assets/modules/<module>/{css,js}` یا `public/assets/shared/{css,js}` قرار بگیرند. درصد رسمی ۴۸٫۹۰٪/۵۱٫۱۰٪ و پذیرش نهایی ۰/۲۱ تا شواهد بیشتر ثابت است.

