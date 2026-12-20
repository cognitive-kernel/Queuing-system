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
