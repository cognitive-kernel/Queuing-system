# وضعیت جاری پروژه — ۲۱ دسامبر ۲۰۲۶، پس از PR #259

- پیشرفت مهندسی وزن‌دار: **۴۹٫۷۲۵٪**؛ باقی‌مانده: **۵۰٫۲۷۵٪**.
- M15 معماری: **۷۰٫۰۵٪**؛ M15-T01=۲۴٪ و M15-T02=۱۶٪؛ هیچ task جدیدی verified نشده است.
- ۱ از ۶۴ task تأیید نهایی، ۱۴ در حال انجام، ۴۹ شروع‌نشده/مسدود؛ پذیرش نهایی ماژول‌ها **۰ از ۲۱**.
- PRهای #257، #258 و #259 در main ادغام شده‌اند. CI چهارگانه push، PR و post-merge main برای هر بسته موفق است.
- PR #259 تست `tests/unused-db-factory-contracts.php` را اضافه کرد؛ نتیجه CI: **۱۴ factory باقی‌مانده دارای call-site واقعی PHP** هستند. Factory بدون مصرف‌کننده جدید، CI را fail می‌کند.
- در مجموع ۳۱ factory اتصال پنهان بدون مصرف‌کننده در بسته‌های #247، #249، #257، #258 و #259 حذف و guard معماری اضافه شده است.
- قرارداد عدم full-page reload و تفکیک CSS/JS در مستندات اجباری است؛ با این حال پذیرش سراسری همه صفحات/نقش‌ها در Issue #33 هنوز باز است.
- موانع P0 باز: P0-01، P0-02، P0-04، P0-05، P0-06؛ ۱۲ مورد P1 و ۴ مورد P2 نیز بازند. پذیرش واقعی بانک/PSP/SMS، ممیزی امنیت و استقرار هنوز کامل نیست.

## شواهد CI و همگام‌سازی پیشرفت
- PR #257: PR CI `50760858846`، push CI `50760851481`، post-merge main CI `50761124425`؛ هر چهار job در هر اجرا success. Sync `50761124644` موفق.
- PR #258: PR CI `50761805440`، push CI `50761754905`، post-merge main CI `50762258948`؛ هر چهار job success. Sync `50762258695` موفق.
- PR #259: PR CI `50763207051`، push CI `50763201766`، post-merge main CI `50763692277`؛ هر چهار job success. Sync `50763690988` موفق.
- امتیاز کل از ۴۹٫۶۹۴٪ به ۴۹٫۷۲۵٪ افزایش یافت؛ افزایش فقط از taskهای مستند M15 و بعد از merge/CI سبز ثبت شد.

---
# به‌روزرسانی وضعیت — ۲۱ دسامبر ۲۰۲۶، رفع موارد کشف‌شده توسط factory scanner

- تست جدید هفت factory بلااستفاده دیگر را شناسایی کرد؛ آن‌ها از IntegrationSettingsService، ChildIntegrationPolicyService، ProviderSpecialtyManagementService، ReferralPoliciesRepository، CustomerAccountRepository، AppointmentReportsRepository و DirectoryRepository حذف شدند.
- تمام constructorها و مصرف‌کنندگان دارای dependency injection حفظ شدند. `DirectoryRepository` مسیر CLI واقعی نداشت؛ اسکریپت CLI از `OrganizationDirectoryRepository` استفاده می‌کند.
- تست معماری از بازگشت این هفت مورد جلوگیری می‌کند؛ scanner عمومی نیز call-siteهای PHP را با حذف comment و string literal بررسی می‌کند.
- CI باید scanner را روی آخرین SHA اجرا کند؛ در صورت کشف factory بدون call-site دیگر، merge مجاز نیست.

---
# به‌روزرسانی وضعیت — ۲۱ دسامبر ۲۰۲۶، کنترل خودکار factoryهای دیتابیس

- تست `tests/unused-db-factory-contracts.php` به PHP CI اضافه شد و factoryهای ایستای `fromCurrentConnection()` را در کلاس‌های Application با call-siteهای واقعی PHP تطبیق می‌دهد.
- commentها و literal stringها در شمارش مصرف‌کننده حذف می‌شوند؛ بنابراین test assertion یا مستندات، factory بلااستفاده را به‌اشتباه معتبر نمی‌کنند.
- هدف: جلوگیری از بازگشت اتصال پنهان بدون حذف factoryهای مورد استفاده واقعی در CLI، تست و مسیرهای تولید.
- این تست پس از merge باید با تمام چهار job CI سبز شود. M15 هنوز پذیرش نهایی نشده است.

---
# به‌روزرسانی وضعیت — ۲۱ دسامبر ۲۰۲۶، M15 بسته دوم

## تغییر کد در شاخه بررسی
- ۱۳ factory ایستای `fromCurrentConnection()` که هیچ call-site مستقیمی نداشتند حذف شدند: AdministrationRepository، ProviderServicesRepository، OrganizationBreaksRepository، ProviderSpecialtiesRepository، BookableResourcesRepository، ProvidersRepository، ServiceTypeManagementService، ReceptionAccountManagementService، OrganizationBreakManagementService، ProviderServiceAssignmentService، SubscriptionRecordsRepository، SubscriptionAdministrationService و BookableResourceManagementService.
- constructorهای دریافت‌کننده Database و تمام مصرف‌کنندگان واقعی بدون تغییر باقی ماندند؛ importهای لازم برای type-hintها حذف نشدند.
- `tests/architecture.php` از بازگشت این ۱۳ factory جلوگیری می‌کند.
- هیچ migration/schema یا تغییر UI/CSS/JS انجام نشد. قرارداد عدم full-page reload و ساختار assets بدون تغییرند.
- PR باید چهار CI اصلی را سبز کند و post-merge main جداگانه بررسی شود؛ marker پیشرفت `M15-T01=23` فقط پس از merge با CI سبز ثبت می‌شود.

## محدودیت اندازه‌گیری پیشرفت
- workflow درصد را بعد از merge از declaration مشخص‌شده در PR ثبت می‌کند. ثبت و تولید scorecard خودکار است؛ تعیین مقدار پیشرفت همچنان نیازمند task declaration مستند است و از روی تعداد فایل/خطوط کد حدس زده نمی‌شود.

---
# به‌روزرسانی وضعیت — ۲۱ دسامبر ۲۰۲۶، بازبینی تکمیلی M15

## تغییر کد در شاخه بررسی
- چهار factory اتصال پنهان بدون مصرف‌کننده حذف شدند: `ProviderAbsenceContactService`، `SiteAdministrationService`، `OrganizationProfileService` و `OrganizationProfileRepository`.
- برای هر factory جست‌وجوی call-site انجام شد؛ factory مخزن پروفایل فقط از factory سرویس پروفایل صدا زده می‌شد و هر دو حذف شدند.
- `tests/architecture.php` برای جلوگیری از بازگشت هر چهار factory گسترش یافت. تست‌های موجود `provider-owned-services-contracts.php`، `owned-site-management-contracts.php` و `organization-profile-contracts.php` رفتارهای واقعی را پوشش می‌دهند.
- مسیرهای production از قبل dependency injection داشتند؛ هیچ مصرف‌کننده واقعی تغییر نکرده است.
- بدون migration/schema و بدون تغییر UI/CSS/JS. CI شاخه و PR باید قبل از ادغام موفق شود؛ post-merge main نیز جداگانه بررسی می‌شود.

## سازوکار پیشرفت
- workflow پس از merge درصد را از marker مشخص‌شده در توضیحات PR ثبت می‌کند؛ marker باید بر اساس کار واقعی و evidence باشد. این ثبت خودکار است، اما تعیین درصد هنوز به declaration صریح task نیاز دارد و کشف معنایی تغییر کد خودکار نیست.
- هیچ taskی با این تغییر verified نمی‌شود؛ پذیرش نهایی M15 و ۲۱ ماژول همچنان باز است.

---
# به‌روزرسانی وضعیت — ۲۱ دسامبر ۲۰۲۶

## اصلاح سازوکار پیشرفت پویا
- مشکل شناسایی شد: scorecard خودکار تولید می‌شد، اما پیشرفت میانی فقط با ویرایش دستی `docs/PROGRESS_TASKS.json` وارد محاسبه می‌شد؛ بنابراین merge شدن PR به‌تنهایی درصد را تغییر نمی‌داد.
- workflow به رویداد PR ادغام‌شده متصل شده است. PRهایی که بلوک `<!-- queue-progress -->` با شناسه task و درصد ۱ تا ۹۹ داشته باشند، پس از merge به‌صورت خودکار در registry ثبت و scorecard بازتولید می‌شوند.
- CI برای هر PR وجود declaration پیشرفت یا marker صریح `<!-- queue-progress: none -->` را الزام می‌کند؛ بنابراین پیشرفت کد بدون ثبت وضعیت از کنترل CI عبور نمی‌کند.
- workflow پیش از ثبت درصد، موفقیت هر چهار check اصلی را روی SHA شاخه PR بررسی می‌کند.
- پیشرفت فقط افزایشی است؛ marker نمی‌تواند task را verified کند. پذیرش نهایی همچنان SHA، CI موفق و شواهد معیار پذیرش لازم دارد.
- PR #244 به‌صورت پس‌نگر ثبت شد: M14-T01 از ۱٪ به ۲٪ و M14-T02 از ۲٪ به ۳٪؛ مرجع merge SHA و CI موفق main در evidence آمده است.
- تست‌های parser، declaration خالی/نامعتبر، شناسه نامعتبر، مقدار تکراری، جلوگیری از کاهش درصد و ممنوعیت verified خودکار اضافه شدند.

---

# به‌روزرسانی وضعیت — ۲۱ دسامبر ۲۰۲۶، پس از PR #241

## تغییر کد ادغام‌شده: audit درخواست‌محور در تطبیق صورت‌حساب (M10/M16/M15)
- PR #241 با merge SHA `b5dfe3d9d4c6420ca2e8faddf90b0594821bc221` در `main` ادغام شد.
- تابع `audit()` اکنون Database اختیاری درخواست را می‌پذیرد؛ actor lookup و درج رویداد از همان نمونه انجام می‌شود و fallback قدیمی برای سایر فراخوانی‌ها حفظ شده است.
- `BankStatementImportService` و `BankStatementDisputeService` همان Database را به `requireManage` و `audit` می‌دهند.
- تست `tests/audit-database-contracts.php` این قرارداد و fallback را enforce می‌کند و به PHP CI اضافه شده است.
- Push CI run `50745119366`، PR CI run `50745126109` و post-merge main CI run `50745568750` هر چهار job را موفق گذراندند؛ Scorecard workflow run `50745568789` نیز موفق بود.
- فقط `M10-T02` از ۰٪ به ۱٪ رسید؛ این امتیاز محدود به تست قرارداد و اشتراک Database در حسابرسی صورت‌حساب است.
- این تغییر تأیید بانکی واقعی ایجاد نمی‌کند. CSV همچنان سند بارگذاری‌شده توسط اپراتور است؛ API بانک/PSP، تطبیق زنده، استرداد واقعی و ممیزی مستقل همچنان باز هستند.
- بدون migration/schema و بدون تغییر UI/CSS/JS؛ قرارداد no-full-reload و ساختار assets تغییر نکردند.

---

# به‌روزرسانی وضعیت — ۲۱ دسامبر ۲۰۲۶، پس از PR #238

## تغییر کد ادغام‌شده
- PR #238 با merge SHA `c70c12677ee53a874ba9edd3317639ce300f64cf` در `main` ادغام شد.
- `ManageBookingsController` اکنون factory تنبل Database دریافت می‌کند و همان اتصال را به `requireManage`، `findOrg`، handlerهای GET/POST و `availableSlots` می‌دهد.
- `canOperateReception`، `canOperateFinance`، `requireReception` و `requireFinance` امکان دریافت Database درخواست‌محور را دارند؛ فراخوانی‌های قبلی بدون آرگومان سازگار مانده‌اند.
- بررسی مجوز مالی/tenant در `ManageBookingsPostController` نیز از همان Database استفاده می‌کند.
- تست‌های قرارداد مدیریت نوبت، معماری، مالکیت ماژول، route و AJAX به‌روزرسانی شدند.
- Push CI run `50743536641` و PR CI run `50743544133` هر چهار job را موفق گذراندند.
- post-merge main CI run `50743777412` هر چهار job را موفق گذراند؛ Scorecard workflow run `50743777440` نیز موفق بود.
- بدون migration/schema و بدون تغییر UI/CSS/JS؛ قرارداد no-full-reload و ساختار assetها حفظ شدند.

## ثبت پیشرفت
- فقط `M06-T02` (تست خودکار، امنیت و صحت داده مدیریت نوبت) از ۰٪ به ۱٪ افزایش یافت؛ شاهد: PR #238، merge SHA و CIهای نهایی.
- این افزایش یک برش کوچک تست/اشتراک اتصال است؛ نه تکمیل مدیریت نوبت، عملیات بانکی/رسید یا پذیرش عملیاتی M06.
- پذیرش نهایی همچنان صفر از ۲۱ ماژول است؛ Issue #33 و #68 باز هستند.

---

# به‌روزرسانی وضعیت — ۲۱ دسامبر ۲۰۲۶، پس از PR #236

## تغییر کد ادغام‌شده
- PR #236 با merge SHA `6bd9a5ea8e91b0e28d1b2fd790e3a18355a546f0` در `main` ادغام شد.
- توابع `currentUser`، `requireUser`، `superadmin`، `canManage` و `requireManage` اکنون Database اختیاری می‌پذیرند؛ مسیرهای قدیمی بدون آرگومان همچنان fallback قبلی را حفظ می‌کنند.
- `AdminController` و `ManageController` یک Database درخواست‌محور را به احراز هویت، کنترل دسترسی، `findOrg`، handlerهای POST و repository/serviceهای خواندن و نوشتن می‌دهند.
- اتصال‌های پنهان `IdentityRepository::fromCurrentConnection()` در مسیرهای admin/manage حذف شده‌اند؛ در نتیجه این مسیرها دیگر برای authorization و عملیات بعدی دو اتصال مستقل نمی‌سازند.
- تست‌های قرارداد PHP، معماری، مالکیت ماژول، AJAX و مدیریت واحد به‌روزرسانی شدند.
- Push CI run `50741373840` و PR CI run `50741379256` هر چهار job را موفق گذراندند.
- post-merge main CI run `50741616618` هر چهار job را موفق گذراند؛ Scorecard workflow run `50741616826` نیز موفق بود.
- بدون migration/schema و بدون تغییر UI/CSS/JS؛ no-full-reload و ساختار assetها بدون تغییر باقی ماندند.

## ثبت پیشرفت
- فقط `M15-T02` (تست معماری، مالکیت و سازگاری) از ۱۴٪ به ۱۵٪ افزایش یافت؛ شاهد: PR #236، merge SHA و CIهای نهایی.
- این افزایش یک برش معماری برای اشتراک اتصال و مرز authorization است؛ نه تکمیل عملیاتی M01/M02 یا پذیرش نهایی M15.
- پذیرش نهایی همچنان صفر از ۲۱ ماژول است؛ Issue #33 و #68 باز هستند.

---

# به‌روزرسانی وضعیت — ۲۱ دسامبر ۲۰۲۶، پس از PR #234

## تغییر کد ادغام‌شده
- PR #234 با merge SHA `4367078bdfaa49240ff91843b5360e3c756a674c` در `main` ادغام شد.
- `AdminController` و `AdminPostController` اکنون factory تنبل Database از `ControllerFactory` دریافت می‌کنند.
- `superadmin()` پیش از ساخت اتصال اجرا می‌شود؛ شناسه رسید قبل از DB اعتبارسنجی می‌شود؛ POST ابتدا CSRF، rate-limit و allowlist عملیات را طی می‌کند.
- ورودی نامعتبر سازمان، مدیر، شناسه پرداخت و شناسه سازمان پیش از ساخت PDO رد می‌شود؛ هر عملیات پذیرفته‌شده یک Database مشترک استفاده می‌کند.
- تست‌های `admin-manage-controller-contracts.php`، `admin-post-controller-contracts.php`، `architecture.php`، `module-ownership.cjs` و `ajax-admin.cjs` به‌روز شدند.
- Push CI run `50738755841` و PR CI run `50738760985` هر چهار job را موفق گذراندند.
- [x] CI پس از merge PR #234 روی main، run `50738983587` هر چهار job را با نتیجه success گذراند.
- بدون migration/schema و بدون تغییر UI/CSS/JS؛ قرارداد no-full-reload و ساختار assetها حفظ شدند.

## ثبت پیشرفت
- فقط `M15-T02` (تست معماری، مالکیت و سازگاری) از ۱۳٪ به ۱۴٪ افزایش یافت؛ شاهد: PR #234، merge SHA و CIهای نهایی push/PR.
- این افزایش یک برش معماری و guard-order است؛ نه تکمیل مدیریت سایت، M01 یا پذیرش نهایی M15.
- Scorecard پس از merge مستندات باید توسط workflow از `docs/PROGRESS_TASKS.json` دوباره تولید شود.
- پذیرش نهایی M01–M21 همچنان صفر از ۲۱ است؛ Issue #33 و #68 باز هستند.

---

# به‌روزرسانی وضعیت — ۲۱ دسامبر ۲۰۲۶، پس از PR #231

## تغییر کد ادغام‌شده
- PR #231 با merge SHA `84133ce250a73f9e0d32f135baf6cbc1012b5002` در `main` ادغام شد.
- `TopUpController` و `PaymentReturnController` از `ControllerFactory` factory تنبل Database دریافت می‌کنند.
- ساخت اتصال تا پس از guardهای درخواست شارژ/بازگشت پرداخت به تعویق افتاده و هر درخواست مجاز یک Database مشترک را بین repository و service استفاده می‌کند.
- تست معماری `tests/architecture.php` wiring و منع اتصال پنهان را کنترل می‌کند.
- Push CI run `50731581728` و PR CI run `50731585464` روی head نهایی هر چهار job را موفق گذراندند.
- [x] CI پس از merge PR #231 روی main، run `50736918698` هر چهار job را با نتیجه success گذراند.
- بدون migration/schema و بدون تغییر UI/CSS/JS؛ قرارداد AJAX بدون full reload و مسیرهای مالک‌دار asset حفظ شده‌اند.

## ثبت پیشرفت
- فقط `M15-T02` (تست معماری، مالکیت و سازگاری) از ۱۲٪ به ۱۳٪ افزایش داده شد؛ شاهد: PR #231، merge SHA و هر دو CI نهایی push/PR.
- این افزایش یک برش کوچک DI/architecture contract است؛ نه تکمیل درگاه، refund، تطبیق بانک، پذیرش M08 یا پذیرش نهایی M15.
- Scorecard پس از merge این مستندات باید توسط workflow از `docs/PROGRESS_TASKS.json` دوباره تولید و عدد خروجی همان workflow گزارش شود.
- پذیرش PSP/بانک واقعی، refund، security و Issue #33/#68 همچنان باز هستند.

---

# به‌روزرسانی وضعیت — ۲۱ دسامبر ۲۰۲۶، پس از PR #229

## تغییرات کد تأییدشده
- PR #229 با merge SHA `d960cbcc214274c980fa9febd78bf261efe40e49` در `main` ادغام شد.
- `SubscriptionController` و `SubscriptionReturnController` از `ControllerFactory` factory تنبل Database دریافت می‌کنند؛ اتصال پنهان و ساخت Database تکراری از مسیر این دو کنترلر حذف شد.
- خواندن سوابق/رسید اشتراک و شروع checkout از یک Database درخواست استفاده می‌کنند. callback پرداخت فقط پس از اعتبارسنجی token و authority اتصال را می‌سازد.
- تست `tests/subscription-controller-di-contracts.php` به CI اضافه شد.
- CI شاخه push run `50729757701` و PR run `50729764518` هر چهار job را موفق گذراندند: PHP contracts، Frontend/AJAX/assets، MySQL integration و Browser E2E.
- CI پس از merge روی main run `50729959596` نیز هر چهار job را موفق گذراند.
- بدون migration/schema و بدون تغییر UI/CSS/JS. قرارداد بدون reload و ساختار پوشه‌های asset تغییری نکرده‌اند.

## ثبت پیشرفت
- `M20-T02` از ۰٪ به ۱٪ درحال‌انجام تغییر کرد؛ این افزایش فقط برای تست DI/قرارداد اضافه‌شده در PR #229 است، نه پذیرش کامل ماژول اشتراک.
- درصد کل توسط workflow تولید scorecard از روی `docs/PROGRESS_TASKS.json` بازتولید می‌شود؛ عدد نهایی باید از خروجی همان workflow خوانده شود.
- پذیرش نهایی M20، اتصال عملیاتی PSP/بانک، refund، امنیت و UAT همچنان باز است.

---

# وضعیت معتبر مخزن — ۲۱ دسامبر ۲۰۲۶، پس از PR #227

## وضعیت فنی شاخه main

- آخرین commit مستندات: `a13f9c78c6571a2196f1de62ab414d39458cab32` (PR #227). آخرین commit کد: `61f8ab052a5351e150122406c1401e6ee28c0358` (PR #223).
- PRهای اخیر کد: #204 پذیرش/کنترلرها، #207 Home/Users، #209 گزارش‌ها، #217 حساب/لغو، #220 رزرو/Payment Hold، #223 ورود/ثبت‌نام/بازیابی رمز.
- PR #223 اتصال تنبل Database را به AuthController و ResetController اضافه کرد؛ Database فقط بعد از CAPTCHA، rate-limit، اعتبارسنجی ورودی و OTP ساخته می‌شود. از این دو کنترلر `fromCurrentConnection()` حذف شد.
- CI شاخه PR #223: run `50635327160`، هر چهار job موفق و Browser E2E برابر **۸۱/۸۱**. CI پس از merge PR #223: run `50635503664`، هر چهار job موفق و Browser E2E برابر **۸۱/۸۱**.
- CI پس از merge PR #224: run `50728585058` و پس از PR #225: run `50729004185`؛ هر چهار job موفق و Browser E2E برابر **۸۱/۸۱**. Scorecard workflow پس از PR #226: run `50729093088` موفق است. Scorecard workflow پس از PR #227: run `50729341408` موفق است.
- CI شاخه PR #226: run `50728892152`؛ هر چهار job موفق و Browser E2E برابر **۸۱/۸۱**. CI پس از merge PR #226 روی main: run `50729093142` و پس از PR #227: run `50729341536`؛ هر چهار job موفق و Browser E2E برابر **۸۱/۸۱**.

## پیشرفت داینامیک

- منبع عدد: `docs/PROJECT_PROGRESS_SCORECARD.fa.md` که از `docs/PROGRESS_TASKS.json` به‌صورت خودکار بازتولید می‌شود.
- آخرین مقدار تولیدشده: **49.609٪** پیشرفت مهندسی؛ **50.391٪** باقی‌مانده؛ خط پایه 47.95٪؛ افزایش نسبت به خط پایه **+1.659 واحد درصد**.
- وضعیت ریزکارها: **۱/۶۴ تأییدشده، ۱۰ درحال‌انجام، ۵۳ شروع‌نشده/مسدود**.
- M02 هویت/OTP/حساب: **53.28٪**؛ M02-T02 آزمون قرارداد از ۰ به ۲٪ درحال‌انجام تغییر کرده است. این افزایش محدود فقط برای تست‌های واقعی اضافه‌شده در PR #217/#223 ثبت شده؛ پذیرش provider واقعی OTP/SMS و امنیت/عملیات M02 هنوز باز است.
- M15 معماری: **68.72٪**؛ M15-T01 برابر ۱۹٪ و M15-T02 برابر ۱۲٪. M12 صف: 48.42٪؛ M14 گزارش: 44.62٪.
- پذیرش نهایی محصول: **۰/۲۱ ماژول**. این عدد با پیشرفت مهندسی متفاوت است و تا اجرای پذیرش کامل ماژول‌ها نباید افزایش یابد.
- عدد پیشرفت از روی شواهد وزن‌دار است؛ merge یا تعداد خطوط کد به‌تنهایی امتیاز نمی‌سازد. افزایش‌های محدود نشان‌دهنده درصد شواهدی است که برای هر ریزکار مشخص قابل دفاع بوده، نه اینکه کل کارهای انجام‌شده نادیده گرفته شوند.

## معماری و تجربه کاربری

- موجودی مالکیت: **۲۵۷ فایل**؛ ۱۴۴ namespaced، ۳۷ دارایی CSS/JS ماژولی، ۷۶ فایل پشتیبانی و صفر مورد `migration-review`. ۹۰/۹۰ مورد اولیه Legacy تعیین‌تکلیف شده‌اند؛ پذیرش نهایی M15 همچنان partial است.
- دارایی‌های اختصاصی در `public/assets/modules/<module>/{css,js}` و دارایی‌های مشترک در `public/assets/shared/{css,js}` نگهداری می‌شوند.
- عملیات محلی باید فقط `data-ajax-region` مرتبط را به‌روزرسانی کند؛ reload کامل برای submit، filter، approve/reject، edit/delete، pagination و عملیات صف ممنوع است. ناوبری صریح، خروج، PSP، چاپ و دانلود استثنا هستند.
- آزمون‌های ساختاری AJAX و ۸۱ تست مرورگر فعلی این قرارداد را پوشش می‌دهند؛ **Issue #33** برای پذیرش واقعی تمام تعاملات، نقش‌ها، موبایل/RTL، خطای شبکه و مسیرهای مالی باز است.

## باقی‌مانده‌های اصلی

- **P0:** اتصال عملیاتی درگاه و استرداد، تطبیق واقعی بانک/درگاه، انتقال پولی بین واحد/ارائه‌دهنده، ممیزی مستقل امنیت، نصب/ارتقا/backup/restore/worker/TLS و آزمون بار.
- **P1:** PDF فارسی دانلودی و پذیرش چاپگر؛ تکمیل پذیرش/مالی؛ صف با ظرفیت/اولویت/SLA و UAT؛ نمایشگر مرکزی چندواحدی؛ گزارش جامع؛ تقویم و تخصیص؛ غیبت/ارجاع؛ نسخه‌گذاری تعرفه؛ تست واقعی SMS/OTP و اشتراک.
- **P2:** Issue #33 پذیرش سراسری بدون reload، Issue #68 پذیرش معماری، تکمیل UX/RTL و ماتریس UAT برای Windows/XAMPP و Docker.
- CI، بانک/PSP/SMS واقعی، تست نفوذ مستقل و پذیرش سخت‌افزار/عملیات را تأیید نمی‌کند؛ موفقیت CI معادل آمادگی Production نیست.

مرجع جزئیات: `docs/PROJECT_PROGRESS_SCORECARD.fa.md`، `docs/PROGRESS_TASKS.json`، `docs/REMAINING_WORK.fa.md`، `docs/PROJECT_ACCEPTANCE_EVIDENCE.fa.md`، `docs/UI_ASYNC_CONTRACT.fa.md` و `docs/ASSET_MODULE_LAYOUT.fa.md`.


---

# وضعیت معتبر مخزن — ۲۰ دسامبر ۲۰۲۶، پس از PRهای #204 تا #223

## وضعیت فنی شاخه main

- آخرین commit کد: `61f8ab052a5351e150122406c1401e6ee28c0358`. PR #204 پذیرش، #207 Home/Users، #209 گزارش‌ها، #217 حساب/لغو، #220 رزرو/Payment Hold و #223 ورود/ثبت‌نام/بازیابی رمز را به Database تزریق‌شده متصل کردند.
- CI پس از merge PR #223 روی main: [run 50635503664](https://github.com/cognitive-kernel/Queuing-system/actions/runs/50635503664)؛ هر چهار job موفق، Browser E2E برابر **۸۱/۸۱**. Scorecard workflow run `50635503616` نیز موفق است.
- CI شاخه PR #223: run `50635327160` و CI پس از merge PR #220 روی main: run `50634437928`؛ هر چهار job موفق و Browser E2E برابر ۸۱/۸۱.
- اتصال‌های lazy پس از guardهای درخواست در Account، Cancel، Reserve، Auth و Reset اجرا می‌شوند؛ گزارش‌ها و پذیرش نیز از Database مشترک استفاده می‌کنند.

## پیشرفت و معماری جاری

- پیشرفت مهندسی وزن‌دار محاسبه‌شده از رجیستری به‌روز: **49.595٪**؛ باقی‌مانده: **50.405٪**؛ خط پایه 47.95٪؛ افزایش نسبت به خط پایه: **+1.645 واحد درصد**.
- ریزکارها: **۱/۶۴ تأییدشده، ۹ درحال‌انجام، ۵۴ شروع‌نشده/مسدود**.
- پذیرش نهایی محصول: **۰/۲۱ ماژول**؛ این شاخص تخمین مهندسی است و آمادگی انتشار را نشان نمی‌دهد.
- M12 صف: **48.42٪**؛ M14 گزارش: **44.62٪**؛ M15 معماری: **68.72٪**، M15-T01 برابر ۱۹٪ و M15-T02 برابر ۱۲٪.
- موجودی مالکیت: **۲۵۷ فایل**؛ ۱۴۴ namespaced، ۳۷ دارایی ماژولی CSS/JS، ۷۶ فایل پشتیبانی و صفر مورد `migration-review`. ۹۰/۹۰ مورد اولیه Legacy تعیین‌تکلیف شده‌اند؛ پذیرش نهایی M15 همچنان partial است.

## الزام UI و سازمان فایل‌ها

- عملیات محلی باید فقط `data-ajax-region` مرتبط را با Fetch/AJAX تغییر دهد؛ reload کامل برای submit، filter، approve/reject، edit/delete، pagination و کنترل صف ممنوع است. ناوبری صریح، خروج، PSP، چاپ و دانلود استثنا هستند.
- ساختار اختصاصی: `public/assets/modules/<module>/{css,js}`؛ مشترک: `public/assets/shared/{css,js}`.
- تست‌های ساختاری مالکیت/asset/AJAX و ۸۱ تست مرورگر فعلی سبزند؛ **Issue #33 همچنان باز است** تا پذیرش واقعی تمام تعاملات، نقش‌ها، موبایل/RTL، خطاهای شبکه و مسیرهای مالی تکمیل شود.

## موانع باقیمانده

- P0: اتصال عملیاتی درگاه و استرداد، تطبیق واقعی بانک/درگاه، انتقال پولی بین واحد/ارائه‌دهنده، ممیزی مستقل امنیت و نصب/ارتقا/backup/restore/worker/TLS و آزمون بار.
- P1: PDF فارسی رسید و پذیرش چاپگر؛ گردش کامل پذیرش/مالی؛ صف با ظرفیت/اولویت/SLA و UAT؛ نمایشگر مرکزی چندواحدی؛ گزارش جامع؛ تکمیل تقویم و تخصیص؛ پرونده پایدار غیبت و ارجاع؛ نسخه‌گذاری تعرفه؛ تست واقعی SMS/OTP و اشتراک.
- P2: Issue #33 (پذیرش سراسری بدون reload)، Issue #68 (پذیرش نهایی معماری)، تکمیل UX/RTL و ماتریس UAT برای Windows/XAMPP و Docker.
- سرویس‌های واقعی بانک، PSP و SMS و تست نفوذ مستقل در CI انجام نشده‌اند؛ موفقیت CI فقط آزمون‌های خودکار مخزن را تأیید می‌کند.

مرجع جزئیات: `docs/PROJECT_PROGRESS_SCORECARD.fa.md`، `docs/REMAINING_WORK.fa.md`، `docs/PROJECT_ACCEPTANCE_EVIDENCE.fa.md`، `docs/UI_ASYNC_CONTRACT.fa.md` و `docs/ASSET_MODULE_LAYOUT.fa.md`.

---

## ۲۰ دسامبر ۲۰۲۶ — M11: تولید محلی QR رسید (PR #196)

- PR #196 با SHA نهایی شاخه `dce244bc70e89796d20fbbcc3887a23e64132bfe` توسعه یافت؛ کد QR لینک اعتبارسنجی HMAC-SHA256 در مرورگر و داخل ماژول receipt تولید می‌شود. هیچ سرویس بیرونی URL امضاشده را دریافت نمی‌کند.
- کتابخانه `qrcode-generator` با مجوز MIT و اعلان حق نشر در همان فایل ماژول نگهداری شده است؛ لینک متنی اعتبارسنجی نیز به‌عنوان fallback باقی است. CSS در `public/assets/modules/receipt/css/receipt.css` و JavaScript در `public/assets/modules/receipt/js/receipt.js` قرار دارد.
- تست Playwright تولید SVG و چاپ بدون ناوبری را بررسی می‌کند. CI شاخه push run `50608561252` و PR run `50608565832` هر چهار job را موفق گذراندند؛ Browser E2E برابر **۸۱/۸۱ موفق** بود.
- M11-T01 با شواهد PR #194 و PR #196 از ۵٪ به **۱۰٪** رسید. پیشرفت مهندسی پویا **49.453٪** و باقی‌مانده **50.547٪** است؛ ۱/۶۴ تأییدشده، ۵ درحال‌انجام، ۵۸ شروع‌نشده/مسدود و پذیرش نهایی **۰/۲۱** است.
- **باقی:** PDF دانلودی فارسی و پذیرش چاپگر واقعی. این PR هیچ migration/schema دیتابیسی ندارد.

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



# سابقه وضعیت پروژه — ۱۹ دسامبر ۲۰۲۶ (پس از PR #187)

## آخرین ادغام و CI شاخه اصلی

- آخرین commit main: `2afb4461a63213f09998160e002f033f99869425` (مستندات/پیشرفت)؛ آخرین commit کد: `0a604732d5eabe162be5b0aa7a8b1270156817c3` از PR #186.
- CI روی head نهایی PR #162: push `50473892975` و pull_request `50473940993`؛ هر چهار job در هر دو اجرا موفق شدند.
- CI روی head نهایی PR #165: push `50476000735` و pull_request `50476004384`؛ CI پس از ادغام آن روی main: `50476211057`. روی head نهایی PR #167: push `50477328251` و pull_request `50477331985`؛ CI پس از ادغام PR #167 روی main: `50477470322`. هر چهار job در تمام اجراها موفق شدند.
- PR #169: push `50479838143`، pull_request `50479842445` و post-merge main `50479995785`؛ PR #171: push `50480365966`، pull_request `50480403294` و post-merge main `50480579013`. هر چهار job در هر شش اجرا موفق شدند.
- PR #173: push `50481943237`، pull_request `50482030411` و post-merge main `50482196213`؛ هر چهار job موفق شدند.
- PR #175: ادغام‌شده در `2123106529ccf8edbdd41ada00a441b61dc15e3d`. CI پس از merge در run `50487541003` هر چهار job را با موفقیت گذراند؛ بازسازی scorecard در run `50487540977` نیز موفق بود.
- بازسازی scorecard پس از PR #167: اجرای `50477470309`؛ پس از PR #169: `50479995801` و پس از PR #171: `50480578979`؛ هر سه موفق شدند.
- پس از PR #186، پیشرفت مهندسی **49.289٪** و باقی‌مانده **50.711٪** است؛ M15 برابر **66.34٪** و M18 برابر **52.72٪** است. این اعداد به‌صورت پویا از registry و شواهد محاسبه می‌شوند. ۱/۶۴ کار تأییدشده، ۳ درحال‌انجام و ۶۰ شروع‌نشده/مسدود؛ پذیرش نهایی ۰/۲۱. این اعداد از `PROGRESS_TASKS.json` به‌صورت پویا محاسبه شده‌اند.
- مالکیت معماری: **۲۵۵ فایل**؛ ۱۴۳ namespaced، ۳۷ دارایی ماژولی CSS/JS، ۷۵ فایل پشتیبانی و صفر مورد `migration-review`. ۹۰/۹۰ مورد اولیه بازبینی معماری تعیین‌تکلیف شده‌اند.
- پذیرش محصول همچنان **۰/۲۱ ماژول** است. درصد مهندسی به معنی تکمیل محصول یا آمادگی انتشار نیست.

- PR #176: چهار Job CI شاخه PR در `50488239511` و CI پس از merge در `50489806903` موفق شدند.
- PR #177 با SHA `fee6fa7de78a68c7ff2cab11904b27b016992efe` ادغام شد؛ CI پس از merge `50492580766` و scorecard `50492580748` موفق شدند.
- PR #178 با SHA `e1ebb5fda32bfabfecbcbb04ff9321eb2de24df5` ادغام شد؛ CI شاخه push `50492724470` و PR `50492735744` هر چهار Job را گذراندند؛ CI پس از merge `50492932658` هر چهار Job را گذراند و scorecard `50492932635` موفق شد.

## آخرین تغییرات و پذیرش‌های ادغام‌شده

- PR #183 با SHA `d3442dca7b78053307dd94a12731da721f319122` در main ادغام شد؛ CI شاخه `50497608733` و PR `50497618002` و post-merge main `50497808158` هر چهار job موفق شدند. آزمون مرورگر کنترل‌های صوت و تمام‌صفحه نمایشگر صف را بدون رفرش کامل سند می‌سنجد.
- PR #184 با SHA `9186b8517eb6e137d2ce2ddcd88f65336e73bbf4` در main ادغام شد؛ CI شاخه `50497916172`، PR `50497928700`، post-merge main `50498133147` و scorecard `50498133139` موفق شدند. M18-T03 از ۱٪ به ۲٪ رسید و scorecard به 49.284٪ بازسازی شد.

- PR #180 با merge SHA `e487b2935188779a5cc8f4e7cc13421f8ac35243` ادغام شد. مسیر رزرو عمومی و helperهای `findOrg` و `availableSlots` اکنون یک Database مشترک دریافت می‌کنند؛ Repositoryهای زمان‌بندی، تقویم، تعطیلات، تعرفه، پروفایل، شبکه‌های اجتماعی، قیمت و خدمات از همان اتصال استفاده می‌کنند. CI شاخه push `50494973958`، PR `50494979155` و post-merge main `50495138551` هر چهار job را با موفقیت گذراندند. بدون migration/schema یا تغییر CSS/JS.
- M15-T01 پس از ثبت شواهد PR #180 از ۱۲٪ به ۱۳٪ رسید؛ پیشرفت پویا **49.279٪**، باقی‌مانده **50.721٪** و M15 برابر **66.34٪** است. ۱/۶۴ تأییدشده، ۳ درحال‌انجام، ۶۰ شروع‌نشده/مسدود و پذیرش نهایی ۰/۲۱ باقی مانده است.

- M06: فیلتر تاریخ مدیریت نوبت در تست مرورگر با پاسخ موفق و 422 پوشش داده شد؛ فقط چهار ناحیه وابسته تغییر می‌کنند و document/پنل‌های مالی و پذیرش ثابت می‌مانند. پذیرش سراسری Issue #33 همچنان باز است.
- M15: سه factory اتصال پنهان حذف و با تست معماری محافظت شدند.

## تغییرات ادغام‌شده اخیر

| PR | تغییر |
|---|---|
| #153 | جداسازی عملیات POST مدیریت نوبت در M06 |
| #154 | جداسازی عملیات POST مدیریت سازمان در M01 |
| #155 | همگام‌سازی مستندات وضعیت جاری |
| #156 | جداسازی عملیات POST مدیریت کل سایت در M01 |
| #157 | ثبت scorecard و محاسبه پویا از registry |
| #158 | جداسازی کنترلر ورودی، عملیات POST و خواندن/رندر مدیریت نوبت |
| #159 | همگام‌سازی وضعیت جاری، backlog و scorecard پویا |
| #160 | انتقال queryهای پذیرش و حساب‌های دریافت به Repositoryهای مالک |
| #162 | تزریق یک نمونه Database به مسیر خواندن مدیریت نوبت و حذف wrapperهای تکراری |
| #163 | ثبت شواهد PR #162، به‌روزرسانی backlog و بازسازی scorecard پویا |
| #165 | تزریق یک اتصال مشترک به تمام Repositoryها و Serviceهای read-side مدیریت نوبت |
| #167 | تزریق همان اتصال به تمام Serviceها و Repositoryهای عملیات POST مدیریت نوبت |
| #169 | تزریق Database مشترک به تمام عملیات POST مدیریت سازمان M01 |
| #171 | تزریق همان Database به تمام queryهای GET مدیریت سازمان M01 |
| #173 | تزریق Database مشترک به مسیرهای GET/POST مدیریت سایت و اشتراک M01 |
| #175 | تزریق Database مشترک به داشبورد مشتری و مدیرکل |

در PR #158 منطق query، tenant scope، تاریخ تهران، سرویس‌های مالی و view موجود حفظ شدند. در PR #160 query فهرست پذیرش به `ReceptionBookingListRepository` و فهرست حساب‌های دریافت به `ReceptionAccountRepository` منتقل شد؛ SQL مستقیم از read controller حذف شد. در PR #162 نمونه `Database` در factory ساخته و به کنترلرها تزریق شد. PR #165 چهار وابستگی read-side را از `fromCurrentConnection()` به constructor injection منتقل کرد. PR #167 همین مرز را برای تمام عملیات POST پیاده کرد: سرویس‌های ارجاع، رسید، نقش اپراتور، مغایرت بانکی، واردسازی، بررسی/اصلاح دریافت، تخفیف، حساب مقصد، پذیرش، اعلان و تغییر نوبت از همان نمونه `Database` استفاده می‌کنند؛ هیچ ساخت اتصال پنهانی در POST handler باقی نمانده است. PR #169 همین مرز را برای همه actionهای POST مدیریت سازمان M01 و سرویس ترکیبی `OrganizationManagementService` اعمال کرد؛ PR #171 تمام read model همان صفحه را نیز از `Database` تزریق‌شده تغذیه می‌کند. در نتیجه `ManageController` و `ManagePostController` هیچ `fromCurrentConnection()` یا ساخت اتصال جداگانه ندارند. PR #170 که همین تغییر را به‌صورت موازی تکرار می‌کرد، پس از انتقال assertionهای تکمیلی به `tests/architecture.php` به‌عنوان duplicate بدون merge بسته شد. PR #173 نیز کنترلرهای superadmin و سرویس‌های اشتراک/مدیریت سایت را به همان اتصال متصل کرد؛ در نتیجه چهار کنترلر مدیریت M01 فاقد factory اتصال پنهان هستند. بدون migration/schema یا تغییر CSS/JS. مجوز، CSRF، rate-limit، تراکنش‌ها، tenant scope، redirect/flash و قرارداد AJAX حفظ شده‌اند؛ عملیات محلی همچنان فقط region مربوط را به‌روزرسانی می‌کنند.

## تغییر ادغام‌شده — PR #175

- شاخه اصلی روی commit `2123106529ccf8edbdd41ada00a441b61dc15e3d` است؛ PR #175 ادغام شده و CI پس از ادغام موفق است.
- PR #175 اتصال مشترک دیتابیس را به مسیر داشبورد مشتری/مدیرکل گسترش می‌دهد؛ کنترلر، Repositoryها و سرویس محاسبه مانده پرداخت از یک نمونه `Database` استفاده می‌کنند.
- تست‌های معماری، مالکیت ماژول، قرارداد PDO و حفظ regionهای AJAX توسعه یافته‌اند. این تغییر پس از موفقیت CI روی آخرین SHA و CI پس از merge، در main تأیید شده است.
- پیشرفت وزن‌دار پس از ادغام: **49.265٪**؛ M15: **66.16٪**؛ M15-T01: **12٪**. پذیرش نهایی همچنان **۰/۲۱** است.

## وضعیت UI و ساختار فایل‌ها

- تعاملات AJAX باید فقط region اثرپذیرفته را به‌روزرسانی کنند؛ full-page reload برای عملیات داخلی مجاز نیست.
- تست‌های asset/ownership مسیر ماژولی CSS/JS و منع `location.reload()` را کنترل می‌کنند؛ ۱۳ فایل JS ماژولی از manifest پوشش خودکار دارند.
- پذیرش واقعی تمام دکمه‌ها، فرم‌ها، فیلترها، تقویم‌ها، صفحه‌بندی، خطای شبکه و رفتار موبایل در همه ۲۱ ماژول همچنان باز است (Issue #33).
- دارایی ماژول فقط در `public/assets/modules/<module>/{css,js}` و دارایی مشترک در `public/assets/shared/{css,js}` قرار می‌گیرد؛ manifest مالکیت باید همراه هر فایل جدید به‌روز شود.

## مراجع اصلی

- [فهرست کارهای باقیمانده](REMAINING_WORK.fa.md)
- [برنامه اجرایی و سوابق تغییرات](PROJECT_EXECUTION_2026-12-19.fa.md)
- [مسیر معماری M15](M15_ARCHITECTURE_WORKSTREAM.fa.md)
- [درصد پیشرفت و ماژول‌ها](PROJECT_PROGRESS_SCORECARD.fa.md)
- [قرارداد UI بدون رفرش](UI_ASYNC_CONTRACT.fa.md)
- [قواعد پوشه‌بندی CSS/JS](ASSET_MODULE_LAYOUT.fa.md)
- [مالکیت فایل‌ها](M15_FILE_OWNERSHIP.json)

---

> این سند مرجع وضعیت جاری است. یادداشت‌های تاریخ‌دار در سایر اسناد سوابق تاریخی‌اند؛ وضعیت ادغام و CI با GitHub و این بخش جاری سنجیده می‌شود.
---

> این سند مرجع وضعیت جاری است. یادداشت‌های تاریخ‌دار در سایر اسناد سوابق تاریخی‌اند؛ وضعیت ادغام و CI با GitHub و این بخش جاری سنجیده می‌شود.


## ۲۰ دسامبر ۲۰۲۶ — M15: آزمون خودکار تطابق namespace و مسیر PSR-4 (PR #192)

- آزمون `tests/psr4-namespace-contracts.php` اضافه شد تا ریشه Composer و namespace واقعی تمام فایل‌های `namespaced` در manifest را با مسیر `src/Application/` تطبیق دهد؛ فایل مفقود، namespace مفقود یا مسیر ناسازگار باعث شکست CI می‌شود.
- آزمون به job مربوط به PHP contracts اضافه شده و مستند مستقل `docs/M15_PSR4_NAMESPACE_CONTRACT.fa.md` قواعد آن را ثبت می‌کند.
- [x] PR #192 با merge SHA `df207bf361ef2d600d1ccfa1defc1ec4c6f124f1` در main ادغام شد؛ پنج post-merge check از جمله بازسازی scorecard موفق شدند. این فقط قرارداد PSR-4 را پوشش می‌دهد و جایگزین پذیرش نهایی معماری یا UI نیست.


## ۲۰ دسامبر ۲۰۲۶ — ثبت پیشرفت M15-T02 پس از ادغام PR #192

- PR #192 با merge SHA `df207bf361ef2d600d1ccfa1defc1ec4c6f124f1` در `main` ادغام شد؛ هر پنج بررسی پس از merge، شامل PHP، Frontend/AJAX، MySQL، Browser E2E و بازسازی scorecard موفق شدند (workflow run `50605567570` و scorecard run `50605567584`).
- آزمون PSR-4 در CI به قرارداد معماری اضافه شد. M15-T02 با شواهد PR #192 در وضعیت درحال‌انجام و پیشرفت ۵٪ ثبت شد؛ این امتیاز فقط سهم همین زیرکار است و پذیرش نهایی معماری نیست.
- قرارداد عدم رفرش کامل صفحه و پوشه‌بندی CSS/JS بدون تغییر باقی مانده و پذیرش سراسری Issue #33 همچنان باز است.


## ۲۰ دسامبر ۲۰۲۶ — M11: اعتبارسنجی عمومی امضاشده رسید

- مسیر عمومی `receipt-verify` با امضای HMAC-SHA256 مبتنی بر `APP_KEY` اضافه شد. امضای دستکاری‌شده و شناسه ناموجود رد می‌شوند؛ صفحه عمومی فقط اطلاعات غیرشخصی رسید را نمایش می‌دهد و نام مشتری/ارائه‌دهنده یا کد نوبت افشا نمی‌کند.
- این مسیر اصالت صدور رسید را بررسی می‌کند و تأیید پرداخت بانکی محسوب نمی‌شود. تصویر QR و PDF فارسی دانلودی همچنان باقی‌اند.
- تست MySQL رسیدها و قرارداد معماری برای امضای صحیح، امضای نامعتبر، رسید ناموجود و عدم افشای اطلاعات شخصی توسعه یافته است.


## ۲۰ دسامبر ۲۰۲۶ — ثبت پیشرفت M11-T01 پس از ادغام PR #194

- PR #194 با merge SHA `63a9e9c4fa2f37a81a2f76b8032fe32c820bb61e` در `main` ادغام شد؛ CI شاخه PR در run `50606353238` هر چهار job را با موفقیت گذراند.
- لینک اعتبارسنجی عمومی HMAC-SHA256، رد امضای دستکاری‌شده/رسید ناموجود و نمایش حداقل اطلاعات غیرشخصی اضافه شد. M11-T01 با شواهد PR #194 در وضعیت درحال‌انجام و پیشرفت ۵٪ ثبت شد.
- PDF فارسی دانلودی، تصویر QR و پذیرش چاپگر واقعی همچنان باقی‌اند؛ این تغییر آن‌ها را تکمیل‌شده محسوب نمی‌کند.


## ۲۱ دسامبر ۲۰۲۶ — M14/P2-01: تازه‌سازی آمار داشبورد مدیرکل بدون رفرش (PR #244)
- PR #244 با merge SHA `fafad2e52a10d72562c8ad82e632c759dcfad419` در main ادغام شد.
- داشبورد مدیرکل دکمه GET همان‌مبدا با هدر `X-Queue-Partial: dashboard-workspace` دارد؛ فقط `system-dashboard-metrics` تعویض می‌شود.
- ریشه و region پاسخ باید یکتا باشند؛ Redirect رد می‌شود و در پاسخ ناقص/تکراری/خطای HTTP، آمار فعلی باقی می‌ماند.
- Playwright: `tests/browser/system-dashboard-partial.spec.cjs`؛ قرارداد ساختاری: `tests/ajax-customer.cjs`.
- Push CI `50748801074`، PR CI `50748809855` و post-merge main CI `50749119196` هر چهار job موفق؛ scorecard workflow `50749119257` موفق.
- فقط `M14-T03` از ۰٪ به ۱٪ رسید؛ این یک برش مرورگری است، نه پذیرش کل M14 یا Issue #33.
- CSS/JS در `public/assets/modules/dashboard/{css,js}` باقی ماندند؛ بدون migration/schema.


## ۲۱ دسامبر ۲۰۲۶ — M14/M15: حذف factory اتصال پنهان بلااستفاده (PR #247)
- PR #247 با merge SHA `cf487fc93e4828ce1abd9329fa6d7297ca5c3404` در main ادغام شد.
- `SystemDashboardRepository::fromCurrentConnection()` هیچ مصرف‌کننده‌ای نداشت و حذف شد؛ `DashboardController` فقط Database تزریق‌شده را استفاده می‌کند.
- تست `tests/architecture.php` بازگشت factory یا `new Database()` در این repository را ممنوع می‌کند.
- Push CI `50750782878`، PR CI `50750807371` و post-merge main CI `50751093814` هر چهار job موفق؛ scorecard workflow `50751093865` موفق.
- فقط `M15-T01` از ۱۹٪ به ۲۰٪ رسید؛ این حذف یک مسیر ساخت اتصال بلااستفاده است، نه تکمیل M15.


## ۲۱ دسامبر ۲۰۲۶ — M15: حذف شش factory اتصال بلااستفاده (PR #249)
- PR #249 با merge SHA `d470dbe8213243b4af51c71117962fd64ed274ef` در main ادغام شد.
- شش factory بدون call-site از OrganizationLogoService، SmsReportsRepository، TariffsRepository، ServiceTypesRepository، IntegrationsRepository و ManagedBookingsRepository حذف شدند.
- `tests/architecture.php` بازگشت آن‌ها را منع می‌کند. factoryهای دارای مصرف‌کننده (CLI و test) حفظ شدند.
- PR CI run `50752284284` هر چهار job موفق؛ push CI `50752232134` و post-merge main CI `50752707867` هنوز queued هستند؛ بنابراین این بسته verified اعلام نمی‌شود.
- M15-T01 از ۲۰٪ به ۲۱٪ درحال‌انجام رسید؛ پذیرش نهایی معماری باز است.


## ۲۱ دسامبر ۲۰۲۶ — تأیید نهایی CI برای PR #249 و ثبت پیشرفت M15
- PR #249 با SHA `d470dbe8213243b4af51c71117962fd64ed274ef` در main ادغام شد.
- Push CI `50752232134`، PR CI `50752284284` و post-merge main CI `50752707867` هر چهار job موفق شدند.
- PR #252 با SHA `2d674018b669f8b648b0bac7f634daae52d9af47` شواهد را در registry و مستندات ثبت کرد؛ push CI `50753091614`، PR CI `50753120118` و post-merge main CI `50753622553` هر چهار job موفق؛ scorecard workflow `50753622520` موفق.
- M15-T01 برابر ۲۱٪ درحال‌انجام است؛ پذیرش نهایی M15 همچنان باز است.
- آخرین Scorecard main: **49.668٪**، باقی‌مانده **50.332٪**؛ ۱/۶۴ verified، ۱۴ in_progress، ۴۹ pending/blocked و ۰/۲۱ پذیرش نهایی.


## ۲۱ دسامبر ۲۰۲۶ — M13/M15: حذف دو factory اتصال پنهان مختص تست
- جست‌وجوی call-site نشان داد `QueueDisplayManagementService::fromCurrentConnection()` و `QueueDisplaysRepository::fromCurrentConnection()` فقط در تست تنظیمات نمایشگر صف استفاده می‌شدند و مسیر production مصرف‌کننده‌ای نداشتند.
- تست `tests/queue-display-settings.php` اکنون یک `Database` صریح از همان PDO تست می‌سازد و آن را به سرویس و repository تزریق می‌کند؛ اتصال‌های تست و رفتار tenant/token/transaction حفظ شده‌اند.
- `tests/architecture.php` بازگشت هر دو factory را منع می‌کند. تست عمومی unused-factory نیز همچنان تمام factoryهای باقی‌مانده را بررسی می‌کند.
- بدون تغییر schema/migration، منطق صف، UI، CSS یا JS. M15-T01 و M15-T02 فقط پس از CI موفق PR به‌ترتیب به ۲۵٪ و ۱۷٪ می‌رسند؛ پذیرش نهایی M13/M15 و Issue #33/#68 باز می‌ماند.


## ۲۱ دسامبر ۲۰۲۶ — M10/M14/M15: حذف سه factory دیتابیس مختص تست‌های گزارش
- جست‌وجوی call-site نشان داد factoryهای `PaymentHistoryRepository`، `PaymentReportsRepository` و `ManualReceiptReportsRepository` فقط در تست‌های گزارش مالی/دریافت دستی استفاده می‌شدند؛ مسیر production از قبل Database تزریق‌شده می‌گیرد.
- تست‌ها اکنون یک Database مشترک از PDO ایزوله می‌سازند و repositoryها و وابستگی `AppointmentReportsRepository` را صریح تزریق می‌کنند.
- گارد `tests/architecture.php` بازگشت این سه factory را منع می‌کند. بدون تغییر کوئری، tenant scope، schema/migration یا UI/CSS/JS.
- M15-T01/T02 پس از CI موفق PR به‌ترتیب ۲۶٪ و ۱۸٪ می‌شوند؛ پذیرش مالی و عملیاتی M10/M14 و Issue #33/#68 همچنان باز است.


## ۲۱ دسامبر ۲۰۲۶ — M04/M05/M06/M09/M12/M15: حذف پنج factory مختص تست
- پنج factory از `CustomerBookingsRepository`، `PublicServiceOfferingsRepository`، `ProviderManagementService`، `ReceptionOperatorRoleService` و `BookingMutationService` حذف شدند؛ جست‌وجوی call-site نشان داد مصرف آن‌ها فقط در تست‌های integration بوده است.
- تست‌های موقعیت صف مشتری، رزرو خدمت، هشدار غیبت و نقش پذیرش اکنون Database مشترک را صریح می‌سازند و به سرویس‌ها/repositoryها تزریق می‌کنند؛ رفتار تراکنش، tenant، ظرفیت و مجوز تغییر نکرده است.
- `tests/architecture.php` بازگشت این پنج factory را منع می‌کند. بدون تغییر schema/migration یا UI/CSS/JS.
- M15-T01/T02 پس از CI موفق PR به‌ترتیب ۲۷٪ و ۱۹٪ می‌شوند؛ پذیرش عملیاتی M04/M05/M09/M12 و Issue #33/#68 همچنان باز است.


## ۲۱ دسامبر ۲۰۲۶ — M05/M15: حذف factory تست هم‌زمانی رزرو
- `BookingService::fromCurrentConnection()` فقط در worker تست هم‌زمانی مصرف می‌شد؛ مسیر رزرو production از قبل Database و repository را صریح تزریق می‌کند.
- workerهای `tests/concurrency.php` اکنون Database، BookingRepository، availability و audit را به‌صورت صریح می‌سازند؛ آزمون رقابت ظرفیت و invariant رزرو تغییر نکرده است.
- گارد معماری بازگشت factory را منع می‌کند. بدون migration/schema یا تغییر UI/CSS/JS.
- M15-T01/T02 پس از CI موفق PR به‌ترتیب ۲۸٪ و ۲۰٪ می‌شوند؛ پذیرش عملیاتی M05 و Issue #33/#68 همچنان باز است.
