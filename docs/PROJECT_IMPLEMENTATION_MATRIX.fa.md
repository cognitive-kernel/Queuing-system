## ۲۱ دسامبر ۲۰۲۶ — M14/P2-01: داشبورد مدیرکل با به‌روزرسانی جزئی

PR #244 در `main` ادغام شد. دکمه refresh داشبورد مدیرکل فقط ناحیه `system-dashboard-metrics` را از پاسخ GET هم‌مبدأ و اعتبارسنجی‌شده جایگزین می‌کند؛ document، sidebar، دکمه و سایر ناحیه‌ها حفظ می‌شوند. تست Playwright خطای HTTP، fragment تکراری و عدم navigation را نیز پوشش می‌دهد. CSS/JS در `public/assets/modules/dashboard/{css,js}` قرار دارند. CI شاخه PR `50748809855` و post-merge main `50749370687` هر چهار job موفق شدند. این قابلیت، آیتم «آمار زنده داشبورد مدیرکل» در Issue #33 را پوشش می‌دهد؛ پذیرش سراسری همه فرم‌ها/کلیک‌ها، موبایل RTL، خطاهای شبکه و UAT مالی همچنان باز است.

---

## ۱۶ دسامبر ۲۰۲۶ — M06/M15/M16: جلوگیری از ارسال POST با فیلد مخفی مجموعه دستکاری‌شده

**اصلاح اجرایی:** دو موتور AJAX در `public/assets/shared/js/partial-actions.js` و `public/assets/modules/manage-bookings/js/manage-bookings.js` پیش از درخواست POST مقدارهای اختیاری `route` و `org` موجود در `FormData` را با route و مجموعه مجاز در صفحه تطبیق می‌دهند. تفاوت مقدار با مسیر/مالک صفحه باعث توقف درخواست، نمایش پیام در همان بخش و عدم حرکت سند می‌شود. در GET محافظهای قبلی همچنان فعال‌اند. اعتبارسنجی سمت سرور و CSRF مستقل و اجباری باقی‌اند؛ این محافظ کلاینتی جایگزین کنترل دسترسی نیست.

**آزمون:** `tests/browser/partial-atomicity.spec.cjs` و `tests/browser/manage-partial.spec.cjs` دو POST دستکاری‌شده را با صفر درخواست شبکه، ثبات سند/پنل نامرتبط و حفظ URL بررسی می‌کنند. `tests/partial-no-reload-contracts.cjs` و `tests/ajax-manager.cjs` وجود محافظ را در CI enforce می‌کنند. CSS/JS مخصوص هر ماژول زیر `public/assets/modules/<module>/{css,js}` و ابزار مشترک زیر `public/assets/shared/{css,js}` نگهداری می‌شود.

**وضعیت:** هیچ migration یا دستکاری DB لازم نیست. پذیرش سراسری همه تعاملات #33، ممیزی کامل دسترسی سازمانی M16 و پایان معماری #68 هنوز باقی است. امتیاز رسمی ۴۸٫۹۰٪ مهندسی / ۵۱٫۱۰٪ باقی‌مانده و ۰/۲۱ پذیرش نهایی تا داشتن شواهد بیشتر ثابت است.

## ۱۶ دسامبر ۲۰۲۶ — M02: حفظ موقعیت صفحه در بازیابی رمز بدون رفرش

**کد:** در \u0060public/assets/modules/identity/js/identity.js\u0060 بعد از تأیید کامل و یکتابودن پاسخ فرم بازیابی رمز، وضعیت scroll افقی و عمودی قبل از replaceWith ذخیره و بلافاصله پس از جایگزینی تنها region `identity-form` برگردانده می‌شود؛ سند، بخش‌های نامرتبط، CSRF و سیاست منع ارسال خودکار مجدد پیامک بدون تغییر می‌مانند. ناوبری صریح به صفحه ثبت‌نام یا ورود همچنان مجاز است.

**تست:** سناریوی Playwright در `tests/browser/identity-flow-partial.spec.cjs` با کوچک‌شدن فرم، وجود DOM اصلی، عنصر نامرتبط، Y-scroll، دو درخواست POST/GET و عدم navigation را می‌سنجد؛ محافظ‌های `tests/ajax-identity.cjs` و `tests/partial-no-reload-contracts.cjs` اضافه شدند.

**ساختار:** JS/CSS اختصاصی زیر `public/assets/modules/identity/{js,css}` طبق فایل‌های موجود و مشترک‌ها در `public/assets/shared/{js,css}` می‌مانند. هیچ migration یا دستکاری دیتابیس نیاز نیست. M02 همچنان partial است و پذیرش سراسری همه کلیک‌ها (#33)، معماری (#68)، OTP/SMS واقعی، بررسی امنیت و UAT هنوز باز هستند. درصد رسمی صرفاً با مدل شواهد تغییر می‌کند؛ برآورد ۴۸٫۹۰٪ کل و ۰/۲۱ پذیرش نهایی فعلاً ثابت است.

# تصویر جامع وضعیت پروژه Queuing-system — ۱۵ دسامبر ۲۰۲۶

## ۱۶ دسامبر ۲۰۲۶ — M04/M05: مالکیت فهرست خدمات و وضعیت صف مشتری

**پیاده‌سازی:** `src/repositories/customer-bookings.php` و `src/repositories/service-types.php` حذف و `src/Application/Repository/CustomerBookingsRepository.php` (M05) و `ServiceTypesRepository.php` (M04) جایگزین شدند. `DashboardController` اکنون نوبت‌های مشتری و جایگاه صف را فقط از Repository صاحب‌ماژول می‌گیرد و `ManageController` فهرست خدمات را از Repository بررسی‌کننده نقش مدیر دریافت می‌کند. SQL همچنان مشتری، مجموعه و ارائه‌دهنده را تفکیک می‌کند؛ شمارش افراد جلوتر فقط برای `waiting` با `provider_id <=>` و ترتیب زمان/شناسه است. داده‌های نوبت و خدمات به سازمان دیگر نشت نمی‌کنند.

**تست و ساختار:** تست مستقل `tests/customer-queue-repository-contracts.php` با PDO مصنوعی جداسازی داده مشتری/سازمان، شمارش صف، حالت called/missed، محدودیت ۱۰۰ نوبت و عدم اجرای SQL برای مدیر فاقد مجوز را بررسی می‌کند. `tests/ajax-customer.cjs`، `tests/module-ownership.cjs`، `tests/architecture.php` و CI به فراخوان‌های PSR-4 منتقل شدند. مالکیت همه ۲۵۳ فایل ثبت شده و **۳۵ فایل migration-review** باقی است؛ ۵۵ مورد از ۹۰ مورد تعیین‌تکلیف شده. M15 بر اساس امتیاز معماری **۵۶٫۲۲٪** و مهندسی کل **۴۸٫۵۳٪** تخمینی است؛ هنوز ۰/۲۱ ماژول تأیید کامل نهایی دارد.

**قانون بدون رفرش کامل:** تغییر محلی فرم/فیلتر/دکمه باید صرفاً region مرتبط با `data-ajax-region` را به‌صورت اتمیک و با رد پاسخ تکراری، ناقص، متعلق به سازمان دیگر یا Redirect خودکار به‌روزرسانی کند. هیچ reload کامل یا ارسال مجدد خودکار POST مالی مجاز نیست؛ ناوبری صریح، خروج، PSP، چاپ و دانلود استثناست. CSS/JS مخصوص هر ماژول زیر `public/assets/modules/<module>/{css,js}` و مشترک زیر `public/assets/shared/{css,js}` باقی می‌ماند. تست دستی و مرورگر همه تعاملات هنوز مورد باز P2-01 / Issue #33 است.


## ۱۶ دسامبر ۲۰۲۶ — M01/M04/M06/M19: تغییرات گروهی Repository

**کد:** پنج فایل قدیمی `src/repositories/{administration,integrations,provider-specialties,managed-bookings,tariffs}.php` حذف و با Repositoryهای Namespaceدار متعلق به ماژول جایگزین شدند: `AdministrationRepository` و `IntegrationsRepository` برای M01؛ `ProviderSpecialtiesRepository` برای M04؛ `ManagedBookingsRepository` برای M06؛ `TariffsRepository` برای M19. کنترلر مدیریت، کنترلر رزروهای مدیریتی، سرویس ایجاد/تغییر مجموعه و اتصال سرویس، محاسبه زمان‌بندی و bootstrap به PSR-4 منتقل شدند.

**تست:** `tests/management-repository-contracts.php` با PDO جعلی مجوز ابرمدیر و مدیر مجموعه، SQL پارامتری، محدودیت واحد متخصص، مانده اعتبار سرویس، حفظ Secret قبلی در Update، تعرفه زمان‌دار و فهرست رزروهای محدود به ۱۰۰ ردیف را بررسی می‌کند. کنترل‌های معماری و مالکیت، قدم CI جدید و محاسبه پویا ثبت شده‌اند. ادغام فقط پس از سبز شدن CI.

**معیار UI بدون رفرش و نگهداری:** هر عملیات محلیِ دکمه، فرم یا فیلتر فقط `data-ajax-region` مرتبط را با fetch به‌روزرسانی کند و reload سند کامل ممنوع باشد. استثناها تنها تغییر مسیر عمدی، خروج، پرداخت بیرونی، چاپ و دانلودند. CSS/JS باید در `public/assets/modules/<module>/{css,js}` (مشترک: `public/assets/shared/{css,js}`) قرار گیرد، با مالک مشخص در `docs/M15_FILE_OWNERSHIP.json`. تست پذیرش همه عمل‌های واقعی در مرورگر/موبایل هنوز انجام‌نشده است و مسئله #33 باز می‌ماند.

**پیشرفت ساختاری:** ۵۳/۹۰ مورد معماری رفع‌شده، **۳۷ فایل migration-review باز**؛ M15 **۵۵٫۷۸٪** تکمیل / ۴۴٫۲۲٪ باقی؛ تخمین کل مهندسی **۴۸٫۵۱٪** / ۵۱٫۴۹٪ باقی. شمار ۰/۲۱ ماژول verified بدون تغییر است. برای انتشار هنوز اتصال PSP واقعی، تطبیق مالی، SMS/OTP، امنیت مستقل، مهاجرت/استقرار و پذیرش مرورگر/صف و چاپ باقی مانده‌اند.


## ۱۶ دسامبر ۲۰۲۶ — M01/M10/M13/M14: فهرست مجموعه، پرداخت و نمایشگر صف

**تغییرات اجراشده:** چهار فایل قدیمی `src/repositories/organization.php`، `payment-reports.php`، `payment-history.php` و `queue-displays.php` حذف شده و با Repositoryهای صاحب‌ماژول `OrganizationDirectoryRepository` (M01)، `PaymentReportsRepository` (M14)، `PaymentHistoryRepository` (M10) و `QueueDisplaysRepository` (M13) جایگزین شدند. تمام مصرف‌کننده‌های کنترلر مدیریت، مدیرکل، گزارش‌ها، داشبورد و خدمات تغییر نام مجموعه و دو تست دیتابیس مالی و نمایشگر بازنویسی شدند. برچسب وضعیت پرداخت از helper سراسری به متد امن `statusLabel` منتقل شد. CSV گزارش مالی همچنان یک PDOStatement بدون محدودیتِ صفحه نمایش دریافت می‌کند.

**حفاظت و تست:** تست مستقل PDO ساختگی `tests/owned-repository-batch-contracts.php` برای مجوز ابرمدیر، ویرایش فقط سازمان مجاز، SQL پارامتری، فیلتر دوره مالی، گزارش کامل CSV، فهرست پرداخت مشتری، نمایشگر و جلوگیری از دسترسی غیرمجاز اضافه شد. تست معماری و مالکیت و CI به‌روز شد؛ هر تغییری فقط پس از موفقیت تست‌های push و PR و بررسی شاخه به main منتقل می‌شود.

**قاعده UI اجباری:** همه دکمه‌ها، فیلترها و فرم‌هایی که در همان مسیر کار می‌کنند باید فقط `data-ajax-region` مرتبط را با fetch/partial به‌روزرسانی کنند؛ هرگونه `location.reload()` ممنوع است. کلیک روی مسیرهای واقعی دیگر، چاپ، دانلود، خروج و پرداخت خارجی استثنا هستند. CSS/JS باید زیر `public/assets/modules/<module>/{css,js}` یا `public/assets/shared/{css,js}` قرار گیرد؛ مالکیت تک‌تک فایل‌ها در `docs/M15_FILE_OWNERSHIP.json` ثبت می‌شود. تست تمام دکمه‌های واقعی در مرورگر/موبایل و تمرکز/scroll هنوز باز است.

**شاخص ساختاری بعد از این تغییرات:** ۴۸ از ۹۰ مورد تعیین‌تکلیف شده؛ **۴۲ فایل migration-review** باقی است. M15 **۵۴٫۶۷٪** و مهندسی کل **۴۸٫۴۶٪** تکمیل تخمینی؛ ۰/۲۱ ماژول تأیید کامل نهایی دارند. تا پیش از گواهی و اجرای واقعی، این ارقام نشانگر آمادگی انتشار نیست.


## 2026-12-16 — دسته اصلاحات M01/M03/M08/M14 و قرارداد بدون رفرش

**پیاده‌سازی:** چهار فایل قدیمی `src/repositories/{integration-policy,organization-breaks,customer-topups,sms-reports}.php` حذف و با Repository/Service مستقل `IntegrationPolicyRepository` (M01)، `OrganizationBreaksRepository` (M03)، `CustomerTopUpPresentationService` (M08) و `SmsReportsRepository` (M14) جایگزین شدند. همه فراخوان‌های کنترلرها، زمان‌بندی، گزارش، خدمات تنظیم اتصال و ارسال پیامک CLI به کلاس‌ها وصل شدند. دسترسی مدیریت، انتخاب مالک سرویس والد/فرزند، محدودیت پارامتر نوع سرویس به `sms/payment`، قرارداد خطا/مجوز، کوئری SQL پارامتری، محدودیت تاریخ گزارش و تراکنش‌ها بدون تغییر قرارداد حفظ شده‌اند.

**تست و معماری:** تست PDO جعلی مستقل `tests/scoped-integration-repository-contracts.php` برای ایزوله‌بودن سازمان، اعتبار بازه، سطح دسترسی، محدودکردن ستون دینامیک، سیاست مرکزی پیامک، تقویم استراحت و خاموش‌بودن پرداخت افزوده شد. `tests/partial-no-reload-contracts.cjs` برای بررسی نبودن `location.reload()` در اسکریپت‌های ۱۰ ماژول و حفظ تعویض اتمیک region، کنترل سازمان و ناوبری hash اضافه شد؛ با CI گیت‌ها اجرا می‌شوند. تست مرورگر واقعی و دستگاه‌های مختلف برای همه اعمال هنوز مانده است؛ اجرای این تست‌ها به‌تنهایی تکمیل P2-01 محسوب نمی‌شود.

**قواعد اجباری:** دکمه، فرم، فیلتر و عملیات درون صفحه فقط `data-ajax-region` مرتبط را با fetch/partial JSON به‌روز کنند؛ صفحه کامل reload نشود. ناوبری صریح بین صفحات، درگاه پرداخت، چاپ، دانلود و خروج استثناست. پاسخ ناقص/سازمان دیگر نباید DOM را تغییر دهد. CSS/JS باید در `public/assets/modules/<module>/{css,js}` و فایل‌های مشترک در `public/assets/shared/{css,js}` باشند؛ پوشه ریشه برای asset آزاد نیست. تغییرات دیتابیس فقط با migration و تست برگشت‌پذیری انجام شوند.

**برآورد پویا:** معماری M15 **۵۳٫۷۸٪ تکمیل / ۴۶٫۲۲٪ باقی**، کل مهندسی **۴۸٫۴۲٪ تکمیل / ۵۱٫۵۸٪ باقی**، ۴۴ مورد از ۹۰ مورد معماری تعیین‌تکلیف شده و **۴۶ فایل migration-review** باز است. وضعیت تحویل نهایی همچنان **۰ از ۲۱ ماژول verified** است. بخش‌های P0 پرداخت واقعی/تطبیق بانک، امنیت مستقل، مهاجرت/استقرار و تست پذیرش عملیاتی بسته نشده‌اند.


## ۱۶ دسامبر ۲۰۲۶ — M01/M14: مهاجرت گروهی فهرست عمومی و داشبورد مدیریتی

**تغییرات کد:** `src/repositories/directory.php` و `src/repositories/dashboard.php` حذف و با Repositoryهای مستقل `src/Application/Repository/DirectoryRepository.php` (مالک M01) و `src/Application/Repository/SystemDashboardRepository.php` (مالک M14) جایگزین شده‌اند. مسیرهای `HomeController`، `UsersController` و `DashboardController` از PSR-4 استفاده می‌کنند. SQLهای مجموعه‌های مجاز با اعتبار والد/فرزند، صفحه‌بندی کاربران تا حد ۱۰۰۰۰۰، ممنوعیت تغییر وضعیت ابرمدیر، افزایش `session_version` برای ابطال نشست‌ها و چهار شاخص سیستم به تاریخ تهران حفظ شده‌اند.

**تست و امنیت:** تست مستقل `tests/directory-dashboard-repository-contracts.php` با PDO ساختگی دامنه تاریخ‌ها، محدودیت صفحه‌بندی، پارامترهای SQL، بازدارنده ابرمدیر و چهار خروجی شاخص را بررسی می‌کند. تست‌های قبلی `tests/dashboard-controller-contracts.php` و `tests/account-users-controllers.php` با قرارداد جدید سازگار شدند. تمام فایل‌های PHP و CSS/JS باید دارای مالک در `docs/M15_FILE_OWNERSHIP.json` باشند.

**UX بدون رفرش:** کلیک روی فرم/فیلترهای محلی صرفاً region مربوط را با AJAX تغییر دهد، بدون reload سند و بدون تغییر ناخواسته فوکوس/scroll؛ تغییر صفحه واقعی، درگاه پرداخت، چاپ، دانلود و خروج استثناست. فایل‌های UI در `public/assets/modules/<module>/{css,js}` می‌مانند. پذیرش واقعی روی تمام صفحات/موبایل و مرورگر در Issue #33 باز است.

**برآورد:** ۴۰ از ۹۰ مورد معماری رفع‌شده، **۵۰ migration-review** باز، M15 = **۵۲٫۸۹٪**، کل مهندسی **۴۸٫۳۸٪**؛ هیچ‌یک از ۲۱ ماژول هنوز verified نشده است. موارد باقی‌مانده P0/P1/P2 طبق ماتریس پذیرش بازند.


## ۱۶ دسامبر ۲۰۲۶ — M02/M15 و تقویت AJAX

**تغییرات ثبت‌شده در شاخه و PR توسعه:** `src/repositories/accounts.php` با `src/Application/Repository/CustomerAccountRepository.php` جایگزین شد. سه کنترلر `AuthController`، `AccountController` و `ResetController` اکنون مستقیماً از Repository دارای Namespace استفاده می‌کنند. قواعد امنیتی حفظ شده: hash کردن رمز، SQL پارامتری، جلوگیری از تغییر رمز مدیر/ابرمدیر با SMS، کنترل recovery، قفل منطقی compare-and-swap تغییر رمز، چرخش session و CSRF در کنترلرها. تست PDO ساختگی `tests/customer-account-repository-contracts.php` و assertion معماری/مالکیت به CI افزوده شدند.

**قانون اجباری بدون رفرش:** `public/assets/shared/js/partial-actions.js` اکنون لینک دارای hash متفاوت روی همان route را برای navigation واقعی حفظ می‌کند و آن را اشتباهاً به fetch/replace تبدیل نمی‌کند. بقیه فرم‌ها و دکمه‌های محلی تنها region مربوطه را با AJAX به‌روز می‌کنند؛ هیچ `location.reload()` مجاز نیست. عبور بین صفحات، PSP، خروج، دریافت CSV و چاپ، navigation واقعی هستند. تست جامع مرورگر و موبایل همچنان در #33 باز است. CSS/JS باید فقط داخل `public/assets/modules/<module>/{css,js}` یا `public/assets/shared/{css,js}` بماند.

**پیشرفت تخمینی پس از ادغام:** M15 = **۵۲٫۴۴٪**، کل مهندسی **۴۸٫۳۵٪**، ۳۸/۹۰ مورد معماری حل‌شده و ۵۲ فایل migration-review باز. هیچ‌یک از ۲۱ ماژول پذیرش نهایی ندارد؛ P0 پرداخت واقعی/استرداد/تطبیق بانک، امنیت مستقل، مهاجرت/استقرار و تست UAT همچنان بازند.


## ۱۶ دسامبر ۲۰۲۶ — M03/M19/M20: انتقال سیاست‌های برنامه‌ریزی، قیمت رزرو و بازه اشتراک

**تغییرات انجام‌شده در PR #93 (تا تأیید CI و ادغام، در شاخه توسعه):** سه helper سراسری `src/repositories/booking-price-policy.php`، `src/repositories/scheduling-policy.php` و `src/repositories/subscription-period.php` به ترتیب با `src/Application/Repository/BookingPricePolicyRepository.php`، `src/Application/Repository/SchedulingPolicyRepository.php` و `src/Application/Domain/SubscriptionPeriod.php` جایگزین شدند. همه مسیرهای مشتری/رزرو حضوری/ثبت رزرو، تقویم مدیر/محاسبه اسلات‌ها، مالی اشتراک و خروجی اشتراک به کلاس‌های دارای مالکیت PSR-4 متصل شده‌اند.

**سلامت، امنیت و داده:** وراثت قیمت فرزند از والد، `booking_mode` و درصد بیعانه، تاریخ بازه اشتراک در Asia/Tehran با پایان انحصاری UTC و allowlist نام ستون‌های SQL حفظ شده است. سیاست زمان‌بندی قبل از write مجوز `requireManage` را کنترل، سازمان را در تراکنش `FOR UPDATE` قفل و اعتبارسنجی می‌کند، با SQL پارامتری ذخیره و audit می‌نویسد؛ خطا rollback می‌شود. migration پایگاه داده لازم نیست.

**آزمون و UX:** تست `tests/modular-policies-contracts.php` و assertion معماری/مالکیت فایل در CI افزوده شدند. هیچ CSS/JS به مسیر اشتباه منتقل نشده؛ قاعده پوشه‌ای `public/assets/modules/<module>/{css,js}` ثابت است. هیچ فرم/دکمه محلی حق full-page reload ندارد؛ فقط region مربوطه از طریق AJAX تغییر می‌کند؛ انتقال واقعی به PSP، خروج، چاپ و دانلود استثناست. تست پذیرش واقعی تمام صفحات و موبایل همچنان در #33 باز است.

**پیشرفت تخمینی پس از سبز شدن CI:** ۳۷ از ۹۰ مورد معماری حل‌شده، ۵۳ legacy باز؛ M15 برابر ۵۲٫۲۲٪ و کل پروژه ۴۸٫۳۴٪. هیچ‌یک از ۲۱ ماژول هنوز verified نشده است. موارد حیاتی پرداخت/بازپرداخت، بانک، امنیت، بار و استقرار واقعی همچنان بازند.


## ۱۶ دسامبر ۲۰۲۶ — M15/M07: Repository مستقل صف اعلان رزرو

**انجام‌شده:** فایل Legacy `src/repositories/booking-notifications.php` حذف و جای خود را به `src/Application/Repository/BookingNotificationsRepository.php` با مالک M07 داد. عملیات مشاهده آخرین ۱۰۰ اعلان و ارسال مجدد پیام‌های ناموفق اکنون مستقیماً در `ManageBookingsController` از Repository دارای Namespace فراخوانی می‌شوند. SQL پارامتری و محدود به سازمان، `requireManage`، تغییر وضعیت اتمیک فقط در حالت `failed` و منع ارسال مجدد پیام `superseded` حفظ شده‌اند. شناسه پیام نامعتبر پیش از SQL رد می‌شود. هیچ migration یا دست‌کاری schema لازم نیست.

**آزمون و UX:** تست `tests/booking-notification-repository-contracts.php` با PDO ساختگی، محدودیت سازمان، مجوز، عدم تکرار، منع `superseded`، گزارش `rowCount`، خروجی لیست و خطای SQL را بررسی می‌کند. تست مستقل به CI افزوده شده است. پنل `notifications` در ماژول `manage-bookings` با AJAX همان بخش و وابستگی‌هایش را به‌روز می‌کند، نه صفحه کامل؛ پوشه‌بندی CSS/JS باید `public/assets/modules/<module>/{css,js}` بماند. پذیرش واقعی تمام تعاملات همچنان در Issue #33 باز است.

**وضعیت تخمینی:** ۲۵۳ فایل مالک‌دار، ۸۷ namespaced، ۳۶ asset ماژولی، ۷۴ supported، **۵۶ migration-review**. ۳۴ مورد از ۹۰ پایه معماری حل شده (۳۷٫۷۸٪). پیشرفت M15 **51.56٪** و مهندسی کل **48.31٪**، باقی‌مانده **51.69٪**. هیچ یک از ۲۱ ماژول پذیرش نهایی ندارد؛ پنج P0، دوازده P1 و چهار P2 همچنان بازند.


## ۱۶ دسامبر ۲۰۲۶ — M15/M07: انتقال تنظیمات اعلان به ساختار مستقل

**پیاده‌سازی:** سه فایل Legacy `src/repositories/sms-templates.php`، `src/services/sms-templates.php` و `src/services/reminder-settings.php` حذف و با چهار کلاس PSR-4 با مالک M07 جایگزین شدند: `SmsTemplatesRepository`، `SmsTemplatesService`، `ReminderSettingsRepository` و `ReminderSettingsService`. فراخوانی‌ها در `ManageController` و `organization-management.php` مستقیماً از Service استفاده می‌کنند. قواعد اعتبارسنجی قالب و بازه ۰ تا ۱۰۰۸۰ دقیقه حفظ شده است. عملیات نوشتن اکنون با تراکنش، قفل سازمان `FOR UPDATE`، SQL محدود به سازمان و audit و rollback ایمن انجام می‌شود. هیچ تغییر دیتابیس یا Migration لازم نیست.

**آزمون و UX:** تست `tests/notification-settings-contracts.php` نقش مجاز، قالب/مقدار نامعتبر، خواندن scoped، قفل، audit، عدم تغییر در شکست و rollback را پوشش می‌دهد و به CI اضافه شده است. مدیریت همچنان فقط پنل `sms-templates` را با AJAX به‌روز می‌کند، نه کل صفحه؛ `tests/ajax-manage.cjs` این قرارداد را کنترل می‌کند. CSS/JS باید در `public/assets/modules/<module>/{css,js}` بمانند و فایل مشترک تنها در `public/assets/shared/{css,js}` قرار گیرد.

**وضعیت قابل اندازه‌گیری:** ۲۵۳ فایل با مالک، ۸۶ namespaced، ۳۶ asset ماژولی، ۷۴ supported، **۵۷ فایل migration-review** باقی. ۳۳ مورد از ۹۰ پایه معماری رفع شده‌اند (۳۶٫۶۷٪). M15 تخمینی **51.33٪** و مهندسی کل **48.30٪** (باقی‌مانده **51.70٪**). پذیرش نهایی همچنان ۰/۲۱ ماژول؛ Issue #33 و #68، ۵ P0، ۱۲ P1 و ۴ P2 و تست واقعی PSP/SMS/بانک/امنیت بازند. این اعداد تخمینی‌اند و معادل آمادگی انتشار نیستند.


## ۱۶ دسامبر ۲۰۲۶ — M15/M01: یکپارچه‌سازی پروفایل عمومی مجموعه

**انجام‌شده در بستهٔ توسعه:** دو فایل `src/repositories/organization-profile.php` و `src/services/organization-profile.php` حذف و کد در `src/Application/Repository/OrganizationProfileRepository.php` و `src/Application/Service/OrganizationProfileService.php` سامان‌دهی شد. `BookController`، `ManageController` و `src/services/organization-management.php` مستقیماً از کلاس‌های PSR-4 استفاده می‌کنند. خروجی view شامل مشخصات عمومی، برچسب‌های نه فیلد و لینک‌های OpenStreetMap/Google Maps حفظ شده است.

**امنیت و داده:** کنترل نقش `requireManage` پیش از نوشتن، اعتبارسنجی UTF-8 و طول فیلدها، ایمیل و تلفن عمومی، جفت بودن مختصات و محدودیت عرض/طول جغرافیایی، فراخوانی SQL پارامتری و محدود به `organization_id` اجرا می‌شود. در عملیات ذخیره، سطر سازمان قفل و وجود آن تأیید می‌شود؛ audit و upsert در تراکنش قرار دارند و خطا منجر به rollback می‌شود. هیچ migration یا دست‌کاری schema لازم نبود.

**تست:** `tests/organization-profile-contracts.php` بدون اتصال واقعی به دیتابیس، اعتبارسنجی، مختصات، تولید لینک نقشه، انکار نقش، دامنه سازمانی، ترتیب مقادیر ذخیره، قفل سازمان، audit و rollback را بررسی می‌کند. تست مستقل به CI افزوده و قراردادهای معماری، مالکیت فایل و AJAX مدیریت تقویت شد.

**الزام بدون رفرش:** فرم `public_profile` همچنان تنها پنل `profile-form` را با `public/assets/modules/manage/js/manage.js` و `public/assets/shared/js/partial-actions.js` به‌روز می‌کند. CSS/JS باید صرفاً در `public/assets/modules/<module>/{css,js}` و مشترک‌ها در `public/assets/shared/{css,js}` قرار گیرند. آزمون سراسری همه کلیک‌ها و فیلترها همچنان در Issue #33 باز است.

**گزارش درصد و وضعیت:** ۲۵۲ فایل مالک‌دار: ۸۲ namespaced، ۳۶ ماژولی، ۷۴ supported، **۶۰ migration-review** شامل ۳۲ repository و ۲۸ service قدیمی؛ **۳۰ مورد از ۹۰ پایه معماری حل شده** (۳۳٫۳۳٪). پیشرفت تخمینی M15 **۵۰٫۶۷٪** و مهندسی کل **۴۸٫۲۷٪**، باقی‌مانده **۵۱٫۷۳٪**؛ هیچ یک از ۲۱ ماژول پذیرش نهایی نگرفته است.

**کارهای باز:** ۶۰ فایل Legacy، تکمیل پذیرش M15/#68، آزمون کامل بدون reload/#33، پنج P0 حیاتی، دوازده P1، چهار P2، بانک/PSP/SMS عملیاتی، ممیزی امنیت و آزمون استقرار. ادغام تنها پس از موفقیت تست‌های Push و PR روی آخرین SHA مجاز است.


## ۱۶ دسامبر ۲۰۲۶ — M15 / M03 + M21: انتقال گروهی تقویم و ارجاع به کلاس‌های مستقل

**انجام‌شده در بستهٔ توسعه:** سه فایل Legacy `src/repositories/schedule-rules.php`، `src/repositories/referral-policies.php` و `src/services/referral-policies.php` حذف و با `src/Application/Repository/ScheduleRulesRepository.php`، `src/Application/Repository/ReferralPoliciesRepository.php` و `src/Application/Service/ReferralPolicyService.php` جایگزین شدند. عملیات ایجاد/حذف برنامه هفتگی، استثنای تاریخی و خواندن/ذخیره سیاست ارجاع در همان مسیرهای مدیریت و مدیریت رزرو متصل شدند؛ مسیر Legacy بازنمی‌گردد.

**صحت داده و امنیت:** همه درخواست‌های SQL از پارامترهای bind شده و scope سازمان استفاده می‌کنند. پیش از تغییر ساعت یا سیاست ارجاع، ردیف سازمان `FOR UPDATE` قفل می‌شود و وجود آن بررسی می‌گردد. جلوگیری از هم‌پوشانی قوانین ساعات کاری، حذف جزئیات زمان/ظرفیت/قیمت روز تعطیل، حفاظت `requireManage`، پنج فیلد بولی معتبر ارجاع، ثبت audit، transaction و rollback در خطا حفظ شده‌اند. تغییر schema/migration لازم نبود.

**تست‌ها:** `tests/calendar-referral-repository-contracts.php` بدون پایگاه داده واقعی، مجوز سازمان، هم‌پوشانی تقویم، قفل و SQL scoped، روز تعطیل، حذف صحیح، ورودی نامعتبر ارجاع، audit و rollback را پوشش می‌دهد و به GitHub Actions اضافه شد. تست‌های `tests/architecture.php` و `tests/module-ownership.cjs` حذف wrapperها و مالکیت PSR-4 را کنترل می‌کنند.

**به‌روزرسانی جزئی و پوشه‌بندی:** فرم‌های `social_links`، `scheduling_policy`، `weekly` و `referral_policy_save` در `tests/ajax-manage.cjs` به پنل‌های `social-form`، `scheduling-policy`، `schedule-tables` و `referral-policy` محدود هستند. همان JS موجود در `public/assets/modules/manage/js/manage.js` و `public/assets/shared/js/partial-actions.js` اجرا می‌شود؛ هیچ رفرش کامل سند یا CSS/JS خارج از مسیرهای ماژولی مجاز نیست. پذیرش واقعی تمام تعاملات هنوز در Issue #33 باز است.

**گزارش پویا:** ۲۵۲ فایل مالک‌دار: ۸۰ namespaced، ۳۶ asset ماژولی، ۷۴ supported، **۶۲ migration-review** (۳۳ repository قدیمی + ۲۹ service قدیمی). از ۹۰ مورد پایه معماری **۲۸ مورد رفع شده** (۳۱٫۱۱٪). M15 تخمینی **۵۰٫۲۲٪**، مهندسی کل **۴۸٫۲۵٪** و باقی‌مانده **۵۱٫۷۵٪**. این تخمین مهندسی است، نه آمادگی انتشار؛ پذیرش نهایی همچنان **۰ از ۲۱ ماژول**.

**باقی:** ۶۲ فایل Legacy برای انتقال، معیارهای پذیرش M15/#68، آزمون سراسری همه کلیک‌ها و فیلترها بدون reload/#33، پنج P0 حیاتی، دوازده P1، چهار P2، اتصال واقعی بانک/PSP/SMS، ممیزی امنیت، استقرار Windows و UAT. هیچ ادغامی پیش از موفقیت CI روی آخرین SHA انجام نمی‌شود.


## ۱۶ دسامبر ۲۰۲۶ — M15/M01: شبکه‌های اجتماعی به Repository/Service مستقل منتقل شد

**انجام‌شده:** دو فایل قدیمی `src/services/social-links.php` و `src/repositories/social-links.php` حذف شدند. `src/Application/Service/SocialLinksService.php` و `src/Application/Repository/SocialLinksRepository.php` اکنون منطق لیست پلتفرم‌ها، اعتبارسنجی HTTPS، خواندن روابط و جایگزینی تراکنشی را در ساختار namespaced فراهم می‌کنند. هر دو کنترلر `BookController` و `ManageController` از همان Service استفاده می‌کنند و عملیات ذخیرهٔ مدیریت مجموعه با حفاظت `requireManage` انجام می‌شود.

**امنیت و سازگاری:** تمام پلتفرم‌های قبلی، خروجی Key-Pair و متغیرهای view حفظ شده‌اند. URL غیر HTTPS، دامنهٔ نامجاز، credential در URL، port، کاراکتر غیرمجاز و ورودی آرایه‌ای رد می‌شود. در عملیات ذخیره، سطر سازمان قفل و قبل از DELETE وجود سازمان اثبات می‌شود؛ audit، تراکنش و rollback حفظ شده‌اند.

**تست:** `tests/social-links-contracts.php` بدون اتصال واقعی به دیتابیس، اعتبارسنجی لینک، انکار نقش، محدودکردن SQL به سازمان، ترتیب قفل و DELETE/INSERT، audit/commit و rollback را بررسی می‌کند. آزمون جدید در CI افزوده شد؛ تست‌های معماری و مالکیت جلوی بازگشت فایل‌های قدیمی را می‌گیرند. تست AJAX پنل `social-form` و سایر پنل‌های مدیریت موجود حفظ شده‌اند.

**رفتار بدون رفرش و فایل‌بندی:** فرم social_links همچنان از `public/assets/modules/manage/js/manage.js` و `public/assets/shared/js/partial-actions.js` استفاده می‌کند و تنها پنل مربوط به آن را به‌روز می‌کند. هیچ CSS/JS خارج از `public/assets/modules/<module>/{css,js}` ایجاد نشده؛ قرارداد دائمی در `AGENTS.md` و `docs/UI_ASYNC_CONTRACT.fa.md` برقرار است.

**وضعیت:** مالکیت همچنان ۲۵۲ فایل: ۷۷ namespaced، ۳۶ ماژولی، ۷۴ supported، **۶۵ migration-review**. ۲۵ فایل از ۹۰ پایه معماری حل شده‌اند (۲۷٫۷۸٪). پیشرفت تخمینی M15 **۴۹٫۵۶٪** و مهندسی کل **۴۸٫۲۲٪** (باقی‌مانده **۵۱٫۷۸٪**)؛ این اعداد تأیید آمادگی انتشار نیستند و ۰/۲۱ ماژول پذیرش نهایی ندارد.

**باقی:** ۶۵ مورد legacy repository/service، آزمون سراسری همه کلیک‌ها و فیلترها بدون reload (#33)، پایان معیارهای معماری (#68)، پنج P0، دوازده P1، چهار P2 و تست عملیاتی بانک/PSP/SMS/امنیت/استقرار.


## ۱۶ دسامبر ۲۰۲۶ — M15/M06: Repository مستقل بازیابی رمز مدیر

**انجام‌شده:** فایل قدیمی `src/repositories/manager-recovery.php` حذف و منطق آن به `src/Application/Repository/ManagerRecoveryRepository.php` با `Queue\Infrastructure\Database` منتقل شد. ابزار مدیریتی CLI `bin/reset-manager-password.php` مستقیماً Repository جدید را فراخوانی می‌کند. شروط فقط مدیر/مدیرکل فعال، پارامترهای bind شده، الزام تغییر رمز و انقضای بازیابی ۳۰ دقیقه‌ای، hash ایمن، تراکنش، audit و rollback بدون تغییر باقی ماندند.

**تست:** `tests/manager-recovery-repository.php` با PDO/PDOStatement ساختگی، بدون دسترسی به دیتابیس واقعی، ترتیب پارامترها، محدودیت حساب فعال و شرط مدیریت، نتیجه صفر ردیف/یک ردیف و قرارداد CLI را می‌سنجد؛ در GitHub Actions ثبت شد. `tests/module-ownership.cjs` و `tests/architecture.php` بازگشت وابستگی قدیمی را رد می‌کنند.

**AJAX و دارایی:** تغییر فقط در ابزار CLI و لایه Repository است؛ هیچ فرم وب، رفتار کلیک، JS/CSS یا پایگاه داده دستکاری نشده. قرارداد دائمی بدون رفرش کامل در `AGENTS.md` و `docs/UI_ASYNC_CONTRACT.fa.md` برقرار می‌ماند. فایل‌های CSS/JS باید ماژولی بمانند.

**وضعیت:** مالکیت ۲۵۲ فایل: ۷۵ namespaced، ۳۶ ماژولی، ۷۴ supported، **۶۷ legacy migration-review** (۲۳ مورد حل‌شده از ۹۰ پایه). M15 تخمینی **۴۹٫۱۱٪**، کل پروژه **۴۸٫۲۰٪**، باقی‌مانده **۵۱٫۸۰٪**؛ هیچ یک از ۲۱ ماژول پذیرش نهایی نگرفته است.

**باقی:** ۶۷ مورد legacy، M15 DoD/#68، آزمون سراسری همه کلیک‌ها/#33، پنج P0، دوازده P1، چهار P2، بانک و PSP/SMS واقعی، ممیزی امنیت و UAT. ادغام تنها پس از موفقیت CI روی آخرین SHA انجام می‌شود.


## ۱۶ دسامبر ۲۰۲۶ — M15/M01: کنترلرهای مستقیم Superadmin و مدیریت واحد

**انجام‌شده:** `src/pages/admin.php` و `src/pages/manage.php` حذف شدند. درخواست‌های GET/POST آنها به `src/Application/Controller/AdminController.php` و `src/Application/Controller/ManageController.php` منتقل شدند. کنترل `Request::method`، مجوز `superadmin()` و `requireManage($org)`، CSRF، rate limit، ساخت واحد/مدیر، رسید/استرداد/فایل CSV اشتراک، تنظیمات واحد، منابع، ارائه‌دهندگان، تعرفه، SMS، ارجاع، نمایشگر و ارسال‌های POST حفظ شده‌اند. `Throwable` هنگام پردازش خطای پرداخت در namespace به شکل global استفاده می‌شود.

**قانون بدون رفرش:** فرم‌های تغییر مجموعه و مدیریت به‌وسیله `public/assets/modules/{admin,manage}/js` و کد مشترک `public/assets/shared/js/partial-actions.js` فقط `data-ajax-region` مرتبط را به‌روز می‌کنند. استثناهای واقعی خروجی CSV، رسیدهای مجاز و درگاه پرداخت‌اند. ناشناخته بودن action مانع fetch/بازآزمایی خودکار مالی می‌شود. هیچ CSS/JS جدید پراکنده ایجاد نشده؛ فایل‌ها در مسیر ماژول خود باقی‌اند.

**تست:** `tests/admin-manage-controller-contracts.php` با نقش‌های ساختگی و بدون پایگاه داده ترتیب احراز، انکار درخواست‌های خارج از سازمان، صحت شناسه رسید، CSRF و جلوگیری از تغییر مالی بدون مجوز را کنترل می‌کند. قراردادهای Node `tests/ajax-admin.cjs` و `tests/ajax-manage.cjs` و بررسی‌های `tests/architecture.php` و `tests/module-ownership.cjs` به کنترلر مستقیم متصل شدند؛ تست تازه در GitHub Actions ثبت شده است.

**مالکیت و درصد:** ۲۵۲ فایل PHP/asset دارای مالک؛ ۷۴ namespaced، ۳۶ ماژولی، ۷۴ supported، **۶۸ مورد migration-review**. ۲۲ مورد از ۹۰ پایه اصلاح شده (۲۴٫۴۴٪). درصد تخمینی معماری **۴۸٫۸۹٪** و کل پروژه **۴۸٫۱۹٪**؛ اینها نشانهٔ آماده‌بودن انتشار نیستند و ۰/۲۱ ماژول تأیید نهایی دارد.

**باقی:** #33 آزمون جامع تمام کلیک‌ها و فیلترها بدون رفرش، #68 تکمیل DoD معماری، ۶۸ فایل legacy repository/service، یکپارچگی واقعی مالی/بانکی/SMS، امنیت مستقل، مهاجرت/استقرار و UAT. ادغام فقط پس از موفقیت Push/PR CI نهایی مجاز است.


## ۱۶ دسامبر ۲۰۲۶ — M15/M05: کنترلر مستقیم ثبت رزرو و حفاظت از AJAX

**انجام‌شده:** `src/pages/reserve.php` حذف و منطق درخواست POST به `src/Application/Controller/ReserveController.php` منتقل شد. احراز هویت، محدودسازی درخواست، CAPTCHA، تأیید موبایل، اعتبارسنجی انتخاب خدمت/ارائه‌دهنده/منبع، بررسی واحد و ظرفیت، انتخاب قیمت از سرور، مجوز درگاه و callback امن، تأیید commit رزرو رایگان و پاسخ JSON محدود حفظ شدند؛ پردازش مستقیم GET رد می‌شود. هیچ مهاجرت/تغییر دیتابیس لازم نبود.

**اصل بدون رفرش:** ثبت نوبت رایگان با AJAX تنها پنل `booking-slots` و وابستگی‌های مرتبط را به‌روز می‌کند، خطاهای پرداخت/رزرو به درخواست بعدی تبدیل خودکار نمی‌شوند؛ درخواست AJAX که نیازمند وجه باشد **قبل از PaymentHoldService** رد می‌شود. ناوبری به PSP در حالت مجاز و واقعی تنها استثنای مستند است. CSS/JS رزرو زیر `public/assets/modules/book/{css,js}` می‌ماند و `partial-actions.js` واقعاً مشترک زیر `public/assets/shared/js` است.

**تست و ساختار:** `tests/ajax-customer.cjs`، `tests/ajax-reception-walkin.cjs`، `tests/module-ownership.cjs` و `tests/architecture.php` به کنترلر مستقیم متصل شدند؛ ۲۵۴ فایل مالک‌دار، **۷۰ مورد migration-review**، ۲۰ مورد اصلاح‌شده از ۹۰ پایه. گزارش درصد پویا با `tests/progress-dynamic.cjs` و CI راستی‌آزمایی می‌شود.

**باز:** #33 آزمون سراسری همه کلیک‌ها بدون رفرش، #68 معیارهای کامل معماری، آزمایش PSP واقعی، استرداد، تطبیق مالی، ممیزی امنیت، سایر ۵ P0، ۱۲ P1 و ۴ P2 و UAT. بدون نتیجه موفق Push/PR CI نهایی، این تغییر نباید ادغام شود.


## ۱۶ دسامبر ۲۰۲۶ — M15/M09: پذیرش مستقیم و تفکیک Repository

**انجام‌شده:** `src/pages/reception.php` حذف شد؛ `ReceptionController` با استفاده از `Request::method` مستقیم فرایندهای GET و POST پذیرش را هدایت می‌کند. کنترل نقش `requireReception`، اعتبارسنجی واحد/تاریخ، rate limit، CSRF، تفکیک اختیار مالی، درخواست نوبت حضوری، تغییر وضعیت صف، درخواست تخفیف و پیام‌های UI حفظ شدند. SQL فهرست نوبت‌ها با شرط واحد و تاریخ از کنترلر به `src/Application/Repository/ReceptionBookingListRepository.php` منتقل شده است. هیچ Migration جدیدی لازم نبود.

**تست و فایل‌ها:** قراردادهای `tests/ajax-reception-users.cjs`، `tests/ajax-reception-walkin.cjs`، `tests/architecture.php`، `tests/module-ownership.cjs` به فایل‌های ماژولی جدید متصل شدند؛ ownership شامل ۲۵۵ فایل، ۷۴ namespaced، ۳۶ asset و **۷۱ مورد migration-review** است. CSS/JS پذیرش صرفاً زیر `public/assets/modules/reception/{css,js}` می‌ماند و `partial-actions.js` مشترک، `data-ajax-region` مرتبط و وابسته را به‌روز می‌کند، نه صفحهٔ کامل را. دانلود/پرداخت خارجی/ناوبری واقعی استثنا هستند.

**گزارش پویا:** بر اساس ۱۹ مورد بازبینی‌شده از ۹۰ پایه، M15 حدود **۴۸٫۲۲٪** و کل پروژه **۴۸٫۱۵٪** پیشرفت مهندسی تخمینی دارد؛ معیارهای پذیرش نهایی هنوز بازند. `node tests/progress-dynamic.cjs --check-docs` سازگاری جدول را در CI می‌سنجد.

**در جریان و مانده:** ۷۱ پرونده معماری، مسائل #33 و #68، ۵ P0، ۱۲ P1، ۴ P2، آزمون end-to-end نقش‌های پذیرش و پنل‌ها، بانک/PSP/SMS واقعی، ممیزی امنیت مستقل و UAT. ادغام فقط پس از موفقیت Push/PR CI روی آخرین SHA مجاز است.


## ۱۶ دسامبر ۲۰۲۶ — M15/M02: ورود و ثبت‌نام مستقیم در AuthController

**انجام‌شده:** `src/pages/auth.php` حذف شد و هر دو مسیر `login` و `register` با منطق مستقیم در `src/Application/Controller/AuthController.php` اجرا می‌شوند. ترتیب احراز، rate-limit، CAPTCHA، OTP، مقابله با حساب غیرفعال، تغییر اجباری رمز، fingerprint نشست، بازتولید session id و چرخش CSRF حفظ شدند؛ ORM/دیتابیس/مهاجرت جدیدی ایجاد نشد. تست‌های معماری/مالکیت/AJAX و کنترلر مستقل با مسیر مستقیم همسو شدند.

**پیشرفت پویای قابل بازتولید:** موارد باز M15 از ۷۳ به **۷۲** کاهش یافت (۱۸ مورد برطرف‌شده از ۹۰ پایه)، بدون اعلام پذیرش نهایی. در `docs/PROJECT_PROGRESS_SCORECARD.fa.md` فقط بخش علامت‌گذاری‌شده به‌صورت خودکار با `node tests/progress-dynamic.cjs --write-docs` بازتولید شده است؛ تخمین حدود **۴۸٫۱۴٪** پروژه و **۴۸٪** M15. درصد، آمادگی انتشار نیست.

**AJAX و فایل‌ها:** فرم login/register در `public/assets/modules/auth/js/auth.js` با same-origin POST و نمایش خطا در همان `identity-form` کار می‌کند؛ صرفاً موفقیت واقعی ورود به داشبورد یا تغییر رمز مجاز به ناوبری است. هیچ CSS/JS خارج از `public/assets/modules/<module>/{css,js}` ساخته نشده و فایل‌های foundation مشترک در `public/assets/shared/{css,js}` باقی می‌مانند. قانون بدون full reload، اعتبارسنجی منطقه قبل از mutation و ممنوعیت تکرار خودکار POST برای تمامی ماژول‌ها الزام دائمی است.

**در جریان/باز:** ۷۲ فایل کاندید معماری، Issue #33 سناریوهای تمام کلیک‌ها و Issue #68 معیارهای M15، پنج P0، دوازده P1، چهار P2، آزمایش بانک/PSP/SMS واقعی، آزمون امنیت مستقل و UAT و انتشار. درصد و این گزارش تنها برای Commit پس از تأیید Push/PR CI قابل استناد است.


## ۱۶ دسامبر ۲۰۲۶ — گزارش پیشرفت پویا و محافظت AJAX (M18/M15)

**انجام‌شده در این تغییر:** اندازه‌گیری خودکارِ قابل‌بازتولید `tests/progress-dynamic.cjs` بر اساس خط پایه ثابت ۲۱ ماژول، `docs/PROGRESS_BASELINE.json`، موارد واقعی `migration-review` در فایل مالکیت، و معیارهای پذیرش دارای شاهد `verified`. عدد این تغییر **48.13٪ پیشرفت مهندسی تخمینی**، باقی **51.87٪**؛ خط پایه **47.95٪**، افزایش **0.18 واحد درصد**. M15: **47.78٪** و **73 فایل نیازمند بازبینی از ۹۰ مورد آغازین**. این شاخص نه آماده‌بودن انتشار است و نه پوشش پذیرش محیط واقعی؛ `tests/progress-evidence.cjs` معیار مستقل را حفظ می‌کند.

**تست و مستندات:** `tests/progress-dynamic.test.cjs` تغییر تک‌مرحله‌ای، افزایش واقعی، جدایی ۲۱ ماژول، ممنوعیت تغییر مخفی خط پایه، شواهد `SHA/CI` و همسانی جدول گزارش را کنترل می‌کند. GitHub Actions گزارش را در Job Summary محاسبه و با `--check-docs` خطای عقب‌ماندن مستندات را تشخیص می‌دهد. دستور بازسازی: `node tests/progress-dynamic.cjs --write-docs`. اکنون هیچ درصد ثابت ۴۸٪ نباید به عنوان مقدار لحظه‌ای گزارش شود.

**اصلاح اجرایی بدون رفرش:** لایهٔ مشترک `public/assets/shared/js/partial-actions.js` دیگر HTTP redirect را خودکار دنبال نمی‌کند (`redirect:'error'`)؛ Redirect معتبر به فرمت JSON همچنان طبق قرارداد و با کنترل same-origin/route/tenant انجام می‌شود. `tests/browser/partial-atomicity.spec.cjs` در مرورگر کنترل می‌کند ۳۰۲ غیرمنتظره نتواند پنل یا document را تغییر دهد. تعاملات داخلی صرفاً `data-ajax-region` مرتبط و وابسته را با AJAX عوض کنند؛ ناوبری صریح، دانلود، چاپ، logout و PSP خارجی استثنا هستند.

**ساختار فایل:** CSS/JS مخصوص هر ماژول فقط زیر `public/assets/modules/<module>/{css,js}` و ابزار مشترک واقعی زیر `public/assets/shared/{css,js}` باشد؛ `docs/M15_FILE_OWNERSHIP.json` تمام فایل‌ها را کنترل می‌کند. **در حال انجام:** پذیرش all-button واقعی Issue #33 و معماری M15 Issue #68. **باقی:** ۷۳ پروندهٔ معماری، ۵ معیار P0، ۱۲ معیار P1، ۴ معیار P2، تأیید PSP/بانک/SMS واقعی، ممیزی امنیتی و استقرار. هیچ مورد بدون CI روی SHA نهایی برای merge به main پذیرفته نیست.


## به‌روزرسانی M15/M05: نمایش رزرو بدون Legacy (۱۵ دسامبر ۲۰۲۶)

**انجام‌شده:** انتقال منطق `pages/book.php` به `BookController`، تست GET-only/tenant-active، تست مرورگر رد fragment تکراری بدون reload، بازبینی ownership و CI. **در حال انجام:** تفکیک ۷۵ فایل legacy، کاهش requireهای سراسری، DI، ممیزی همه تعاملات فرم/تقویم بدون رفرش، کنترل‌های امنیت/tenant. **باقی‌مانده:** گیت‌های M15-A01–A08، Issue #33، ۵ P0، ۱۲ P1، ۴ P2. درصدها بدون ادعای پذیرش: کل≈۴۸٪، M15=۴۴٪. شرح ۲۱ ماژول: `docs/PROJECT_AUDIT_2026-12-15_M15-BOOK.fa.md`.



## M15/M05: داشبورد بدون واسط Legacy (۱۵ دسامبر ۲۰۲۶)

**انجام‌شده:** انتقال منطق `src/pages/dashboard.php` به `DashboardController` مستقیم، حفظ مسیر مشتری/مدیرکل، کنترل `requireUser` و tenant، دو region AJAX، تست مستقل `tests/dashboard-controller-contracts.php` در CI و اصلاح تست‌های معماری/مالکیت/AJAX. **در حال تکمیل:** ۷۶ کاندید migration-review، حذف requireهای legacy، DI و پذیرش سراسری همه کلیک‌ها بدون reload. **باقی‌مانده:** M15-A01–A08، ۵ P0، ۱۲ P1، ۴ P2، Issue #33 و تست زیرساخت و بانک واقعی. درصدهای تخمینی M15=۴۴٪ و کل≈۴۸٪ بدون تغییر. جزئیات تمام ۲۱ ماژول در `docs/PROJECT_AUDIT_2026-12-15_M15-DASHBOARD.fa.md`.



## گام M15/M05: حذف صفحه واسط لغو (۱۵ دسامبر ۲۰۲۶)

**انجام‌شده:** انتقال کامل `cancel.php` به `CancelController`، حفظ CSRF و احراز مشتری و کنترل روش POST، تست مستقل `tests/cancel-controller-contracts.php`، به‌روزرسانی assertions در `tests/ajax-customer.cjs` و `tests/module-ownership.cjs`. **در جریان:** تحلیل ۷۷ فایل Legacy و آزمون all-buttons AJAX بدون reload. **باز:** معیار M15-A01–A08، امنیت و بانک واقعی، ۵ P0، ۱۲ P1، ۴ P2. M15=۴۴٪ و کل≈۴۸٪ تخمینی. فایل‌های CSS/JS اختصاصی در پوشه `public/assets/modules/<module>/{css,js}` بمانند. جزئیات ۲۱ ماژول در `docs/PROJECT_AUDIT_2026-12-15_M15-CANCEL.fa.md`.



## بازآرایی M01/M02 زیر چتر M15 — ۱۵ دسامبر ۲۰۲۶

انجام‌شده در این برش: حذف `src/pages/account.php` و `src/pages/users.php`، اجرای مستقیم قراردادها در کنترلرهای PSR-4 با مالک M02/M01؛ اصلاح زمان init اسکریپت `public/assets/modules/users/js/users.js`. تست PHP مستقل، بازبینی گاردهای امنیتی، و دو سناریو مرورگر برای POST کاربران و pagination بدون full reload اضافه شد. **در حال تکمیل:** ۷۸ مورد legacy-review، DI و پذیرش همه تعاملات (#33). **باقی:** شواهد عملیاتی/امنیتی/بانکی و ۵ P0 + ۱۲ P1 + ۴ P2. M15=۴۴٪ و کل≈۴۸٪ تخمینی ثابت مانده. وضعیت دقیق همه ماژول‌ها در `docs/PROJECT_AUDIT_2026-12-15_M15-ACCOUNT-USERS.fa.md` آمده است.



## آخرین گام M15 — چهار مسیر با کنترلر مستقیم (۱۵ دسامبر ۲۰۲۶)

چهار Route Adapter `home.php`، `logout.php`، `reports.php`، `manage-bookings.php` از `src/pages` حذف و اجرای همان قراردادها به کنترلرهای PSR-4 منتقل شدند. مالکیت این کنترلرها به‌ترتیب M01/M02/M14/M06 باقی مانده است. `tests/route-controller-contracts.php` و `tests/module-ownership.cjs` پذیرش این برش را محدود و قابل آزمون می‌کنند. **۸۰ فایل migration-review** و معیارهای معماری A01–A08 باز هستند. گزارش کامل وضعیت ۲۱ ماژول در `docs/PROJECT_AUDIT_2026-12-15_M15-ROUTE-CONTROLLERS.fa.md`. الزام عدم full refresh روی هر عملیات محلی، ایزوله‌سازی CSS/JS ماژولی، CSRF و محدودسازی tenant پابرجاست. درصدهای دستی M15=۴۴٪ و کل≈۴۸٪ تغییر نکرده‌اند.



## به‌روزرسانی اجرایی M02 در چارچوب M15 — ۱۵ دسامبر ۲۰۲۶

**انجام‌شده در کد این برش:** حذف ۵ واسط Legacy مربوط به ارسال OTP و بازیابی رمز؛ انتقال منطق به `src/Application/Controller/OtpController.php` و `ResetController.php` (مالک M02)، با Bootstrap سرویس عمومی OTP و تست PHP مستقل، تست‌های Node و مرورگر موجود. JavaScript اختصاصی هویت از shared به `public/assets/modules/identity/js/identity.js` با مالک M02 منتقل و Layout اصلاح شد. خروجی AJAX `identity-form` و مراحل CAPTCHA/OTP/تغییر رمز حفظ شدند؛ تست واقعی تأمین‌کننده پیامک، CAPTCHA خارجی و همه ترکیب‌های نشست همچنان برای M02 **باز** است. ۸۴ فایل `migration-review` باقی‌اند؛ M15 ۴۴٪ تخمینی و M02 ۵۳٪ تخمینی ثابت مانده‌اند. بدون Migration/تغییر مدل داده. تفکیک CSS/JS هر ماژول و منع رفرش کامل در عملیات محلی الزامی است؛ برای Snapshot جدید به `docs/PROJECT_AUDIT_2026-12-15_M15-IDENTITY.fa.md` مراجعه شود.



## وضعیت جاری M15 — حذف دو ورودی Legacy و تثبیت مسیرهای Core (۱۵ دسامبر ۲۰۲۶)

**این بخش نسبت به اعداد قدیمی‌تر همین سند جدیدتر است؛ اعداد بخش‌های تاریخی زیر فقط baseline مراحل قبل‌اند.** در برش جاری، همه ۱۳ فرمان CLI و ۲۶ تست PHP دارای وابستگی به `src/core.php` به `src/core/init.php` منتقل شدند؛ فایل wrapper `src/core.php` حذف شد. Route allowlist بدون تغییر معنایی از `src/routes.php` به `src/core/routes.php` منتقل و `public/index.php`، `tests/ajax-auth.cjs`، `tests/module-ownership.cjs` اصلاح شدند. فقط `src/autoload.php` و `src/bootstrap.php` در ریشه `src` می‌مانند.

**آمار پس از تغییر:** ۲۳۶ فایل PHP در `src` (۷۳ namespaced، ۱۶۳ بیرون از Application)، ۳۶ دارایی CSS/JS در assetهای ماژولی یا مشترک، **۲۷۲ ورودی مالکیت**: ۷۳ namespaced، ۳۶ modular، ۷۴ supported، **۸۹ migration-review**. این ۸۹ مورد الزاماً باگ نیستند و برای انتقال امن باید فراخوانی‌ها و dependencyها بررسی شوند. M15 همچنان **۴۴٪ تخمینی / ۵۶٪ باقی** و کل پروژه حدود **۴۸٪ تخمینی / ۵۲٪ باقی**؛ شواهد پذیرش نهایی A01–A08 هنوز کامل نیست. این تغییر بدون Migration دیتابیس و بدون تغییر UI/JS/CSS است. الزام سراسری همه کلیک‌ها و عملیات محلی: **AJAX فقط روی پنل مرتبط و وابسته، بدون reload کامل**؛ دانلود/ناوبری واقعی استثناست و باید تست شود. محل CSS/JS هر ماژول `public/assets/modules/<module>/{css,js}` است. **۵ P0، ۱۲ P1، ۴ P2 و Issue #33 همچنان بازند.** موفقیت CI، PR و ادغام باید بر پایه شواهد GitHub مستقل تأیید شود.


## M15 — توسعه متمرکز و مالکیت قابل‌اندازه‌گیری (۱۵ دسامبر ۲۰۲۶)

**ماژول فعال M15 است؛ بعدی M01 و فقط پس از تکمیل تمام معیارهای پذیرش M15.** سند مرجع: `docs/M15_ARCHITECTURE_WORKSTREAM.fa.md`. ممیزی شاخه مبنا: ۲۳۶ فایل PHP در `src` (۷۳ فایل Namespaced و ۱۶۳ فایل بیرون از `src/Application`) و ۳۶ دارایی CSS/JS. `docs/M15_FILE_OWNERSHIP.json` برای **تمام ۲۷۲ فایل** مالک، لایه و وضعیت Lifecycle ثبت کرده است (۷۳ namespaced، ۳۶ modular، ۷۳ supported، ۹۰ migration-review). `tests/module-ownership.cjs` در CI نبود/افزودن فایل بدون مالک و عدم رعایت مسیر ماژولی را رد می‌کند. فایل `src/form-helpers.php` به `src/core/form-helpers.php` منتقل و Bootstrap و تست فراخوان آن اصلاح شد؛ فایل‌های PHP مسطح از ۸ به ۷ رسیدند. دیتابیس/Migration تغییر نکرده است.

**باز و در حال اجرا:** مهاجرت ۹۰ فایل نیازمند بررسی، حذف wrapperهای Legacy، تزریق وابستگی، تجزیه فایل‌های بزرگ، انطباق سبکی و قبولی انتهابه‌انتها. Viewهای فعال خارج Namespace لزوماً خطا نیستند. درصد M15 فعلاً همان **۴۴٪ تخمینی** است و بدون پذیرش A01–A08 و شواهد تست افزایش نمی‌یابد. همه معیارهای P0/P1/P2 قبلی همچنان بازند. حفظ کامل AJAX بدون full reload، ناحیه‌های وابسته، CSRF/tenant/idempotency و asset اختصاصی ماژول **الزام دائمی** است؛ ادغام فقط با CI موفق روی آخرین SHA انجام می‌شود.


> **مبنای قابل ردیابی:** شاخه `main` در آغاز این بررسی `a29c0f9b1224777904d2fc4f55d29a0e3a9a9be2`؛ CI موفق GitHub Actions `49492120025`؛ ۴۴۶ فایل و ۵۶ فایل Migration شماره‌گذاری‌شده 001–056 در مخزن؛ هیچ PR باز در لحظه بررسی؛ Issue باز #33. این سند وضعیت **کد و شواهد مخزن** را ثبت می‌کند، نه گواهی استقرار عملیاتی. بعد از هر Merge باید SHA و نتیجه جدید CI در این بخش به‌روزرسانی شود.
>
> «پیاده‌سازی موجود» با «پذیرش نهایی» متفاوت است. تمام ماژول‌ها تا تأیید معیارهای متناظر در `docs/PROJECT_REQUIREMENTS.fa.md` در وضعیت **توسعه/تکمیل و پذیرش باز** قرار دارند. ادعای درصد پیشرفت بدون ماتریس پذیرش معتبر ممنوع است.

## کلید وضعیت و منابع راستی‌آزمایی

- **موجود در main:** فایل/مسیر/تست مرتبط در نسخه مبنا مشاهده شده است؛ این عنوان اثبات تست واقعی نیست.
- **تکمیل نسبی:** زیرقابلیت مشخص پیاده شده ولی حداقل یک الزام اصلی، تست یا استقرار باز است.
- **باز:** معیار پذیرش هنوز محقق/اثبات نشده؛ ممکن است کد اولیه موجود باشد.
- **وابسته به محیط واقعی:** بانک، پیامک، تلویزیون، TLS، کاربران/نقش‌های عملیاتی و زیرساخت که CI شبیه‌سازی‌شده نمی‌تواند مستقلاً آن‌ها را تأیید کند.
- منابع: `docs/PROJECT_REQUIREMENTS.fa.md`، `docs/REMAINING_WORK.fa.md`، `docs/PROJECT_STATUS.fa.md`، `docs/UI_ASYNC_CONTRACT.fa.md`، `docs/ASSET_MODULE_LAYOUT.fa.md`، `docs/release-checklist.md`، `docs/security-review.md`، `AGENTS.md`. اسناد پیشین تاریخچه‌اند؛ این Snapshot برای وضعیت پایهٔ روز بر آن‌ها مقدم است.

## ماتریس همه ماژول‌ها (انجام‌شده / در حال تکمیل / باقی‌مانده)

| شناسه | دامنه | قابلیت‌های موجود در کد main | در حال تکمیل و معیارهای باز | مالکیت کد و آزمون | وضعیت |
|---|---|---|---|---|---|
| M01 | شرکت، واحد و مدیریت | تعریف سازمان و واحد، مدیر/مدیریت کاربران، پروفایل، لوگو، موقعیت، شبکه اجتماعی، اعتبار زمانی و پنل مدیریت | آزمون سراسری جداسازی داده/نقش، عنوان‌های قابل تنظیم، وراثت مجوزها، UX موبایل و چند دامنه خدمت | `src/pages/{admin,manage,users}.php`، `src/repositories/{administration,organization-profile,organization-validity}.php`، `public/assets/modules/{admin,manage,users}` | تکمیل نسبی |
| M02 | هویت و امنیت حساب | ورود/ثبت‌نام، OTP، بازیابی، تغییر رمز، نشست/CSRF/CAPTCHA/rate-limit و آزمون‌های AJAX | تحویل واقعی OTP، آزمون بازیابی انتهابه‌انتها، نقش‌ها و انقضای نشست، تست موبایل/RTL | `src/pages/{auth,otp,reset,account}.php`، `src/core/identity.php`، `tests/{otp.php,ajax-auth.cjs,ajax-identity.cjs}` | تکمیل نسبی |
| M03 | تقویم و زمان‌بندی | ساعات هفتگی/چندبازه، استراحت، تعطیلی و استثنا، ظرفیت و افق رزرو؛ `ScheduleRepository` | ارث‌بری کامل، تغییر قواعد کنار نوبت‌های موجود، هشدار تداخل، زمان‌های عبور از نیمه‌شب، تخصیص خودکار | `src/core/schedule.php`، `src/Application/Repository/ScheduleRepository.php`، `database/migrations/{020,031}_*.sql` | تکمیل نسبی |
| M04 | ارائه‌دهنده، تخصص و منابع | ارائه‌دهندگان و تخصص واحد، ساعات/غیبت، ظرفیت و منابع قابل رزرو با تقویم؛ migrations 018–019، 040، 042–044، 047 | تخصیص خودکار، پوشش انتقال مالی، تقویم مستقل کامل، ارجاع ایمن و پرونده غیبت | `src/Application/Repository/{ProviderAvailabilityRepository,ResourceAvailabilityRepository}.php`، `src/services/{providers,provider-specialties,bookable-resources}.php` | تکمیل نسبی |
| M05 | رزرو | رزرو و لغو، جلوگیری از تکرار، رزرو رایگان/پرداختی در مسیر جدا، مالکیت ظرفیت و ثبت مبلغ snapshot | آزمون بار/مسابقه و تمام مسیرهای ظرفیت، قفل منبع/ارائه‌دهنده، شرایط واقعی PSP و انتقال | `src/Application/Service/{BookingService,PaymentHoldService}.php`، `src/Application/Repository/BookingRepository.php`، `tests/{service-booking.php,concurrency.php}` | تکمیل نسبی |
| M06 | تغییر و مدیریت نوبت | فهرست مدیریت، تقویم هفتگی و drag-drop پایه، جابه‌جایی/لغو و AJAX در مسیرهای منتخب | روزانه/ماهانه/لمس، انتقال بین واحد با تفاوت تعرفه و رضایت، آزمون همه interactions بدون reload | `src/pages/manage-bookings.php`، `src/views/partials/manager-calendar.php`، `public/assets/modules/manage-bookings`، `tests/browser/admin-calendar.spec.cjs` | تکمیل نسبی |
| M07 | پیامک | صف ارسال، OTP، Kavenegar/Webhook، قالب، یادآور، retry و وضعیت گزارش | تحویل و بازیابی واقعی، پیامک کامل صف/پذیرش/جابجایی، worker در همزمانی بالا، هزینه و وضعیت مبهم | `src/Application/Infrastructure/Sms/`، `bin/{send-booking-sms,queue-reminders,reconcile-booking-sms}.php` | تکمیل نسبی |
| M08 | پرداخت و استرداد | زرین‌پال، hold/checkout/confirmation، تأیید سمت سرور و recovery، چند پرداخت و top-up، fencing مالکیت ظرفیت؛ migrations 012–016، 045–049 | API واقعی، استرداد واقعی جزئی/کامل، مغایرت چند تراکنش، رسیدگی به review دیررس و سند بانک | `src/Application/Payment/ZarinpalGateway.php`، `src/Application/Service/Payment*.php`، `tests/{payment-topup.php,payment-refund.php,payment-verification-fencing.php}` | تکمیل نسبی / مانع P0 |
| M09 | پذیرش | ثبت حضور/عدم مراجعه، شروع/پایان/تسویه خدمت؛ نقش پذیرش مجزا با migration 050 | آزمون وضعیت واقعی و مرزهای زمانی، هماهنگی غیبت/صف/مالی، بازیابی عملیات نامعلوم | `src/Application/Service/ReceptionService.php`، `src/pages/reception.php`، `tests/{reception-roles.php,reception-no-show-absence.php}` | تکمیل نسبی |
| M10 | مالی پذیرش | حساب/پایانه، تخفیف و تأیید، اصلاحات append-only، بررسی مستقل دریافت، ورود CSV صورت‌حساب و مغایرت مستند؛ migrations 021–022، 051–055 | سقف اختصاصی هر شخص، تأیید بانک/PSP واقعی، گردش صندوق، استرداد مالی و اختلاف چندگانه | `src/Application/Service/{ManualCollectionLedger,BankStatementImportService,BankStatementDisputeService,DiscountApprovalService}.php`، `tests/{bank-statement-import.php,statement-disputes.php}` | تکمیل نسبی / مانع P0 |
| M11 | رسید | شماره یکتا، snapshot غیرقابل تغییر، نمایش/چاپ مرورگر، QR محلی HMAC و پروفایل چاپ 58/80/A4/A5 | PDF فارسی دانلودی، قالب اختصاصی مجموعه، رسید کامل لغو/تغییر/استرداد و پذیرش چاپگر واقعی | `src/Application/Service/IssuedReceiptService.php`، `src/views/receipt.php`، `public/assets/modules/receipt`، `tests/issued-receipts.php` | تکمیل نسبی |
| M12 | صف و مراجعه حضوری | بلیت عمومی و رویداد صف، فراخوان/تکرار/عدم پاسخ/بازگردانی، جایگاه مشتری، برآورد انتظار تقریبی بر پایه سابقه خدمت ارائه‌دهنده و زمان باقیمانده فعال؛ ثبت حضوری idempotent؛ migration 056 | ظرفیت همزمان قابل تنظیم، اولویت/تأخیر، صف بی‌ارائه‌دهنده، ارجاع/توقف کامل، SLA، پیامک واقعی، چندواحدی و UAT عملیاتی | `src/Application/Repository/QueueTicketRepository.php`، `src/Application/Repository/CustomerBookingsRepository.php`، `src/Application/Service/WalkInBookingService.php`، `public/assets/modules/reception`، `tests/{queue-flow.php,reception-walkin.php,customer-queue-position.php}` | تکمیل نسبی |
| M13 | نمایشگر | کلید قابل ابطال، API JSON محدود، grid/slide/hybrid/single، cursor رویداد، polling، اعلان تصویری/صوتی، محدودسازی نرخ و reconnect بدون reload | نمایش مرکزی چندواحدی، صف/ظرفیت بدون ارائه‌دهنده، برند و تنظیمات تکمیلی، تست تلویزیون واقعی، صدای فارسی و بار/قطع اتصال طولانی | `src/Application/Controller/QueueSnapshotController.php`، `src/Application/Repository/DisplayRepository.php`، `public/assets/modules/queue-display`، `tests/queue-display-reconnect.cjs` | تکمیل نسبی |
| M14 | گزارش و داشبورد | گزارش‌های نوبت، مالی، پیامک، CSV، بازه‌های تأییدشده و AJAX فیلترهای مشخص | نمودار و KPI، صفحه‌بندی جامع، صادرات کامل داده مستقل از صفحه و آزمون Excel، مالی/صف/کارکرد | `src/pages/reports.php`، `src/views/reports.php`، `src/repositories/{reports,payment-reports,sms-reports}.php`، `public/assets/modules/reports` | تکمیل نسبی |
| M15 | معماری | لایه‌های Controller/Service/Repository/Domain، assetهای ماژولی، تزریق Database به کنترلرهای رسید؛ موجودی ۲۵۷ فایل و تعیین‌تکلیف ۹۰/۹۰ مورد اولیه Legacy | حذف wrapperهای Legacy، تکمیل SOLID/PSR-12 و تزریق وابستگی در همه مسیرها، تجزیه فایل‌های بزرگ و پذیرش نهایی معماری | `src/Application/`، `src/pages/`، `src/services/`، `tests/architecture.php` | تکمیل نسبی |
| M16 | امنیت و حسابرسی | CSRF، کنترل نقش/tenant، hash رمز، rate-limit، هشدار مالی و audit | ممیزی تمام API/IDOR، تست نفوذ مستقل، secrets و کلید، آپلود، وابستگی‌ها، rate-limit تحت بار | `src/Application/Security/`، `src/core/{protection,audit}.php`، `docs/security-review.md` | تکمیل نسبی / مانع P0 |
| M17 | بسته‌بندی و زیرساخت | Dockerfile، compose، schema و ۵۶ migration، CLIهای worker/recovery | تست نصب خالص، ارتقا از نسخه‌های قدیمی، cron/worker، TLS و backup/restore عملیاتی و rollback | `database/schema.sql`، `database/migrations/`، `bin/`، `compose.yaml` | تکمیل نسبی / مانع P0 |
| M18 | تضمین کیفیت و انتشار | تست PHP/MySQL/Node/Playwright، CI موفق در Commit مبنا | ماتریس پذیرش همه ماژول‌ها، تست بار و Windows/XAMPP، آزمون سیستم واقعی، tag 1.0.0 پس از تایید | `tests/`، `.github/workflows/php-lint.yml`، `docs/release-checklist.md` | تکمیل نسبی |
| M19 | تعرفه | سیاست‌های تعرفه، rule و snapshot قیمت، migration 023 | نسخه مستقل شرکت/واحد/شخص/خدمت/تاریخ/روز/ساعت، بیعانه ثابت و هزینه رزرو، انتقال با اختلاف قیمت | `src/Application/Domain/TariffResolver.php`، `src/repositories/tariffs.php` | تکمیل نسبی |
| M20 | اشتراک | پلن و دوره اشتراک، پرداخت و recovery/refund و CLI، migrations 026–030، 032 | پرداخت واقعی اشتراک و بازپرداخت، منطق تاریخ شمسی در صورت تصمیم محصول، حسابرسی درآمد | `src/Application/Service/SubscriptionService.php`، `src/repositories/subscriptions.php`، `bin/recover-subscriptions.php` | تکمیل نسبی |
| M21 | ارجاع | سیاست ارجاع مستقیم، سابقه assignment، فرم گروهی پایه، migrations 036–037، 041 | ارجاع توافقی/ظرفیت موقت، رضایت قابل اثبات مشتری، SMS، ارجاع بین واحدها/پرداخت | `src/services/referral-policies.php`، `src/views/partials/group-referral.php`، `tests/referral.php` | تکمیل نسبی |

### وضعیت PRهای تکمیل‌شدهٔ آخر

| PR | شرح | نتیجه |
|---|---|---|
| [#53](https://github.com/cognitive-kernel/Queuing-system/pull/53) | پیش‌اعتبارسنجی منطقه‌های AJAX و جلوگیری از تغییر نیمه‌کاره DOM | در `main` ادغام؛ تست سبز |
| [#54](https://github.com/cognitive-kernel/Queuing-system/pull/54) | ثبت عدم مراجعه مستقل از غیبت ارائه‌دهنده و تست MySQL | در `main` ادغام؛ تست سبز |

## اولویت‌های باز و معیار خروج

| ID | اولویت | خروجی لازم برای بسته شدن |
|---|---|---|
| P0-01 | P0 | سناریوهای پرداخت واقعی و استرداد API واقعی همراه با شواهد مرجع بانک/PSP، خطای شبکه و idempotency |
| P0-02 | P0 | تطبیق صورت‌حساب منبع معتبر، review دیررس، چند قسط/چند استرداد و تصمیم حسابرسی تفکیک وظایف |
| P0-04 | P0 | جابه‌جایی بین واحدها با قفل ظرفیت مبدا/مقصد، رضایت، تعرفه، پرداخت و بازپرداخت قابل رهگیری |
| P0-05 | P0 | ماتریس امنیت tenant/role، CSRF/IDOR/XSS/SQLi/upload، ممیزی کلید و تست نفوذ |
| P0-06 | P0 | نصب پاک، مهاجرت پیوسته، backup/restore، TLS، Jobها، تست بار و بازیابی عملیاتی |
| P1-01 | P1 | انواع کامل رسید، PDF فارسی، QR امن و چاپ چند قالب |
| P1-02 | P1 | چرخه کامل تخفیف/دریافت/صندوق/بانک با سقف فردی و گزارش حسابرسی |
| P1-03 | P1 | صف حضوری و تأخیر/اولویت/تخمین/توقف/ارجاع و پذیرش کاربردی |
| P1-04 | P1 | نمایشگر چندواحدی، اعلان و صدا و تست سخت‌افزار |
| P1-05 | P1 | داشبورد KPI، صف/ظرفیت/مالی، Excel/CSV کامل و صفحه‌بندی |
| P1-06 | P1 | تقویم، ارث‌بری، استثنا، تخصیص و تداخل نوبت‌های موجود |
| P1-07 | P1 | گردش رفع غیبت و رضایت/ارجاع/جبران مالی |
| P1-08 | P1 | تعرفه‌های نسخه‌دار کامل و اختلاف مالی |
| P1-09 | P1 | تحویل واقعی SMS، وضعیت نامعلوم، آزمون صف ارسال و هزینه |
| P1-10 | P1 | آزمون نهایی اعتبار، نقش و اشتراک و پرداخت واقعی |
| P1-11 | P1 | ارجاع توافقی/گروهی و ظرفیت موقت با رضایت و SMS |
| P1-12 | P1 | تست واقعی OTP/CAPTCHA/بازنشانی و UX |
| P2-01 | P2 | عدم refresh کامل همه رویدادهای محلی همه routeها + مرورگر واقعی و حفظ DOM نامرتبط |
| P2-02 | P2 | حذف Legacy wrapper و مالکیت/جداسازی فایل‌ها + آزمون معماری |
| P2-03 | P2 | RTL/موبایل/دسترس‌پذیری، عنوان‌های منعطف و UX |
| P2-04 | P2 | همه گیت‌های انتشار و آزمون‌های Windows/XAMPP/Docker، tag فقط پس از تکمیل |

**P0-03 (مالکیت ظرفیت پرداخت)** در کد انجام‌شده و در `main` موجود است؛ آزمایش عملیاتی بانک و رقابت بالا همچنان بخشی از P0-01/02/06 است. **۵ P0 + ۱۲ P1 + ۴ P2** در این Snapshot باز هستند. وجود کد MVP معیار بستن ردیف نیست.

## وضعیت رابط کاربری بدون refresh کامل (قاعده قطعی)

- هر فرم/دکمه/فیلتر محلی باید با `fetch` در همان origin و `X-Queue-Partial` فقط `data-ajax-region` مربوط و وابستگی‌های آن را عوض کند؛ `document` و DOM نامرتبط باید ثابت بمانند.
- AJAX server-rendered باید قبل از دستکاری DOM، **همه منطقه‌های لازم را اعتبارسنجی کند**. region غایب، تکراری یا ناسازگار نباید تغییر جزئی تولید کند. region اختیاری فقط وقتی در قدیم و جدید هر دو غایب است قابل صرف‌نظر است.
- فیلتر/صفحه‌بندی/تاریخ: URL/back-forward و تاریخ شمسی، فوکوس و اسکرول باید حفظ شوند؛ خروجی CSV/Excel/PDF، پرداخت بیرونی، پیمایش صریح، logout و چاپ استثنا هستند.
- POST مالی/رزرو/صف: CSRF، نقش، مستأجر، token idempotency، جلوگیری از double-submit و **عدم تلاش مجدد خودکار** در وضعیت مبهم؛ fallback بدون JS ضروری است.
- پرونده Issue [#33](https://github.com/cognitive-kernel/Queuing-system/issues/33) تا تست کامل تک‌تک routeهای تعاملی با مرورگر واقعی باز بماند.

### ماتریس پوشش فعلی UI

| route/مالک | کد و تست موجود | سطح اثبات | باز |
|---|---|---|---|
| `manage-bookings` | `public/assets/modules/manage-bookings/js/manage-bookings.js`؛ `tests/browser/admin-calendar.spec.cjs` | سناریوی انتخابی | تقویم کامل/لمس/حالات مالی |
| `manage` | `public/assets/modules/manage/js/manage.js`؛ `tests/browser/manage-partial.spec.cjs` | سناریوهای انتخابی | همه عملیات/خطا و child-region |
| `reception` | `public/assets/modules/reception/js/reception.js`؛ `tests/browser/reception-walkin-partial.spec.cjs` و `reception-queue-missed-partial.spec.cjs` | انتخابی | حالت‌های finance/صف و شرایط واقعی |
| `dashboard` / `book` | `public/assets/modules/{dashboard,book}/js`؛ `tests/browser/customer-partial.spec.cjs` و `free-reservation-partial.spec.cjs` | انتخابی | PSP و لغوهای مبهم |
| `reports` / `admin` | `public/assets/modules/{reports,admin}/js`؛ `tests/browser/report-partial.spec.cjs` و `admin-partial.spec.cjs` | انتخابی | صادرات و ناوبری تمام فیلترها |
| `users` / `account` | `public/assets/modules/{users,account}/js`؛ `tests/browser/account-partial.spec.cjs` | انتخابی | ماتریس نقش‌ها و خطا |
| `auth` / `otp` / `reset` | `public/assets/modules/{auth,otp}/js` و `public/assets/shared/js/identity-forms.js`؛ `tests/browser/auth-partial.spec.cjs`، `identity-flow-partial.spec.cjs` | انتخابی | چرخه واقعی session و SMS |
| `queue-display` | `public/assets/modules/queue-display/js/queue-display.js`؛ `tests/queue-display-reconnect.cjs` | polling در fragment | تست تلویزیون/صدا/reconnect واقعی |

## معماری و محل فایل‌ها

```text
src/Application/{Controller,Domain,Http,Repository,Service,Security,Infrastructure}/
src/pages/                         # entry handlers / transitional adapter ownership
src/views/partials/                # named form + panel partials
src/repositories/, src/services/    # legacy compatibility: migration inventory still open
public/assets/modules/<module>/css/<module>.css
public/assets/modules/<module>/js/<module>.js
public/assets/shared/css/*.css
public/assets/shared/js/*.js
database/schema.sql
database/migrations/001_...sql ... 056_...sql
tests/ and tests/browser/
```

- هر CSS/JS باید در مسیر صاحب ماژول باشد، مگر قابلیت اشتراکی مستند. انتقال PHP بدون اصلاح autoload، route، تست و تضمین backward compatibility ممنوع است. `src/views/layout.php` فقط دارایی route موجود را بار می‌کند؛ تلویزیون مالک layout مستقل است.
- تشخیص باگ: ابتدا route/controller و View مربوط، سپس asset ماژول و shared dependency، بعد AJAX region و پاسخ شبکه، و سپس تست همان ماژول؛ ثبت علت، فایل و نتیجه آزمون در CHANGELOG و STATUS.
- `tests/asset-layout.cjs` مکان دارایی‌ها/نبود `location.reload()` را می‌سنجد؛ این **اثبات رفتاری همه UIها نیست**.

## وضعیت تست، Migration و انتشار

| حوزه | شاهد کنونی | محدودیت/اقدام باز |
|---|---|---|
| CI شاخه main در مبنا | GitHub Actions run `49492120025`: success روی `a29c0f9` | صرفاً تست‌های CI، نه محیط تولید |
| PHP/MySQL | فایل‌های `tests/*.php` و CI با MySQL | آزمون پاک/ارتقا، race روی محیط پر بار و داده قدیمی |
| Browser | `tests/browser/*.spec.cjs`، Playwright | ماتریس کامل تمام کنش‌ها، دستگاه موبایل و تست واقعی |
| Migration | ۵۶ فایل در `database/migrations/` + schema | **وجود فایل برابر اجرای migration در دیتابیس کاربر نیست**؛ باید fresh install و ارتقا و rollback بازیابی آزموده شود |
| PSP/SMS | Gateway و worker پیاده‌شده | کلید و سند واقعی، خطای واقعی، webhook و delivery |
| Release | `docs/release-checklist.md` | تگ 1.0.0 و تایید عملیاتی مجاز نیست |

## دستورالعمل به‌روزرسانی سند

1. پس از هر PR: شناسه M/P، وضعیت «کد/تست/محیط»، لینک PR، commit و CI را اضافه کنید. از تغییر جدول بدون شاهد پرهیز کنید.
2. با هر تغییر asset: مسیر صاحب ماژول، dependencyها و تست no-reload/حفظ DOM نامرتبط را به‌روز کنید.
3. با هر migration: شماره، ترتیب، سازگاری schema، نصب پاک، ارتقا و روش بازگشت را ثبت کنید.
4. هنگام بسته‌شدن معیار: تست واحد/یکپارچه/مرورگر و تست واقعی مطابق ماهیت معیار را پیوست کنید؛ صرف merge یا CI سبز کافی نیست.
5. این Snapshot مرجع وضعیت روز است؛ CHANGELOG و PROJECT_STATUS دفتر وقایع تاریخی و REQUIREMENTS قرارداد محصول می‌مانند.


## M06 / P2-01 — اتمیک‌سازی مدیریت نوبت و مرز مستأجر (۱۵ دسامبر ۲۰۲۶)
- `public/assets/modules/manage-bookings/js/manage-bookings.js` پیش از جایگزینی هر پنل، تمام regionهای موجود و موردنیاز را در پاسخ سرور بررسی می‌کند. نبودن پنل موجود دیگر باعث حذف آن و رفرش ظاهری/ناقص UI نمی‌شود؛ نام/region تکراری یا نامعتبر نیز رد می‌شود. region اختیاری فقط هنگام غیبت در هر دو سمت صرف‌نظر می‌شود؛ پنل جدید بدون جایگاه امن به صورت خودکار اضافه نمی‌شود.
- `urlForForm`، `getFragment` و مسیر redirect کنترل same-origin، route=`manage-bookings` و `org` ثابت برابر `data-org` ریشه را اعمال می‌کنند. POST نامعلوم یا با پاسخ ناقص **خودکار تکرار نمی‌شود**. CSRF، کنترل نقش/tenant سرور، تاریخچه مالی و fallback بدون JS تغییری نکرده‌اند.
- `tests/browser/manage-partial.spec.cjs` دو سناریوی خطای پاسخ ناقص و redirect میان‌مستأجری را با حفظ `document` و DOM نامرتبط و عدم full navigation بررسی می‌کند. `tests/ajax-reception-users.cjs` قرارداد ساختاری را کنترل می‌کند. فایل CSS/JS پذیرش و مدیریت در پوشه ماژول خود باقی می‌ماند. Migration نیاز نیست.
- **باز:** معیار P2-01 برای تک‌تک تعاملات واقعی مرورگر و P1-03 برای پذیرش/صف کامل نشده؛ سایر ۵ P0، ۱۲ P1 و ۴ P2 مطابق جدول Snapshot اصلی باز هستند. اجرای واقعی PSP/SMS/تلویزیون/امنیت مستقل همچنان گیت انتشار است؛ نتیجه CI و Merge این اصلاح باید جداگانه ثبت شود.


## M05 / P2-01 — اتمیک‌سازی نمایش مشتری (۱۵ دسامبر ۲۰۲۶)
- `public/assets/modules/dashboard/js/dashboard.js`: تابع `validatedRegions` پیش از جایگزینی هر پنل، وجود دقیقاً یک ریشه `dashboard-workspace` و دقیقاً یک نسخه از هر `data-ajax-region` موردنیاز در DOM قدیم و پاسخ جدید را بررسی می‌کند. قطعات با `document.importNode` پیش‌ساخته می‌شوند و فقط پس از اعتبارسنجی کل مجموعه اعمال می‌شوند. به‌روزرسانی صف فقط `customer-bookings` و لغو نوبت فقط دو بخش وابسته `customer-bookings` و `customer-payments` را عوض می‌کند.
- `tests/browser/customer-partial.spec.cjs` پاسخ دارای پنل تکراری را برای لغو و صف تست می‌کند؛ عدم تغییر سند، عنصرهای دیگر، و ممنوعیت full navigation بررسی می‌شود. `tests/ajax-customer.cjs` قرارداد ساختاری جدید را پوشش می‌دهد. خطای پاسخ مبهم موجب retry خودکار POST نمی‌شود؛ CSRF/tenant/role و backend financial state تغییری نکرده‌اند. Migration لازم نیست و JS در پوشه ماژول dashboard باقی می‌ماند.
- **باز:** معیار کلان P2-01 (issue #33) تا تست تمام مسیرها بسته نیست. سایر موارد ۵ P0 + ۱۲ P1 + ۴ P2 جدول مرجع هنوز معیار پذیرش باز دارند. آزمایش بانک/PSP/SMS/تلویزیون و استقرار مستقل نیازمند شواهد محیط واقعی است. نتیجه CI و Merge این اصلاح باید جداگانه ثبت شود.


## M02 / P2-01 — اعتبارسنجی اتمیک فرم بازیابی رمز (۱۵ دسامبر ۲۰۲۶)
- `public/assets/shared/js/identity-forms.js`: پس از POST بازیابی و دریافت GET دارای HTML، دقیقاً یک `identity-workspace` با `data-identity-route=reset` و دقیقاً یک `data-ajax-region=identity-form` در DOM فعلی و پاسخ الزامی است. فرم جدید پیش از هر تغییر در DOM کپی می‌شود. در پاسخ ناقص یا تکراری، فرم اصلی و سایر عناصر حفظ می‌شوند؛ هیچ full reload یا ارسال مجدد خودکار POST انجام نمی‌شود. گذر به صفحه مستقل ورود یا ثبت‌نام استثنای navigation صریح است. CSRF/CAPTCHA/مجوز سمت سرور و حالت نامعلوم پیامک تغییر نکرده‌اند.
- `tests/ajax-identity.cjs` قرارداد ساختاری جدید را و `tests/browser/identity-flow-partial.spec.cjs` رگرسیون پاسخ تکراری، حفظ هویت document، فرم و پنل نامرتبط و نبود navigation را تست می‌کنند. Migration ندارد و فایل مشترک identity فقط در `public/assets/shared/js` نگهداری می‌شود؛ CSS/JS ویژه هر ماژول در `public/assets/modules/<module>/{css,js}` باقی می‌ماند.
- **باز:** معیار P1-12 (OTP/CAPTCHA/بازیابی واقعی و آزمون دستگاه) و P2-01 (issue #33؛ تضمین بدون رفرش تمام تعاملات)، همچنین ۵ P0 + ۱۲ P1 + ۴ P2 ماتریس پذیرش هنوز بسته نشده‌اند. این شرح پیاده‌سازی روی شاخه توسعه است؛ پذیرش CI و Merge باید جداگانه بررسی شوند.


## M05 / M18 — رزرو اتمیک و درصد پیشرفت مستند (۱۵ دسامبر ۲۰۲۶)
- `public/assets/modules/book/js/book.js` پس از POST تأییدشده رزرو رایگان، فقط با GET همان `org`/`date` و دقیقاً یک ریشه `book-workspace` و پنل `booking-slots` در DOM فعلی و پاسخ جدید، ظرفیت را جایگزین می‌کند؛ fragment تکراری یا ناقص DOM را تغییر نمی‌دهد، کد رهگیری حفظ می‌شود، POST به صورت خودکار تکرار نمی‌شود و کل صفحه reload نمی‌شود. تست browser `tests/browser/free-reservation-partial.spec.cjs` و کنترل ساختاری `tests/asset-layout.cjs` اضافه شد. Migration/تغییر مالی ندارد.
- سند جدید `docs/PROJECT_PROGRESS_SCORECARD.fa.md` برای تمام ۲۱ دامنه پیشرفت/باقی‌مانده را با روش امتیازدهی روشن و **برآورد غیرقطعی** ارائه می‌کند. میانگین ساده این ارزیابی حدود ۴۸٪ است؛ این عدد درصد قطعی تحقق معیارها یا شاخص آماده‌بودن انتشار نیست. امتیاز تست واقعی و پذیرش انتشار بدون شواهد صفر است. تا تأیید تمام سناریوها، P0/P1/P2 و issue #33 همچنان باز می‌مانند.
- الزام همیشگی: هر عملیات محلی AJAX بدون full reload، CSS/JS در asset اختصاصی ماژول، shared فقط در مسیر shared، CSRF/tenant/idempotency و ثبت شواهد تست/مسیر خطا. نتیجه CI و Merge این اصلاح باید جداگانه بررسی و ثبت شود.


## P2-01 / M16 — محافظ یکتایی و جداسازی واحد در ریشهٔ پاسخ جزئی (۱۵ دسامبر ۲۰۲۶)
- `public/assets/shared/js/partial-actions.js`: قبل از هر جایگزینی DOM، پاسخ HTML باید دقیقاً یک ریشه با ID مورد انتظار داشته باشد؛ دو ریشه با یک ID حتی اگر یکی معتبر باشد رد می‌شوند. اگر عنصر فعلی `data-org` دارد، ریشه برگشتی نیز باید دقیقاً همان `data-org` را داشته باشد؛ پاسخ واحد دیگر نباید در پنل زنده نمایش داده شود. این کنترل فقط دفاع سمت مرورگر است و به‌جای احراز هویت/مجوز سمت سرور نیست.
- `tests/browser/partial-atomicity.spec.cjs` دو سناریوی ریشه تکراری و ریشه مربوط به واحد دیگر را با حفظ `document`، فیلتر، نتایج و عنصر نامرتبط بدون full navigation پوشش می‌دهد. `tests/ajax-reports.cjs` قرارداد ساختاری را بررسی می‌کند. مسیر مشترک صرفاً در `public/assets/shared/js` قرار دارد و CSS/JS ویژه هر ماژول همچنان در `public/assets/modules/<module>/{css,js}` است. Migration یا تغییرات مالی/سرور لازم نیست.
- **باز:** معیار P2-01 و Issue #33 تا آزمون همه صفحات تعاملی با مرورگر واقعی و حفظ هویت عناصر نامرتبط بسته نمی‌شود. سایر ۵ P0، ۱۲ P1 و ۴ P2 ماتریس پذیرش باز می‌مانند. درصدهای سند `PROJECT_PROGRESS_SCORECARD.fa.md` همچنان برآورد مهندسی‌اند، نه اندازه‌گیری قطعی و با این PR بدون شاهد پذیرش جدید تغییر نمی‌کنند. وضعیت CI و Merge باید با SHA مستقل بررسی شود.


## M13 / M16 / P2-01 — محدودسازی توکن نمایشگر و دریافت زندهٔ بدون رفرش (۱۵ دسامبر ۲۰۲۶)
- `public/assets/modules/queue-display/js/queue-display.js` قبل از ارسال هدر حساس `X-Display-Token`، آدرس دریافت را با `URL` تحلیل می‌کند و تنها **همان origin** با `route=queue-snapshot` و بدون نام کاربری/گذرواژه در URL را می‌پذیرد. سرویس با `credentials: 'same-origin'` فراخوانی می‌شود؛ آدرس خارجی/مسیر اشتباه، نمایشگر را با پیام خطای مشخص متوقف می‌کند و توکن فرستاده نمی‌شود. این کنترل لایه تکمیلی مرورگر است و به‌جای احراز هویت توکن و محدودیت داده در سرور نیست.
- `tests/browser/queue-display-runtime.spec.cjs` سه سناریوی کاربردی را آزمایش می‌کند: polling زندهٔ دو snapshot بدون تغییر `document` یا عنصر نامرتبط، عدم ارسال توکن به مبدأ خارجی و عدم ارسال آن به route دیگر همان مبدأ. `tests/asset-layout.cjs` قرارداد ساختاری مسیر/مبدأ را هم بررسی می‌کند. کنترل‌های دکمه، دریافت دوره‌ای و نمایش صف هیچ reload کامل ندارند؛ CSS/JS داخل `public/assets/modules/queue-display/{css,js}` باقی ماند. هیچ Migration، تغییر PSP یا دستکاری داده لازم نیست.
- **باز:** معیار M13/P1-04 (چندواحدی، برندینگ، آزمایش واقعی تلویزیون) و P2-01 (issue #33، پذیرش بدون رفرش همه صفحات)، همچنین ممیزی M16/P0-05. درصدهای پیشرفت همهٔ M01–M21 همچنان **برآورد غیرقطعی** سند `PROJECT_PROGRESS_SCORECARD.fa.md` است؛ تا شواهد جدید آزمون پذیرش، افزایش نمی‌یابند. نتیجه CI و Merge این اصلاح باید جداگانه با Commit مربوط ثبت شود.


## M13 / M16 — محافظ Redirect در درخواست نمایشگر (۱۵ دسامبر ۲۰۲۶)
- تکمیل محافظ توکن نمایشگر: در `public/assets/modules/queue-display/js/queue-display.js` دریافت `queue-snapshot` افزون بر محدودیت هم‌مبدأ و route، با `redirect: 'error'` انجام می‌شود تا پاسخ HTTP 3xx نتواند درخواست دارای `X-Display-Token` را به مقصد دیگری هدایت کند. پاسخ Redirect خطای اتصال محلی نشان می‌دهد؛ ارسال مجدد خودکار POST وجود ندارد و نمایشگر بدون رفرش کامل می‌ماند.
- `tests/browser/queue-display-runtime.spec.cjs` اکنون پاسخ Redirect به مبدأ بیرونی، عدم هرگونه درخواست به آن مبدأ و حفظ `document` و DOM نامرتبط را می‌آزماید؛ `tests/asset-layout.cjs` قرارداد `redirect: 'error'` را کنترل می‌کند. این مورد لایهٔ دفاعی مرورگر است نه جایگزین اعتبارسنجی/مجوز سمت سرور. فایل JS در asset اختصاصی ماژول قرار دارد، CSS و Migration تغییری نکرده‌اند.
- باز: پذیرش کامل M13/P1-04 (چندواحدی، برندینگ، تلویزیون واقعی)، M16/P0-05 (ممیزی امنیت مستقل) و P2-01 / Issue #33 (بررسی همه تعاملات بدون full reload)؛ درصدهای ۲۱ ماژول در Scorecard همچنان برآوردند و بدون معیار پذیرفته‌شده جدید افزایش نمی‌یابند. ثبت نتیجه CI و Merge با SHA مستقل ضروری است.


## M06 / P2-01 — پاسخ اتمیکِ مدیریت نوبت با تطبیق سازمان (۱۵ دسامبر ۲۰۲۶)
- `public/assets/modules/manage-bookings/js/manage-bookings.js` پیش از جایگزینی هر `data-ajax-region`، وجود **دقیقاً یک** ریشه `manager-workspace` در پاسخ HTML و برابر بودن `data-org` آن با سازمان پنل جاری را الزام می‌کند. پاسخ فاقد ریشه/دارای ریشه تکراری یا مربوط به سازمان دیگر بدون تغییر DOM رد می‌شود. در نتیجه به‌روزرسانی محلی حفظ می‌شود و refresh کامل صفحه یا ارسال دوباره خودکار POST رخ نمی‌دهد. کنترل سمت مرورگر جایگزین مجوز/CSRF/جداسازی tenant سمت سرور نیست.
- تست‌های Playwright در `tests/browser/manage-partial.spec.cjs` دو حالت duplicate root و cross-tenant HTML پس از POST و GET را با حفظ `document`، پنل پذیرش و عنصر نامرتبط می‌آزمایند. `tests/ajax-manager.cjs` محافظ یکتایی و سازمان را کنترل می‌کند. هیچ Migration، تغییر وضعیت مالی یا جابه‌جایی فایل لازم نبود؛ مالک JS در `public/assets/modules/manage-bookings/js` محفوظ است.
- **باز:** معیار P2-01 (issue #33) تا تست سراسری همه تعاملات و M06 انتقال مالی نوبت/تقویم و P0 امنیت کامل بسته نمی‌شوند. درصدهای سند `PROJECT_PROGRESS_SCORECARD.fa.md` همچنان برآورد مهندسی‌اند، نه سنجش قطعی، و بدون شواهد جدید پذیرش افزایش داده نمی‌شوند. نتیجه CI و Merge باید با SHA مستقل بررسی شود.


## M18 — تفکیک درصد تخمینی محصول از پوشش شواهد پذیرش (۱۵ دسامبر ۲۰۲۶)
- مشکل ثابت ماندن حدود ۴۸٪: امتیازهای Scorecard اولیه **دستی و تخمینی** هستند و پس از PR/CI به‌صورت خودکار تغییر نمی‌کنند؛ اصلاح باگ یا سبزشدن CI لزوماً بسته‌شدن معیار پذیرش نیست. بنابراین این عدد هرگز نباید «درصد قطعی کارهای انجام‌شده» معرفی شود.
- `docs/PROJECT_ACCEPTANCE_EVIDENCE.fa.md` معیار بالادستی و مانع باز را برای هر M01–M21 ثبت می‌کند. `tests/progress-evidence.cjs` فایل را بررسی می‌کند (شناسه، وضعیت، ۲۱ ماژول، مسیر شاهد، شماره Commit و CI برای وضعیت `verified`) و به‌صورت ماشینی **درصد پوشش شواهد معیارهای فهرست‌شده** را حساب می‌کند. تست در `.github/workflows/php-lint.yml` ثبت شد. تا زمانی که معیارهای واقعی و تأییدشده وجود ندارند، ممکن است پوشش شواهد صفر بماند، حتی اگر پیاده‌سازی زیادی انجام شده باشد؛ این معیار نباید با ۴۸٪ برنامه‌ریزی اشتباه گرفته شود.
- **قدم بعدی:** شکستن معیارهای بالادستی به زیرمعیارهای مستقل و با وزن شفاف برای هر ۲۱ ماژول، ثبت تست و نتیجه واقعی، و سپس بازمحاسبه درصد تحقق معیارها؛ آزمون PSP، SMS، تلویزیون، TLS، UAT و بار باید در محیط معتبر ثبت شوند. همه ۵ مانع P0، ۱۲ مورد P1 و ۴ مورد P2 تا حصول پذیرش نهایی بازند.
- الزام همیشگی: در کلیک/فرم/فیلترهای محلی فقط `data-ajax-region` مرتبط بدون reload کامل تغییر کند؛ CSS/JS مخصوص هر ماژول در `public/assets/modules/<module>/{css,js}` باقی بماند. تست عدم تغییر DOM نامرتبط، حفظ مجوز سازمان/CSRF و عدم تکرار ناخواسته عملیات الزامی است. نتیجه CI/ادغام این PR باید بعد از اجرای تست‌ها جداگانه ثبت شود.


## M05 / M16 / P2-01 — جداسازی سازمان و منع Redirect در داشبورد (۱۵ دسامبر ۲۰۲۶)
- `public/assets/modules/dashboard/js/dashboard.js`: هنگام به‌روزرسانی AJAX، همچنان دقیقاً یک ریشه `dashboard-workspace` و پنل‌های یکتا لازم است؛ اگر ریشه فعلی `data-org` دارد، ریشه برگشتی باید دقیقاً همان `data-org` را داشته باشد. هر سه درخواست `fetch` (صف و POST لغو و GET پس از لغو) از `redirect: 'error'` استفاده می‌کنند و مقصد HTTP Redirect را دنبال نمی‌کنند. پاسخ نامعتبر/منتسب به واحد دیگر، DOM زنده و نواحی نامرتبط را تغییر نمی‌دهد؛ POST لغو هرگز خودکار تکرار نمی‌شود. این محافظ سمت کلاینت جایگزین کنترل دسترسی و CSRF سمت سرور نیست.
- `tests/browser/customer-partial.spec.cjs` دو رگرسیون cross-tenant و منع redirect بیرونی را همراه با حفظ `document` و پنل‌های مشتری بررسی می‌کند. `tests/ajax-customer.cjs` محافظ‌های ساختاری را در CI کنترل می‌کند. CSS/JS در asset اختصاصی ماژول قرار دارند؛ هیچ Migration یا تغییر دیتابیس لازم نیست.
- موارد باز: P2-01 / Issue #33 تا آزمون همه تعاملات UI بدون full reload، P0-05 ممیزی امنیت سمت سرور و تمام سایر معیارهای پذیرش؛ امتیاز حدود ۴۸٪ تخمینی است و بدون معیار کامل و شواهد عملیاتی قابل تغییر نیست. بعد از هر PR نتیجه تست SHA، وضعیت ادغام، و مسیر خطا ثبت شود.


## M15 — مهاجرت سه Entry Point قدیمی به پوشه Controller (۱۵ دسامبر ۲۰۲۶)
- `src/otp.php`، `src/reports.php` و `src/manage-bookings.php` از ریشه `src/` به ترتیب به `src/controllers/identity-bootstrap.php`، `src/controllers/reports.php` و `src/controllers/manage-bookings.php` منتقل شدند. محتوای توابع و رفتارها حفظ و مسیر نسبی `require`ها اصلاح شد. Bootstrap و `tests/{architecture.php,report-finance.php,manual-receipt-report.php}` نیز به مسیرهای جدید وصل شدند؛ مبدأ قدیمی حذف شد. تعداد فایل‌های PHP مسطح ریشه از ۸ در ابتدای M15 به **۴** کاهش یافت.
- `docs/M15_FILE_OWNERSHIP.json` همچنان دقیقاً ۲۷۲ فایل PHP و CSS/JS را با مالک مشخص پوشش می‌دهد؛ `tests/module-ownership.cjs` علاوه بر مالکیت همه فایل‌ها، غیبت سه مسیر قدیمی و اتصال Bootstrap به مسیر جدید را کنترل می‌کند. هیچ Migration، تغییر داده، API یا رفتار UI رخ نداد. تمام تعاملات محلی ملزم به AJAX بدون full reload و CSS/JS همچنان ملزم به مسیر ماژولی هستند.
- تمرکز توسعه فقط **M15** باقی می‌ماند و M01 بعد از پذیرش کامل M15 شروع می‌شود. باز: ۹۰ فایل وضعیت `migration-review`، حذف wrapperهای Legacy، الگوی DI/PSR-12، بهینه‌سازی فایل‌های بزرگ و پذیرش معماری/UX/امنیت. این اصلاح به‌تنهایی تکمیل M15 یا افزایش قطعی درصد ۴۴٪ تخمینی نیست. نتیجه CI و Merge باید با SHA مستقل ثبت شود.
