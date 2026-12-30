## M04/M06 — جایگزینی خودکار ارائه‌دهنده هنگام جابه‌جایی با رضایت مشتری (۳۰ دسامبر ۲۰۲۶)

| PR | تغییر عملیاتی | Push CI | PR CI | Post-merge main CI |
|---|---|---:|---:|---:|
| [#338](https://github.com/cognitive-kernel/Queuing-system/pull/338) | انتخاب خودکار ارائه‌دهنده آزاد با تعرفه ثابت در جابه‌جایی نوبت؛ رضایت، علت، تاریخچه و audit | 52718708813 | 52718743128 | 52719096099 |

هر سه اجرای CI چهار job اصلی را با نتیجه `success` گذراندند. تست MySQL `tests/service-flow.php` رد جایگزینی بدون رضایت، انتخاب جایگزین با تعرفه برابر، و ثبت ارائه‌دهنده قبلی/جدید و رضایت را پوشش می‌دهد؛ قرارداد `tests/ajax-manager.cjs` نیز فرم عادی و تقویم drag-and-drop را بررسی می‌کند. هیچ migration جدیدی لازم نبود؛ از ستون‌های موجود استفاده شد. Progress refresh `52719096060` موفق بود؛ marker برابر `none` ماند و scorecard، taskهای verified و پذیرش نهایی تغییر نکردند.

---

## M09/M10 — تطبیق صورت‌حساب و AJAX ماژول پذیرش (۲۸ دسامبر ۲۰۲۶)

| PR | تغییر | Push CI | PR CI | Post-merge main CI |
|---|---|---:|---:|---:|
| [#312](https://github.com/cognitive-kernel/Queuing-system/pull/312) | ماتریس مالکیت تطبیق و شواهد تست؛ بدون تغییر scorecard | 51962561486 | 51962590516 | 52221621603 |
| [#313](https://github.com/cognitive-kernel/Queuing-system/pull/313) | AJAX محدود برای ثبت/اصلاح/بازکردن مغایرت بانکی + Browser E2E | 52221760484 | 52221792860 | 52221993879 |

هر چهار job اصلی هر سه مرحله PR #313 را با موفقیت گذراندند. Progress preview/refresh نیز برای PR #312 در runهای 51962590501 و 52221422018 و برای PR #313 در run 52221993904 موفق شد؛ همه markerها none بودند و درصد/تعداد taskهای verified افزایش نیافت.

## M06 / M11 / M15 — تخصیص و تاریخچه تطبیق بین واحدها (۲۶ دسامبر ۲۰۲۶)

| PR | تغییر عملیاتی | Push CI | PR CI | Post-merge main CI |
|---|---|---:|---:|---:|
| [#305](https://github.com/cognitive-kernel/Queuing-system/pull/305) | انتخاب دستی اختیاری منبع فیزیکی مقصد در انتقال بین واحدها؛ انتخاب خودکار پیش‌فرض ماند | 51955636857 | 51955640603 | 51955838812 |
| [#306](https://github.com/cognitive-kernel/Queuing-system/pull/306) | Migration 071 و تاریخچه append-only ایجاد/اصلاح/حذف نگاشت دستی خدمت | 51956818357 | 51956823012 | 51957034978 |
| [#308](https://github.com/cognitive-kernel/Queuing-system/pull/308) | Browser E2E ذخیره/حذف نگاشت و اثبات refresh محدود بدون full-page reload | 51957947994 | 51957965131 | 51958195760 |
| [#309](https://github.com/cognitive-kernel/Queuing-system/pull/309) | Migration 072؛ الزام علت اصلاح/حذف در قید دیتابیس | 51958635563 | 51958652455 | 51958844437 |
| [#311](https://github.com/cognitive-kernel/Queuing-system/pull/311) | Migration 073؛ علت اجباری و تاریخچه برای reassignment ارائه‌دهنده/منبع | 51961799518 | 51961805525 | 51962050152 |

هر ۱۵ اجرای بالا چهار job اصلی را با نتیجه success گذراندند: MySQL migrations/integration، PHP syntax/contracts، Frontend/AJAX/assets و Browser end-to-end. Scorecard refreshهای پس از PRهای #306، #309 و #311 نیز به‌ترتیب runهای 51957035060، 51958844491 و 51962050179 را با نتیجه success گذراندند و به دلیل marker none درصد را تغییر ندادند.

- PR #305: انتخاب منبع مقصد در UI به‌صورت اختیاری است؛ با خالی‌ماندن فیلد، الگوریتم خودکار قبلی اجرا می‌شود. اعتبار و availability انتخاب دستی سمت سرور بررسی می‌شود.
- PR #306: علت اصلاح/حذف اجباری است؛ تاریخچه شامل شناسه و نام مقصد قبلی/جدید، actor و زمان است و پس از حذف نگاشت فعال باقی می‌ماند.
- هیچ‌یک از PRها marker پیشرفت verified نداشتند؛ درصد معتبر scorecard و پذیرش نهایی 0/21 تغییر نکرد.
- Issue #293 برای ممیزی/تکمیل سایر جریان‌ها و Issue #33 برای پذیرش واقعی تعاملات AJAX در تمام ماژول‌ها همچنان باز هستند.

---

## M10 / M07 / M08 — تطبیق بانکی و رسیدگی مدرک‌محور (۲۶ دسامبر ۲۰۲۶)

| PR | تغییر عملیاتی | Push CI | PR CI | Post-merge main CI |
|---|---|---:|---:|---:|
| [#299](https://github.com/cognitive-kernel/Queuing-system/pull/299) | تفکیک ورودی/خروجی در تطبیق صورت‌حساب | `51936122438` | `51936126483` | `51936501962` |
| [#300](https://github.com/cognitive-kernel/Queuing-system/pull/300) | رسیدگی دستی و audit برای صورت‌حساب بازپرداخت مبهم | `51937290443` | `51937294571` | `51939190494` |
| [#301](https://github.com/cognitive-kernel/Queuing-system/pull/301) | جلوگیری از بازنویسی تصمیم دستی توسط تطبیق خودکار بعدی | `51939694141` | `51939699286` | `51940078053` |
| [#302](https://github.com/cognitive-kernel/Queuing-system/pull/302) | پنل مدیر برای تعیین تکلیف پیامک نامشخص با مدرک سرویس؛ Migration 069 | `51940818612` | `51940824752` | `51940994650` |
| [#303](https://github.com/cognitive-kernel/Queuing-system/pull/303) | پنل مالی برای بستن پرداخت منقضیِ بدون وصول با مدرک؛ Migration 070 | `51942704965` | `51942709997` | `51942884227` |

هر ۱۵ اجرای بالا چهار job اصلی را با نتیجه `success` گذراندند: MySQL migrations/integration، PHP syntax/contracts، Frontend/AJAX/assets و Browser end-to-end. برای هر PR، push، PR و post-merge main جداگانه بررسی شده‌اند.

- M10: تطبیق قطعی حفظ شد؛ موارد مبهم با تصمیم انسانی و audit تعیین تکلیف می‌شوند و رکوردهای دستی از auto-match بعدی کنار گذاشته می‌شوند.
- M07: پذیرش/عدم پذیرش پیامک فقط با شناسه مدرک و شرح مدیر ثبت می‌شود؛ timeout به‌تنهایی دلیل عدم پذیرش نیست.
- M08: فقط پرداخت منقضی، بدون مرجع/شواهد بانکی و بدون claim فعال قابل رسیدگی است؛ آزادسازی ظرفیت به مالکیت واقعی booking محدود است.
- همه PRها marker پیشرفت `none` داشتند؛ بنابراین هیچ task یا درصدی به‌صورت خودکار افزایش داده نشد. مقدار معتبر scorecard بدون تغییر باقی ماند و پذیرش نهایی همچنان `0/21` است.
- پذیرش سراسری همه تعاملات AJAX در Issue #33 و تکمیل کلی Issue #293 همچنان باز است.

---

## M15 — بسته‌های حذف factory و scanner خودکار (PR #257/#258/#259)
- PR #257 چهار factory بی‌مصرف را حذف کرد؛ PR CI `50760858846`، push CI `50760851481` و post-merge main CI `50761124425` هر چهار job موفق.
- PR #258 سیزده factory بی‌مصرف را حذف کرد؛ PR CI `50761805440`، push CI `50761754905` و post-merge main CI `50762258948` هر چهار job موفق.
- PR #259 هفت factory بی‌مصرف دیگر را حذف کرد و `tests/unused-db-factory-contracts.php` را به PHP CI افزود؛ PR CI `50763207051`، push CI `50763201766` و post-merge main CI `50763692277` هر چهار job موفق.
- scanner در CI، ۱۴ factory باقی‌مانده را با call-siteهای واقعی PHP شناسایی کرد؛ اشاره در comment/string به‌عنوان مصرف‌کننده شمرده نمی‌شود.
- همگام‌سازی خودکار پیشرفت پس از merge هر سه PR موفق بود: `50761124644`، `50762258695`، `50763690988`.
- این شواهد حذف factory و تست معماری را تأیید می‌کنند، نه پذیرش نهایی M15 یا تکمیل ۲۱ ماژول.

---


## M15 — حذف شش factory اتصال بلااستفاده (PR #249)
- Repository-wide call-site search برای شش factory بدون نتیجه بود؛ آن‌ها حذف شدند و constructor تزریق Database حفظ شد.
- تست معماری بازگشت factoryها را ممنوع می‌کند؛ factoryهای دارای call-site (CLI/test) حفظ شدند.
- Push CI `50752232134`، PR CI `50752284284` و post-merge main CI `50752707867` هر چهار job موفق شدند.


## M15 — حذف factory اتصال پنهان بلااستفاده (PR #247)
- Repository-wide search هیچ call site برای `SystemDashboardRepository::fromCurrentConnection()` نیافت؛ factory حذف شد.
- `tests/architecture.php` نبود `fromCurrentConnection` و `new Database()` را در repository enforce می‌کند.
- Push CI `50750782878`، PR CI `50750807371` و post-merge main CI `50751093814` هر چهار job موفق شدند.
- این شاهد فقط حذف یک factory بلااستفاده است؛ factoryهای دیگر و پذیرش نهایی M15 همچنان بازند.


## M14/P2-01 — تازه‌سازی آمار داشبورد مدیرکل (PR #244)
- `tests/browser/system-dashboard-partial.spec.cjs` موفقیت refresh، حفظ document/sidebar/button/unrelated DOM، عدم navigation، خطای 503 و رد fragment تکراری را بررسی می‌کند.
- `tests/ajax-customer.cjs` وجود root/region، header و رد redirect را enforce می‌کند.
- Push CI `50748801074`، PR CI `50748809855` و post-merge main CI `50749119196` هر چهار job موفق شدند.
- این مدرک تنها یک عملیات GET در داشبورد مدیرکل را پوشش می‌دهد؛ پذیرش کامل M14 و Issue #33 باز هستند.
# معیارهای پذیرش قابل‌ردیابی برای محاسبه پیشرفت — ۱۵ دسامبر ۲۰۲۶

## 2026-12-16 — دسته اصلاحات M01/M03/M08/M14 و قرارداد بدون رفرش

**پیاده‌سازی:** چهار فایل قدیمی `src/repositories/{integration-policy,organization-breaks,customer-topups,sms-reports}.php` حذف و با Repository/Service مستقل `IntegrationPolicyRepository` (M01)، `OrganizationBreaksRepository` (M03)، `CustomerTopUpPresentationService` (M08) و `SmsReportsRepository` (M14) جایگزین شدند. همه فراخوان‌های کنترلرها، زمان‌بندی، گزارش، خدمات تنظیم اتصال و ارسال پیامک CLI به کلاس‌ها وصل شدند. دسترسی مدیریت، انتخاب مالک سرویس والد/فرزند، محدودیت پارامتر نوع سرویس به `sms/payment`، قرارداد خطا/مجوز، کوئری SQL پارامتری، محدودیت تاریخ گزارش و تراکنش‌ها بدون تغییر قرارداد حفظ شده‌اند.

**تست و معماری:** تست PDO جعلی مستقل `tests/scoped-integration-repository-contracts.php` برای ایزوله‌بودن سازمان، اعتبار بازه، سطح دسترسی، محدودکردن ستون دینامیک، سیاست مرکزی پیامک، تقویم استراحت و خاموش‌بودن پرداخت افزوده شد. `tests/partial-no-reload-contracts.cjs` برای بررسی نبودن `location.reload()` در اسکریپت‌های ۱۰ ماژول و حفظ تعویض اتمیک region، کنترل سازمان و ناوبری hash اضافه شد؛ با CI گیت‌ها اجرا می‌شوند. تست مرورگر واقعی و دستگاه‌های مختلف برای همه اعمال هنوز مانده است؛ اجرای این تست‌ها به‌تنهایی تکمیل P2-01 محسوب نمی‌شود.

**قواعد اجباری:** دکمه، فرم، فیلتر و عملیات درون صفحه فقط `data-ajax-region` مرتبط را با fetch/partial JSON به‌روز کنند؛ صفحه کامل reload نشود. ناوبری صریح بین صفحات، درگاه پرداخت، چاپ، دانلود و خروج استثناست. پاسخ ناقص/سازمان دیگر نباید DOM را تغییر دهد. CSS/JS باید در `public/assets/modules/<module>/{css,js}` و فایل‌های مشترک در `public/assets/shared/{css,js}` باشند؛ پوشه ریشه برای asset آزاد نیست. تغییرات دیتابیس فقط با migration و تست برگشت‌پذیری انجام شوند.

**برآورد پویا:** معماری M15 **۵۳٫۷۸٪ تکمیل / ۴۶٫۲۲٪ باقی**، کل مهندسی **۴۸٫۴۲٪ تکمیل / ۵۱٫۵۸٪ باقی**، ۴۴ مورد از ۹۰ مورد معماری تعیین‌تکلیف شده و **۴۶ فایل migration-review** باز است. وضعیت تحویل نهایی همچنان **۰ از ۲۱ ماژول verified** است. بخش‌های P0 پرداخت واقعی/تطبیق بانک، امنیت مستقل، مهاجرت/استقرار و تست پذیرش عملیاتی بسته نشده‌اند.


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


## شواهد جدید محدود M15/M05 — ۱۵ دسامبر ۲۰۲۶

`tests/book-controller-contracts.php` ثابت می‌کند GET رزرو برای org ناموجود یا غیرفعال قبل از query زمان و تعرفه با 404 قطع می‌شود؛ همچنین حفاظت Router از POST روی مسیر `book` و وجود server-side pricing/service-selection را می‌سنجد. `tests/browser/customer-partial.spec.cjs` یک مورد جدید برای پاسخ دارای `booking-slots` تکراری، عدم تغییر document و region دیگر و حفظ history دارد. `tests/module-ownership.cjs` بازگشت `src/pages/book.php` را منع می‌کند. این پوشش فقط بخشی از قرارداد است، نه پذیرش همه M15-A01–A08 یا بسته‌شدن Issue #33. CI و merge باید روی SHA نهایی تأیید شوند.



## شواهد جدید محدود M15/M05 — داشبورد مستقیم (۱۵ دسامبر ۲۰۲۶)

`tests/dashboard-controller-contracts.php` به‌صورت مستقل و بدون دیتابیس واقعی دو branch مشتری و مدیرکل را اجرا می‌کند، احراز پیش از query، queryهای scoped به user ID و وجود `customer-bookings/customer-payments` را می‌سنجد. `tests/ajax-customer.cjs` و Playwright کنونی کنترل partial GET/POST و امنیت fragment را ادامه می‌دهند. `tests/module-ownership.cjs` بازگشت `src/pages/dashboard.php` را ممنوع می‌کند. این شواهد به معنی بسته‌شدن هیچ معیار نهایی M15-A01–A08 یا Issue #33 نیستند؛ بانک/SMS واقعی، pen test و استقرار مستقل هنوز بازند. نتیجه CI/merge روی SHA نهایی باید جداگانه ثبت شود.



## شواهد M15/M05 — کنترلر مستقیم لغو (۱۵ دسامبر ۲۰۲۶)

`tests/cancel-controller-contracts.php` اجرای مستقیم `CancelController` بدون DB را کنترل می‌کند: عدم لغو در GET، ترتیب احراز مشتری/CSRF/rateLimit قبل از `cancelCustomerBooking`، حفظ شناسه صاحب نوبت، redirect و عدم رندر سند در endpoint POST. `tests/ajax-customer.cjs` به مسیر کنترلر جدید اشاره می‌کند و محافظت از جایگزینی دو region وابسته پس از لغو را در JavaScript بررسی می‌کند. این شواهد محدود هستند؛ نه M15-A01–A08 و نه Issue #33 all-button acceptance بسته نشده‌اند. شواهد CI روی SHA نهایی و main پس از Merge باید مستقل تأیید شوند.



## شواهد جدید محدود M15/M01/M02 — ۱۵ دسامبر ۲۰۲۶

شواهد در برش جاری: `tests/account-users-controllers.php` با استاب مستقل بدون دیتابیس، ارسال GET/POST و خروجی fragment حساب/کاربران، CSRF تغییر رمز، password compare-and-swap، rotate session، ممنوعیت تغییر حساب superadmin و افزایش نسخه نشست کاربر هدف را کنترل می‌کند. `tests/browser/users-partial.spec.cjs` در مرورگر تغییر وضعیت کاربر بدون تعویض document، حفظ بخش نامرتبط، حفظ offset، pagination AJAX و شکست POST بدون retry را می‌سنجد. `tests/module-ownership.cjs` فایل‌های Legacy و مالکیت را enforce می‌کند. این شواهد صرفاً بخشی از قرارداد هستند: M15-A01 تا A08، all-button Issue #33، ممیزی امنیت مستقل و محیط واقعی بانک/SMS هنوز بازند. نتیجه CI/merge باید جداگانه از Actions تأیید شود.



## شواهد جدید محدود M15 — ۱۵ دسامبر ۲۰۲۶

در این PR، چهار Route Adapter حذف و مسیرهای home/logout/reports/manage-bookings به کنترلرهای PSR-4 مستقیم منتقل شدند. شواهد قابل اجرا: `tests/route-controller-contracts.php` برای نمایش home، Method Gate، نشست logout، org scope گزارش و مدیریت؛ `tests/module-ownership.cjs` برای منع بازگشت adapterها؛ تست‌های AJAX/مرورگر کنونی برای برخی تعاملات. **این شواهد به معنی بسته‌شدن هیچ معیار نهایی M15-A01–A08 نیستند**؛ الزام all-button AJAX، ممیزی امنیتی، تست چندسازمانی و محیط بانکی/پیامکی واقعی هنوز باز است. نتیجه CI/ادغام نهایی این برش باید با SHA در GitHub بررسی شود.



## M15/M02 incremental evidence — ۱۵ دسامبر ۲۰۲۶

**شواهد جدید در کد (نه پذیرش نهایی):** دو کنترلر OTP/بازیابی در PSR-4 درخواست را بی‌واسطه اجرا می‌کنند؛ پنج adapter حذف، JavaScript هویت زیر `public/assets/modules/identity/js/identity.js` ثبت مالک شد. `tests/identity-controllers.php` به CI اضافه شده تا GET/POST، خطای ۴۲۲، CAPTCHA، ارسال کد، فرم reset و سرویس SMS غیرفعال را بدون شبکه بسنجد. `tests/ajax-identity.cjs` و `tests/browser/identity-flow-partial.spec.cjs` مسیر AJAX جزئی و نبود reload کامل در سناریوهای مشخص را بررسی می‌کنند. **نیازمند شواهد بیشتر:** OTP/Turnstile/SMS واقعی، نشست و نقش‌های مختلف، امنیت مستقل، all-module no-reload Issue #33 و M15-A01–A08. از سبزشدن CI به‌تنهایی تکمیل نهایی را نتیجه نگیرید. نتیجه واقعی CI برش و ادغام پس از تحقق جداگانه بررسی شود.



## M15 — توسعه متمرکز و مالکیت قابل‌اندازه‌گیری (۱۵ دسامبر ۲۰۲۶)

**ماژول فعال M15 است؛ بعدی M01 و فقط پس از تکمیل تمام معیارهای پذیرش M15.** سند مرجع: `docs/M15_ARCHITECTURE_WORKSTREAM.fa.md`. ممیزی شاخه مبنا: ۲۳۶ فایل PHP در `src` (۷۳ فایل Namespaced و ۱۶۳ فایل بیرون از `src/Application`) و ۳۶ دارایی CSS/JS. `docs/M15_FILE_OWNERSHIP.json` برای **تمام ۲۷۲ فایل** مالک، لایه و وضعیت Lifecycle ثبت کرده است (۷۳ namespaced، ۳۶ modular، ۷۳ supported، ۹۰ migration-review). `tests/module-ownership.cjs` در CI نبود/افزودن فایل بدون مالک و عدم رعایت مسیر ماژولی را رد می‌کند. فایل `src/form-helpers.php` به `src/core/form-helpers.php` منتقل و Bootstrap و تست فراخوان آن اصلاح شد؛ فایل‌های PHP مسطح از ۸ به ۷ رسیدند. دیتابیس/Migration تغییر نکرده است.

**باز و در حال اجرا:** مهاجرت ۹۰ فایل نیازمند بررسی، حذف wrapperهای Legacy، تزریق وابستگی، تجزیه فایل‌های بزرگ، انطباق سبکی و قبولی انتهابه‌انتها. Viewهای فعال خارج Namespace لزوماً خطا نیستند. درصد M15 فعلاً همان **۴۴٪ تخمینی** است و بدون پذیرش A01–A08 و شواهد تست افزایش نمی‌یابد. همه معیارهای P0/P1/P2 قبلی همچنان بازند. حفظ کامل AJAX بدون full reload، ناحیه‌های وابسته، CSRF/tenant/idempotency و asset اختصاصی ماژول **الزام دائمی** است؛ ادغام فقط با CI موفق روی آخرین SHA انجام می‌شود.


این فایل ورودی ماشین‌خوان محاسبه پیشرفت است. **فقط معیارهای دارای شاهد مشخص در Git** به‌عنوان `verified` در محاسبه منظور می‌شوند؛ وجود فایل، تاریخچه PR و CI سبز به‌تنهایی به معنای پذیرش دامنه محصول نیست. وضعیت‌های مجاز: `verified`، `partial`، `pending`، `blocked`. امتیاز `partial` و `pending` و `blocked` صفر است، زیرا نسبت ریزمعیارهای انجام‌شده هنوز اثبات نشده. این مدل جایگزین درصد تخمینی ۴۸٪ **نیست**؛ یک نسبت «پوشش شواهد پذیرش» با مخرج کنترل‌شده و اولیه است.

| ID | ماژول | عنوان معیار پذیرش | وضعیت | شاهد پرونده/آزمون | مانع/یادداشت |
|---|---|---|---|---|---|
| AC-001 | M01 | جداسازی سازمان، نقش و پنل مدیریت | partial | `tests/architecture.php` | ممیزی end-to-end نقش و tenant |
| AC-002 | M02 | چرخه OTP و بازیابی واقعی | partial | `tests/otp.php` | شاهد پیامک/CAPTCHA واقعی |
| AC-003 | M03 | تعارض تقویم و ارث‌بری ساعات | partial | `tests/calendar.cjs` | تست عبور نیمه‌شب/تعارض موجودی |
| AC-004 | M04 | تخصیص ارائه‌دهنده و ظرفیت منابع | partial | `tests/service-booking.php` | سیاست کامل تخصیص خودکار |
| AC-005 | M05 | رزرو و ظرفیت همزمان | partial | `tests/concurrency.php` | بار واقعی و رزرو پولی |
| AC-006 | M06 | تعاملات مدیریت نوبت بدون رفرش | partial | `tests/browser/manage-partial.spec.cjs` | پوشش همه صفحات و دستگاه‌ها |
| AC-007 | M07 | ارسال و تحویل واقعی پیامک | blocked | `tests/absence-reminders.php` | شاهد سرویس واقعی |
| AC-008 | M08 | پرداخت و بازپرداخت واقعی | blocked | `tests/payment-refund.php` | شاهد PSP و بازگشت وجه |
| AC-009 | M09 | گردش کامل پذیرش | partial | `tests/reception-no-show-absence.php` | سناریوهای محیط واقعی |
| AC-010 | M10 | تطبیق واقعی دریافت و بانک | blocked | `tests/bank-statement-import.php` | سند بانک و امضای مالی |
| AC-011 | M11 | رسید PDF فارسی و همه قالب‌ها | partial | `tests/issued-receipts.php` | PDF و چاپگر واقعی |
| AC-012 | M12 | صف حضوری کامل و اولویت | partial | `tests/queue-flow.php` | برآورد انتظار و آزمون بار |
| AC-013 | M13 | نمایشگر مرکزی چندواحدی | partial | `tests/browser/queue-display-runtime.spec.cjs` | آزمون تلویزیون واقعی و برندینگ |
| AC-014 | M14 | گزارش مدیریتی و صادرات کامل | partial | `tests/report-finance.php` | Excel و KPI و صفحه‌بندی |
| AC-015 | M15 | مالکیت انحصاری فایل‌ها و حذف legacy | partial | `tests/architecture.php` | پاک‌سازی باقیمانده |
| AC-016 | M16 | ممیزی امنیت مستقل | blocked | `docs/security-review.md` | تست نفوذ/IDOR |
| AC-017 | M17 | استقرار کامل و بازیابی عملیاتی | blocked | `docs/release-checklist.md` | TLS، backup/restore، Windows |
| AC-018 | M18 | تأیید انتشار نسخه نهایی | blocked | `docs/release-checklist.md` | ماتریس پذیرش و UAT |
| AC-019 | M19 | تعرفه چندسطحی، نسخه و بیعانه | partial | `tests/payment-topup.php` | تست اختلاف قیمت انتقال |
| AC-020 | M20 | پرداخت واقعی اشتراک و حسابرسی | blocked | `tests/service-flow.php` | شاهد بانک و refund |
| AC-021 | M21 | ارجاع توافقی و رضایت | partial | `tests/referral.php` | SMS و رضایت مشتری |

### راهنمای تغییر وضعیت

- هر معیار فقط پس از تکمیل تمام رفتار و ارزیابی، همراه با فایل آزمون مرتبط و گزارش نتیجه برای **همان Commit** می‌تواند `verified` شود.
- این جدول فعلاً **یک معیار سطح بالا برای هر ماژول** دارد؛ برای درصد تکمیل واقعی ماژول باید تمام الزامات آن به ریزمعیارهای مستقل و هم‌وزن یا وزن‌دار تبدیل شوند. برای جلوگیری از درصدسازی، اسکریپت پوشش فعلی را **درصد پوشش شواهد معیارهای فهرست‌شده** می‌نامد.
- هیچ `verified` بدون ثبت شاهد تست پذیرش نیست. برای آزمون‌های واقعی، نتیجه، تاریخ، محیط، مرجع، و تأییدکننده در سند مرتبط ثبت شود. فایل تست موجود صرفاً شاهد اینکه کد تست وجود دارد است، نه پاس‌شدنِ کامل پذیرش.
- عدم رفرش: در کلیک و فرم و فیلتر و تغییر وضعیت، فقط `data-ajax-region` مرتبط تغییر کند؛ `document` و ناحیه نامرتبط ثابت بمانند، جز ناوبری صریح، دانلود، چاپ، logout و پرداخت خارجی.
- مالکیت: هر JS/CSS مخصوص دامنه در `public/assets/modules/<module>/{js,css}` و ابزار مشترک واقعی در `public/assets/shared/{js,css}`. تغییرات هر ماژول باید با تست و مستندات خود ارائه شوند.


## M05 / M16 / P2-01 — جداسازی سازمان و منع Redirect در داشبورد (۱۵ دسامبر ۲۰۲۶)
- `public/assets/modules/dashboard/js/dashboard.js`: هنگام به‌روزرسانی AJAX، همچنان دقیقاً یک ریشه `dashboard-workspace` و پنل‌های یکتا لازم است؛ اگر ریشه فعلی `data-org` دارد، ریشه برگشتی باید دقیقاً همان `data-org` را داشته باشد. هر سه درخواست `fetch` (صف و POST لغو و GET پس از لغو) از `redirect: 'error'` استفاده می‌کنند و مقصد HTTP Redirect را دنبال نمی‌کنند. پاسخ نامعتبر/منتسب به واحد دیگر، DOM زنده و نواحی نامرتبط را تغییر نمی‌دهد؛ POST لغو هرگز خودکار تکرار نمی‌شود. این محافظ سمت کلاینت جایگزین کنترل دسترسی و CSRF سمت سرور نیست.
- `tests/browser/customer-partial.spec.cjs` دو رگرسیون cross-tenant و منع redirect بیرونی را همراه با حفظ `document` و پنل‌های مشتری بررسی می‌کند. `tests/ajax-customer.cjs` محافظ‌های ساختاری را در CI کنترل می‌کند. CSS/JS در asset اختصاصی ماژول قرار دارند؛ هیچ Migration یا تغییر دیتابیس لازم نیست.
- موارد باز: P2-01 / Issue #33 تا آزمون همه تعاملات UI بدون full reload، P0-05 ممیزی امنیت سمت سرور و تمام سایر معیارهای پذیرش؛ امتیاز حدود ۴۸٪ تخمینی است و بدون معیار کامل و شواهد عملیاتی قابل تغییر نیست. بعد از هر PR نتیجه تست SHA، وضعیت ادغام، و مسیر خطا ثبت شود.


## M15 — مهاجرت سه Entry Point قدیمی به پوشه Controller (۱۵ دسامبر ۲۰۲۶)
- `src/otp.php`، `src/reports.php` و `src/manage-bookings.php` از ریشه `src/` به ترتیب به `src/controllers/identity-bootstrap.php`، `src/controllers/reports.php` و `src/controllers/manage-bookings.php` منتقل شدند. محتوای توابع و رفتارها حفظ و مسیر نسبی `require`ها اصلاح شد. Bootstrap و `tests/{architecture.php,report-finance.php,manual-receipt-report.php}` نیز به مسیرهای جدید وصل شدند؛ مبدأ قدیمی حذف شد. تعداد فایل‌های PHP مسطح ریشه از ۸ در ابتدای M15 به **۴** کاهش یافت.
- `docs/M15_FILE_OWNERSHIP.json` همچنان دقیقاً ۲۷۲ فایل PHP و CSS/JS را با مالک مشخص پوشش می‌دهد؛ `tests/module-ownership.cjs` علاوه بر مالکیت همه فایل‌ها، غیبت سه مسیر قدیمی و اتصال Bootstrap به مسیر جدید را کنترل می‌کند. هیچ Migration، تغییر داده، API یا رفتار UI رخ نداد. تمام تعاملات محلی ملزم به AJAX بدون full reload و CSS/JS همچنان ملزم به مسیر ماژولی هستند.
- تمرکز توسعه فقط **M15** باقی می‌ماند و M01 بعد از پذیرش کامل M15 شروع می‌شود. باز: ۹۰ فایل وضعیت `migration-review`، حذف wrapperهای Legacy، الگوی DI/PSR-12، بهینه‌سازی فایل‌های بزرگ و پذیرش معماری/UX/امنیت. این اصلاح به‌تنهایی تکمیل M15 یا افزایش قطعی درصد ۴۴٪ تخمینی نیست. نتیجه CI و Merge باید با SHA مستقل ثبت شود.


## ۱۹ دسامبر ۲۰۲۶ — پوشش پویا و کامل assetهای JavaScript ماژول‌ها برای منع رفرش صفحه

- آزمون `tests/partial-no-reload-contracts.cjs` دیگر فهرست ثابت ۱۲ ماژول ندارد؛ فهرست را مستقیماً از `docs/M15_FILE_OWNERSHIP.json` می‌خواند.
- هر asset از نوع `module-js-asset` به‌صورت خودکار parse می‌شود و نبود `location.reload()`، مسیر پوشه/نام فایل مطابق ماژول و یکتایی مالکیت بررسی می‌شود. در snapshot فعلی ۱۳ فایل JS ماژولی تحت پوشش قرار می‌گیرند؛ اضافه‌شدن ماژول جدید بدون تغییر دستی فهرست آزمون خواهد شد.
- این تغییر تست رگرسیون و پوشش CI را تقویت می‌کند؛ پذیرش واقعی همه کلیک‌ها و عملیات در مرورگر/موبایل همچنان باز است و Issue #33 بسته نمی‌شود.


- **نمایش هر پیشرفت کوچک:** درصد کل پروژه با دقت سه رقم اعشار منتشر می‌شود؛ آزمون رگرسیون تضمین می‌کند حتی پیشرفت ۱٪ یک کار نیز در شاخص کل قابل مشاهده باشد. درصد ماژول‌ها و ریزکارها همچنان با دقت مستقل خود نمایش داده می‌شوند.

## ۲۱ دسامبر ۲۰۲۶ — شواهد CI و همگام‌سازی پیشرفت PRهای #261 تا #264

| PR | Push CI | PR CI | Post-merge main CI | Progress sync |
|---|---:|---:|---:|---:|
| [#261](https://github.com/cognitive-kernel/Queuing-system/pull/261) | 50768042198 | 50768066905 | 50768537295 | 50768538660 |
| [#262](https://github.com/cognitive-kernel/Queuing-system/pull/262) | 50769705459 | 50769714019 | 50770052240 | 50770052005 |
| [#263](https://github.com/cognitive-kernel/Queuing-system/pull/263) | 50770664186 | 50770696994 | 50771223202 | 50771223809 |
| [#264](https://github.com/cognitive-kernel/Queuing-system/pull/264) | 50771680020 | 50771705359 | 50772119436 | 50772120637 |

- هر Push/PR/Post-merge run چهار job اصلی را با نتیجه success گذراند: PHP contracts، Frontend/AJAX/assets، MySQL integration و Browser E2E.
- Progress sync برای هر PR موفق شد و M15-T01/T02 به‌ترتیب از ۲۴٪/۱۶٪ به ۲۸٪/۲۰٪ رسیدند.
- این بسته‌ها فقط factoryهای تستی را حذف و DI تست‌ها را صریح کردند؛ migration/schema و CSS/JS تغییر نکرد.

## ۲۱ دسامبر ۲۰۲۶ — شواهد CI و همگام‌سازی PR #266

| PR | Push CI | PR CI | Post-merge main CI | Progress sync |
|---|---:|---:|---:|---:|
| [#266](https://github.com/cognitive-kernel/Queuing-system/pull/266) | 50773010261 | 50773016204 | 50774298914 | 50774299453 |

- هر سه اجرای CI چهار job اصلی را با نتیجه success گذراندند: PHP contracts، Frontend/AJAX/assets، MySQL integration و Browser E2E.
- PR #266 دو factory مورد استفاده workerهای CLI را حذف و composition صریح Database را جایگزین کرد؛ progress sync موفق، M15-T01/T02 را به ۲۹٪/۲۱٪ به‌روزرسانی کرد.
