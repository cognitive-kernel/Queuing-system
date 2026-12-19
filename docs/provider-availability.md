Migration 019 adds weekly provider availability and partial-day absences. Assignment requires a covering working interval, no overlapping absence and peak simultaneous occupancy within capacity. Organization lock serializes assignments. Existing assigned bookings cannot be moved until provider-aware rescheduling is implemented. Reception records block ordinary booking mutation. Schedule administration must use the same organization lock and reject changes invalidating existing assignments. No provider UI or customer allocation is enabled yet.

## ۱۹ دسامبر ۲۰۲۶ — حفاظت از خدمت ارائه‌دهنده دارای نوبت آینده
در `ProviderServiceAssignmentService::save`، غیرفعال‌سازی یک خدمت برای ارائه‌دهنده در صورت وجود نوبت تأییدشدهٔ آینده با آخرین تخصیص معتبر (یا ارائه‌دهنده اولیه) یا رزرو ظرفیت پرداخت تأییدنشده مسدود می‌شود. بررسی تحت قفل سازمان، پیش از INSERT/UPSERT، با rollback و 409 است. تغییر تعرفه برای رزروهای جدید همچنان مجاز است و مبلغ ذخیره‌شده نوبت‌های موجود تغییر نمی‌کند. تست مستقل قرارداد مالکیت M04 پوشش داده شد؛ پذیرش واقعی ظرفیت هنوز در backlog باقی است.

## ۱۹ دسامبر ۲۰۲۶ — M04/M05/M08: یکسان‌سازی محاسبه ظرفیت ارائه‌دهنده با تاریخچه تخصیص

**انجام شد:** مخزن `ProviderAvailabilityRepository::available` اکنون نوبت‌های تاییدشده را بر اساس **آخرین** `booking_provider_assignments` محاسبه می‌کند و تنها در صورت نبود تاریخچه، `bookings.provider_id` را به‌عنوان fallback تاریخی می‌خواند. در نتیجه نوبت‌های قدیمی فاقد تاریخچه ظرفیت را اشتباهاً آزاد نشان نمی‌دهند، و پس از ارجاع واقعی نیز ارائه‌دهنده اولیه بی‌دلیل اشغال نمی‌ماند. بازه معکوس یا خالی `start >= end` رد می‌شود. محاسبه تداخل نوبت، hold پرداختی و ظرفیت همپوشان همچنان تحت قفل سازمان هنگام عملیات رزرو انجام می‌شود.

**تست MySQL:** در `tests/service-booking.php` حالت رزرو اولیه قدیمی بدون تاریخچه، مستثنا کردن خود نوبت، بازگشت ظرفیت بعد از حذف، ارجاع به ارائه‌دهنده دیگر و رد بازه معکوس بررسی می‌شود. اجرای تست‌ها فقط روی تراکنش rollbackشونده انجام می‌گیرد. migration جدید لازم نیست.

**الزام UI و ساختار فایل:** هیچ تغییر مرورگر یا full reload در این اصلاح نیست. قرارداد همیشگی: اقدامات محلی از AJAX/JSON و `data-ajax-region` مرتبط استفاده کنند؛ ناوبری صریح، خروج، PSP، چاپ و دانلود استثنا هستند. CSS/JS تحت `public/assets/modules/<module>/{css,js}` و مشترک زیر `public/assets/shared/{css,js}` بمانند.

**باقی‌مانده:** UAT کلیه رفتارهای بدون رفرش #33، معماری #68، اتصال پرداخت/SMS/بانک واقعی، ممیزی دسترسی، استقرار و آزمون بار. درصد رسمی ۴۸٫۹۰٪ پیشرفت/۵۱٫۱۰٪ باقی‌مانده و پذیرش نهایی ۰/۲۱ تا فراهم‌شدن شواهد کامل بدون تغییر است.

