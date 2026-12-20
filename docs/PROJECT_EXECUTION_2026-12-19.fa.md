## ۲۰ دسامبر ۲۰۲۶ — M18/M01: حفظ فوکوس و اسکرول در به‌روزرسانی AJAX کاربران (PR #189)

- PR #189 با merge SHA `e8a8ad14d095b922c7c47f8e69b390e499bdc263` در `main` ادغام شد. فایل اجرایی تغییرکرده فقط `public/assets/modules/users/js/users.js` است و آزمون مربوط در `tests/browser/users-partial.spec.cjs` قرار دارد.
- پس از تغییر وضعیت کاربر و صفحه‌بندی، فقط ناحیه `user-directory` جایگزین می‌شود؛ فوکوس به ناحیه جدید برمی‌گردد و document، DOM نامرتبط و موقعیت اسکرول حفظ می‌شوند. مسیر خطای 403 نیز بدون reload، ارسال مجدد یا جایگزینی ناحیه بررسی می‌شود.
- CI شاخه push با run `50583315120`، CI مربوط به PR با run `50583318325` و CI پس از ادغام روی main با run `50583428132` هر چهار job را با موفقیت گذراندند؛ در Browser E2E تمام ۸۱ آزمون موفق شدند.
- M18-T03 از ۳٪ به ۴٪ رسید؛ پیشرفت مهندسی پویا بر اساس رجیستری وزن‌دار **49.294٪** و باقی‌مانده **50.706٪** است. M18 برابر **52.83٪** و M15 برابر **66.34٪** باقی می‌ماند. پذیرش نهایی همچنان **۰/۲۱ ماژول** است و Issue #33 بسته نشده است.
- بدون migration/schema و بدون تغییر CSS؛ قرارداد عدم رفرش کامل صفحه و پوشه‌بندی `public/assets/modules/<module>/{css,js}` و `public/assets/shared/{css,js}` همچنان الزامی است.

## ۱۹ دسامبر ۲۰۲۶ — M18: ثبت رسمی پیشرفت مرورگر و Scorecard (PR #187)

- PR #187 با SHA `2afb4461a63213f09998160e002f033f99869425` در main ادغام شد؛ M18-T03 از ۲٪ به ۳٪ رسید و Scorecard پویا به **49.289٪** پیشرفت و **50.711٪** باقی‌مانده به‌روزرسانی شد.
- CI شاخه `50509541252` و PR `50509555936` هر چهار job را موفق گذراندند؛ CI پس از merge روی main `50509793765` و بازسازی Scorecard `50509793803` نیز موفق شدند.
- وضعیت پذیرش تغییر نکرد: Issue #33 باز است و ۰/۲۱ ماژول پذیرش نهایی دارند. افزایش امتیاز فقط به یک سناریوی مرورگری جدید مستند در PR #186 مربوط است.

## ۱۹ دسامبر ۲۰۲۶ — M03/M18: آزمون فیلتر تاریخ اشتراک بدون رفرش (PR #186)

- آزمون Playwright در `tests/browser/admin-calendar.spec.cjs` انتخاب دو تاریخ شمسی و ارسال فیلتر درآمد اشتراک را با adapter واقعی `admin.js` و موتور `partial-actions.js` پوشش می‌دهد.
- درخواست GET با هدر partial و دو تاریخ ISO ثبت می‌شود؛ فقط ناحیه `subscription-revenue` جایگزین می‌شود و document، فرم نامرتبط مدیریت، تاریخچه URL و focus حفظ می‌شوند.
- PR #186 با SHA `0a604732d5eabe162be5b0aa7a8b1270156817c3` در main ادغام شد. CI شاخه پس از rerun `50508927612`، CI PR `50508932171` و CI پس از merge `50509288547` هر چهار job را موفق گذراندند.
- M18-T03 از ۲٪ به ۳٪ افزایش یافت؛ پیشرفت مهندسی پویا از 49.284٪ به 49.289٪ می‌رسد. Issue #33 و پذیرش نهایی ۲۱ ماژول همچنان باز است؛ این فقط یک سناریوی مرورگری دیگر است.
- تغییر فقط در آزمون و مستندات است؛ کد اجرایی، CSS/JS محصول و schema دیتابیس تغییر نکرده‌اند.

## ۱۹ دسامبر ۲۰۲۶ — M13/M18: پذیرش دکمه‌های نمایشگر صف بدون رفرش (PR #183)

- آزمون Playwright جدید برای «فعال‌سازی صدا» و «تمام‌صفحه» اضافه شد؛ هر دو کنترل باید در همان سند اجرا شوند و عناصر نامرتبط و ریشه صف حفظ شوند.
- آزمون همچنین درخواست polling را GET هم‌مبدأ و غیرناوبری بررسی می‌کند. CI شاخه `50497608733` و PR `50497618002` هر چهار job را با موفقیت گذراندند؛ PR #183 با SHA `d3442dca7b78053307dd94a12731da721f319122` در main ادغام شد.
- M18-T03 از ۱٪ به ۲٪ افزایش یافت؛ شاخص پویا پس از بازسازی scorecard برابر 49.284٪ است. پذیرش کامل Issue #33 همچنان باز است؛ این تغییر تنها یک برش مرورگری است.
- بدون تغییر کد اجرایی، CSS/JS یا دیتابیس؛ فایل آزمون در `tests/browser/queue-display-runtime.spec.cjs` قرار دارد.

## ۱۹ دسامبر ۲۰۲۶ — M05/M15: تزریق Database مشترک به رزرو عمومی (PR #180 — ادغام‌شده)

- `BookController` از `ControllerFactory` یک نمونه `Database` دریافت می‌کند؛ OrganizationDirectoryRepository، OrganizationProfileRepository، SocialLinksRepository، BookingPricePolicyRepository، BookingRepository و PublicServiceOfferingsRepository همگی از همان اتصال استفاده می‌کنند.
- `findOrg()` و `availableSlots()` پارامتر اختیاری Database دریافت می‌کنند تا مسیر رزرو عمومی بدون ساخت اتصال مستقل، query سازمان، سیاست زمان‌بندی، برنامه کاری، تعطیلات و تعرفه را با همان اتصال اجرا کند. فراخوان‌های قبلی بدون پارامتر Database همچنان سازگارند.
- تست‌های `book-controller-contracts.php`، `ajax-customer.cjs` و `module-ownership.cjs` برای tenant guard، تزریق اتصال و جلوگیری از بازگشت factory پنهان تقویت شدند.
- PR #180 با merge SHA `e487b2935188779a5cc8f4e7cc13421f8ac35243` ادغام شد؛ push CI `50494973958`، PR CI `50494979155` و post-merge main CI `50495138551` هر چهار job را گذراندند.
- M15-T01: ۱۲٪ ← ۱۳٪؛ پیشرفت مهندسی پویا **49.279٪**، باقی‌مانده **50.721٪** و M15 برابر **66.34٪**. بدون migration/schema و بدون تغییر CSS/JS؛ پذیرش نهایی M15 و Issue #33 همچنان باز است.

## ۱۹ دسامبر ۲۰۲۶ — M06/M18: پذیرش مرورگری فیلتر تاریخ مدیریت نوبت (PR #178)

- تست `tests/browser/manage-bookings-partial.spec.cjs` فیلتر GET تاریخ را با مسیر موفق و خطای 422 پوشش می‌دهد.
- مسیر موفق فقط چهار ناحیه وابسته را جایگزین می‌کند؛ document، پنل مالی و ناحیه پذیرش ثابت می‌مانند. مسیر خطا نیز تمام نواحی و document را حفظ می‌کند.
- CI شاخه push `50492724470` و PR `50492735744` هر چهار Job را گذراندند. PR در main با SHA `e1ebb5fda32bfabfecbcbb04ff9321eb2de24df5` ادغام شد.
- M18-T03 برای ثبت همین برش پذیرش، ۱٪ در registry پیشرفت گرفت؛ scorecard پویا پس از ثبت آن ۴۹٫۲۷۰٪ کل، ۵۰٫۷۳۰٪ باقی‌مانده و M18 برابر ۵۲٫۵۱٪ را محاسبه می‌کند. ۳/۶۴ ریزکار درحال انجام و ۱/۶۴ تأییدشده‌اند.
- فقط یک سناریوی مدیریت نوبت پوشش داده شد؛ پذیرش تمام تعاملات، موبایل/RTL و خطاهای شبکه در Issue #33 همچنان باز است.

## ۱۹ دسامبر ۲۰۲۶ — M15: حذف factoryهای اتصال دیتابیس بلااستفاده (PR #177)

- factoryهای اتصال پنهان از سه Service حذف شدند و تست معماری جدید این مرز را enforce می‌کند.
- PR #177 با SHA `fee6fa7de78a68c7ff2cab11904b27b016992efe` ادغام شد؛ CI پس از merge `50492580766` و scorecard `50492580748` موفق شدند.

# وضعیت اجرایی، ۱۹ دسامبر ۲۰۲۶

## تغییرات کد تکمیل‌شده

## ۱۹ دسامبر ۲۰۲۶ — M04/M05/M08: یکسان‌سازی محاسبه ظرفیت ارائه‌دهنده با تاریخچه تخصیص

**انجام شد:** مخزن `ProviderAvailabilityRepository::available` اکنون نوبت‌های تاییدشده را بر اساس **آخرین** `booking_provider_assignments` محاسبه می‌کند و تنها در صورت نبود تاریخچه، `bookings.provider_id` را به‌عنوان fallback تاریخی می‌خواند. در نتیجه نوبت‌های قدیمی فاقد تاریخچه ظرفیت را اشتباهاً آزاد نشان نمی‌دهند، و پس از ارجاع واقعی نیز ارائه‌دهنده اولیه بی‌دلیل اشغال نمی‌ماند. بازه معکوس یا خالی `start >= end` رد می‌شود. محاسبه تداخل نوبت، hold پرداختی و ظرفیت همپوشان همچنان تحت قفل سازمان هنگام عملیات رزرو انجام می‌شود.

**تست MySQL:** در `tests/service-booking.php` حالت رزرو اولیه قدیمی بدون تاریخچه، مستثنا کردن خود نوبت، بازگشت ظرفیت بعد از حذف، ارجاع به ارائه‌دهنده دیگر و رد بازه معکوس بررسی می‌شود. اجرای تست‌ها فقط روی تراکنش rollbackشونده انجام می‌گیرد. migration جدید لازم نیست.

**الزام UI و ساختار فایل:** هیچ تغییر مرورگر یا full reload در این اصلاح نیست. قرارداد همیشگی: اقدامات محلی از AJAX/JSON و `data-ajax-region` مرتبط استفاده کنند؛ ناوبری صریح، خروج، PSP، چاپ و دانلود استثنا هستند. CSS/JS تحت `public/assets/modules/<module>/{css,js}` و مشترک زیر `public/assets/shared/{css,js}` بمانند.

**باقی‌مانده:** UAT کلیه رفتارهای بدون رفرش #33، معماری #68، اتصال پرداخت/SMS/بانک واقعی، ممیزی دسترسی، استقرار و آزمون بار. درصد رسمی ۴۸٫۹۰٪ پیشرفت/۵۱٫۱۰٪ باقی‌مانده و پذیرش نهایی ۰/۲۱ تا فراهم‌شدن شواهد کامل بدون تغییر است.



## ۱۹ دسامبر ۲۰۲۶ — M04/M05/M08: منع غیرفعال‌سازی خدمت دارای نوبت آینده

**کد:** `ProviderServiceAssignmentService::save` اکنون پیش از غیرفعال‌کردن خدمت ارائه‌دهنده، زیر قفل سازمان و تراکنش، نوبت‌های تأییدشده آینده را بر اساس آخرین تخصیص یا ارائه‌دهنده اولیه و holdهای بانکی تأییدنشده را بررسی می‌کند. در صورت وجود تخصیص باز، با 409 و rollback رد می‌شود. تعرفه آینده قابل تغییر می‌ماند اما snapshot نوبت‌های موجود دستکاری نمی‌شود.

**تست:** `tests/provider-owned-services-contracts.php` اجازه و رد مسیر غیرفعال‌سازی، انتخاب آخرین ارائه‌دهنده، وجود hold، تفکیک سازمان، عدم درج/ثبت audit در رد تراکنش و rollback را می‌سنجد. SQL پارامتری است؛ migration جدید لازم نیست.

**ثبات SPA/Assets:** عملیات مدیریت این بخش همچنان AJAX با `data-ajax-region` مرتبط است، نه full reload؛ فایل‌های JS/CSS اختصاصی زیر `public/assets/modules/<module>/{js,css}` و مشترک زیر `public/assets/shared/{js,css}` می‌مانند. پذیرش UAT تمامی دکمه‌ها #33 و معماری #68 همچنان باز است.

**کارهای باز:** workflow انتقال یا لغو ایمن نوبت پس از غیرفعال‌سازی، ظرفیت/تقویم منابع، PSP و SMS واقعی، امنیت و استقرار مستقل، بار و UAT. درصد رسمی ۴۸٫۹۰٪/۵۱٫۱۰٪ و پذیرش نهایی ۰/۲۱ تا شواهد کامل ثابت است.



## ۱۹ دسامبر ۲۰۲۶ — M06/M14/M16/M18: نوبت‌های ناوبری مرورگر و لینک‌های سازمانی بدون رفرش

**پیاده‌سازی:** موتور مشترک `public/assets/shared/js/partial-actions.js` اکنون هنگام Back/Forward در میانه درخواست AJAX، مقصد جدید را ثبت و GET قبلی را لغو می‌کند؛ پاسخ کهنه پیش از تعویض هر ناحیه یا بازنویسی history رد می‌شود. در POST در حال اجرا، درخواست تراکنشی دوباره ارسال نمی‌شود و پس از مشخص‌شدن نتیجه، تنها نمای مقصد فعلی به‌صورت GET بازیابی می‌شود. لینک داخلی مربوط به سازمان دیگر حتی اگر download/CSV باشد، پیش از ناوبری واقعی متوقف می‌شود؛ دانلود معتبر و ناوبری صریح همچنان native می‌ماند. کنترل مجوز و CSRF سمت سرور تغییر نکرده است.

**تست:** `tests/browser/partial-history-tenant.spec.cjs` برای لینک سازمان دیگر و دانلود نامعتبر بدون هیچ درخواست شبکه، Back حین GET با AbortController و Back حین POST بدون تکرار عملیات ایجاد شد؛ حفظ document، پنل بیرونی و URL بررسی می‌شود. `tests/partial-no-reload-contracts.cjs` اکنون تمام ۱۲ فایل JS ماژولی، انحصار نواحی و قرارداد history را بررسی می‌کند.

**استاندارد توسعه:** هر اقدام محلی فقط `data-ajax-region` مرتبط را عوض کند؛ navigation صریح، PSP، چاپ، دانلود و خروج استثنا هستند. CSS/JS مخصوص هر ماژول زیر `public/assets/modules/<module>/{css,js}`، امکانات عمومی زیر `public/assets/shared/{css,js}`. این بسته به تغییر دیتابیس نیاز ندارد.

**در حال انجام/باز:** پذیرش سراسری همه کلیک‌ها و فیلترها #33، M15/#68 و تست واقعی موبایل، اتصال بانک/PSP/SMS، استقرار، امنیت مستقل، آزمون بار و UAT. عدد رسمی ۴۸٫۹۰٪ پیشرفت/۵۱٫۱۰٪ باقی‌مانده و ۰/۲۱ پذیرش نهایی تا داشتن شواهد کامل بدون تغییر است.



## ۱۹ دسامبر ۲۰۲۶ — M10/M16: تفکیک بارگذار صورت‌حساب و تأییدکننده پیوند دستی

**انجام شد:** در `BankStatementDisputeService` تصمیم `manual_link` توسط همان کاربری که فایل CSV صورت‌حساب را بارگذاری کرده با خطای 403 رد می‌شود. اعتبارسنجی پیش از اتصال دستی علاوه‌بر تطابق سازمان، حساب، مبلغ، تأیید مستقل رسید، نبود اصلاح و عدم ثبت تکراری، اکنون `receipt.method === reception_payment_accounts.method` را نیز الزامی می‌کند. مسیرهای `investigate` و `unmatched_final` همچنان ثبت تصمیم مستند هستند؛ هیچ مسیر انسانی به‌عنوان تأیید واقعی API بانک معرفی نمی‌شود.

**تست یکپارچه MySQL:** در `tests/statement-disputes.php` سه نقش جداگانه (ثبت‌کننده رسید، واردکننده فایل/تأییدکننده رسید، تصمیم‌گیر مستقل) پوشش داده شدند؛ آزمون ثبت تصمیم توسط واردکننده فایل و عدم تطابق POS/transfer اضافه شد و کنترل‌های سابق مبلغ، مستأجر، pending/rejected، تکرار و عدم تغییر اصل سند حفظ شدند. migration لازم نیست.

**همچنان الزامی:** همه اقدامات درون صفحه فقط منطقه `data-ajax-region` مرتبط را بدون reload کامل تغییر دهند؛ ناوبری صریح، PSP، پرینت، دانلود و خروج استثنا هستند. CSS/JS باید تحت `public/assets/modules/<module>/{css,js}` یا `public/assets/shared/{css,js}` قرار بگیرند. درصد رسمی ۴۸٫۹۰٪/۵۱٫۱۰٪ و پذیرش نهایی ۰/۲۱ تا شواهد بیشتر ثابت است.


## ۱۹ دسامبر ۲۰۲۶ — M10/M16: جلوگیری از تغییر سند مالی رسیدگی‌شده

**تکمیل کد:** `ManualReceiptCorrectionService` با قفل سازمان/رسید و یک تراکنش، رسیدهای دارای تأیید یا رد مستقل و رسیدهای پیوندشده با صورت‌حساب یا رأی مغایرت را در برابر هر اصلاح مستقیم جدید محافظت می‌کند. `ManualReceiptReviewService` پذیرشِ رسیدی را که قبلاً مبلغش اصلاح شده منع می‌کند، اما اجازه ثبت رد برای خروج از صف انتظار باقی می‌ماند. اصلاح اولیه رسید فاقد سند بررسی همچنان با سقف مبلغ و وضعیت پذیرش باز انجام می‌شود.

**تست:** `tests/manual-receipt-reviews.php` حالت accepted/rejected و corrected-then-accepted و `tests/manual-receipt-corrections.php` پیوندهای مستقیم صورت‌حساب و مغایرت دستی را به‌صورت MySQL تراکنشی می‌آزمایند. migration جدید لازم نیست.

**الزام دائمی UI و ساختار:** تمام دکمه‌ها/فرم‌های محلی باید فقط `data-ajax-region` مربوط را با JSON/AJAX تغییر دهند؛ full reload فقط برای ناوبری صریح، خروج، PSP، چاپ و دانلود مجاز است. JS/CSS ماژول زیر `public/assets/modules/<module>/{js,css}` و مشترک زیر `public/assets/shared/{js,css}` می‌ماند.

**باقی:** بازپرداخت و بانک/PSP واقعی، مسیر مستقل اصلاح سند بعد از بسته‌شدن مالی، پذیرش امنیتی، استقرار و آزمون UAT و P2-01/#33، M15/#68. امتیاز رسمی ۴۸٫۹۰٪ مهندسی / ۵۱٫۱۰٪ باقی، ۰ از ۲۱ پذیرش نهایی تا جمع‌آوری شواهد کامل ثابت است.


## پیشرفت و باقیمانده ۲۱ ماژول

جدول بر اساس scorecard پویا است و تأیید آماده‌بودن انتشار نیست.

| ماژول | پیشرفت | باقیمانده | وضعیت |
|---|---:|---:|---|
| M01 — شرکت، واحد و مدیریت | 52.00٪ | 48.00٪ | partial |
| M02 — هویت، OTP و حساب | 53.00٪ | 47.00٪ | partial |
| M03 — تقویم و زمان‌بندی | 47.00٪ | 53.00٪ | partial |
| M04 — ارائه‌دهنده و منابع | 47.00٪ | 53.00٪ | partial |
| M05 — رزرو و لغو | 54.00٪ | 46.00٪ | partial |
| M06 — مدیریت نوبت | 49.00٪ | 51.00٪ | partial |
| M07 — پیامک و اعلان | 48.00٪ | 52.00٪ | blocked |
| M08 — درگاه و استرداد | 51.00٪ | 49.00٪ | blocked |
| M09 — پذیرش | 51.00٪ | 49.00٪ | partial |
| M10 — مالی و تسویه | 50.00٪ | 50.00٪ | blocked |
| M11 — رسید و چاپ | 44.00٪ | 56.00٪ | partial |
| M12 — صف و حضوری | 48.00٪ | 52.00٪ | partial |
| M13 — نمایشگر صف | 49.00٪ | 51.00٪ | partial |
| M14 — گزارش و داشبورد | 44.00٪ | 56.00٪ | partial |
| M15 — معماری و مالکیت فایل | 64.00٪ | 36.00٪ | partial |
| M16 — امنیت و حسابرسی | 46.00٪ | 54.00٪ | blocked |
| M17 — استقرار و Migration | 45.00٪ | 55.00٪ | blocked |
| M18 — تست و انتشار | 47.00٪ | 53.00٪ | blocked |
| M19 — تعرفه | 46.00٪ | 54.00٪ | partial |
| M20 — اشتراک | 48.00٪ | 52.00٪ | blocked |
| M21 — ارجاع | 44.00٪ | 56.00٪ | partial |

## کار در حال انجام و موارد باز

- **P0:** اتصال و آزمون واقعی PSP/بانک و استرداد، تطبیق مستقل گردش وجه، بررسی جامع مجوز و tenant isolation، HTTPS و secrets و بازیابی backup.
- **P1:** تکمیل منابع/تقویم ظرفیت، رزرو/صف و گردش پذیرش، ارسال SMS/OTP واقعی، گزارش و صادرات، اشتراک و تعرفه و ارجاع با آزمون end-to-end.
- **P2:** آزمون همه کلیک‌ها و فرم‌ها بدون refresh صفحه (Issue #33)، معماری/مالکیت فایل و مستندات پذیرش (Issue #68)، عملکرد موبایل و RTL و accessibility و load/UAT.

**وضعیت پذیرش:** ۰ از ۲۱ ماژول verified. **شاخص مهندسی تخمینی:** ۴۸٫۹۰٪ تکمیل / ۵۱٫۱۰٪ باقی. 

## قوانین غیرقابل‌چشم‌پوشی

تعامل محلی فقط منطقه مرتبط `data-ajax-region` را تغییر دهد. برای ناوبری صریح، پرداخت PSP، خروج، دانلود، چاپ استثنا ثبت شود. فایل‌های اختصاصی JS/CSS در `public/assets/modules/<module>/{js,css}` و مشترک‌ها در `public/assets/shared/{js,css}` بمانند. DB بدون دیتای عملیاتی است، اما schema را فقط با migration و آزمایش تغییر دهید. ادغام main فقط پس از موفقیت CI.


## ۱۹ دسامبر ۲۰۲۶ — M15/M06: تفکیک کنترلر خواندن و تغییرات مدیریت نوبت

`ManageBookingsController` اکنون پس از احراز دسترسی سازمان و rate-limit، عملیات POST را به `ManageBookingsPostController` واگذار می‌کند؛ مسیر GET و آماده‌سازی داده‌های view در کنترلر اصلی باقی مانده است. منطق actionهای قبلی بدون تغییر به فایل جدید منتقل شده و مالکیت آن در manifest ثبت شده است. تست `manage-bookings-post-controller-contracts.php` و قرارداد route به CI افزوده شدند. هیچ تغییر دیتابیس یا CSS/JS انجام نشده؛ قرارداد AJAX و regionهای موجود دست‌نخورده‌اند. پذیرش سراسری همه تعاملات #33 و سایر معیارهای M15 هنوز باز است.


## ۱۹ دسامبر ۲۰۲۶ — M15/M01: تفکیک کنترلر مدیریت سازمان

تمام شاخه POST `ManageController` به `ManagePostController` منتقل شد؛ کنترلر اصلی همچنان `requireManage` را پیش از dispatch اجرا می‌کند و GET/خواندن داده‌ها در همان کلاس باقی مانده است. rate-limit، CSRF و سرویس‌های موجود بدون تغییر حفظ شده‌اند. مالکیت فایل و تست‌های architecture/module/AJAX/POST contract به‌روزرسانی شدند؛ بدون تغییر دیتابیس یا asset.


## ۱۹ دسامبر ۲۰۲۶ — M15/M01: تفکیک POST مدیریت کل سایت

`AdminController` پس از اجرای `superadmin()` عملیات POST را به `AdminPostController` واگذار می‌کند. کنترل CSRF، rate-limit، allowlist و تمام actionهای سازمان، مدیر، طرح اشتراک، استرداد، authority، retry و اعتبار سازمان حفظ شده‌اند. رسیدها، export و تمام GETها در کنترلر اصلی باقی مانده‌اند. تست مستقل handler به PHP CI اضافه شده و تست‌های AJAX/مالکیت/معماری به‌روز شده‌اند. هیچ تغییر دیتابیس یا asset فرانت‌اند لازم نبود؛ رفتار بدون رفرش موجود حفظ شده است. پذیرش کامل همه دکمه‌ها و نقش‌ها همچنان باز است.


## ۱۹ دسامبر ۲۰۲۶ — M15/M06: جداسازی کنترلر خواندن مدیریت نوبت (PR #158)

- `ManageBookingsController` اکنون فقط ورودی route را مدیریت می‌کند: ابتدا `requireManage` و `findOrg` اجرا می‌شوند، سپس POST به `ManageBookingsPostController` و رندر GET به `ManageBookingsReadController` واگذار می‌شود.
- تمام آماده‌سازی داده‌های view، queryهای قبلی، فیلتر سازمان، تاریخ تهران، محاسبه مانده و رسیدها بدون تغییر رفتاری به read controller منتقل شدند؛ فایل view و نام متغیرهای مورد استفاده آن تغییر نکردند.
- مالکیت PSR-4 فایل جدید در `M15_FILE_OWNERSHIP.json` ثبت شد. تست مستقل `manage-bookings-read-controller-contracts.php`، تست‌های architecture/module ownership، route و AJAX به‌روز شدند و تست PHP جدید وارد CI شد.
- CI روی head نهایی PR (push: `50469453399`، pull_request: `50469458753`) و CI پس از merge روی main (`50469622955`) هر چهار job را با موفقیت گذراندند. scorecard refresh: `50469623008`.
- بدون migration/schema و بدون تغییر CSS/JS؛ قرارداد partial AJAX و عدم رفرش کامل صفحه حفظ شد.
- **اصلاح یادداشت قبلی:** rate-limit عملیات POST داخل `ManageBookingsPostController` باقی است؛ کنترلر ورودی جدید فقط authorization و dispatch را انجام می‌دهد. پذیرش کامل M06 و M15 هنوز باز است.


## ۱۹ دسامبر ۲۰۲۶ — M15/M06: انتقال queryهای پذیرش به Repositoryهای مالک (PR #160)

- query فهرست نوبت‌های پذیرش از `ManageBookingsReadController` به `ReceptionBookingListRepository::forDate` منتقل شد؛ شرط سازمان، تاریخ و `confirmed` بدون تغییر حفظ شده است.
- query حساب‌های دریافت از کنترلر خارج و در `ReceptionAccountRepository::allForOrganization` قرار گرفت؛ فیلدها و scope قبلی ثابت ماند.
- read controller دیگر SQL مستقیم ندارد. تست repository با PDO ساختگی، scope سازمان/تاریخ و خروجی حساب‌ها را بررسی می‌کند؛ architecture و module ownership نیز مرز جدید را enforce می‌کنند.
- CI روی head نهایی PR (push: `50470967332`، pull_request: `50470972323`) و پس از merge روی main (`50471152512`) هر چهار job را با موفقیت گذراندند. scorecard refresh: `50471152476`.
- بدون migration/schema و بدون تغییر CSS/JS یا view؛ قرارداد AJAX و عدم رفرش کامل صفحه حفظ شد.


## ۱۹ دسامبر ۲۰۲۶ — M06/M15: تزریق وابستگی Database به read model مدیریت نوبت (PR #162)

- در `ControllerFactory` یک نمونه `Queue\Infrastructure\Database` برای مسیر `manage-bookings` ساخته می‌شود و به `ManageBookingsController` تزریق می‌شود؛ همان نمونه به `ManageBookingsReadController` منتقل می‌شود.
- Repositoryها و Serviceهای read-side از اتصال تزریق‌شده استفاده می‌کنند؛ ساخت مکرر wrapperهای `Database(\db())` در این کنترلر حذف شد. ترتیب authorization، dispatch عملیات POST، scope سازمان، تاریخ تهران، view و رفتار موجود بدون تغییر باقی ماند.
- تست‌های `manage-bookings-read-controller-contracts.php`، `route-controller-contracts.php`، `architecture.php` و `module-ownership.cjs` مرز جدید را enforce می‌کنند.
- PR #162 با CI کامل روی head و CI پس از merge موفق ادغام شد؛ main SHA: `e9de6688cd5b1e8a5bcbf94dca05b2263a330287`؛ post-merge run: `50474099003` (چهار job موفق).
- بدون migration/schema و بدون تغییر CSS/JS؛ قرارداد AJAX و عدم رفرش کامل صفحه حفظ شد.


## ۱۹ دسامبر ۲۰۲۶ — همگام‌سازی مستندات و scorecard پس از PR #162 (PR #163)

- `docs/PROGRESS_TASKS.json`، `PROJECT_STATUS_CURRENT.fa.md`، `REMAINING_WORK.fa.md` و `M15_ARCHITECTURE_WORKSTREAM.fa.md` با merge SHA و CI واقعی PR #162 همگام شدند.
- M15-T01 از ۵٪ به ۶٪ رسید؛ scorecard پویا با محاسبه مجدد به ۴۹٫۲۱۴٪ کل و ۶۵٫۰۸٪ برای M15 رسید. M15-T01 همچنان in-progress است و پذیرش نهایی ۰/۲۱ باقی مانده است.
- PR #163 با push/PR CI سبز و پس از merge main CI `50474710135` ادغام شد؛ workflow بازسازی scorecard `50474710078` نیز موفق بود.


## ۱۹ دسامبر ۲۰۲۶ — M06/M15: حذف اتصال‌های پنهان از read model مدیریت نوبت (PR #165)

- چهار وابستگی `ManagedBookingsRepository`، `ProvidersRepository`، `ReferralPoliciesRepository` و `ReceptionOperatorRoleService` اکنون همان `Database` تزریق‌شده را دریافت می‌کنند؛ `ManageBookingsReadController` دیگر هیچ `fromCurrentConnection()` ندارد.
- تست‌های PHP و module ownership این مرز را enforce می‌کنند؛ MySQL، Browser E2E و همه jobهای CI پس از merge موفق شدند.
- main merge SHA: `a7327dd4075b32f3babdf68ca4694568bb76c556`؛ post-merge CI: `50476211057`؛ scorecard refresh: `50476211089`.
- M15-T01 از ۶٪ به ۷٪ رسید؛ M15 برابر ۶۵٫۲۶٪ و پیشرفت کل ۴۹٫۲۲۲٪ شد. M15 همچنان پذیرفته نشده است.
- بدون migration/schema یا CSS/JS؛ قرارداد partial AJAX و عدم full-page reload حفظ شد.


## ۱۹ دسامبر ۲۰۲۶ — M06/M15: تزریق Database به عملیات POST مدیریت نوبت (PR #167)

- `ManageBookingsController` اکنون همان نمونه `Database` ساخته‌شده در `ControllerFactory` را به `ManageBookingsPostController` و `ManageBookingsReadController` تزریق می‌کند.
- تمام سرویس‌ها و Repositoryهای مسیر POST (ارجاع، رسید، اپراتور، صورت‌حساب و مغایرت، بررسی/اصلاح دریافت، تخفیف، حساب مقصد، پذیرش، اعلان و تغییر نوبت) از اتصال تزریق‌شده استفاده می‌کنند؛ `new Database(db())` و `fromCurrentConnection()` از این handler حذف شدند.
- قراردادهای `manage-bookings-post-controller-contracts.php`، `manage-bookings-read-controller-contracts.php`، `route-controller-contracts.php`، `architecture.php` و `module-ownership.cjs` این مرز را enforce می‌کنند. یک انتظار قدیمی در تست معماری شناسایی و اصلاح شد؛ پس از اصلاح، تمام jobهای CI موفق شدند.
- PR #167: push CI `50477328251` و PR CI `50477331985`؛ پس از merge روی main، CI `50477470322` هر چهار job را با موفقیت گذراند. Merge SHA: `aa61071d738a8334af0ee822ed155412f3db43f5`.
- M15-T01 از ۷٪ به ۸٪ افزایش یافت؛ درصد پویا از registry محاسبه می‌شود. بدون migration/schema یا تغییر CSS/JS؛ authorization، CSRF، rate-limit، tenant scope، تراکنش‌ها، پیام‌های flash/redirect و رفتار AJAX حفظ شدند. پذیرش نهایی M15 و Issue #33 همچنان باز است.


## ۱۹ دسامبر ۲۰۲۶ — M01/M15: تزریق Database به عملیات POST مدیریت سازمان (PR #169)

- `ControllerFactory` یک نمونه `Database` به `ManageController` می‌دهد؛ کنترلر همان نمونه را به `ManagePostController` تزریق می‌کند.
- actionهای ارجاع، پرونده غیبت، تخصص، منابع قابل رزرو، تعرفه ارائه‌دهنده، خدمات، زمان استراحت، ارائه‌دهنده، نمایشگر و مدیریت سازمان از همان Database استفاده می‌کنند. `OrganizationManagementService` و `IntegrationSettingsService` نیز به repositoryهای دارای اتصال تزریق‌شده متصل شدند؛ factoryهای پنهان از مسیر POST و سرویس مدیریت سازمان حذف شدند.
- قراردادهای POST، architecture، module ownership، AJAX و آزمون PDO ایزوله به‌روزرسانی شدند. در ابتدا تست‌های مالکیت و یک تست سرویس قدیمی به سازنده بدون آرگومان وابسته بودند؛ انتظارها به DI جدید اصلاح و CI دوباره اجرا شد.
- PR #169: push `50479838143`، PR `50479842445`، post-merge main `50479995785`؛ هر چهار job موفق. Merge SHA: `bfcae069b4495fcbbfdc8beb21efab839fd25b44`.
- بدون migration/schema یا CSS/JS؛ authorization، rate-limit، CSRF، tenant scope، تراکنش‌ها، actionها، flash و redirect حفظ شدند.

## ۱۹ دسامبر ۲۰۲۶ — M01/M15: تزریق Database به read model مدیریت سازمان (PR #171)

- تمام queryهای GET در `ManageController` از همان Database تزریق‌شده استفاده می‌کنند؛ `fromCurrentConnection()`، `db()` و `SocialLinksService::connection()` از کنترلر حذف شدند.
- repositoryهای تکراری برای تخصص‌ها، نمایشگرهای صف، زمان‌های استراحت و اطلاعات سازمان در همان request reuse شدند؛ نام متغیرهای view، scope سازمان و خروجی view حفظ شد.
- قراردادهای `module-ownership.cjs`، `ajax-manage.cjs` و `architecture.php` به‌روز شدند. push CI `50480365966`، PR CI `50480403294` و post-merge main CI `50480579013` هر چهار job را گذراندند. Merge SHA: `ab08a1a9ac16129b78d2aa4fd348800583091f9e`.
- M15-T01 از ۸٪ به ۱۰٪ رسید؛ بدون migration/schema و بدون تغییر CSS/JS. رفتار AJAX موجود حفظ شده و پذیرش واقعی همه تعاملات Issue #33 همچنان باز است.

## ۱۹ دسامبر ۲۰۲۶ — پاک‌سازی PR تکراری #170

- PR #170 همان تغییر read-side M01 را تکرار می‌کرد که در PR #171 ادغام شده بود؛ تغییر کد آن جداگانه لازم نبود.
- دو assertion تکمیلی آن (عدم ساخت Database ثانویه و استفاده از SchedulingPolicyRepository و ReminderSettingsService تزریق‌شده) به `tests/architecture.php` در شاخه مستندات منتقل شد.
- PR #170 بدون merge بسته شد تا فقط یک مسیر تغییر معتبر در main باقی بماند.


## ۱۹ دسامبر ۲۰۲۶ — M01/M15: تزریق Database به مدیریت سایت و اشتراک (PR #173)

- `ControllerFactory` یک نمونه `Database` برای مسیر admin می‌سازد و آن را به `AdminController` و `AdminPostController` تزریق می‌کند.
- خواندن سازمان‌ها، رسیدها، سوابق/درآمد اشتراک و خروجی CSV؛ ثبت پلن، استرداد، authority، retry، اعتبار سازمان و عملیات `SiteAdministrationService` از همان اتصال استفاده می‌کنند. `AdministrationRepository` نیز در سرویس مدیریت سایت با همان Database ساخته می‌شود.
- `fromCurrentConnection()` از هر دو کنترلر حذف شد. قراردادهای admin POST، architecture، module ownership و AJAX به‌روز شدند؛ fixture PDO ایزوله مسیر factory را پوشش می‌دهد.
- PR #173: push CI `50481943237`، PR CI `50482030411` و post-merge main CI `50482196213`؛ هر چهار job موفق. Merge SHA: `a7368a99a2393358b233c87e000540aace81fe95`.
- M15-T01 از ۱۰٪ به ۱۱٪ رسید؛ بدون migration/schema یا تغییر CSS/JS. ترتیب superadmin، CSRF، rate-limit، audit، flash و redirect حفظ شد.


## ۱۹ دسامبر ۲۰۲۶ — M05/M08/M14/M15/M20: اتصال مشترک دیتابیس داشبورد (PR #175 — ادغام‌شده و CI سبز)

- `ControllerFactory` یک نمونه `Database` برای مسیر داشبورد ایجاد و به `DashboardController` تزریق می‌کند.
- خواندن شرکت‌های اشتراک، شاخص‌های مدیرکل، رزروهای مشتری، موقعیت صف و سوابق پرداخت از همان اتصال انجام می‌شود؛ سرویس نمایش مانده پرداخت نیز `ReceptionService` را با همان Database می‌سازد.
- فراخوانی‌های `fromCurrentConnection()` از DashboardController حذف شدند؛ تست‌های معماری و مالکیت این مرز را enforce می‌کنند. تست PDO ایزوله تعداد اتصال‌ها را برای مسیر مشتری، مدیرکل و درخواست بدون احراز می‌سنجد.
- PR #175: `refactor/m15-dashboard-shared-database`؛ merge commit در main برابر `2123106529ccf8edbdd41ada00a441b61dc15e3d`. CI پس از merge، run `50487541003`، هر چهار job موفق؛ بازسازی scorecard، run `50487540977`، موفق.
- M15-T01 از ۱۱٪ به ۱۲٪ در registry پیشرفت ثبت شد. بدون migration/schema یا CSS/JS؛ view، نقش‌ها، tenant scope و regionهای AJAX حفظ شدند. این PR به‌تنهایی پذیرش نهایی M15 یا Issue #33 را نمی‌بندد.


## ۱۹ دسامبر ۲۰۲۶ — M15: حذف factoryهای اتصال دیتابیس بلااستفاده

- `ReminderSettingsService`، `SmsTemplatesService` و `OrganizationManagementService` اکنون فقط وابستگی‌های تزریق‌شده را می‌پذیرند؛ factoryهای `fromCurrentConnection()` که اتصال PDO پنهان می‌ساختند حذف شدند.
- `tests/architecture.php` قرارداد منع factory اتصال پنهان را برای این سه Service enforce می‌کند. هیچ schema، migration، CSS یا JS تغییر نکرده است.
- این برش تا عبور CI خودش و CI پس از merge، پیشرفت verified یا افزایش درصد محسوب نمی‌شود.
