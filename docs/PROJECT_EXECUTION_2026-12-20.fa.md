## M15/M11 — تزریق اتصال مشترک دیتابیس به کنترلرهای رسید (PR #199)

- PR #199 در main ادغام شد؛ `ReceiptController` و `ReceiptVerificationController` اکنون Database تزریق‌شده از ControllerFactory را دریافت می‌کنند و داخل کنترلر اتصال جدید نمی‌سازند.
- تست معماری `tests/architecture.php` این قرارداد را enforce می‌کند. CI شاخه PR #199 موفق بود؛ CI پس از ادغام روی main در جریان بعدی با PR #200 و CI نهایی main بررسی شد.
- بدون migration/schema، بدون تغییر منطق مالی رسید و بدون تغییر CSS/JS.

## M18 — رفع race در اعتبارسنجی Scorecard (PR #200)

- PR #200 در main با merge SHA `439e3e881afd926b3edd8f0f1fc8db52cee4656e` ادغام شد.
- در `.github/workflows/php-lint.yml` گزارش وزن‌دار ابتدا با `node tests/progress-dynamic.cjs --write-docs` بازتولید و سپس با `--check-docs` بررسی می‌شود؛ این تغییر شکست کاذب ناشی از هم‌زمانی workflow بازسازی scorecard و CI اصلی را رفع می‌کند.
- CI شاخه PR: runهای `50625173684` و `50625179852`؛ هر چهار job موفق. CI پس از merge روی main: [50625331289](https://github.com/cognitive-kernel/Queuing-system/actions/runs/50625331289)؛ هر چهار job موفق.
- Browser E2E برابر **۸۱/۸۱ موفق**؛ PHP syntax/contracts، Frontend/AJAX/assets و MySQL migrations/integration نیز سبز.
- وضعیت جاری scorecard: **49.463٪** پیشرفت مهندسی، **50.537٪** باقی‌مانده؛ ۱/۶۴ ریزکار verified، ۵ درحال‌انجام، ۵۸ pending/blocked و ۰/۲۱ پذیرش نهایی.
- این تغییر صرفاً پایداری CI را بهبود می‌دهد و به‌تنهایی درصد تکمیل محصول یا پذیرش ماژول‌ها را افزایش نمی‌دهد.

## وضعیت پذیرش و کارهای باز

- Issue #33: پذیرش سراسری تمام تعاملات محلی بدون reload هنوز باز است؛ ۸۱ تست مرورگر فعلی موفق‌اند اما پوشش تمام کلیک‌ها/نقش‌ها/دستگاه‌ها و UAT کامل نیست.
- Issue #68: پذیرش نهایی معماری M15 هنوز باز است؛ ۹۰/۹۰ مورد بررسی Legacy تعیین‌تکلیف شده، اما این با پذیرش نهایی معماری یکسان نیست.
- P0/P1/P2 و وضعیت ۲۱ ماژول در `docs/REMAINING_WORK.fa.md` و `docs/PROJECT_PROGRESS_SCORECARD.fa.md` ثبت شده‌اند. اتصال واقعی بانک/PSP/SMS، تست نفوذ مستقل و UAT Windows/XAMPP هنوز شواهد عملیاتی ندارند.

---

# گزارش اجرای توسعه — ۲۰ دسامبر ۲۰۲۶

## M11 — QR محلی رسید

- PR #196: https://github.com/cognitive-kernel/Queuing-system/pull/196
- تغییر اجرایی: تولید QR از URL اعتبارسنجی HMAC امضاشده در مرورگر؛ بدون ارسال URL به سرویس ثالث.
- کد کتابخانه با مجوز MIT و اعلان حق نشر حفظ شده است.
- فایل‌های تغییرکرده: `src/views/receipt.php`، `public/assets/modules/receipt/js/receipt.js`، `public/assets/modules/receipt/css/receipt.css` و `tests/browser/receipt-print-profiles.spec.cjs`.
- آزمون: CI push `50608561252` و CI PR `50608565832` موفق؛ ۴ job در هر اجرا سبز؛ Browser E2E برابر ۸۱/۸۱.
- M11-T01: از ۵٪ به ۱۰٪؛ PDF فارسی دانلودی و پذیرش چاپگر واقعی باقی است.
- پیشرفت کل محاسبه‌شده: 49.453٪؛ باقی‌مانده 50.547٪؛ پذیرش نهایی ۰/۲۱.

## قواعدی که حفظ شدند

- عملیات محلی بدون reload کامل؛ چاپ استثنای صریح است.
- CSS/JS در پوشه اختصاصی ماژول receipt.
- بدون migration/schema و بدون وابستگی سرویس QR خارجی.
- ادغام در main فقط پس از موفقیت CI شاخه و PR.
