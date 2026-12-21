## ۲۰ دسامبر ۲۰۲۶ — M12: نمایش و تازه‌سازی برآورد انتظار صف (PR #202، ادغام‌شده)

- `dashboard.js` درخواست GET همان‌مبدا با `X-Queue-Partial: dashboard-workspace` می‌فرستد؛ پاسخ فقط `customer-bookings` را جایگزین می‌کند.
- برآورد انتظار و تعداد افراد جلوتر همراه همان fragment به‌روزرسانی می‌شوند؛ `customer-payments`، سند HTML، DOM نامرتبط، فوکوس و اسکرول حفظ می‌شوند.
- تست Playwright تغییر همزمان تعداد افراد جلوتر و برآورد دقیقه را بدون navigation بررسی می‌کند؛ خطای GET نیز وضعیت قبلی را حفظ می‌کند.
- PR #202 با merge SHA `a9b33390f57cc48824c06e9f7e01f462b5372874` ادغام شد؛ CI PR `50626960515` و main `50627272529` هر چهار job موفق، Scorecard `50627272474` موفق و Browser E2E برابر ۸۱/۸۱. هیچ reload کامل اضافه نشده است.

---

## ۱۹ دسامبر ۲۰۲۶ — پذیرش مرورگری مدیریت نوبت (PR #178)

- تست Playwright `tests/browser/manage-bookings-partial.spec.cjs` فیلتر تاریخ GET را بررسی می‌کند: پاسخ موفق فقط `date-filter`، `calendar`، `bookings` و `group-referral` را به‌روزرسانی می‌کند؛ document و پنل‌های مالی/پذیرش ثابت می‌مانند.
- پاسخ 422 هیچ ناحیه‌ای را تغییر نمی‌دهد و صفحه را reload نمی‌کند.
- CI شاخه، PR و پس از merge (`50492932658`) سبز است؛ scorecard (`50492932635`) نیز موفق شد. PR #178 در main با SHA `e1ebb5fda32bfabfecbcbb04ff9321eb2de24df5` ادغام شد.
- این تست صرفاً یک برش از M06 است؛ پذیرش سراسری همه کلیک‌ها و فرم‌ها در Issue #33 باز می‌ماند. اقدامات محلی فقط ناحیه مرتبط را تازه کنند و CSS/JS در پوشه ماژول یا shared مربوط به خود قرار گیرند.

## ۱۹ دسامبر ۲۰۲۶ — M04/M05/M08: یکسان‌سازی محاسبه ظرفیت ارائه‌دهنده با تاریخچه تخصیص

**انجام شد:** مخزن `ProviderAvailabilityRepository::available` اکنون نوبت‌های تاییدشده را بر اساس **آخرین** `booking_provider_assignments` محاسبه می‌کند و تنها در صورت نبود تاریخچه، `bookings.provider_id` را به‌عنوان fallback تاریخی می‌خواند. در نتیجه نوبت‌های قدیمی فاقد تاریخچه ظرفیت را اشتباهاً آزاد نشان نمی‌دهند، و پس از ارجاع واقعی نیز ارائه‌دهنده اولیه بی‌دلیل اشغال نمی‌ماند. بازه معکوس یا خالی `start >= end` رد می‌شود. محاسبه تداخل نوبت، hold پرداختی و ظرفیت همپوشان همچنان تحت قفل سازمان هنگام عملیات رزرو انجام می‌شود.

**تست MySQL:** در `tests/service-booking.php` حالت رزرو اولیه قدیمی بدون تاریخچه، مستثنا کردن خود نوبت، بازگشت ظرفیت بعد از حذف، ارجاع به ارائه‌دهنده دیگر و رد بازه معکوس بررسی می‌شود. اجرای تست‌ها فقط روی تراکنش rollbackشونده انجام می‌گیرد. migration جدید لازم نیست.

**الزام UI و ساختار فایل:** هیچ تغییر مرورگر یا full reload در این اصلاح نیست. قرارداد همیشگی: اقدامات محلی از AJAX/JSON و `data-ajax-region` مرتبط استفاده کنند؛ ناوبری صریح، خروج، PSP، چاپ و دانلود استثنا هستند. CSS/JS تحت `public/assets/modules/<module>/{css,js}` و مشترک زیر `public/assets/shared/{css,js}` بمانند.

**باقی‌مانده:** UAT کلیه رفتارهای بدون رفرش #33، معماری #68، اتصال پرداخت/SMS/بانک واقعی، ممیزی دسترسی، استقرار و آزمون بار. درصد رسمی ۴۸٫۹۰٪ پیشرفت/۵۱٫۱۰٪ باقی‌مانده و پذیرش نهایی ۰/۲۱ تا فراهم‌شدن شواهد کامل بدون تغییر است.

## ۱۹ دسامبر ۲۰۲۶ — M06/M14/M16/M18: نوبت‌های ناوبری مرورگر و لینک‌های سازمانی بدون رفرش

**پیاده‌سازی:** موتور مشترک `public/assets/shared/js/partial-actions.js` اکنون هنگام Back/Forward در میانه درخواست AJAX، مقصد جدید را ثبت و GET قبلی را لغو می‌کند؛ پاسخ کهنه پیش از تعویض هر ناحیه یا بازنویسی history رد می‌شود. در POST در حال اجرا، درخواست تراکنشی دوباره ارسال نمی‌شود و پس از مشخص‌شدن نتیجه، تنها نمای مقصد فعلی به‌صورت GET بازیابی می‌شود. لینک داخلی مربوط به سازمان دیگر حتی اگر download/CSV باشد، پیش از ناوبری واقعی متوقف می‌شود؛ دانلود معتبر و ناوبری صریح همچنان native می‌ماند. کنترل مجوز و CSRF سمت سرور تغییر نکرده است.

**تست:** `tests/browser/partial-history-tenant.spec.cjs` برای لینک سازمان دیگر و دانلود نامعتبر بدون هیچ درخواست شبکه، Back حین GET با AbortController و Back حین POST بدون تکرار عملیات ایجاد شد؛ حفظ document، پنل بیرونی و URL بررسی می‌شود. `tests/partial-no-reload-contracts.cjs` اکنون تمام ۱۲ فایل JS ماژولی، انحصار نواحی و قرارداد history را بررسی می‌کند.

**استاندارد توسعه:** هر اقدام محلی فقط `data-ajax-region` مرتبط را عوض کند؛ navigation صریح، PSP، چاپ، دانلود و خروج استثنا هستند. CSS/JS مخصوص هر ماژول زیر `public/assets/modules/<module>/{css,js}`، امکانات عمومی زیر `public/assets/shared/{css,js}`. این بسته به تغییر دیتابیس نیاز ندارد.

**در حال انجام/باز:** پذیرش سراسری همه کلیک‌ها و فیلترها #33، M15/#68 و تست واقعی موبایل، اتصال بانک/PSP/SMS، استقرار، امنیت مستقل، آزمون بار و UAT. عدد رسمی ۴۸٫۹۰٪ پیشرفت/۵۱٫۱۰٪ باقی‌مانده و ۰/۲۱ پذیرش نهایی تا داشتن شواهد کامل بدون تغییر است.

## ۱۶ دسامبر ۲۰۲۶ — M10/M16: بارگذاری گروهی صورت‌حساب و منع تطبیق رسید تأییدنشده

**پیاده‌سازی:** در `BankStatementImportService` جست‌وجوی شناسه‌های تکراری و رسیدهای واجدشرایط به بسته‌های ۲۰۰تایی تبدیل شد؛ ثبت ردیف‌ها نیز در INSERTهای ۱۰۰تایی و یک تراکنش اتمیک انجام می‌شود. در نتیجه برای ۵۰۰۰ ردیف به‌جای هزاران SELECT جداگانه، حداکثر ۲۵ جست‌وجوی تکرار و ۲۵ جست‌وجوی تطبیق انجام می‌شود؛ محدودیت ۲ مگابایت/۵۰۰۰ ردیف پابرجاست. مرجع تراکنش تکراری صرف‌نظر از بزرگی حروف درون فایل رد می‌شود. **تطبیق خودکار تنها برای رسید POS/انتقال دارای تأیید مستقل `accepted` انجام می‌شود**؛ pending/rejected/corrected یا مورد استفاده قبلی تطبیق نمی‌شود. تطبیق فایل، اثبات تسویه از API بانک نیست.

**تست MySQL:** در `tests/bank-statement-import.php` حالت pending، رکورد تکراری بدون حساسیت به حروف، ورود ۲۲۰ ردیفی در چند بسته، محدودیت واحد سازمانی، رد فایل معیوب و rollback بررسی می‌شوند.

**قواعد دائمی:** تعاملات درون صفحه فقط منطقه `data-ajax-region` مرتبط را تازه کنند، نه سند کامل؛ دانلود، پرینت، خروج و هدایت PSP استثناهای صریح‌اند. JS/CSS اختصاصی تحت `public/assets/modules/<module>/{js,css}` و ابزار مشترک تحت `public/assets/shared/{js,css}` قرار گیرد.

**وضعیت:** M10 و M16 هنوز پذیرش نهایی ندارند؛ اتصال واقعی بانک/درگاه، UAT مالی و آزمون بار در backlog می‌ماند. امتیاز رسمی مهندسی ۴۸٫۹۰٪ / باقی‌مانده ۵۱٫۱۰٪، ۰ از ۲۱ پذیرش نهایی تا جمع‌آوری شواهد کامل ثابت است.

## ۱۶ دسامبر ۲۰۲۶ — M10/M16: تأیید مستقل اجباری قبل از پیوند دستی رسید با صورت‌حساب

**انجام شد:** در `src/Application/Service/BankStatementDisputeService.php` تصمیم `manual_link` تنها برای رسید POS/انتقال دارای بررسی داخلی `accepted` مجاز است؛ رسیدهای `pending` و `rejected`، رسید اصلاح‌شده، رسید سازمان دیگر، مبلغ یا حساب نامنطبق و ثبت/تأیید توسط شخص واحد مسدود می‌شوند. تطبیق دستی همچنان **مدرک تسویه واقعی بانک نیست** و نیازمند بررسی با سند بیرونی است. این اصلاح فقط روی سرویس سمت سرور اثر دارد و AJAX جزئی و ساختار Assets ماژول‌ها را تغییر نمی‌دهد.

**آزمون:** `tests/statement-disputes.php` حالت‌های pending، rejected و accepted با دو کاربر مستقل، همراه سایر کنترل‌های مبلغ، مستأجر، ثبت تکراری و تغییرناپذیری را پوشش می‌دهد. تست در CI با MySQL اجرا می‌شود. migration لازم نیست؛ DB آزمایشی است.

**باقی‌مانده:** تأیید خودکار بانکی/درگاه، تسویه واقعی، UAT مالی، آزمون بار و پذیرش امنیتی M16 و قوانین بدون رفرش #33 و معماری #68 همچنان بازند. درصد رسمی ۴۸٫۹۰٪ مهندسی / ۵۱٫۱۰٪ باقی‌مانده و ۰/۲۱ پذیرش نهایی تا جمع‌آوری شواهد کامل ثابت می‌ماند.

## ۱۶ دسامبر ۲۰۲۶ — M06/M15/M16: جلوگیری از ارسال POST با فیلد مخفی مجموعه دستکاری‌شده

**اصلاح اجرایی:** دو موتور AJAX در `public/assets/shared/js/partial-actions.js` و `public/assets/modules/manage-bookings/js/manage-bookings.js` پیش از درخواست POST مقدارهای اختیاری `route` و `org` موجود در `FormData` را با route و مجموعه مجاز در صفحه تطبیق می‌دهند. تفاوت مقدار با مسیر/مالک صفحه باعث توقف درخواست، نمایش پیام در همان بخش و عدم حرکت سند می‌شود. در GET محافظهای قبلی همچنان فعال‌اند. اعتبارسنجی سمت سرور و CSRF مستقل و اجباری باقی‌اند؛ این محافظ کلاینتی جایگزین کنترل دسترسی نیست.

**آزمون:** `tests/browser/partial-atomicity.spec.cjs` و `tests/browser/manage-partial.spec.cjs` دو POST دستکاری‌شده را با صفر درخواست شبکه، ثبات سند/پنل نامرتبط و حفظ URL بررسی می‌کنند. `tests/partial-no-reload-contracts.cjs` و `tests/ajax-manager.cjs` وجود محافظ را در CI enforce می‌کنند. CSS/JS مخصوص هر ماژول زیر `public/assets/modules/<module>/{css,js}` و ابزار مشترک زیر `public/assets/shared/{css,js}` نگهداری می‌شود.

**وضعیت:** هیچ migration یا دستکاری DB لازم نیست. پذیرش سراسری همه تعاملات #33، ممیزی کامل دسترسی سازمانی M16 و پایان معماری #68 هنوز باقی است. امتیاز رسمی ۴۸٫۹۰٪ مهندسی / ۵۱٫۱۰٪ باقی‌مانده و ۰/۲۱ پذیرش نهایی تا داشتن شواهد بیشتر ثابت است.

## ۱۶ دسامبر ۲۰۲۶ — M02: حفظ موقعیت صفحه در بازیابی رمز بدون رفرش

**کد:** در \u0060public/assets/modules/identity/js/identity.js\u0060 بعد از تأیید کامل و یکتابودن پاسخ فرم بازیابی رمز، وضعیت scroll افقی و عمودی قبل از replaceWith ذخیره و بلافاصله پس از جایگزینی تنها region `identity-form` برگردانده می‌شود؛ سند، بخش‌های نامرتبط، CSRF و سیاست منع ارسال خودکار مجدد پیامک بدون تغییر می‌مانند. ناوبری صریح به صفحه ثبت‌نام یا ورود همچنان مجاز است.

**تست:** سناریوی Playwright در `tests/browser/identity-flow-partial.spec.cjs` با کوچک‌شدن فرم، وجود DOM اصلی، عنصر نامرتبط، Y-scroll، دو درخواست POST/GET و عدم navigation را می‌سنجد؛ محافظ‌های `tests/ajax-identity.cjs` و `tests/partial-no-reload-contracts.cjs` اضافه شدند.

**ساختار:** JS/CSS اختصاصی زیر `public/assets/modules/identity/{js,css}` طبق فایل‌های موجود و مشترک‌ها در `public/assets/shared/{js,css}` می‌مانند. هیچ migration یا دستکاری دیتابیس نیاز نیست. M02 همچنان partial است و پذیرش سراسری همه کلیک‌ها (#33)، معماری (#68)، OTP/SMS واقعی، بررسی امنیت و UAT هنوز باز هستند. درصد رسمی صرفاً با مدل شواهد تغییر می‌کند؛ برآورد ۴۸٫۹۰٪ کل و ۰/۲۱ پذیرش نهایی فعلاً ثابت است.

## ۱۶ دسامبر ۲۰۲۶ — M05/M12: حفظ اسکرول در بازخوانی پنل مشتری و زمان‌های رزرو

- در `public/assets/modules/dashboard/js/dashboard.js` پنل‌های `customer-bookings` و `customer-payments` پس از اعتبارسنجی اتمیک و با حفظ موقعیت `scrollX/scrollY` جایگزین می‌شوند. عملیات لغو همچنان POST با CSRF و بدون تکرار خودکار است؛ تازه‌سازی صف فقط بخش `customer-bookings` را تغییر می‌دهد.
- در `public/assets/modules/book/js/book.js` به‌روزرسانی موفق رزرو رایگان صرفاً ناحیه `booking-slots` را با حفظ viewport تعویض می‌کند. مسیر پرداخت آنلاین همچنان ناوبری واقعی درگاه است. فیلتر GET از `partial-actions.js` استفاده می‌کند.
- `tests/browser/customer-partial.spec.cjs` دو سناریوی مرورگر و `tests/ajax-customer.cjs` و `tests/partial-no-reload-contracts.cjs` قرارداد ثابت‌ماندن سند/بخش نامرتبط/اسکرول را پوشش می‌دهند. JS/CSS اختصاصی زیر `public/assets/modules/<module>/{js,css}` و دارایی مشترک زیر `public/assets/shared` قرار می‌گیرند. تغییر schema لازم نیست. پوشش کل Issue #33 و پذیرش نهایی تمام ماژول‌ها هنوز باقی است.

## ۱۶ دسامبر ۲۰۲۶ — محافظ اسکرول مدیریت نوبت M06

- اصلاح `public/assets/modules/manage-bookings/js/manage-bookings.js`: قبل از تعویض اتمیک regionهای تقویم/پذیرش/مالی، موقعیت viewport ذخیره می‌شود و بعد از جایگزینی بازمی‌گردد؛ کلیک و فیلتر محلی سند را reload نمی‌کنند. پاسخ با ریشه تکراری، منطقه ناقص یا tenant متفاوت همچنان رد می‌شود، POST مبهم تکرار خودکار ندارد.
- آزمون `tests/browser/manage-partial.spec.cjs` با کوچک‌شدن پنل، ثابت‌ماندن document، عنصر نامرتبط و Y-scroll را بررسی می‌کند. `tests/ajax-manager.cjs` محافظ ساختاری را در CI اعمال می‌کند. هیچ migration یا دست‌کاری داده انجام نشده است.
- مالک JS/CSS همان ماژول در `public/assets/modules/manage-bookings/{js,css}` و ابزار مشترک فقط `public/assets/shared/{js,css}` است. این کار پذیرش سراسری همه کلیک‌ها (#33)، مرورگر واقعی و تکمیل M15 (#68) را نمی‌بندد؛ برآورد مهندسی ۴۸٫۹۰٪ و پذیرش نهایی ۰/۲۱ بدون شواهد جدید ثابت می‌ماند.

## ۱۶ دسامبر ۲۰۲۶ — حفظ موقعیت اسکرول در تغییر جزئی AJAX

- رفتار اجرایی: shared `public/assets/shared/js/partial-actions.js` موقعیت افقی/عمودی viewport را پیش از تعویض اتمیک `data-ajax-region` ثبت و بعد از جایگزینی بازمی‌گرداند. هیچ `location.reload()` یا ناوبری سند برای عملیات محلی انجام نمی‌شود؛ لینک/فرم با `data-full-navigation="true"` و دانلود/چاپ/PSP استثنا هستند.
- آزمون: `tests/browser/partial-atomicity.spec.cjs` حفظ document و عناصر نامرتبط و Y اسکرول را پس از کوچک‌شدن پنل تأیید می‌کند؛ `tests/partial-no-reload-contracts.cjs` قرارداد را در CI نگه می‌دارد. CSS/JS ویژهٔ بخش باید فقط در `public/assets/modules/<module>/{css,js}` بماند و کد واقعاً مشترک در `public/assets/shared/{css,js}`.
- وضعیت پروژه: تأیید نهایی هنوز ۰/۲۱؛ پوشش عملی همه کلیک‌ها و موبایل، سرویس‌های واقعی و تست امنیتی جداگانه باقی‌اند. برآورد مهندسی رسمی ۴۸٫۹۰٪ است؛ این تغییر کوچک بدون معیار پذیرش مستقل آن را افزایش نمی‌دهد.

# قرارداد اجباری رابط کاربری بدون بازنشانی کامل صفحه — M06 / P2-01

## ۱۶ دسامبر ۲۰۲۶ — استثنای ناوبری صریح و حفظ به‌روزرسانی جزئی

- پیاده‌سازی: در `public/assets/shared/js/partial-actions.js` لینک یا فرم با `data-full-navigation="true"` قبل از رهگیری AJAX کنار گذاشته می‌شود، حتی اگر آدرس آن با route فعلی یکی باشد. دیگر عملیات داخلی باید فقط `data-ajax-region` مرتبط را بدون رفرش کل صفحه تغییر دهند. این صفت جایگزین مجوز سازمان، CSRF یا اعتبارسنجی سرور نیست.
- تست: دو سناریوی Playwright برای لینک و فرم ناوبری عمدی، بررسی عدم هدر `X-Queue-Partial` و ناوبری واقعی؛ محافظ ساختاری در `tests/partial-no-reload-contracts.cjs`. بدون تغییر دیتابیس. فایل مشترک در `public/assets/shared/js` و فایل‌های مخصوص ماژول در `public/assets/modules/<module>/{css,js}` می‌مانند.
- باقی‌مانده: آزمون همه کلیک‌ها و موبایل Issue #33 و پذیرش معماری Issue #68؛ برآورد ۴۸٫۹۰٪ کل و ۰/۲۱ پذیرش نهایی تا ارائه شواهد جدید تغییری ندارد.


## ۱۶ دسامبر ۲۰۲۶ — M06: جلوگیری از ارسال GET بین سازمانی و submit دوباره

**اصلاح اجرایی:** در `public/assets/modules/manage-bookings/js/manage-bookings.js` پس از ساخت `FormData` برای GET و افزودن فیلدهای فرم به URL، `route` و `org` دوباره اعتبارسنجی می‌شوند؛ فیلد مخفی دستکاری‌شده دیگر نمی‌تواند کاربر را به سازمان دیگری بفرستد یا history را تغییر دهد. فرم GET/POST با action هم‌مسیر ولی سازمان دیگر پیش از submit بومی متوقف می‌شود. در حال اجرای AJAX، submit تکراری با `preventDefault` گرفته می‌شود تا POST دوباره یا رفرش کامل رخ ندهد. ناوبری صریح با `data-full-navigation="true"` مستثنی می‌ماند؛ کنترل دسترسی/CSRF سمت سرور و عدم retry خودکار POST حفظ شده است.

**تست:** سه سناریوی Playwright جدید در `tests/browser/manage-partial.spec.cjs` برای GET دستکاری‌شده، action متعلق به مجموعه دیگر و submit تکراری در حین pending POST، همراه با بررسی ثابت‌ماندن document و regionهای نامرتبط. `tests/asset-layout.cjs` قواعد جدید را قفل می‌کند. فایل CSS/JS این ماژول فقط در `public/assets/modules/manage-bookings/{css,js}` می‌ماند؛ فایل واقعاً مشترک فقط در `public/assets/shared/{css,js}`. تکمیل آزمون تمام کلیک‌ها و موبایل همچنان #33 و پذیرش معماری #68 است؛ تا CI سبز و Merge نتیجه قطعی محسوب نمی‌شود. درصد رسمی پروژه تغییر نمی‌کند مگر شواهد پذیرش جدید ثبت شود.


## ۱۶ دسامبر ۲۰۲۶ — جلوگیری از ارسال دوباره در زمان AJAX

**انجام‌شده در شاخه کاری:** لایهٔ مشترک `public/assets/shared/js/partial-actions.js` در زمان فعال بودن درخواست جزئی، رویداد ارسال دوباره همان فرم را `preventDefault` می‌کند تا submit تکراری POST/GET و رفرش ناخواسته ایجاد نشود؛ لینک GET محلی فعال نیز تا اتمام درخواست قبلی گرفته می‌شود. هیچ POST مجدداً خودکار اجرا نمی‌شود و کنترل سمت سرور CSRF/tenant/idempotency پابرجا است. ناوبری صریح، خروج، PSP، دانلود و چاپ باید استثنا بمانند.

**آزمون:** یک سناریوی مرورگر در `tests/browser/partial-atomicity.spec.cjs` ارسال دوم را حین Pending AJAX شبیه‌سازی کرده و عدم تغییر document و تعداد درخواست را کنترل می‌کند. قرارداد در `tests/partial-no-reload-contracts.cjs` enforce می‌شود. نگهداری assets همچنان فقط در `public/assets/modules/<module>/{css,js}` یا `public/assets/shared/{css,js}` مجاز است. آزمون سراسری همه ماژول‌ها (#33)، پذیرش معماری (#68)، اتصال بانک/PSP/SMS و انتشار همچنان باز است. درصد تخمینی رسمی تغییر نمی‌کند مگر معیار verified ثبت شود.


## ۱۶ دسامبر ۲۰۲۶ — جلوگیری از رفرش ناخواسته در فرم GET و جلوگیری از تغییر سازمان

**کد:** در `public/assets/shared/js/partial-actions.js` فرم GET داخلی با action همان route اما tenant نامعتبر دیگر به submit بومی و رفرش کل صفحه برنمی‌گردد؛ event پیش از تغییر سند متوقف شده و پیام خطا در همان workspace نمایش داده می‌شود. پارامتر مخفی `org` و `route` پس از ساخت `FormData` مجدداً کنترل می‌شوند. استثنای دانلود/رسید همچنان به مرورگر واگذار می‌شود، اما فقط وقتی route و سازمان با صفحه فعلی یکسان باشد. ناوبری صریح با `data-full-navigation="true"` مستثنی است. POST مالی خودکار تکرار نمی‌شود، CSRF و مجوز tenant سمت سرور حفظ می‌ماند.

**پوشش آزمون:** `tests/browser/manage-get-scoped.spec.cjs` دو سناریوی فرم GET روی سازمان دیگر و فیلد مخفی دستکاری‌شده را در Playwright می‌سنجد؛ `tests/partial-no-reload-contracts.cjs` الزام را در CI قفل می‌کند. آزمون سراسری همه کلیک‌های واقعی (#33) و پذیرش امنیتی/انتشار هنوز باز است. JS/CSS در `public/assets/modules/<module>/{js,css}` و فایل‌های واقعاً مشترک در `public/assets/shared/{js,css}` باقی می‌مانند. این اصلاح Migration ندارد و تا CI سبز و Merge، «تکمیل و ادغام‌شده» محسوب نمی‌شود.


## ۱۶ دسامبر ۲۰۲۶ — محدودسازی GET مدیریت به همان پنل و منع بازآفرینی غیرمرتبط

**اصلاح اجرایی:** در `public/assets/shared/js/partial-actions.js`، لینک GET هم‌مسیر و فرم فیلتر GET مسیر `manage` دیگر `config.regions` سراسری (تمام پنل‌های مدیریت) را بازنویسی نمی‌کنند. تابع `getRegionsForGet(element)` پنل والد `data-ajax-region` را تشخیص می‌دهد، یکتایی و اعتبار نام آن را بررسی می‌کند و تنها **همان پنل** را با پاسخ JSON همان سازمان، پس از کنترل همه نواحی و قبل از تغییر DOM، جایگزین می‌کند. در صورت نامشخص/تکراری‌بودن پنل، لینک محلی خطا را بدون full reload نمایش می‌دهد؛ ناوبری صریح با `data-full-navigation="true"` مستثنا است. لینک به route دیگر از ابتدا ناوبری عادی است.

**تست:** `tests/browser/manage-get-scoped.spec.cjs` با Playwright کلیک لینک GET و فیلتر GET را اجرا و یکسان‌ماندن document، عنصر خارج از workspace، پنل مشخصات سازمان، پنل جدول زمان‌بندی و سرآیند `X-Queue-Partial` را بررسی می‌کند. تست‌های Node `tests/ajax-manage.cjs` و `tests/partial-no-reload-contracts.cjs` نیز الزام را قفل می‌کنند. نباید ادعا شود تمامی کلیک‌های واقعی یا دستگاه موبایل تست شده‌اند؛ #33 همچنان باز است.

**قواعد دائمی:** هر عملیات داخلی AJAX فقط بخش هدف و وابستگی‌های صریح مورد نیاز را تغییر دهد. برای GET مدیریت از نزدیک‌ترین region یکتا استفاده شود؛ برای POST از `actionRegions` تعریف‌شده استفاده شود. تغییر مسیر صریح، خروج، PSP، چاپ و دانلود می‌توانند صفحه را عوض کنند. CSS/JS مخصوص هر ماژول زیر `public/assets/modules/<module>/{css,js}` و مشترک زیر `public/assets/shared/{css,js}` باقی بماند.


## ۱۶ دسامبر ۲۰۲۶ — M15/M01/M06: انتقال یک‌باره دو بخش Legacy به مالک ماژول

دو فایل `src/repositories/organization-validity.php` و `src/services/manage-booking.php` حذف و منطق آن‌ها در `OrganizationDirectoryRepository` و `ManageBookingsController` با `BookingMutationService` قرار گرفت. بررسی تاریخ اعتبار مجموعه بر مبنای تهران، superadmin، parent tenant، قفل سطر، audit، SQL پارامتری، transaction و rollback محفوظ است. ورود CLI نیز مستقیم به Repository ماژول متصل شد. کد UI و CSS دست‌نخورده، مسیر AJAX بدون reload حفظ شد؛ تست کامل تعاملات Issue #33 هنوز باز است. دارایی ماژول باید در `public/assets/modules/<module>/{css,js}` بماند و هر فایل مالک مشخص داشته باشد. بدون migration دیتابیس.

شمار ثبت‌شده: ۲۵۱ فایل مالک‌دار؛ ۳۳ فایل migration-review باقی، ۵۷/۹۰ مورد تعیین‌تکلیف شده. M15 تخمینی ۵۶٫۶۷٪ و کل مهندسی 48.56٪؛ **۰/۲۱ ماژول پذیرش کامل**؛ Issue #68، P0/P1/P2 همچنان بازند. ادغام تنها پس از موفقیت تست‌های Push و PR بر آخرین SHA.

## ۱۶ دسامبر ۲۰۲۶ — M04/M05: مالکیت فهرست خدمات و وضعیت صف مشتری

**پیاده‌سازی:** `src/repositories/customer-bookings.php` و `src/repositories/service-types.php` حذف و `src/Application/Repository/CustomerBookingsRepository.php` (M05) و `ServiceTypesRepository.php` (M04) جایگزین شدند. `DashboardController` اکنون نوبت‌های مشتری و جایگاه صف را فقط از Repository صاحب‌ماژول می‌گیرد و `ManageController` فهرست خدمات را از Repository بررسی‌کننده نقش مدیر دریافت می‌کند. SQL همچنان مشتری، مجموعه و ارائه‌دهنده را تفکیک می‌کند؛ شمارش افراد جلوتر فقط برای `waiting` با `provider_id <=>` و ترتیب زمان/شناسه است. داده‌های نوبت و خدمات به سازمان دیگر نشت نمی‌کنند.

**تست و ساختار:** تست مستقل `tests/customer-queue-repository-contracts.php` با PDO مصنوعی جداسازی داده مشتری/سازمان، شمارش صف، حالت called/missed، محدودیت ۱۰۰ نوبت و عدم اجرای SQL برای مدیر فاقد مجوز را بررسی می‌کند. `tests/ajax-customer.cjs`، `tests/module-ownership.cjs`، `tests/architecture.php` و CI به فراخوان‌های PSR-4 منتقل شدند. مالکیت همه ۲۵۳ فایل ثبت شده و **۳۵ فایل migration-review** باقی است؛ ۵۵ مورد از ۹۰ مورد تعیین‌تکلیف شده. M15 بر اساس امتیاز معماری **۵۶٫۲۲٪** و مهندسی کل **۴۸٫۵۳٪** تخمینی است؛ هنوز ۰/۲۱ ماژول تأیید کامل نهایی دارد.

**قانون بدون رفرش کامل:** تغییر محلی فرم/فیلتر/دکمه باید صرفاً region مرتبط با `data-ajax-region` را به‌صورت اتمیک و با رد پاسخ تکراری، ناقص، متعلق به سازمان دیگر یا Redirect خودکار به‌روزرسانی کند. هیچ reload کامل یا ارسال مجدد خودکار POST مالی مجاز نیست؛ ناوبری صریح، خروج، PSP، چاپ و دانلود استثناست. CSS/JS مخصوص هر ماژول زیر `public/assets/modules/<module>/{css,js}` و مشترک زیر `public/assets/shared/{css,js}` باقی می‌ماند. تست دستی و مرورگر همه تعاملات هنوز مورد باز P2-01 / Issue #33 است.


## 2026-12-16 — M06: محافظت Redirect در مدیریت نوبت‌ها (AJAX)

در `public/assets/modules/manage-bookings/js/manage-bookings.js` هر سه درخواست `fetch` (POST فرم، GET فیلتر و GET پس از پاسخ PRG) به `redirect: 'error'` مجهز شدند. Redirect خودکار HTTP 302/307 به صفحه، سازمان یا مبدأ دیگر دنبال نمی‌شود. به جای تغییر مسیر یا reload کل صفحه، پیام خطا در همان `manager-ajax-status` نمایش داده می‌شود و DOM بخش‌های دیگر بدون تغییر می‌ماند. هیچ POST مالی/رزرو به‌صورت خودکار تکرار نمی‌شود؛ ممکن است سرور عملیات را ثبت کرده باشد، پس کاربر باید وضعیت را بررسی کند. کنترل role، CSRF و tenant در سرور همچنان الزامی است. دو سناریوی Playwright جدید برای جلوگیری از Follow Redirect در GET و POST و حفظ `document`، پنل و سازمان و نیز تست‌های ساختاری CI اضافه شده است.

**الزام توسعه آتی:** هر کلیک داخلی، فرم و فیلتر تنها `data-ajax-region` مربوط را با Fetch و اعتبارسنجی پاسخی اتمیک به‌روز کند. ناوبری صریح، خروج، PSP، چاپ و دانلود استثنا هستند. CSS/JS باید فقط در `public/assets/modules/<module>/{css,js}` و موارد واقعاً مشترک در `public/assets/shared/{css,js}` قرار گیرد. پذیرش همه صفحات در مرورگر/موبایل هنوز انجام نشده و Issue #33 باز است. تغییر این نوبت نیازمند Migration نیست. درصدهای پیشرفت همان ۴۸٫۵۱٪ کل و ۵۵٫۷۸٪ معماری باقی می‌مانند، چون معیار ماژول verified تازه‌ای تکمیل نشده است.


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


## ۱۶ دسامبر ۲۰۲۶ — M15/M06: کنترلر مستقیم مدیریت نوبت و بدون رفرش

- **انجام‌شده در شاخه کاری:** `src/controllers/manage-bookings.php` حذف و منطق GET/POST همان ماژول به `src/Application/Controller/ManageBookingsController.php` منتقل شد. `Request::method` به‌جای سرآیند HTTP خام برای تصمیم POST استفاده می‌شود؛ محافظ‌های `requireManage`، `requireFinance`، `checkCsrf`، `rateLimit`، صحت تاریخ تهران، منطق رزرو/ارجاع/صورت‌حساب/رسید و redirect سمت سرور حفظ شدند. وابستگی‌های قبلی controller مستقیماً در `src/bootstrap.php` و با مسیرهای repository/service بارگذاری می‌شوند؛ هیچ صفحه جدید یا asset پراکنده ایجاد نشده است.
- **تست و ساختار:** `tests/route-controller-contracts.php`، `tests/module-ownership.cjs`، `tests/architecture.php` و `tests/ajax-manager.cjs` به کنترلر مستقیم متصل شدند؛ `docs/M15_FILE_OWNERSHIP.json` به **۲۵۶ مدخل** (۷۳ namespaced، ۳۶ modular، ۷۴ supported، **۷۳ migration-review**) رسید. فایل‌های PHP زیر `src`: **۲۲۰**، CSS/JS: **۳۶**.
- **قانون همیشگی UI:** کلیک‌ها و عملیات محلی، POST/GET و تغییر وضعیت باید با AJAX **فقط `data-ajax-region` مرتبط و نواحی وابسته را تغییر دهند، بدون full reload، تعویض کل workspace یا از بین رفتن اسکرول/فوکس**. `public/assets/modules/manage-bookings/js/manage-bookings.js` برای همین سیاست حفظ شده است. CSS/JS اختصاصی تنها زیر `public/assets/modules/<module>/{css,js}`؛ common واقعی زیر `public/assets/shared/{css,js}`. استثنای ناوبری واقعی، چاپ، دانلود و PSP باید مشخص و تست‌شده باشد.
- **مانده و معیار پذیرش:** M15-A03/A05/A06/A07/A08، بازبینی مستقل ۷۳ فایل Legacy، آزمون تمام دکمه‌ها در مرورگر واقعی (Issue #33)، معماری (Issue #68)، ۵ مورد P0، ۱۲ مورد P1 و ۴ مورد P2 همچنان تکمیل نشده‌اند. تا تکمیل معیارهای پذیرفته‌شده، **M15=۴۴٪ تخمینی** و **کل=۴۸٪ تخمینی** ثابت هستند؛ این مقادیر نتیجه تست نیستند.
- **ایمنی ادغام:** در این برش Migration پایگاه داده وجود ندارد. ادغام تنها پس از موفقیت تست‌های Push و PR روی SHA نهایی مجاز است. وضعیت فعلی پیش از CI «در انتظار تأیید» است.


## قرارداد GET جزئی در رزرو عمومی — ۱۵ دسامبر ۲۰۲۶

`BookController` مستقیم، `src/views/book.php` را با `book-workspace` و `data-org` یکسان و ناحیه‌های `booking-date` / `booking-slots` رندر می‌کند. `public/assets/modules/book/js/book.js` و `public/assets/shared/js/partial-actions.js` فیلتر تاریخ را فقط با GET same-origin و update اتمیک دو منطقه پیاده می‌کنند؛ پاسخ دارای fragment ناقص، تکراری یا tenant دیگر پیش از تغییر DOM رد می‌شود و در خطا history، کل document و DOM نامرتبط تغییر نمی‌کند. Playwright جدید تکرار `booking-slots` را آزمایش می‌کند. عملیات پرداخت‌دار POST همچنان مسیر امن ناوبری درگاه خارجی است؛ free POST نیازمند کنترل عدم تکرار و اصلاح اتمیک ناحیه ساعات است. همه دکمه‌های دیگر همچنان باید no-reload آزموده شوند؛ Issue #33 باز است.



## استمرار عدم رفرش کامل در داشبورد PSR-4 — ۱۵ دسامبر ۲۰۲۶

حذف واسط `src/pages/dashboard.php` هیچ `data-ajax-region` یا فایل JS را تغییر نمی‌دهد. `DashboardController` برای GET مشتری دو پنل `customer-bookings` و `customer-payments` را در یک `dashboard-workspace` رندر می‌کند. `public/assets/modules/dashboard/js/dashboard.js` در عملیات صف تنها بخش نوبت‌ها و در لغو ثبت‌شده فقط دو بخش وابسته را پس از اعتبارسنجی fragment جایگزین می‌کند؛ document، sidebar، focus و scroll نامرتبط نباید بازنشانی شوند. شکست POST با نتیجه نامعلوم نباید replay شود. `tests/dashboard-controller-contracts.php` قراردادهای سمت سرور و `tests/browser/customer-partial.spec.cjs` قرارداد نمونه مرورگر را پوشش می‌دهند. Issue #33 برای همه تعاملات ماژول‌ها همچنان باز است. هیچ full reload برای عمل محلی مجاز نیست.



## استمرار قرارداد عدم full reload برای لغو مشتری — ۱۵ دسامبر ۲۰۲۶

`CancelController` جدید پس از POST و اعتبارسنجی CSRF همچنان به `dashboard` redirect می‌کند؛ در AJAX، `public/assets/modules/dashboard/js/dashboard.js` این redirect را با GET جزئی دنبال کرده و تنها بخش‌های وابسته `customer-bookings` و `customer-payments` را پس از تأیید response جایگزین می‌کند. مستندهای قبلی client/server contract و `tests/ajax-customer.cjs` همچنان الزام‌آورند. فرم‌ها، دکمه‌ها، فیلترها و عملیات محلی نباید document کامل را reload کنند؛ استثناهای شناخته‌شده ناوبری صریح، خروج، دانلود، چاپ و درگاه خارجی هستند. پوشش end-to-end تمام کلیک‌ها Issue #33 هنوز باز است.



## M15/M01 کاربران — اجرای AJAX با بارگذاری دیرهنگام (۱۵ دسامبر ۲۰۲۶)

`public/assets/modules/users/js/users.js` باید هم هنگام بارگذاری عادی `DOMContentLoaded` و هم پس از آماده‌شدن سند، `queuePartialActions({root:'users-workspace',route:'users',regions:['user-directory']})` را راه‌اندازی کند. پس از POST تغییر وضعیت کاربر، تنها ناحیه `user-directory` و پیام وضعیت به‌روز شود؛ سایر بخش‌ها و کل document ثابت بمانند. Redirect معتبر GET باید `offset` فعلی را نگه دارد. خطای 403/419 یا شبکه نباید Mutation را خودکار retry یا fallback به رفرش کامل کند. `tests/browser/users-partial.spec.cjs` برای تعویض محلی، حفظ document و sibling، pagination و خطای POST، و `tests/ajax-reception-users.cjs` برای اتصال فایل ماژول تست دارند. خروج صریح، دانلود و درگاه خارجی استثنای ناوبری‌اند؛ کارهای محلی همیشه بدون full reload. Issue #33 برای دیگر ماژول‌ها باز است.



## تثبیت قرارداد AJAX پس از حذف Route Adapterها — ۱۵ دسامبر ۲۰۲۶

انتقال `home/logout/reports/manage-bookings` به کنترلرهای `src/Application/Controller` هیچ `data-ajax-region`، route، header و JS را تغییر نمی‌دهد. کلیک‌های محلی مربوط به فیلتر گزارش و عملیات مدیریت نوبت **همچنان** باید با same-origin `X-Queue-Partial` فقط بخش مرتبط و counters وابسته را به‌روزرسانی کنند؛ `tests/ajax-reports.cjs` و `tests/ajax-manager.cjs` و Playwright رفتارهای موجود را کنترل می‌کنند. خروج از حساب، ناوبری صریح و خروجی واقعی گزارش استثناهای مجازند؛ خروج باید فقط POST+CSRF و session rotation داشته باشد. تست `tests/route-controller-contracts.php` قراردادهای کنترلر را نگه می‌دارد اما پوشش سراسری all-buttons (Issue #33) همچنان باز است. بدون تغییر CSS/JS؛ دارایی اختصاصی زیر `public/assets/modules/<module>/{css,js}` الزامی است.



## کنترلرهای نام‌فضادار هویت و JavaScript ماژولی — ۱۵ دسامبر ۲۰۲۶

مسیر OTP و بازیابی رمز در `Queue\\Controller\\OtpController` و `ResetController` (بدون adapter سراسری) همان خروجی `identity-workspace`/`identity-form` را می‌دهد. اسکریپت فقط برای routeهای `otp`/`reset` از `public/assets/modules/identity/js/identity.js` بارگذاری می‌شود؛ دیگر `shared/js/identity-forms.js` وجود ندارد. POST از همان origin با `X-Queue-Partial`، CAPTCHA، محدودسازی ارسال و بدون retry کور انجام می‌شود؛ خطا فقط پیام همان صفحه را تغییر می‌دهد، GET پس از ارسال موفق فقط فرم احراز را تعویض می‌کند. ناوبری تأییدشده به ثبت‌نام یا ورود، استثنای صریح است. تست `tests/identity-controllers.php` رفتار PHP و `tests/browser/identity-flow-partial.spec.cjs` حفظ document/DOM و درخواست‌های جزئی را بررسی می‌کنند. Issue #33 تا آزمون همه ماژول‌ها باز است. سیاست CSS/JS اختصاصی در پوشه ماژول و منع full-page refresh همچنان اجباری است.



## وضعیت جاری M15 — حذف دو ورودی Legacy و تثبیت مسیرهای Core (۱۵ دسامبر ۲۰۲۶)

**این بخش نسبت به اعداد قدیمی‌تر همین سند جدیدتر است؛ اعداد بخش‌های تاریخی زیر فقط baseline مراحل قبل‌اند.** در برش جاری، همه ۱۳ فرمان CLI و ۲۶ تست PHP دارای وابستگی به `src/core.php` به `src/core/init.php` منتقل شدند؛ فایل wrapper `src/core.php` حذف شد. Route allowlist بدون تغییر معنایی از `src/routes.php` به `src/core/routes.php` منتقل و `public/index.php`، `tests/ajax-auth.cjs`، `tests/module-ownership.cjs` اصلاح شدند. فقط `src/autoload.php` و `src/bootstrap.php` در ریشه `src` می‌مانند.

**آمار پس از تغییر:** ۲۳۶ فایل PHP در `src` (۷۳ namespaced، ۱۶۳ بیرون از Application)، ۳۶ دارایی CSS/JS در assetهای ماژولی یا مشترک، **۲۷۲ ورودی مالکیت**: ۷۳ namespaced، ۳۶ modular، ۷۴ supported، **۸۹ migration-review**. این ۸۹ مورد الزاماً باگ نیستند و برای انتقال امن باید فراخوانی‌ها و dependencyها بررسی شوند. M15 همچنان **۴۴٪ تخمینی / ۵۶٪ باقی** و کل پروژه حدود **۴۸٪ تخمینی / ۵۲٪ باقی**؛ شواهد پذیرش نهایی A01–A08 هنوز کامل نیست. این تغییر بدون Migration دیتابیس و بدون تغییر UI/JS/CSS است. الزام سراسری همه کلیک‌ها و عملیات محلی: **AJAX فقط روی پنل مرتبط و وابسته، بدون reload کامل**؛ دانلود/ناوبری واقعی استثناست و باید تست شود. محل CSS/JS هر ماژول `public/assets/modules/<module>/{css,js}` است. **۵ P0، ۱۲ P1، ۴ P2 و Issue #33 همچنان بازند.** موفقیت CI، PR و ادغام باید بر پایه شواهد GitHub مستقل تأیید شود.


## M15 — توسعه متمرکز و مالکیت قابل‌اندازه‌گیری (۱۵ دسامبر ۲۰۲۶)

**ماژول فعال M15 است؛ بعدی M01 و فقط پس از تکمیل تمام معیارهای پذیرش M15.** سند مرجع: `docs/M15_ARCHITECTURE_WORKSTREAM.fa.md`. ممیزی شاخه مبنا: ۲۳۶ فایل PHP در `src` (۷۳ فایل Namespaced و ۱۶۳ فایل بیرون از `src/Application`) و ۳۶ دارایی CSS/JS. `docs/M15_FILE_OWNERSHIP.json` برای **تمام ۲۷۲ فایل** مالک، لایه و وضعیت Lifecycle ثبت کرده است (۷۳ namespaced، ۳۶ modular، ۷۳ supported، ۹۰ migration-review). `tests/module-ownership.cjs` در CI نبود/افزودن فایل بدون مالک و عدم رعایت مسیر ماژولی را رد می‌کند. فایل `src/form-helpers.php` به `src/core/form-helpers.php` منتقل و Bootstrap و تست فراخوان آن اصلاح شد؛ فایل‌های PHP مسطح از ۸ به ۷ رسیدند. دیتابیس/Migration تغییر نکرده است.

**باز و در حال اجرا:** مهاجرت ۹۰ فایل نیازمند بررسی، حذف wrapperهای Legacy، تزریق وابستگی، تجزیه فایل‌های بزرگ، انطباق سبکی و قبولی انتهابه‌انتها. Viewهای فعال خارج Namespace لزوماً خطا نیستند. درصد M15 فعلاً همان **۴۴٪ تخمینی** است و بدون پذیرش A01–A08 و شواهد تست افزایش نمی‌یابد. همه معیارهای P0/P1/P2 قبلی همچنان بازند. حفظ کامل AJAX بدون full reload، ناحیه‌های وابسته، CSRF/tenant/idempotency و asset اختصاصی ماژول **الزام دائمی** است؛ ادغام فقط با CI موفق روی آخرین SHA انجام می‌شود.


## الزام قطعی کاربر (۱۴ دسامبر ۲۰۲۶)

در همهٔ بخش‌های سامانه، **عملیات محلی** مانند افزودن، ویرایش، حذف/غیرفعال‌سازی، ثبت، لغو، تایید/رد، جست‌وجو، فیلتر، جابه‌جایی تقویمی و تغییر تنظیمات باید با `fetch` / AJAX انجام شوند و **نباید صفحه کامل مرورگر را reload کنند**. تنها کارت، ردیف، فرم، جدول یا بخش مرتبط با عملیات و هر بخش وابسته به آن (مانده مالی، ظرفیت یا شمارنده) به‌روز شود. انتخاب دکمه، اسکرول، فرم‌ها و بخش‌های بی‌ربط نباید از بین بروند. پیمایش واقعی به صفحهٔ دیگر، خروج از حساب، بازگشت از پرداخت بیرونی و دانلود فایل، استثناهای مشخص و مستند هستند.

این یک **معیار پذیرش الزامی همه ماژول‌های UI و هر قابلیت آینده** است. هنگام طراحی endpoint، view، JavaScript و CI بررسی شود. با وجود افزایش سرعت، امنیت و صحت داده‌ها اهمیت بیشتری از حذف refresh دارد.

## الگوی تاییدشدهٔ فعلی (نمونهٔ M06 مدیریت نوبت)

- سمت سرور `public/index.php` با هدر `X-Queue-Partial: manager-workspace` فقط برای مسیر `manage-bookings` پاسخ JSON شامل HTML رندرشدهٔ سرور و پیام وضعیت می‌دهد. خطاها با HTTP status صحیح و JSON ایمن بازمی‌گردند. تغییرات همچنان از Middleware/Role/CSRF/validation و تراکنش اصلی عبور می‌کنند.
- `src/core/http.php::redirect` در درخواست‌های Ajax این مسیر، مقصد را به‌عنوان JSON بازمی‌گرداند تا الگوی POST/Redirect/GET معمولی در غیاب JavaScript حفظ شود.
- `public/assets/pages/manage-bookings.js` با Event Delegation فرم‌های مجاز را می‌گیرد، نام/مقدار **همان دکمه فشرده‌شده** را در FormData نگه می‌دارد، دوبار ارسال همزمان را مسدود می‌کند، و در پاسخ فقط regionهای وابسته با `data-ajax-region` را با DOM امن سرور جایگزین می‌کند؛ **هیچ HTML کاربر به innerHTML مستقیماً تزریق نمی‌شود**. در شکست درخواست مالی ارسال خودکار مجدد ممنوع است.
- `public/assets/shared/app.js` و `datepicker.js` تابع دوباره‌فعال‌سازی event handler را بدون ثبت دوبارهٔ یک handler روی همان المان ارائه می‌کنند. تقویم انتقال و Drag/Drop هم از AJAX استفاده می‌کنند.
- تابع `fetch` باید same-origin و با cookie نشست باشد. Redirect به مقصد نامعتبر یا پاسخ JSON غیرمعتبر باید خطای قابل‌مشاهده بدهد؛ اجرای script تزریق‌شده در پاسخ مجاز نیست.
- برای هر عملیات mapping بخش اصلی و بخش‌های وابسته وجود دارد. در این نسخه regionها در بعضی موارد در سطح «کل پنل مرتبط» هستند؛ بهینه‌سازی ردیف/کارت دقیق‌تر و تست مرورگر در ادامه لازم است.

## الزام آزمون توسعه

هر PR دارای تعامل UI باید آزمون عدم ناوبری کامل، حفظ state/scroll بخش‌های دیگر، پردازش خطا، اعتبارسنجی/CSRF/مجوز سمت سرور، دوبار کلیک و ارسال، وضعیت شبکه ضعیف و stale response، دسترسی با صفحه‌کلید/RTL و عملکرد بدون JS را داشته باشد. تست `tests/ajax-manager.cjs` قراردادهای ساختاری را بررسی می‌کند؛ **این تست جایگزین Playwright واقعی یا تست مرورگر روی دستگاه نیست.**

## وضعیت پوشش

**پیاده‌شده در این مرحله:** فرم‌های داخلی و دکمه‌های عملیاتی صفحه مدیریت نوبت‌ها، پنل‌های مالی و تقویم این صفحه با به‌روزرسانی regionهای انتخاب‌شده و fallback معمولی بدون JS.

**باز و الزامی برای ادامه:** تمام فرم‌ها و دکمه‌های عملیاتی بخش‌های دیگر مانند `manage`، `admin`، `account`، `users`، `reception`، `dashboard`، رزرو/لغو و صف؛ بررسی انطباق تمام صفحه‌ها؛ دسترس‌پذیری focus، stale-state و تست واقعی مرورگر. **تا تکمیل پوشش سراسری، P2-01 و معیار UX بدون full-refresh باز هستند.**

عدم بارگذاری مجدد کل صفحه در هر عملیات محلی باید از این پس به‌عنوان شرط تایید PR در نظر گرفته شود.


## مرحله گسترش پذیرش و کاربران (۱۴ دسامبر ۲۰۲۶)
- نسخه جدید `public/assets/shared/partial-actions.js` به‌صورت opt-in و محدود به صفحه‌های `reception` و `users` بارگیری می‌شود؛ header ویژه/route باید یکسان باشند، درخواست‌ها هم‌مبدا و مجاز باشند، و پاسخ HTML سرور فقط در region مشخص جایگزین شود. لمس دکمه/انتخاب فرم باعث reload کامل صفحه نمی‌شود.
- در `reception`، تغییر تاریخ در صفحه و عملیات پذیرش/صف/مالی با به‌روزرسانی کارت‌های پذیرش و وضعیت‌های وابسته انجام می‌شود. در `users`، فهرست و صفحه‌بندی/فعال‌سازی از طریق AJAX است. درخواست POST نامعلوم یا قطع شبکه بدون ارسال مجدد خودکار، خطای آشکار نشان می‌دهد.
- تست `tests/ajax-reception-users.cjs` قواعد ساختاری و redirect/header را محافظت می‌کند. تست واقعی مرورگر و سایر صفحه‌ها هنوز لازم‌اند؛ این گسترش به معنی تکمیل سراسری P2-01 نیست.


## الزام صریح برای صفحات گزارش (۱۴ دسامبر ۲۰۲۶)
- فیلتر تاریخ، دکمه «نمایش گزارش» و «اعمال فیلتر» **نباید reload صفحه اصلی ایجاد کنند**. نمونه اولیه جدید: `reports` با `report-filter` و `report-results`، و `admin` با `subscription-revenue`.
- JS همان مبدا و فقط GET، با `X-Queue-Partial` معتبر، محدوده سازمان مجاز و `history.pushState` / `popstate` برای Back/Forward؛ JavaScript خاموش باشد، GET معمولی کار کند. پاسخ 422 باید خطا را بدون نابودی گزارش قبلی نشان دهد. `queueDatepickerEnhance` بعد از به‌روزرسانی فراخوانی شود.
- دانلودهای CSV/Excel، رسید و PDF نباید با `fetch` fragment گرفته شوند یا لینک دانلود را خراب کنند؛ navigation/download معمول مرورگر رفتار صحیح این استثناست. تست `tests/ajax-reports.cjs` مسیرهای ممنوع را بررسی می‌کند و `tests/browser/report-partial.spec.cjs` رفتار DOM، جلوگیری از reload و دانلود را می‌آزماید؛ تست مجوز واقعی و تمام صفحات هنوز الزامی است.


## M01/M03/M04 — گسترش به تنظیمات مجموعه (۱۴ دسامبر ۲۰۲۶)
- فرم‌های `manage` اکنون به ۱۸ منطقه مستقل `data-ajax-region` تقسیم شده‌اند و `public/assets/pages/manage.js` برای هر action فقط پنل اثرپذیرفته و وابستگی‌های منطقی (مثلاً خدمت → تعرفه ارائه‌دهنده/منبع، ارائه‌دهنده → تخصص/خدمت/نمایشگر) را پس از پاسخ server-rendered تغییر می‌دهد. بارگذاری کامل صفحه برای ذخیره، افزودن یا حذف تنظیمات این صفحه مجاز نیست.
- `X-Queue-Partial: manage-workspace` فقط برای مسیر همان واحد استفاده می‌شود، GET/POST توسط مجوز و CSRF سمت سرور محافظت شده است، تطبیق org در مرورگر نیز کنترل مضاعف دارد. فایل لوگو با multipart `FormData` ارسال می‌شود. اتصال مجدد map/picker و وضعیت «تعطیل است» پس از جایگزینی region الزامی است. خطای شبکه نباید عملیات POST را خودکار تکرار کند.
- آزمون `tests/ajax-manage.cjs` مسیرهای جزئی، regionها و rebind و آزمون `tests/browser/manage-partial.spec.cjs` بدون reload، بدون پاک‌شدن فرم‌های دیگر، واکنش به خطا و عدم پذیرش redirect بین واحدها را بررسی می‌کند. **تست روی نشست و دیتابیس واقعی و سایر صفحه‌های محصول هنوز باقی می‌ماند؛ P2-01 باز است.**


## M02 — فرم امنیت حساب (۱۴ دسامبر ۲۰۲۶)
- فرم تغییر رمز `account` باید فقط منطقه `account-security` را به‌روز کند، نه سند صفحه را. مسیر پردازش باید `checkCsrf()` را قبل از verify/hash فراخوانی کند. در موفقیت، نشست و توکن CSRF می‌چرخند؛ پاسخ GET جدید فرم خالی و CSRF جدید را بدون reload برمی‌گرداند. در خطا هیچ POST خودکار تکرار نشود و رمزهای ورودی بدون ارسال دوباره در همان فرم بمانند. مسیر بدون JavaScript و سایر گیت‌های امنیتی پابرجا هستند.
- `tests/ajax-account.cjs` و `tests/browser/account-partial.spec.cjs` رگرسیون را بررسی می‌کنند. تست واقعی حساب، cookie و سشن و پوشش سایر صفحه‌ها همچنان لازم‌اند.


## M06 — فیلتر تاریخ و لغو مشتری (۱۴ دسامبر ۲۰۲۶)
- کلیک «نمایش ساعت‌ها» در صفحه `book` باید فقط `booking-date`/ `booking-slots` را به‌روز کند، فیلد org بعد از ترکیب GET دوباره scope شود و تاریخچه browser بدون reload کار کند. تغییر روز به هیچ وجه نباید معرفی و نقشه مجموعه یا سایر فرم‌ها را reset کند. برای بدون JS، GET معمولی حفظ می‌شود.
- دکمه «لغو» در داشبورد مشتری باید POST امن، دارای CSRF و مجوز و قفل تراکنشی کنونی را فقط یک بار بفرستد؛ سپس با GET مجاز داشبورد، regionهای `customer-bookings` و `customer-payments` را به‌طور همزمان تازه کند. در شکست شبکه، وضعیت عملیات ممکن است ثبت شده باشد؛ درخواست POST هرگز خودکار تکرار نشود. تاریخچه مالی پاک یا بازنویسی و استرداد خودکار فرض نشود. پرداخت مانده، خروج و رفتن به درگاه بیرونی استثنا هستند.
- آزمون `tests/ajax-customer.cjs` و `tests/browser/customer-partial.spec.cjs` مسیرها، CSRF، محدودیت سازمان، عدم navigation، نمایش خطا و حفظ DOM نامرتبط را پوشش می‌دهند. آزمایش با کاربر واقعی/دیتابیس/پرداخت، دستگاه موبایل و بقیه فرم‌ها الزامی است؛ معیار سراسری P2-01 باز باقی می‌ماند.


## M01/M20 — کنترل‌های مدیر کل بدون full refresh (۱۴ دسامبر ۲۰۲۶)
- صفحه `admin` به پنل‌های مستقل `admin-onboarding`، `admin-org-list`، `admin-validity`، `admin-subscription-plans` و `subscription-revenue` مجهز است. POSTهای ایجاد شرکت/مدیر، فعال‌سازی، اعتبار، پلن و رفع مغایرت/استرداد اشتراک از طریق fetch همان controller با `X-Queue-Partial: admin-workspace` اجرا می‌شوند؛ تنها پنل اثرپذیرفته و وابسته به آن تغییر می‌کند، نه صفحه اصلی یا سایر فرم‌های مدیر کل.
- برای POSTهای حساس از allowlist سمت سرور و `superadmin()`/CSRF/rate limit استفاده شود؛ در خطا هیچ POST خودکار تکرار نشود و `notice_type=error` به‌صورت خطا نمایش داده شود. فیلتر گزارش اشتراک در refresh مالی حفظ گردد. رسید، CSV/PDF و navigation بیرونی به AJAX تبدیل نمی‌شوند. بدون JS جریان PRG قبلی باقی است.
- آزمون `tests/ajax-admin.cjs` و `tests/browser/admin-partial.spec.cjs` باید همراه CI هر تغییر مدیر کل را پوشش دهند. آزمایش بانکی/نشست واقعی، حملات امنیتی و باقی صفحات تا احراز تمام معیارهای پذیرش الزامی است؛ P2-01 هنوز باز است.


## M06 — ثبت رایگان نوبت و مرز PSP (۱۴ دسامبر ۲۰۲۶)
- `book` تنها وقتی انتخاب سمت سرور `data-ajax-free=1` دارد فرم ثبت نوبت را به عنوان POST fetch همان مبدا ارسال می‌کند؛ ثبت نوبت پولی، hold و پرداخت درگاه **باید** مثل قبل توسط مرورگر انجام شود. سرور در `reserve` مستقل از کلاینت، سیاست قیمت و رایگان بودن را دوباره بررسی می‌کند؛ AJAX هرگز پرداخت بانکی را آغاز نمی‌کند. middleware مرکزی CSRF و CAPTCHA و `BookingService` قفل سازمان/ظرفیت پابرجا هستند.
- پس از ثبت موفق، کد رهگیری واقعی بدون تزریق HTML نمایش داده شود و صرفاً بخش `booking-slots` با GET امن تازه گردد؛ فیلتر تاریخ، معرفی مجموعه و صفحه تغییر نکنند. اگر GET شکست بخورد کد رهگیری باید همچنان قابل مشاهده باشد. در شکست نامشخص شبکه، هر POST فقط یک بار ارسال شود و تا بررسی حساب کاربری امکان replay خودکار یا کلیک تصادفی مجدد فراهم نشود. Turnstile بعد از جایگزینی fragment باید دوباره آماده شود.
- تست‌های `tests/ajax-customer.cjs` و `tests/browser/free-reservation-partial.spec.cjs` صحت امنیتی و no-reload، خطای ظرفیت، جدایی رزرو پولی، عدم ثبت دوباره و بازیابی فرم را بررسی می‌کنند. آزمون واقعی PSP/CAPTCHA/حساب، موبایل، عملکرد قطع شبکه و معیار جامع P2-01 همچنان بازند.


## M02 — خطای هویت بدون بازنشانی سند (۱۴ دسامبر ۲۰۲۶)
- فرم‌های `login` و `register` در خطا باید POST fetch همان‌مبدا با `X-Queue-Partial: auth-workspace` و پیام aria-live نزدیک همان فرم داشته باشند. هیچ رفرش کامل سند یا پاک‌کردن پنل‌های نامرتبط در خطای اعتبارسنجی مجاز نیست. `src/core/http.php::partialRoute()` برای این دو مسیر **فقط POST** را می‌پذیرد. بدون JS مسیر PRG معمولی باقی می‌ماند.
- در ورود/ثبت‌نام موفق، سرور session را regenerate و توکن CSRF را invalidate می‌کند؛ client فقط redirect همان‌مبدا به `dashboard` یا `account` را می‌پذیرد. این پیمایش به صفحه دیگر از معیار no-reload مستثنا است. CAPTCHA و OTP سمت سرور باید به شکل قبلی validate شوند؛ برای خطای معتبر CAPTCHA reset شود. برای وضعیت نامشخص بعد از POST، replay خودکار یا کلیک دوم سریع ممنوع است.
- آزمون `tests/ajax-auth.cjs` و `tests/browser/auth-partial.spec.cjs` الزام no-refresh خطا و کنترل‌ها را پوشش می‌دهند. E2E با داده/حساب/OTP/Turnstile واقعی و فرم‌های recovery هنوز جزو پذیرش باز P2-01/M02 است.


## شرط قطعی M13 / نمایشگر تلویزیونی — ۱۴ دسامبر ۲۰۲۶
- نمایشگر نباید با هیچ کلیک یا polling معمولی `location.reload()` اجرا کند؛ فقط `#queue`، عنوان و وضعیت اتصال به‌روزرسانی شوند. polling مستقل از اسلاید و اعلان است.
- قطع اتصال: حفظ داده آخر با هشدار، عقب‌نشینی تصاعدی محدود، 429 بدون retry طوفانی، 403 توقف و پاکسازی قطعی، کنترل ساختار JSON، عدم بازپخش فراخوان منقضی بعد از reconnect. مستند `docs/M13_DISPLAY_RECOVERY.fa.md` و تست `tests/queue-display-reconnect.cjs`.
- این فقط یک گیت ساختاری است؛ مرورگر واقعی و دستگاه تلویزیون و قطع شبکه برای بستن P2-01 لازم‌اند.


## M02 — ارسال OTP و فرم دومرحله‌ای بازیابی (۱۴ دسامبر ۲۰۲۶)
- `otp` برای POST، و `reset` برای GET/POST با `X-Queue-Partial: identity-workspace` پاسخ JSON محدود دارند؛ بقیه routeها یا هدرهای نامعتبر نباید fragment دریافت کنند. خطاهای ارسال کد و تغییر رمز داخل همان پنل با aria-live نمایش داده شوند و هیچ POST یا SMS در خطای نامشخص به‌صورت خودکار تکرار نشود. فرم‌های بدون JavaScript همچنان کار کنند.
- POST موفق `reset?action=send` باید فقط یک GET مجاز به `reset` بزند و `identity-form` را با فرم ورود کد/رمز جایگزین کند؛ سایر صفحه، تمرکز و هشدار حفظ شود و CAPTCHA جدید قابل استفاده باشد. OTP موفق برای ثبت‌نام به `register` و تغییر رمز موفق به `login` **صفحه جدید** می‌روند، بنابراین این دو navigation استثناهای صریح‌اند. مجوز سمت سرور، CSRF، CAPTCHA، verifyOtp و رمزنگاری/چرخش نشست نباید تضعیف شوند.
- `tests/ajax-identity.cjs` و `tests/browser/identity-flow-partial.spec.cjs` در CI اجباری‌اند. تست روی سرویس پیامک، OTP، Turnstile و نشست واقعی و تست امنیت و موبایل همچنان برای P2-01/M02 ضروری است.


## محل اجباری Asset در تمام توسعه‌های جدید (۱۴ دسامبر ۲۰۲۶)
- برای هر ماژول مسیر `public/assets/modules/<module>/css/<module>.css` و `.../js/<module>.js` و برای فایل مشترک `public/assets/shared/css` یا `shared/js` لازم است. `layout.php` فقط Asset همان صفحه و ابزارهای مشترک ضروری را بارگذاری می‌کند. تست `tests/asset-layout.cjs` وجود فایل، عدم ارجاع قدیمی و عدم استفاده از `location.reload()` در اسکریپت‌های صفحه را کنترل می‌کند. جزئیات و مراحل رفع باگ: `docs/ASSET_MODULE_LAYOUT.fa.md`.
- کلیک‌ها و فیلترها باید تنها `data-ajax-region` مرتبط و وابستگان آن را تغییر دهند؛ از reload کامل خودداری شود. خطای شبکه و POSTهای حساس نباید خودکار تکرار شوند، و CSRF/tenant/idempotency/focus/scroll حفظ شوند. تست با مرورگر/کاربر واقعی همچنان معیار باز P2-01 است.


## M13 / P2-01 — ویرایش تنظیمات نمایشگر بدون رفرش (۱۴ دسامبر ۲۰۲۶)
- شاخه `feat/m13-display-settings-ajax-20261214` فرم ویرایش هر نمایشگر فعال، شامل عنوان، حالت، زمان Poll، اسلاید و اعلان و انتخاب ارائه‌دهندگان فعال همان واحد را افزوده است. کلید موجود نمایشگر و سوابق صف حفظ می‌شوند؛ تغییر تنظیمات با قفل سازمانی، تراکنش و کنترل مالکیت و CSRF انجام می‌شود. `display_edit` فقط `queue-displays` را از طریق AJAX/Fetch به‌روزرسانی می‌کند؛ reload کل صفحه ممنوع است و نسخهٔ بدون JavaScript همچنان امکان ثبت دارد.
- تست MySQL `tests/queue-display-settings.php` برای صحت ویرایش، رد مالکیت اشتباه، ورودی نامعتبر، عدم تغییر کلید و atomic rollback و آزمون ساختاری AJAX در CI افزوده خواهد شد. ادغام فقط پس از موفقیت تست‌های Push و Pull Request معتبر است. کنترل تلویزیون واقعی و قابلیت نمایش چندواحدی همچنان بازند؛ migration جدید ندارد.


## M13 / P2-01 — تست مرورگر ویرایش نمایشگر (۱۴ دسامبر ۲۰۲۶)
- روی شاخه `test/m13-display-editor-no-reload-20261214` تست Playwright `tests/browser/queue-display-editor-partial.spec.cjs` اضافه شد. سناریو با POST multipart شامل CSRF، تنظیمات و شناسه ارائه‌دهنده، دریافت JSON و GET مجاز، فقط بخش `queue-displays` را جایگزین می‌کند؛ اصل document و پنل ارائه‌دهندگان و محتوای نامرتبط بدون تغییر باقی می‌مانند. تمرکز پس از ذخیره و خطای 422 داخل همان صفحه و بدون replay یا reload کنترل می‌شود.
- این سناریو با پاسخ‌های شبیه‌سازی‌شده و DOM واقعی مرورگر اجرا می‌شود؛ تست دیتابیس/اجازه‌ها جداگانه در `tests/queue-display-settings.php` موجود است. مرورگر واقعی با نشست مدیر، تلویزیون، SMS/بانک و بار همزمان هنوز معیار پذیرش بازند. نتیجه CI و ادغام این شاخه باید جداگانه تأیید شوند.


## M12 / P1-03 — جلوگیری از فراخوان هم‌زمان برای یک ارائه‌دهنده (۱۴ دسامبر ۲۰۲۶)
- `QueueTicketRepository::transition(call)` هنگام فراخوان از وضعیت `waiting`، پیش از تغییر وضعیت و ایجاد رویداد، ارائه‌دهنده را با شناسه و مالکیت واحد کنترل و قفل می‌کند و وجود بلیت `called` یا `serving` دیگر برای همان ارائه‌دهنده را رد می‌کند. قرارداد قبلی `ReceptionService` مبنی بر قفل ردیف سازمانی و تراکنش نگه داشته شد؛ درخواست هم‌زمان برای رزروهای مختلف همان واحد با این قفل سریال می‌شود. هیچ داده/رویدادی برای فراخوان مردود نوشته نمی‌شود. فراخوان مجدد همان بلیت به روال سابق مجاز است؛ بازگشت صف یا پایان خدمت ظرفیت فراخوان تازه را آزاد می‌کند.
- تست MySQL `tests/queue-flow.php` شامل رد فراخوان دوم حین `called` و `serving`، عدم ایجاد رویداد ردشده، پذیرش بعد از `requeue` و `finish` و منع تغییر tenant دیگر شده است؛ این تغییر یک قانون حفظ‌سازگاری در لایه PHP است و migration ندارد. در نمایشگر و پنل پذیرش فقط ناحیه مرتبط با AJAX به‌روزرسانی می‌شود و reload کامل اضافه نشده است.
- مسیرهای دیگر صف (فراخوان خودکار، صف بی‌ارائه‌دهنده، اولویت و تخمین، چندواحدی، عدم مراجعه بعد از فراخوان و آزمون بار/همزمانی واقعی) همچنان در P1-03/P1-04 باز هستند. تأیید merge فقط پس از CI سبز و ثبت نتیجه نهایی معتبر است.


## M12 / P1-03 — عدم پاسخ پس از فراخوان و بازگشت صف (۱۴ دسامبر ۲۰۲۶)
- در `QueueTicketRepository` عملیات `mark_missed` فقط از وضعیت `called` به `missed` و `requeue_missed` فقط از `missed` به `waiting` اضافه شد. زمان فراخوان قبلی هنگام بازگشت پاک و زمان صف تازه ثبت می‌شود. `queue_events`، تاریخچه را غیرحذفی نگه می‌دارد. وضعیت پذیرش `arrived` و اسناد دریافت، مانده و تخفیف خودکار تغییر نمی‌کنند؛ عدم پاسخ به فراخوان با عدم مراجعهٔ اولیه یکی نیست. بلیت `missed` تا بازگشت دستی در نمایشگر فراخوان‌های فعال ظاهر نمی‌شود.
- عملگر از فرم پذیرش، با CSRF و مجوز پیشین، `reception_mark_missed` (با تأیید) یا `reception_requeue_missed` را اجرا می‌کند. دکمهٔ «شروع خدمت» فقط برای `called` نمایش داده می‌شود. `reception-workspace` از همان قرارداد Fetch/AJAX فقط بخش `reception-operations` را تجدید می‌کند، با fallback غیر-JS؛ reload کامل ممنوع است. فایل‌های CSS/JS تغییری نکرده‌اند و در پوشه ماژول خود باقی می‌مانند.
- آزمون MySQL `tests/queue-flow.php` حالت‌های مجاز/غیرمجاز و زمان فراخوان و رویداد را می‌سنجد؛ `tests/ajax-reception-users.cjs` سیم‌کشی front/back را کنترل می‌کند. سیاست مهلت و فراخوان خودکار، SLA و بررسی واقعی حضور، برآورد انتظار، چندواحدی، و تست مرورگر/دستگاه واقعی همچنان معیارهای باز P1-03/P2-01 هستند. migration جدید لازم نیست چون ENUM `queue_tickets.status` از قبل `missed` را دارد؛ پذیرش CI/ادغام باید مستقلاً تأیید شود.


### مرورگر M12 — سناریوی بدون رفرش برای بلیت missed
- Playwright در `tests/browser/reception-queue-missed-partial.spec.cjs` با پاسخ شبکه شبیه‌سازی‌شده، POST/GET همان‌مبدا، CSRF، حفظ سند و پنل تاریخ/مالی، جایگزینی تنها `reception-operations`، حفظ تمرکز و خطای 409 بدون تکرار خودکار POST را کنترل می‌کند. آزمون مرورگر واقعی با نشست و داده زنده و سیاست مدت انتظار همچنان باز است.


## M12 / P1-03 — جایگاه اختصاصی مشتری در صف (۱۵ دسامبر ۲۰۲۶)
- `customerQueuePositions` برای رزروهای تأییدشدهٔ کاربر واردشده، وضعیت بلیت و تعداد نوبت‌های واقعاً `waiting` جلوتر را محاسبه می‌کند. ترتیب `queued_at,id` است و شمارش فقط داخل همان واحد و همان ارائه‌دهنده (با پشتیبانی صف legacy بدون ارائه‌دهنده) انجام می‌شود. `called` و `serving` و `missed` به‌عنوان نفر منتظر جلوتر شمارش نمی‌شوند. شناسه مشتری قبل از query محدود می‌شود و اطلاعات دیگر مشتریان نمایش داده نمی‌شود.
- جدول `customer-bookings` در داشبورد، جایگاه صف و دکمهٔ مستقل «به‌روزرسانی وضعیت صف» دارد؛ درخواست Fetch تنها از نوع GET و همان‌مبداست، فقط بخش `customer-bookings` جایگزین می‌شود و فرم پرداخت، سند HTML، فوکوس و سایر پنل‌ها دست‌نخورده می‌مانند. خطای شبکه عملیات مالی را تکرار نمی‌کند. CSS/JS در `public/assets/modules/dashboard` باقی می‌مانند و هیچ reload کامل اضافه نشده است.
- برآورد انتظار تقریبی در PR #202 پیاده‌سازی شده است: میانگین زمان خدمت تکمیل‌شده هر ارائه‌دهنده در ۳۰ روز اخیر مبناست و در نبود سابقه واقعی، مدت بازه رزرو جایگزین می‌شود؛ زمان باقیمانده بلیت‌های فراخوان‌شده/درحال خدمت و تعداد نوبت‌های منتظر جلوتر لحاظ می‌شوند. برای صف بدون ارائه‌دهنده یا بدون مدت قابل اتکا، زمان تخمینی نمایش داده نمی‌شود. تست MySQL، قراردادهای PHP/Node و Playwright پوشش داده‌اند؛ CI شاخه run 50626332211 و PR run 50626327899 هر چهار job را موفق گذراندند و Browser E2E برابر ۸۱/۸۱ است. این مقدار SLA نیست؛ اولویت، ظرفیت همزمان، صف حضوری، چندواحدی، رفرش همزمان و UAT واقعی همچنان بازند. بدون migration/schema.


## M12 — یکسان‌سازی فرم پذیرش مدیر و اپراتور (۱۵ دسامبر ۲۰۲۶)
- در صفحه `manage-bookings` نیز مانند `reception`، عملیات «عدم پاسخ پس از فراخوان» (`reception_mark_missed`) و «بازگرداندن به صف» (`reception_requeue_missed`) نمایش داده می‌شوند. دکمه شروع خدمت فقط با بلیت `called` و حضور `arrived` ارائه می‌شود؛ دیگر در وضعیت `waiting` یا `missed` به اشتباه نشان داده نمی‌شود.
- کنترل دسترسی، CSRF و تراکنش‌ها همچنان در `ReceptionService` اجرا می‌شوند. فقط ناحیه `reception` و بخش‌های وابسته طبق قرارداد `manager-workspace` از طریق Fetch تازه می‌شوند؛ کل صفحه reload نمی‌شود. تست Node و Playwright رفتار هر دو دکمه و حفظ پنل‌های نامرتبط را پوشش می‌دهند. فایل‌های CSS/JS تغییری نکرده و در پوشه ماژول قرار دارند.
- آزمون پذیرش واقعی با نشست مدیر/اپراتور، اتصال تلویزیون، صف حضوری و سیاست‌های زمان انتظار همچنان باز است. پس از CI موفق قابل ادغام است.


## M11 — جداسازی حالت نمایش و چاپ (۱۵ دسامبر ۲۰۲۶)
- `public/assets/modules/receipt/css/receipt.css` فقط در `@media print` سربرگ، پاورقی و کنترل چاپ را پنهان می‌کند. در نمایش معمولی دکمهٔ چاپ باید قابل‌مشاهده باشد. جدول و متن طولانی در کاغذ قطع یا overflow نامناسب نداشته باشند.
- `src/views/receipt.php` دکمه را در `.receipt-print-control` می‌گذارد؛ هیچ JavaScript درون صفحه/ماژول برای بارگذاری مجدد افزوده نمی‌شود. تست `tests/asset-layout.cjs` وجود CSS صحیح، مسیر ماژول و حفاظت قرارداد چاپ را می‌سنجد.
- چاپ از استثناهای مجاز قرارداد بدون رفرش است: `window.print()` نباید باعث درخواست GET یا بارگذاری مجدد سند شود. PDF فارسی با فونت نصب‌شده/قالب‌های 58/80/A4/A5 و آزمون چاپگر واقعی همچنان در P1-01 باز است.


## M12 / P1-03 — ثبت نوبت حضوری منشی (۱۵ دسامبر ۲۰۲۶)
- منشی و مدیر دارای مجوز `requireReception` می‌توانند با شماره موبایل نرمال‌شده، پرونده مشتری موجود را بدون تغییر نام بازیابی یا برای شماره جدید پرونده با رمز تصادفی ناشناخته ایجاد کنند. شماره تکراری، پرونده غیرفعال، انتخاب خدمت خارج از واحد و رزرو تکراری رد می‌شود. دسترسی مستقیم به مسیر سرویس هم نقش را دوباره بررسی می‌کند. رمز پیش‌فرض قابل حدس، ارسال رمز به منشی یا تغییر اطلاعات مشتری موجود وجود ندارد؛ مالک حساب بعداً فقط از مسیر بازیابی هویت مجاز آن را فعال می‌کند.
- نوبت حضوری در جدول عادی `bookings` ثبت و ظرفیت عادی `slots`، ارائه‌دهنده، خدمت و منبع در تراکنش دارای قفل سازمان کنترل می‌شود؛ تعرفه نهایی به‌عنوان بدهی رزرو ثبت می‌شود، بدون آنکه پرداخت بانکی/دریافت جعلی ثبت شود. پرداخت واقعی صرفاً از قسمت مالی پذیرش با مجوز `requireFinance` ممکن است.
- برای روز جاری، انتخاب «مشتری حاضر است» در همان تراکنش `booking_receptions` و `queue_tickets` و رویداد صف را می‌سازد؛ روز آینده صرفاً رزرو می‌شود و در مراجعه ثبت حضور لازم دارد. نوبت گذشته یا خارج از پنجره زمان‌بندی و ظرفیت پذیرفته نمی‌شود. `reception_walkin_bookings` در migration 056 و schema مبدأ رزرو و شناسه یکتای درخواست را نگه می‌دارد؛ ارسال مجدد همان POST دوباره رزرو یا افزایش ظرفیت نمی‌سازد.
- فرم در `src/views/partials/reception-walkin.php` و CSS اختصاصی در `public/assets/modules/reception/css/reception.css` قرار دارد. نمایش روز یا ثبت نوبت فقط fragmentهای `walkin-create`، `reception-date` و `reception-operations` را با AJAX به‌روزرسانی می‌کند؛ بارگذاری کامل صفحه یا ارسال دوباره خودکار POST ممنوع است. `AGENTS.md` و تست‌های CI هم این قرارداد را کنترل می‌کنند.
- ثبت حضوری **خارج از ظرفیت زمانی تعریف‌شده**، انتظار بدون ساعت و تخصیص خودکار فوری به شلوغ‌ترین باجه، تخمین زمان، POS/رسید خودکار و ارسال پیامک تأیید تحویل‌شده هنوز پیاده نشده‌اند. این زیرمسیر مرحله اول P1-03 است و کل P1-03/P2-01 بسته محسوب نمی‌شود. تست با مرورگر نشست واقعی و دستگاه چاپ/نمایشگر همچنان باید انجام شود.


## M15 / P2-01 — پاسخ ناقص AJAX و حفظ اتمیک DOM (۱۵ دسامبر ۲۰۲۶)
- `public/assets/shared/js/partial-actions.js` اکنون وجود همهٔ `data-ajax-region`های درخواستی را پیش از هر تغییر DOM بررسی و نسخه‌های جدیدشان را آماده می‌کند. پاسخ ناقص یا stale دیگر نمی‌تواند ابتدا یک پنل را تغییر دهد و سپس در پنل دیگر خطا کند؛ وضعیت قبلی همراه با پیام خطای قابل‌مشاهده باقی می‌ماند.
- تست Playwright جدید `tests/browser/partial-atomicity.spec.cjs` عدم رفرش، حفظ هویت سند، پنل فیلتر، نتایج و عنصر نامرتبط را هنگام پاسخ ناقص بررسی می‌کند. مالک فایل JavaScript اشتراکی مشخص است؛ CSSهای ماژول‌ها در `public/assets/modules/<module>/css` باقی می‌مانند. تغییر دیتابیس یا migration لازم نیست.
- **باز:** معیار سراسری بدون رفرش تا آزمون همهٔ عملیات و صفحات واقعی بسته نیست؛ مسائل P0 پرداخت/امنیت/استقرار و موارد P1 دیگر مطابق جدول backlog باقی‌اند. نتیجه CI و merge باید مستقل تأیید شود.


## M12 / P1-03 — ثبت عدم مراجعه مستقل از غیبت ارائه‌دهنده (۱۵ دسامبر ۲۰۲۶)
- در `src/Application/Service/ReceptionService.php` اعتبارسنجی پرونده غیبت ارائه‌دهنده همچنان روی ورود و فراخوان/شروع خدمت اعمال می‌شود، اما برای عملیات `no_show` اجرا نمی‌شود؛ «عدم مراجعه مشتری» صرفاً تصمیم حضور بعد از پایان ساعت نوبت است و نباید به غیبت ارائه‌دهنده وابسته باشد. قفل سازمان/نوبت، نقش، کنترل پایان ساعت تهران، نگهداری تاریخچه مالی و توقف یادآورها پابرجا هستند.
- آزمون MySQL جدید `tests/reception-no-show-absence.php` نوبت گذشته همراه با غیبت اضطراری را می‌سازد و ثبت `no_show`، تاریخ بسته‌شدن، عدم ایجاد بلیت صف و عدم بازگشت غیرمجاز به حالت arrived را بررسی می‌کند. تست در `.github/workflows/php-lint.yml` ثبت شده است.
- هیچ تغییر Schema یا migration نیاز نیست؛ CSS و JavaScript صفحه پذیرش در `public/assets/modules/reception/{css,js}` باقی می‌مانند. به‌روزرسانی منطقه `reception-operations` همچنان فقط با Fetch/AJAX و بدون رفرش کامل انجام می‌شود.
- **باز:** معیار جامع P1-03، استقرار عملیاتی و آزمون صف/حضور روی نشست و دستگاه واقعی، کنترل رقابت و کلیه موارد باز P0/P1/P2 تا آزمون پذیرش نهایی تکمیل نشده‌اند. نتیجه CI و merge باید مستقل بررسی شود.


## M18 / P2-01 — Snapshot جامع ۱۵ دسامبر ۲۰۲۶
- سند جدید `docs/PROJECT_IMPLEMENTATION_MATRIX.fa.md` مرجع نسخه‌دار برای همهٔ ۲۱ ماژول، قابلیت‌های موجود، درحال تکمیل، موارد باز P0/P1/P2، مالکیت فایل‌ها، پوشش AJAX، تست، Migration و خط‌مشی انتشار است. مبنای مشاهده `main` روی `a29c0f9b1224777904d2fc4f55d29a0e3a9a9be2` و CI موفق `49492120025` است. این Snapshot با ادغام‌های بعدی باید به‌روز شود و اسناد قبلی همچنان تاریخچه‌اند.
- اصلاح دفاعی `public/assets/shared/js/partial-actions.js`: پیش از تغییر DOM، نام‌های region، region تکراری در پیکربندی و عنصر تکراری در DOM فعلی/پاسخ جدید بررسی می‌شود؛ پاسخ مبهم نباید فقط برخی پنل‌ها را عوض کند. آزمون مرورگر `tests/browser/partial-atomicity.spec.cjs` سناریوی region تکراری و حفظ هویت سند/پنل‌های قبلی را پوشش می‌دهد. درگاه، مالی و دیتابیس تغییر نکرده‌اند.
- **قانون همیشگی:** دکمه/فرم/فیلتر محلی فقط region مربوط و وابسته را با AJAX به‌روزرسانی کند، بدون full reload، با حفظ CSRF/tenant/role، no-JS fallback و بدون retry خودکار POST مالی؛ CSS/JS داخل `public/assets/modules/<module>/{css,js}`، shared فقط در `public/assets/shared/{css,js}`. Issue #33 تا آزمون همه صفحه‌ها باز است.
- **باز:** ۵ معیار P0، ۱۲ معیار P1 و ۴ معیار P2 طبق سند جدید؛ پذیرش عملیاتی بانک/SMS/تلویزیون، آزمون امنیت مستقل، مهاجرت/بازیابی و عرضه `1.0.0` انجام یا تأیید نشده است. CI و Merge این شاخه باید پس از اجرا جداگانه بررسی شوند.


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


## تأکید ممیزی M15 — ۱۵ دسامبر ۲۰۲۶

قاعدهٔ الزام‌آور همهٔ PRها تغییر **اتمی و محدود به `data-ajax-region` مرتبط** است: پاسخ نامعتبر/تکراری/متعلق به tenant دیگر بدون دست‌کاری DOM رد شود، `document` و پنل نامرتبط، focus، scroll و وضعیت فرم حفظ شوند؛ درخواست با `credentials: same-origin`، مجوز سمت سرور و CSRF معتبر باشد؛ POST مالی/رزرو خودکار تکرار نشود. ناوبری صریح، خروج، PSP، چاپ و دانلود استثنا هستند. صرف وجود `fetch` آزمون پذیرش محسوب نمی‌شود و [Issue #33](https://github.com/cognitive-kernel/Queuing-system/issues/33) تا تست سراسری مرورگر باز است. صورت ممیزی: `docs/PROJECT_AUDIT_2026-12-15.fa.md`.


## یادآوری الزام دائمی در برش Core M15 — ۱۵ دسامبر ۲۰۲۶

انتقال bootstrap به `src/core/init.php` تغییری در قرارداد UI نمی‌دهد: هر دکمه، فرم، عملیات صف، فیلتر و جابه‌جایی داخل صفحه باید با AJAX و به‌صورت اتمیک فقط ناحیه `data-ajax-region` مربوط و نواحی وابسته را تغییر دهد. دسترسی tenant/role و CSRF سمت سرور، کنترل خطا، idempotency و عدم تکرار خودکار عملیات مالی حفظ شود. تست مرورگر واقعی برای همه مسیرها هنوز پذیرش نشده و Issue #33 باز است.


## معیار پذیرش اضافه‌شده برای فرم‌های ناشناخته و دانلود (۱۵ دسامبر ۲۰۲۶)

1. در محدودهٔ فعال AJAX برای `admin/manage`، اگر عملیات POST در `actionRegions` ثبت نشده است، با **`event.preventDefault()`** ارسال را متوقف و در همان صفحه اعلام خطا کنید؛ ارسال native و رفرش کامل در این حالت نقض قرارداد است. `fetch` نباید صدا زده شود و هیچ DOM غیرمرتبطی تغییر کند. حالت بدون JavaScript همچنان توسط مسیر عادی سمت سرور کنترل می‌شود.
2. فرم GET باید نام و مقدار دکمه submit را پیش از تصمیم درباره AJAX در `FormData` لحاظ کند. اگر `format/export/receipt` مربوط به دانلود است، تصمیم خروج از AJAX **پیش از `event.preventDefault()`** باشد. در این صورت دانلود استاندارد بدون `X-Queue-Partial` انجام می‌شود.
3. تست Playwright در `tests/browser/partial-atomicity.spec.cjs` هویت `document`/پنل نامرتبط، صفر بودن درخواست نامجاز و دانلود CSV را کنترل می‌کند. فقط تعویض اتمیک `data-ajax-region` مرتبط مجاز است؛ بقیه معیارهای #33 تا آزمون سراسری باز هستند.
4. دارایی‌های اختصاصی در `public/assets/modules/<module>/{css,js}`؛ `partial-actions.js` به علت استفاده مشترک در `public/assets/shared/js` باقی می‌ماند.

## الزام توسعه و تست بارگذاری دیرهنگام

هر دکمه، فرم و فیلتر محلی فقط ناحیه مرتبط و وابستگی‌های مستقیم آن را تغییر می‌دهد. بارگذاری مجدد سند یا ارسال مجدد خودکار عملیات مجاز نیست. اسکریپت پیش از آماده شدن سند یک بار منتظر DOMContentLoaded می‌ماند و پس از آن فوراً فعال می‌شود. نصب دوباره نباید درخواست تکراری بسازد. در تست مرورگر بدون ایجاد رویداد مصنوعی، ثابت ماندن سند و نواحی مستقل را بررسی کنید. فایل هر بخش زیر public/assets/modules/<module>/{css,js} و فقط اجزای مشترک زیر public/assets/shared/{css,js} قرار می‌گیرند.

[وضعیت و کارهای باز ۲۱ ماژول](PROJECT_OVERVIEW.fa.md)


## ۲۱ دسامبر ۲۰۲۶ — M14: تازه‌سازی آمار مدیرکل
- صفحه مدیرکل از `system-dashboard-workspace` و region مستقل `system-dashboard-metrics` استفاده می‌کند.
- refresh فقط GET همان‌مبدا با `X-Queue-Partial: dashboard-workspace` است؛ پاسخ redirect، ریشه/region تکراری یا ناقص پذیرفته نمی‌شود.
- فقط region آمار جایگزین می‌شود؛ document، sidebar، دکمه، DOM نامرتبط و viewport حفظ می‌شوند. خطای شبکه/HTTP داده فعلی را تغییر نمی‌دهد.
- Playwright در `tests/browser/system-dashboard-partial.spec.cjs` این رفتار را کنترل می‌کند. این سناریو فقط بخشی از پذیرش مدیرکل است؛ Issue #33 تا پوشش همه عملیات و نقش‌ها باز می‌ماند.
