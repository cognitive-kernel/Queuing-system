## ۲۶ دسامبر ۲۰۲۶ — M06/M15: استخراج guard صلاحیت نوبت انتقال بین واحدها (PR #292)
- کنترل وضعیت نوبت تأییدشده/آینده، خدمت مبدأ، شروع‌نشدن پذیرش، نبود صف فعال و نبود دریافت/تخفیف از orchestration به `CrossUnitTransferBookingGuard` منتقل شد.
- قفل ردیف نوبت، تراکنش، پرداخت، تطبیق خدمت، انتخاب مقصد، تغییر نوبت، ظرفیت، استرداد، تاریخچه، اعلان و audit در `CrossUnitBookingTransferService` باقی ماند.
- تست مرز معماری به PHP CI اضافه شد؛ تست MySQL انتقال موجود نیز همچنان مسیر عملیاتی را پوشش می‌دهد.
- این تغییر فقط تفکیک مسئولیت است؛ بدون تغییر قاعده تجاری، schema/Migration یا CSS/JS. درصد و پذیرش ماژول افزایش نمی‌یابد.
- PR #292 در انتظار CI شاخه و PR است؛ تا موفقیت CI و بررسی main ادغام نمی‌شود.

## ۲۶ دسامبر ۲۰۲۶ — M06/M15: تفکیک انتخاب مقصد انتقال بین واحدها (PR #289)
- منطق انتخاب خودکار/دستی زمان، ارائه‌دهنده و منبع فیزیکی از `CrossUnitBookingTransferService` به سرویس مستقل `CrossUnitDestinationSelector` منتقل شد.
- سرویس انتقال همچنان مالک تراکنش، رزرو ظرفیت، تغییر نوبت، تاریخچه انتقال، تعهد استرداد و audit است؛ selector فقط انتخاب و بررسی ظرفیت را انجام می‌دهد.
- الگوریتم و قواعد تجاری تغییر نکردند. تست مرز معماری `tests/cross-unit-selector-contracts.php` به CI افزوده شد و تست MySQL انتقال همچنان اجرا می‌شود.
- CI شاخه push run `51894701496` و CI خود PR run `51894706195` هر چهار job را با موفقیت گذراندند.
- بدون تغییر schema/Migration یا CSS/JS. PR با marker صریح `queue-progress: none` ارسال شد؛ درصد پیشرفت و پذیرش ماژول افزایش داده نمی‌شود.

## ۲۱ دسامبر ۲۰۲۶ — PR #266 ادغام‌شده: تزریق صریح Database به workerهای CLI

- factoryهای IntegrationPolicyRepository::fromCurrentConnection() و OrganizationDirectoryRepository::fromCurrentConnection() پس از بررسی call-siteهای واقعی حذف شدند.
- worker ارسال پیامک یک Database مشترک می‌سازد و همان نمونه را به BookingRepository و IntegrationPolicyRepository تزریق می‌کند؛ worker refresh اعتبار سازمان نیز Database را صریح به OrganizationDirectoryRepository می‌دهد.
- منطق business، claim/retry و superseded-check پیامک، tenant scope، SQL و رفتار اعتبار سازمان تغییر نکرده است. بدون migration/schema و بدون تغییر UI/CSS/JS.
- Push CI `50773010261`، PR CI `50773016204`، post-merge main CI `50774298914` و progress sync `50774299453` موفق شدند؛ هر چهار job اصلی در هر سه اجرای CI success بودند.
- M15-T01 به ۲۹٪ و M15-T02 به ۲۱٪ رسید؛ کل M15 برابر ۷۱٫۴۹٪ است. پذیرش نهایی M15 باز است؛ Issue #68 بسته نشده است.

---

## ۲۱ دسامبر ۲۰۲۶ — M15: نتیجه نهایی بسته‌های factory و scanner (PR #257/#258/#259)
- PR #257 چهار factory بدون مصرف‌کننده را حذف کرد؛ PR #258 سیزده مورد دیگر را حذف کرد؛ PR #259 هفت مورد دیگر را با کمک scanner کشف و حذف کرد.
- `tests/unused-db-factory-contracts.php` در PHP CI اجرا می‌شود؛ comment و string literal را نادیده می‌گیرد و هر factory باید call-site واقعی PHP داشته باشد.
- نتیجه scanner در CI PR #259: **۱۴ factory باقی‌مانده دارای call-site واقعی PHP** هستند.
- CI push/PR/post-merge برای هر سه PR چهار job success شد: #257 به‌ترتیب `50760851481`/`50760858846`/`50761124425`؛ #258 `50761754905`/`50761805440`/`50762258948`؛ #259 `50763201766`/`50763207051`/`50763692277`.
- Progress sync پس از هر merge موفق شد: `50761124644`، `50762258695`، `50763690988`. M15-T01 اکنون ۲۴٪، M15-T02 اکنون ۱۶٪ و کل M15 برابر ۷۰٫۰۵٪ است.
- پذیرش نهایی M15 باز است؛ source splitting، PSR-4/PSR-12، حذف wrapperهای دارای مصرف‌کننده پس از refactor و UAT/امنیت همچنان باقی‌اند.

---
## ۲۱ دسامبر ۲۰۲۶ — M15: پاک‌سازی هفت factory کشف‌شده توسط تست خودکار
- تست مصرف‌کننده واقعی، هفت factory دیگر را بدون call-site PHP تشخیص داد: `IntegrationSettingsService`، `ChildIntegrationPolicyService`، `ProviderSpecialtyManagementService`، `ReferralPoliciesRepository`، `CustomerAccountRepository`، `AppointmentReportsRepository` و `DirectoryRepository`.
- factoryها حذف شدند؛ constructorها و Database تزریق‌شده حفظ شدند. `DirectoryRepository` نیز factory بلااستفاده داشت؛ CLI از `OrganizationDirectoryRepository` استفاده می‌کند و آن مسیر دست‌نخورده باقی ماند.
- تست معماری بازگشت این هفت factory را منع می‌کند. تست جدید `unused-db-factory-contracts.php` کل Application را اسکن می‌کند و باید در CI فهرست باقی‌مانده را خالی ببیند.
- این پاک‌سازی هنوز به معنی تکمیل M15 نیست؛ پذیرش نهایی، مرزبندی ماژول‌ها، source splitting و PSR review همچنان باز است.

---
## ۲۱ دسامبر ۲۰۲۶ — M15: کشف خودکار factoryهای اتصال بدون مصرف‌کننده
- تست جدید `tests/unused-db-factory-contracts.php` تمام کلاس‌های PSR-4 زیر `src/Application` را بررسی می‌کند؛ هر `fromCurrentConnection()` باید حداقل یک call-site واقعی PHP در `src/public/bin/tests` داشته باشد.
- برای جلوگیری از false-positive، tokenهای comment و literal string پیش از جست‌وجو حذف می‌شوند؛ بنابراین اشاره متنی در مستند یا assertion رشته‌ای به‌عنوان مصرف واقعی شمرده نمی‌شود.
- تست به PHP CI اضافه شد تا factory جدید بدون مصرف‌کننده در آینده از کنترل عبور نکند. حذف factoryهای مورد استفاده واقعی ممنوع است.
- این کنترل معماری است، نه پذیرش نهایی M15؛ مرزهای وابستگی، PSR-4/PSR-12، source splitting و UAT همچنان باقی‌اند.

---
## ۲۱ دسامبر ۲۰۲۶ — M15: حذف ۱۳ factory اتصال بلااستفاده (بسته دوم)
- جست‌وجوی سراسری برای نام دقیق `Class::fromCurrentConnection()` در شاخه main هیچ call-siteای برای ۱۳ factory زیر نشان نداد: `AdministrationRepository`، `ProviderServicesRepository`، `OrganizationBreaksRepository`، `ProviderSpecialtiesRepository`، `BookableResourcesRepository`، `ProvidersRepository`، `ServiceTypeManagementService`، `ReceptionAccountManagementService`، `OrganizationBreakManagementService`، `ProviderServiceAssignmentService`، `SubscriptionRecordsRepository`، `SubscriptionAdministrationService` و `BookableResourceManagementService`.
- فقط factoryهای ایستا حذف شدند؛ constructorها و dependency injection حفظ شده‌اند. importهای `Database` به‌دلیل استفاده در constructor نگه داشته شدند.
- `tests/architecture.php` برای منع بازگشت این ۱۳ factory گسترش یافت. تست‌های رفتاری موجود همچنان مسیرهای واقعی ماژول‌ها را اجرا می‌کنند.
- factoryهای دارای مصرف‌کننده واقعی در CLI/test حفظ شدند؛ حذف این بسته فقط به موارد بدون call-site محدود است.
- درصد M15-T01 فقط پس از merge و CI سبز از ۲۲٪ به ۲۳٪ ثبت می‌شود؛ پذیرش نهایی M15 همچنان باز است.

---
## ۲۱ دسامبر ۲۰۲۶ — M15: حذف چهار factory اتصال بلااستفاده
- پس از جست‌وجوی سراسری call-site در شاخه main، factoryهای `ProviderAbsenceContactService::fromCurrentConnection()`، `SiteAdministrationService::fromCurrentConnection()` و `OrganizationProfileService::fromCurrentConnection()` هیچ مصرف‌کننده‌ای نداشتند.
- `OrganizationProfileRepository::fromCurrentConnection()` تنها از factory بلااستفاده سرویس پروفایل فراخوانی می‌شد؛ هر دو حذف شدند. controllerها و سرویس‌های واقعی از قبل Database/Repository تزریق‌شده می‌گیرند.
- تست `tests/architecture.php` اکنون بازگشت هر چهار factory را منع می‌کند؛ قراردادهای provider، site-management و organization-profile رفتار عملیاتی را پوشش می‌دهند.
- هیچ migration، تغییر schema یا تغییر UI/CSS/JS لازم نیست. درصد M15-T01 فقط پس از merge و CI موفق از ۲۱٪ به ۲۲٪ ثبت می‌شود.
- factoryهای دارای مصرف‌کننده واقعی، از جمله مسیر CLI در `DirectoryRepository`، حذف نشده‌اند. پذیرش نهایی M15 و Issue #68 همچنان باز است.

---


## ۲۱ دسامبر ۲۰۲۶ — M15: حذف factoryهای بلااستفاده (PR #249)
- شش factory بدون مصرف‌کننده از OrganizationLogoService، SmsReportsRepository، TariffsRepository، ServiceTypesRepository، IntegrationsRepository و ManagedBookingsRepository حذف شدند.
- جست‌وجوی call-site برای هر شش نام انجام شد؛ factoryهای DirectoryRepository (مصرف CLI) و QueueDisplaysRepository (مصرف test) عمداً حفظ شدند.
- `tests/architecture.php` عدم بازگشت شش factory را enforce می‌کند.
- Push CI `50752232134`، PR CI `50752284284` و post-merge main CI `50752707867` هر چهار job موفق شدند.
- M15-T01 برابر ۲۱٪ درحال‌انجام است؛ صفر migration-review به معنی تکمیل نهایی معماری نیست. حذف wrapperهای دارای مصرف‌کننده، بازبینی PSR-4/PSR-12، source splitting، امنیت و browser acceptance همچنان بازند.


## ۲۱ دسامبر ۲۰۲۶ — وضعیت معتبر جاری M15 پس از PR #247

- Manifest جاری: **۲۵۷ مدخل مالکیت**؛ ۱۴۴ namespaced، ۳۷ modular assets، ۷۶ supported و **صفر migration-review**. ۹۰/۹۰ مورد اولیه بررسی/تعیین‌تکلیف شده‌اند؛ این به معنی تکمیل M15 نیست.
- PRهای اخیر اتصال Database درخواست‌محور را در M01/M02/M06/M08/M10/M20 گسترش داده‌اند؛ PR #247 نیز factory بلااستفاده `SystemDashboardRepository::fromCurrentConnection()` را حذف و منع بازگشت آن را در `tests/architecture.php` تثبیت کرد.
- CI PR #247: push `50750782878`، PR `50750807371`، post-merge main `50751093814` هر چهار job موفق؛ scorecard workflow `50751093865` موفق.
- **باقی‌مانده M15:** بررسی call site و حذف ایمن factoryهای سازگاری دیگر، حذف wrapperها و وابستگی‌های function/require که هنوز مصرف واقعی دارند، جداسازی sourceهای بزرگ، PSR-12/PSR-4 review، آزمون امنیتی و پذیرش نهایی مرورگر/عملیاتی.
- Issue #68 باز است؛ Issue #33 نیز برای پوشش همه عملیات محلی بدون full-page reload باز است. هیچ‌یک از ۲۱ ماژول پذیرش نهایی نشده‌اند.
- M15-T01 از ۱۹٪ به ۲۰٪ رسید؛ فقط بابت حذف یک factory بلااستفاده و تست جلوگیری از بازگشت آن.
## ۲۱ دسامبر ۲۰۲۶ — M02/M06/M15: اشتراک Database در مدیریت نوبت (PR #238)

- PR #238 با merge SHA `c70c12677ee53a874ba9edd3317639ce300f64cf` در main ادغام شد.
- `ManageBookingsController` یک Database درخواست‌محور را به `requireManage`، `findOrg`، ManageBookingsReadController، ManageBookingsPostController و `availableSlots` می‌دهد.
- guardهای `canOperateReception/Finance` و `requireReception/Finance` Database اختیاری می‌پذیرند؛ fallback قبلی برای مصرف‌کنندگان دیگر حفظ شد.
- تست‌های manager-bookings read/post، architecture، module-ownership، route و AJAX قرارداد را enforce می‌کنند.
- Push CI `50743536641`، PR CI `50743544133` و post-merge main CI `50743777412` هر چهار job موفق؛ Scorecard workflow `50743777440` موفق.
- M06-T02 فقط از ۰٪ به ۱٪ افزایش می‌یابد؛ این یک برش کوچک تست/اشتراک اتصال است، نه پذیرش نهایی M06 یا M15.
- بدون migration/schema و بدون تغییر CSS/JS؛ no-full-reload و مالکیت assetها بدون تغییر باقی ماندند.

---

## ۲۱ دسامبر ۲۰۲۶ — M01/M02/M15: اشتراک اتصال در identity و مدیریت (PR #236)

- PR #236 با merge SHA `6bd9a5ea8e91b0e28d1b2fd790e3a18355a546f0` در main ادغام شد.
- `currentUser`، `requireUser`، `superadmin`، `canManage` و `requireManage` Database اختیاری می‌پذیرند؛ fallback قبلی برای مصرف‌کنندگان دیگر حفظ شد.
- `AdminController` و `ManageController` یک نمونه Database را در authorization، tenant lookup، `findOrg`، POST handler و repository/serviceهای خواندن/نوشتن reuse می‌کنند.
- تست‌ها تأیید می‌کنند `requireManage` و `findOrg` همان شیء Database را دریافت می‌کنند و برای مسیرهای admin نیز اتصال جداگانه ساخته نمی‌شود.
- Push CI `50741373840`، PR CI `50741379256` و post-merge main CI `50741616618` هر چهار job موفق؛ Scorecard workflow `50741616826` موفق.
- M15-T02 فقط از ۱۴٪ به ۱۵٪ افزایش می‌یابد؛ این یک برش معماری/اشتراک اتصال است، نه پذیرش نهایی M01/M02/M15.
- بدون migration/schema و بدون تغییر CSS/JS؛ قرارداد no-full-reload و مالکیت assetها بدون تغییر باقی ماندند.

---

## ۲۱ دسامبر ۲۰۲۶ — M01/M15: مدیریت کل سایت با Database تنبل (PR #234)

- PR #234 با merge SHA `4367078bdfaa49240ff91843b5360e3c756a674c` در main ادغام شد.
- `AdminController` و `AdminPostController` factory تنبل Database از composition root دریافت می‌کنند؛ هر درخواست مجاز فقط یک نمونه مشترک ایجاد می‌کند.
- guardهای superadmin، CSRF، rate-limit، allowlist و ورودی‌های نامعتبر پیش از ساخت PDO اجرا می‌شوند. شناسه رسید نیز قبل از DB بررسی می‌شود.
- تست‌های `admin-manage-controller-contracts.php` و `admin-post-controller-contracts.php` ساخت PDO را برای درخواست غیرمجاز/ورودی نامعتبر صفر assert می‌کنند؛ `architecture.php`، `module-ownership.cjs` و `ajax-admin.cjs` wiring و سازگاری را کنترل می‌کنند.
- Push CI `50738755841` و PR CI `50738760985` هر چهار job موفق؛ post-merge main CI run `50738983587` هنوز در حال اجراست.
- M15-T02 فقط از ۱۳٪ به ۱۴٪ افزایش می‌یابد؛ این یک برش معماری/guard contract است، نه پذیرش نهایی M01/M15.
- بدون migration/schema و بدون تغییر CSS/JS؛ no-full-reload و مالکیت assetها بدون تغییر باقی ماندند.

---

## ۲۱ دسامبر ۲۰۲۶ — M08/M15: کنترلرهای شارژ و بازگشت پرداخت (PR #231)

- PR #231 با merge SHA `84133ce250a73f9e0d32f135baf6cbc1012b5002` در main ادغام شد.
- `TopUpController` و `PaymentReturnController` از `ControllerFactory` factory تنبل Database دریافت می‌کنند؛ اتصال پس از guardهای درخواست ساخته می‌شود.
- Database واحد هر درخواست به repository و serviceهای پرداخت تزریق می‌شود؛ تست `tests/architecture.php` wiring را کنترل و اتصال پنهان را ممنوع می‌کند.
- Push CI `50731581728` و PR CI `50731585464` روی head نهایی هر چهار job را موفق گذراندند. post-merge main CI run `50736918698` هنوز در حال اجراست.
- M15-T02 فقط از ۱۲٪ به ۱۳٪ افزایش می‌یابد؛ این شاهد محدود معماری/قرارداد است، نه پذیرش نهایی M15 یا M08.
- مسیرهای واقعی PSP، refund، تطبیق بانکی و failure recovery همچنان خارج از دامنه این تغییر و باز هستند.
- بدون migration/schema و بدون تغییر CSS/JS؛ قرارداد no-full-reload و مالکیت assetها بدون تغییر باقی ماندند.

---

## ۲۱ دسامبر ۲۰۲۶ — M20/M15: اتصال تنبل Database در مسیر اشتراک (PR #229)

- PR #229 با SHA `d960cbcc214274c980fa9febd78bf261efe40e49` ادغام شد.
- `SubscriptionController` یک factory تنبل دریافت می‌کند؛ پس از `requireUser()` یک Database می‌سازد و همان نمونه را به `SubscriptionRecordsRepository` و `SubscriptionService` می‌دهد.
- `SubscriptionReturnController` نیز factory تنبل دریافت می‌کند و تنها پس از اعتبارسنجی token و authority، Database را می‌سازد و به `SubscriptionService` می‌دهد.
- تست `tests/subscription-controller-di-contracts.php` نبود اتصال پنهان، ترتیب guardها و wiring در composition root را enforce می‌کند.
- CI push `50729757701`، PR `50729764518` و post-merge main `50729959596` هر چهار job را موفق گذراندند.
- M20-T02 به‌صورت محافظه‌کارانه ۱٪ درحال‌انجام ثبت شد؛ این برش، پذیرش کامل M20 یا M15 نیست.
- بدون migration/schema یا تغییر CSS/JS؛ Issue #33 و پذیرش نهایی M15 همچنان بازند.

---

## به‌روزرسانی معماری — PR #223، ادغام‌شده در ۲۰ دسامبر ۲۰۲۶

- آخرین commit کد: `61f8ab052a5351e150122406c1401e6ee28c0358`. PR #223 تزریق تنبل Database را به AuthController و ResetController گسترش داد.
- ورود پس از CAPTCHA و account rate-limit؛ ثبت‌نام پس از اعتبارسنجی و OTP؛ reset پس از CAPTCHA/action/mobile/password/OTP از Database استفاده می‌کند.
- GET ورود/ثبت‌نام و مسیر send OTP در reset factory را فراخوانی نمی‌کنند؛ تست auth تعداد PDOهای ساخته‌شده را برای GET و OTP نامعتبر بررسی می‌کند.
- تست‌های auth-controller-contracts، identity-controllers، architecture، module-ownership، ajax-auth و ajax-identity سبز؛ CI PR run `50635327160` چهار job موفق و Browser E2E برابر **۸۱/۸۱**.
- رجیستری شواهد: M15-T01 برابر **۱۹٪** و M15-T02 برابر **۱۲٪**؛ پیشرفت کل محاسبه‌شده **49.595٪** و باقی‌مانده **50.405٪**؛ M15 برابر **68.72٪**. پذیرش نهایی M02/M15 و Issue #33/#68 بازند.
- بدون migration/schema یا تغییر CSS/JS.

---

## به‌روزرسانی معماری — PR #220، ادغام‌شده در ۲۰ دسامبر ۲۰۲۶

- آخرین commit کد: `484d7b85b73433133483b78084254f31d0658368`. PR #220 مسیر رزرو عمومی را به factory تنبل Database متصل کرد.
- پس از POST/auth/rate-limit/CAPTCHA و اعتبارسنجی ورودی، یک Database ساخته می‌شود؛ بررسی اعتبار سازمان، تعرفه، رزرو، Payment Hold و Checkout همگی همان نمونه را reuse می‌کنند.
- `BookingService` نیز به‌جای `fromCurrentConnection()` با همان Database و BookingRepository ساخته می‌شود.
- تست‌های architecture، ajax-customer، ajax-reception-walkin و module-ownership سبز؛ CI PR run `50634272117` چهار job موفق و Browser E2E برابر **۸۱/۸۱**.
- رجیستری پس از ثبت شواهد: M15-T01 برابر **۱۸٪** و M15-T02 برابر **۱۱٪**؛ پیشرفت کل محاسبه‌شده **49.581٪** و باقی‌مانده **50.419٪**. پذیرش نهایی M05/M15 و Issue #33/#68 بازند.
- بدون migration/schema یا تغییر CSS/JS.

---

## مرجع معتبر جاری — ۲۰ دسامبر ۲۰۲۶، main پس از PR #217

- آخرین commit کد: `1c0f5aee03b1a0b1c72b4c0ef8d1311ecc22d948`؛ آخرین Scorecard موجود پیش از ثبت PR #217: پیشرفت کل **49.554٪** و M15 **67.85٪**.
- PR #217 اتصال lazy را برای AccountController و CancelController تکمیل کرد: GET حساب بدون DB می‌ماند؛ لغو نوبت پس از POST gate، احراز کاربر، CSRF و rate limit یک Database می‌سازد و آن را به BookingRepository/BookingMutationService می‌دهد.
- CI PR #217 run `50633144396` هر چهار job موفق؛ تست‌های account-users-controllers، cancel-controller-contracts، architecture و module-ownership سبز.
- رجیستری پس از PR #217: M15-T01 برابر **۱۷٪** و M15-T02 برابر **۱۰٪**؛ درصد کل و ماژول پس از بازسازی Scorecard از رجیستری ثبت می‌شود. M15-T03 برابر ۰٪ و پذیرش نهایی معماری باز است.
- مسیرهای باقیمانده شامل AuthController، ResetController، ReserveController، SubscriptionController، ReportsController، Core Identity و worker/CLIهای دارای factory مستقل‌اند. Issue #68 باز است.
- قرارداد عدم full-page reload و ساختار `public/assets/modules/<module>/{css,js}` و `public/assets/shared/{css,js}` همچنان اجباری است. Issue #33 باز است.
- بدون migration/schema و بدون تغییر CSS/JS.

# مسیر تکمیل متمرکز M15 — معماری و مالکیت فایل‌ها

## سابقه مرجع — main پس از PR #177

- آخرین commit کد در main: `fee6fa7de78a68c7ff2cab11904b27b016992efe`؛ PR #177 ادغام شده و CI پس از merge (`50492580766`) هر چهار job و scorecard (`50492580748`) موفق شدند. PR #178 فقط تست مرورگری M06 را اضافه کرده و روی درصد/معماری M15 اثر ندارد.
- مالکیت manifest: ۲۵۵ فایل؛ ۱۴۳ namespaced، ۳۷ modular CSS/JS، ۷۵ supported و **۰ migration-review**. ۹۰/۹۰ مورد اولیه بازبینی تعیین‌تکلیف شده‌اند؛ اعداد قدیمی در بخش‌های تاریخ‌دار وضعیت امروز نیستند.
- M15 برابر **۶۶٫۱۶٪** است: M15-T01 برابر ۱۲٪ و در جریان؛ M15-T02 (تست معماری/مالکیت) و M15-T03 (پذیرش نهایی) هنوز شروع نشده‌اند. تکمیل ۹۰ مورد اولیه به معنی پذیرش نهایی M15 نیست.
- PR #158 کنترلر ورودی، POST handler و read/render مدیریت نوبت را جدا کرد؛ PR #160 queryهای پذیرش و حساب‌های دریافت را به Repositoryهای مالک انتقال داد؛ PR #162 نمونه Database را از factory به کنترلرهای مدیریت و خواندن تزریق کرد؛ PR #165 چهار Repository/Service باقیمانده را نیز به همان اتصال تزریق کرد؛ PR #167 همان اتصال را به POST handler و تمام عملیات mutation تزریق کرد؛ PR #173 مسیرهای GET/POST مدیریت سایت و اشتراک را نیز به اتصال مشترک متصل کرد؛ PR #175 اتصال مشترک را به DashboardController افزود؛ PR #177 factoryهای اتصال پنهان سه Service یعنی ReminderSettingsService، SmsTemplatesService و OrganizationManagementService را حذف کرد و تست معماری برای جلوگیری از بازگشت آن‌ها افزود. read controller اکنون SQL مستقیم ندارد و wrapperهای Database را به‌صورت تکراری نمی‌سازد.
- تست‌های repository، architecture، module ownership، route و AJAX به‌روز شده‌اند؛ CI چهارگانه روی head PR و پس از merge موفق است.
- بدون migration/schema و بدون تغییر CSS/JS. عدم full-page reload و ساختار `public/assets/modules/<module>/{css,js}` همچنان معیار اجباری است.
- PR #175 در main ادغام شده است؛ CI پس از merge (`50487541003`) هر چهار job موفق شد. PR #177 نیز factoryهای پنهان بلااستفاده را از سه Service حذف کرد و CI پس از merge آن سبز است.
- پذیرش نهایی ۲۱ ماژول همچنان ۰/۲۱؛ Issue #33 و Issue #68 باز می‌مانند.

> بخش‌های بعدی تاریخچه توسعه‌اند و درصد/تعداد ثبت‌شده در آن‌ها به تاریخ همان یادداشت مربوط است، نه وضعیت جاری.

# مسیر تکمیل متمرکز M15 — معماری و مالکیت فایل‌ها

## مرجع معتبر جاری — ۱۹ دسامبر ۲۰۲۶، پس از PR #158

- آخرین commit اصلی: `d6509f9c60caf346eada1154095ac0c5c11ffc0e`؛ PR #158 ادغام شده و CI چهارگانه PR و main سبز است.
- مالکیت manifest: ۲۵۵ فایل؛ ۱۴۳ namespaced، ۳۷ modular CSS/JS، ۷۵ supported و **۰ migration-review**. ۹۰/۹۰ مورد اولیه بازبینی تعیین‌تکلیف شده‌اند؛ اعداد قدیمی در بخش‌های تاریخ‌دار این فایل وضعیت امروز نیستند.
- M15 بر اساس registry وزن‌دار **۶۴٫۷۲٪** است: M15-T01 برابر ۴٪ و در جریان؛ M15-T02 (تست معماری/مالکیت) و M15-T03 (پذیرش نهایی) هنوز شروع نشده‌اند. تکمیل ۹۰ مورد اولیه به معنی پذیرش نهایی M15 نیست.
- PR #158 کنترلر مدیریت نوبت را به ورودی route، POST handler و read/render controller تفکیک کرد. authorization قبل از dispatch است؛ queryها، tenant scope، تاریخ تهران، view و رفتار موجود حفظ شده‌اند.
- تست مستقل read-controller به PHP CI افزوده شد؛ تست‌های architecture، module ownership، route و AJAX نیز به‌روزرسانی شدند. هر چهار job روی head نهایی PR و پس از merge موفق‌اند.
- هیچ migration یا تغییر schema/CSS/JS در PR #158 انجام نشد. عدم full-page reload و ساختار `public/assets/modules/<module>/{css,js}` همچنان معیار اجباری است.
- پذیرش ۲۱ ماژول همچنان ۰/۲۱؛ Issue #33 برای پذیرش واقعی مرورگر/موبایل و Issue #68 برای تکمیل معماری/پذیرش باز می‌مانند.

> بخش‌های بعدی تاریخچه توسعه‌اند و درصد/تعداد ثبت‌شده در آن‌ها به تاریخ همان یادداشت مربوط است، نه وضعیت جاری.

# مسیر تکمیل متمرکز M15 — معماری و مالکیت فایل‌ها

## ۱۶ دسامبر ۲۰۲۶ — M15/M01/M06: انتقال یک‌باره دو بخش Legacy به مالک ماژول

دو فایل `src/repositories/organization-validity.php` و `src/services/manage-booking.php` حذف و منطق آن‌ها در `OrganizationDirectoryRepository` و `ManageBookingsController` با `BookingMutationService` قرار گرفت. بررسی تاریخ اعتبار مجموعه بر مبنای تهران، superadmin، parent tenant، قفل سطر، audit، SQL پارامتری، transaction و rollback محفوظ است. ورود CLI نیز مستقیم به Repository ماژول متصل شد. کد UI و CSS دست‌نخورده، مسیر AJAX بدون reload حفظ شد؛ تست کامل تعاملات Issue #33 هنوز باز است. دارایی ماژول باید در `public/assets/modules/<module>/{css,js}` بماند و هر فایل مالک مشخص داشته باشد. بدون migration دیتابیس.

شمار ثبت‌شده: ۲۵۱ فایل مالک‌دار؛ ۳۳ فایل migration-review باقی، ۵۷/۹۰ مورد تعیین‌تکلیف شده. M15 تخمینی ۵۶٫۶۷٪ و کل مهندسی 48.56٪؛ **۰/۲۱ ماژول پذیرش کامل**؛ Issue #68، P0/P1/P2 همچنان بازند. ادغام تنها پس از موفقیت تست‌های Push و PR بر آخرین SHA.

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


## ۱۶ دسامبر ۲۰۲۶ — M15/M06: کنترلر مستقیم مدیریت نوبت و بدون رفرش

- **انجام‌شده در شاخه کاری:** `src/controllers/manage-bookings.php` حذف و منطق GET/POST همان ماژول به `src/Application/Controller/ManageBookingsController.php` منتقل شد. `Request::method` به‌جای سرآیند HTTP خام برای تصمیم POST استفاده می‌شود؛ محافظ‌های `requireManage`، `requireFinance`، `checkCsrf`، `rateLimit`، صحت تاریخ تهران، منطق رزرو/ارجاع/صورت‌حساب/رسید و redirect سمت سرور حفظ شدند. وابستگی‌های قبلی controller مستقیماً در `src/bootstrap.php` و با مسیرهای repository/service بارگذاری می‌شوند؛ هیچ صفحه جدید یا asset پراکنده ایجاد نشده است.
- **تست و ساختار:** `tests/route-controller-contracts.php`، `tests/module-ownership.cjs`، `tests/architecture.php` و `tests/ajax-manager.cjs` به کنترلر مستقیم متصل شدند؛ `docs/M15_FILE_OWNERSHIP.json` به **۲۵۶ مدخل** (۷۳ namespaced، ۳۶ modular، ۷۴ supported، **۷۳ migration-review**) رسید. فایل‌های PHP زیر `src`: **۲۲۰**، CSS/JS: **۳۶**.
- **قانون همیشگی UI:** کلیک‌ها و عملیات محلی، POST/GET و تغییر وضعیت باید با AJAX **فقط `data-ajax-region` مرتبط و نواحی وابسته را تغییر دهند، بدون full reload، تعویض کل workspace یا از بین رفتن اسکرول/فوکس**. `public/assets/modules/manage-bookings/js/manage-bookings.js` برای همین سیاست حفظ شده است. CSS/JS اختصاصی تنها زیر `public/assets/modules/<module>/{css,js}`؛ common واقعی زیر `public/assets/shared/{css,js}`. استثنای ناوبری واقعی، چاپ، دانلود و PSP باید مشخص و تست‌شده باشد.
- **مانده و معیار پذیرش:** M15-A03/A05/A06/A07/A08، بازبینی مستقل ۷۳ فایل Legacy، آزمون تمام دکمه‌ها در مرورگر واقعی (Issue #33)، معماری (Issue #68)، ۵ مورد P0، ۱۲ مورد P1 و ۴ مورد P2 همچنان تکمیل نشده‌اند. تا تکمیل معیارهای پذیرفته‌شده، **M15=۴۴٪ تخمینی** و **کل=۴۸٪ تخمینی** ثابت هستند؛ این مقادیر نتیجه تست نیستند.
- **ایمنی ادغام:** در این برش Migration پایگاه داده وجود ندارد. ادغام تنها پس از موفقیت تست‌های Push و PR روی SHA نهایی مجاز است. وضعیت فعلی پیش از CI «در انتظار تأیید» است.


## ۱۶ دسامبر ۲۰۲۶ — M15/M14: حذف کنترلر Legacy گزارش
- انجام‌شده در شاخه: `src/controllers/reports.php` حذف؛ دریافت و آماده‌سازی گزارش از مسیر PSR-4 `ReportsController` انجام می‌شود. `reportScope` به `src/repositories/reports.php` انتقال یافت و Bootstrap وابستگی‌های گزارش را مستقیم بار می‌کند. کنترل نقش/سازمان و دوره معتبر، مسیر کامل CSV و داده‌های پنل HTML و `data-ajax-region` حفظ شده‌اند.
- تست‌ها: `tests/route-controller-contracts.php`، `tests/ajax-reports.cjs`، `tests/module-ownership.cjs`، `tests/report-finance.php` و `tests/manual-receipt-report.php` با مالک جدید هماهنگ شدند؛ نتیجه CI همین PR باید روی SHA نهایی تأیید شود.
- موجودی این برش: **۲۲۱ PHP**، **۳۶ CSS/JS**، **۲۵۷ مدخل مالکیت**، **۷۴ migration-review**. این کاهش به معنی رفع ۷۴ باگ یا پذیرش کامل معماری نیست. پروژه **۴۸٪** و M15 **۴۴٪** تخمینی باقی می‌مانند؛ پنج P0، دوازده P1، چهار P2، Issue #33 و #68 بازند.
- **الزام بدون رفرش:** همه عملیات و فیلترهای محلی AJAX روی region مرتبط و داده‌های وابسته، بدون تعویض Document؛ CSV/دانلود مسیر مجاز مستقل دارد. JS/CSS اختصاصی زیر `public/assets/modules/<module>/{css,js}` می‌ماند. هیچ migration یا تغییر داده/پرداخت در این PR وجود ندارد.


## ۱۵ دسامبر ۲۰۲۶ — M15/M05: حذف واسط رزرو عمومی

**انجام‌شده:** `src/pages/book.php` حذف و منطق مستقیم در `BookController` مالک M05 مستقر شد. ترتیب `findOrg`، `organizationAcceptsBookings`، اصلاح تاریخ نامعتبر، `availableSlots`، پروفایل و شبکه‌های اجتماعی، `BookingPrice::calculate`، سیاست پرداخت، `requiresServiceSelection`، خدمت و انتخاب منابع، `currentUser` و View حفظ شد. تست `tests/book-controller-contracts.php` در CI از غیرفعال‌بودن tenant/عدم query قبل از اعتبارسنجی و GET-only بودن پشتیبانی می‌کند. Playwright یک سناریوی جدید برای duplicate `booking-slots` بدون تعویض DOM یا history دارد. JS/CSS و schema هیچ تغییری نکرده‌اند.

**موجودی برش:** **۲۲۲ PHP، ۳۶ CSS/JS، ۲۵۸ مالکیت** (۷۳ namespaced، ۳۶ modular، ۷۴ supported، **۷۵ migration-review**). در جریان: legacy→PSR-4، DI، کاهش فایل‌های سنگین و همه‌کلیک‌ها no-reload. باز: A01–A08، Issue #33، ۵ P0، ۱۲ P1، ۴ P2. M15=۴۴٪، کل≈۴۸٪ تخمینی.



## برش جاری M15/M05 — حذف واسط داشبورد و جداسازی قرارداد مشتری/مدیرکل (۱۵ دسامبر ۲۰۲۶)

`src/pages/dashboard.php` حذف شد و جریان GET مستقیم به `src/Application/Controller/DashboardController.php` منتقل گردید. احراز `requireUser()` پیش از دریافت داده‌ها، دامنه کاربر در `customerBookings/customerQueuePositions/customerPaymentHistory`، فهرست مجموعه‌های مدیریتی و پذیرش، گزارش اشتراک و شاخه ویژه مدیرکل با `systemDashboardMetrics()` حفظ شد. Viewهای `src/views/dashboard.php` و `system-dashboard.php` تغییری نکردند؛ برای مشتری دو `data-ajax-region` با نام‌های `customer-bookings` و `customer-payments` پابرجاست. `public/assets/modules/dashboard/js/dashboard.js` همان روال احراز response و به‌روزرسانی اتمیک پنل‌های مرتبط بدون رفرش document را استفاده می‌کند.

`tests/dashboard-controller-contracts.php` با repository واقعی و query stub در CI اضافه شده است: دسترسی نقش/tenant، GET مشتری و مدیرکل، نبود view مشتری برای مدیرکل و منع query قبل از احراز را می‌سنجد. `tests/ajax-customer.cjs`، `tests/architecture.php` و `tests/module-ownership.cjs` با مسیر PSR-4 هماهنگ شدند. هیچ migration یا تغییر CSS/JS انجام نشد.

**Inventory این برش:** **۲۲۳** فایل PHP در `src`، **۳۶** CSS/JS، **۲۵۹** مدخل مالکیت (۷۳ namespaced، ۳۶ modular، ۷۴ supported، **۷۶ migration-review**). M15 **۴۴٪** تخمینی؛ کل حدود **۴۸٪** تخمینی؛ ۵ P0 + ۱۲ P1 + ۴ P2 و Issue #33 و A01–A08 باز هستند. تأیید CI و ادغام فقط بر اساس SHA نهایی صورت گیرد.



## برش جاری M15 — لغو نوبت مشتری بدون واسط Legacy (۱۵ دسامبر ۲۰۲۶)

`src/pages/cancel.php` حذف و منطق آن مستقیم به کنترلر PSR-4 با مالک M05 یعنی `src/Application/Controller/CancelController.php` منتقل شد. الزام POST، احراز کاربر، CSRF، rate-limit، پاس‌دادن `booking_id` همراه شناسه مشتری به سرویس تراکنشی لغو، flash و redirect به dashboard حفظ شده‌اند. فرم‌های داشبورد و `public/assets/modules/dashboard/js/dashboard.js` تغییر نکرده‌اند؛ لایه AJAX فعلی کماکان فقط `customer-bookings` و `customer-payments` را پس از ثبت لغو به‌روزرسانی می‌کند؛ full-page reload برای عملیات محلی مجاز نیست. `tests/cancel-controller-contracts.php` به CI افزوده و `tests/ajax-customer.cjs` و `tests/module-ownership.cjs` به کنترلر مستقیم متصل شدند.

**Inventory این برش:** **۲۲۴** PHP در `src` (۷۳ PSR-4)، **۳۶** CSS/JS ماژولی یا مشترک، **۲۶۰** مدخل مالکیت (۷۳ namespaced، ۳۶ modular، ۷۴ supported، **۷۷ migration-review**). DB Migration/Schema در این برش لازم نبود؛ تغییر مالی واقعی انجام نشده است. M15 همچنان **۴۴٪** تخمینی و کل **۴۸٪** تخمینی؛ ۵ P0 + ۱۲ P1 + ۴ P2 و Issue #33 و معیارهای پذیرش A01–A08 باز هستند. تأیید CI و merge باید با SHA نهایی صورت گیرد.



## برش جاری M15 — کنترلر مستقیم حساب/کاربران و راه‌اندازی مطمئن AJAX کاربران (۱۵ دسامبر ۲۰۲۶)

این بخش نسبت به snapshotهای پایین‌تر جدیدتر است. منطق `src/pages/account.php` و `src/pages/users.php` بی‌واسطه به `src/Application/Controller/AccountController.php` (M02) و `UsersController.php` (M01) منتقل و دو فایل route-adapter حذف شدند. دریافت GET، محافظت CSRF تغییر رمز، rate-limit، تطبیق رمز فعلی، بررسی طول رمز، compare-and-swap تغییر رمز، تجدید نشست، ابطال CSRF، ممیزی و redirectها حفظ شده‌اند. مدیریت کاربران همچنان superadmin-only بوده و تغییر حساب مدیرکل ممنوع است؛ Repository تغییر وضعیت همچنان `session_version` را افزایش می‌دهد.

`public/assets/modules/users/js/users.js` اکنون هم هنگام `DOMContentLoaded` و هم هنگام بارگذاری بعد از آماده‌شدن سند، AJAX را فعال می‌کند. تست مستقل `tests/account-users-controllers.php` به CI افزوده شده و `tests/browser/users-partial.spec.cjs` با دو سناریوی جدید، حفظ Document، جایگزینی تنها `user-directory`، page offset، POST ناموفق بدون retry و عدم تعویض نواحی نامرتبط را می‌سنجد. تست‌های معماری/مالکیت/AJAX نیز به مسیر PSR-4 منتقل شده‌اند. هیچ Migration، تغییر Schema، تغییر مالی یا تغییر مسیر CSS/JS انجام نشد.

**Inventory پیشنهادی این برش:** **۲۲۵** PHP زیر `src` (۷۳ PSR-4)، **۳۶** CSS/JS زیر دارایی‌های scoped، **۲۶۱** ورودی مالکیت: ۷۳ namespaced، ۳۶ modular، ۷۴ supported، **۷۸ migration-review**. معیارهای M15-A01 تا M15-A08 و Issue #33 هنوز بازند. M15=۴۴٪ تخمینی؛ پروژه≈۴۸٪ تخمینی؛ ۵ P0 + ۱۲ P1 + ۴ P2 باقی‌اند. نتیجه واقعی CI و merge بعد از وقوع جداگانه بررسی می‌شود.



## برش جاری M15 — حذف چهار Route Adapter و تثبیت کنترلرهای PSR-4 (۱۵ دسامبر ۲۰۲۶)

این بخش نسبت به baselineهای پایین‌تر جدیدتر است. چهار واسط **`src/pages/{home,logout,reports,manage-bookings}.php`** حذف شدند. `HomeController` اکنون مستقیماً دایرکتوری عمومی را از repository به view موجود می‌سپارد؛ `LogoutController` الزام POST و پاک‌سازی نشست/تجدید session ID را انجام می‌دهد؛ `ReportsController` و `ManageBookingsController` مسیرهای تابعی فعلی را با همان org به‌صورت مستقیم فراخوانی می‌کنند. Router، Middleware CSRF، URLها و قرارداد `data-ajax-region` تغییر نکرده‌اند. تست جدید **`tests/route-controller-contracts.php`** در workflow CI، خروجی home، اعتبارسنجی روش logout و مجوز GET/POST Router، org scope و حفظ session را مستقل از بانک و شبکه کنترل می‌کند. `tests/module-ownership.cjs` احیای چهار واسط و تداخل مالکیت را ممنوع می‌کند.

**Inventory جدید:** `src` شامل **۲۲۷ فایل PHP** (۷۳ PSR-4، ۱۵۴ خارج Application) و **۳۶ CSS/JS**؛ `docs/M15_FILE_OWNERSHIP.json` شامل **۲۶۳ ورودی** (۷۳ namespaced، ۳۶ modular، ۷۴ supported، **۸۰ migration-review**). M15 **۴۴٪ تخمینی**، کل حدود **۴۸٪ تخمینی**، بدون اعلام پذیرش کامل A01–A08. هنوز ۵ P0 + ۱۲ P1 + ۴ P2 و Issue #33 باز هستند. هیچ Migration، تغییر Schema، تغییر مالی، CSS/JS یا UX در این برش وجود ندارد. کلیک/فرم/فیلترهای محلی باید **بدون رفرش کامل و فقط با AJAX برای پنل مرتبط** بمانند؛ CSS/JS اختصاصی باید `public/assets/modules/<module>/{css,js}` باشد. مرز پذیرش، CI کامل روی SHA نهایی و بررسی `main` بعد از Merge است.



## برش جاری M15 — ادغام مسیرهای OTP و بازیابی در کنترلرهای PSR-4 (۱۵ دسامبر ۲۰۲۶)

بخش‌های جدید این سند نسبت به baselineهای پایین‌تر جدیدتر هستند. `OtpController` و `ResetController` اکنون خودشان منطق پاسخ GET/POST و نمایش fragment را اجرا می‌کنند؛ واسط‌های `src/controllers/{identity-bootstrap,otp,reset}.php` و `src/pages/{otp,reset}.php` حذف شده‌اند. تنها سرویس عمومی موردنیاز `src/services/otp.php` از `src/bootstrap.php` فراخوانی می‌شود. `tests/identity-controllers.php` بدون بانک و پیامک، جریان GET، CAPTCHA، ورودی نامعتبر، ارسال کد، محدودسازی عملیات و مراحل بازیابی را می‌سنجد؛ `tests/ajax-identity.cjs` و `tests/module-ownership.cjs` مسیرهای جدید را enforce می‌کنند.

**مالکیت به‌روز:** ۲۳۱ PHP در `src` (۷۳ namespaced)، ۳۶ CSS/JS تحت asset، ۲۶۷ ورودی: ۷۳ namespaced، ۳۶ modular، ۷۴ supported، **۸۴ migration-review**. معیارهای M15-A03/A05/A07 همچنان **جزئی** و پذیرش نهایی A01–A08 باز است. پیشرفت تخمینی M15=۴۴٪، کل=۴۸٪ بدون افزایش غیرمستند. پنج P0، دوازده P1، چهار P2 و Issue #33 باز می‌مانند. هیچ Migration، تغییر قیمت/بانک یا تغییر منطق CSS/JS صورت نگرفته است؛ JS اختصاصی OTP و بازیابی بدون تغییر محتوا از `shared/js/identity-forms.js` به `modules/identity/js/identity.js` منتقل و مالک آن M02 شده است. تمام عملیات محلی همچنان **AJAX بدون رفرش کامل صفحه** و دارایی‌های اختصاصی در `public/assets/modules/<module>/{css,js}` الزامی‌اند. نتیجه CI و Merge این برش باید با SHA مستقل تأیید شود.



## وضعیت جاری M15 — حذف دو ورودی Legacy و تثبیت مسیرهای Core (۱۵ دسامبر ۲۰۲۶)

**این بخش نسبت به اعداد قدیمی‌تر همین سند جدیدتر است؛ اعداد بخش‌های تاریخی زیر فقط baseline مراحل قبل‌اند.** در برش جاری، همه ۱۳ فرمان CLI و ۲۶ تست PHP دارای وابستگی به `src/core.php` به `src/core/init.php` منتقل شدند؛ فایل wrapper `src/core.php` حذف شد. Route allowlist بدون تغییر معنایی از `src/routes.php` به `src/core/routes.php` منتقل و `public/index.php`، `tests/ajax-auth.cjs`، `tests/module-ownership.cjs` اصلاح شدند. فقط `src/autoload.php` و `src/bootstrap.php` در ریشه `src` می‌مانند.

**آمار پس از تغییر:** ۲۳۶ فایل PHP در `src` (۷۳ namespaced، ۱۶۳ بیرون از Application)، ۳۶ دارایی CSS/JS در assetهای ماژولی یا مشترک، **۲۷۲ ورودی مالکیت**: ۷۳ namespaced، ۳۶ modular، ۷۴ supported، **۸۹ migration-review**. این ۸۹ مورد الزاماً باگ نیستند و برای انتقال امن باید فراخوانی‌ها و dependencyها بررسی شوند. M15 همچنان **۴۴٪ تخمینی / ۵۶٪ باقی** و کل پروژه حدود **۴۸٪ تخمینی / ۵۲٪ باقی**؛ شواهد پذیرش نهایی A01–A08 هنوز کامل نیست. این تغییر بدون Migration دیتابیس و بدون تغییر UI/JS/CSS است. الزام سراسری همه کلیک‌ها و عملیات محلی: **AJAX فقط روی پنل مرتبط و وابسته، بدون reload کامل**؛ دانلود/ناوبری واقعی استثناست و باید تست شود. محل CSS/JS هر ماژول `public/assets/modules/<module>/{css,js}` است. **۵ P0، ۱۲ P1، ۴ P2 و Issue #33 همچنان بازند.** موفقیت CI، PR و ادغام باید بر پایه شواهد GitHub مستقل تأیید شود.


> وضعیت: **در حال تکمیل / پذیرش باز**. مبنا: شاخه `main` با SHA `6b5950507833022edb8e79297b6f30d3d40b3600`، ممیزی ۱۵ دسامبر ۲۰۲۶. این سند وضعیت فعلی را توضیح می‌دهد و نتیجه CI/ادغام این PR باید به‌طور جداگانه بررسی شود. معیار `M15` را تا پایان همه موارد زیر ۱۰۰٪ معرفی نکنید.

## سیاست جدید: یک ماژول تا بسته‌شدن معیارها

**ماژول فعال: M15**. توسعه عادی روی M01–M14 و M16–M21 تا تکمیل معیارهای پذیرش M15 آغاز نمی‌شود؛ فقط رفع اضطراری امنیتی/خرابی سراسری با ذکر دلیل و ثبت تست مجاز است. بعد از تأیید کامل و ادغام M15، ماژول بعدی M01 است. «کد موجود» یا «CI سبز» به‌تنهایی تکمیل ماژول نیست.

هر PR باید کد، تست قابل اجرا، مستندات وضعیت و Changelog، مالک فایل، دلیل تغییر، مشکلات رفع‌شده، معیارهای باز و نتیجه واقعی CI را ارائه کند. PR صرفاً با CI کامل روی آخرین SHA در `main` ادغام می‌شود؛ بدون شواهد کامل پذیرش درصد ۱۰۰ ثبت نمی‌شود.

## خروجی ممیزی و اصلاح واقعی همین تغییر

- کل `src`: **۲۳۶ فایل PHP**؛ `src/Application`: **۷۳ فایل Namespaced/PSR-4**؛ خارج از `src/Application`: **۱۶۳ فایل**. این ۱۶۳ فایل لزوماً زائد نیستند؛ بسیاری از Viewها، Routeها و فایل‌های پشتیبانی فعال‌اند.
- CSS/JS: **۳۶ فایل** زیر `public/assets/modules/<module>/{css,js}` یا `public/assets/shared/{css,js}`.
- `docs/M15_FILE_OWNERSHIP.json`: فهرست صریح **۲۷۲ فایل PHP و دارایی frontend** با Owner (`M01` تا `M21` یا `foundation`)، لایه و وضعیت Lifecycle. شمارش: ۷۳ `namespaced`، ۳۶ `modular`، ۷۳ `supported` و **۹۰ `migration-review`**. این وضعیت‌ها بر اساس محل استقرار هستند و سند تأیید تکمیل کارکرد نیستند.
- فایل مسطح `src/form-helpers.php` با محتوای یکسان به `src/core/form-helpers.php` منتقل شد. `src/bootstrap.php` و `tests/reception-walkin.php` به مسیر جدید اشاره می‌کنند؛ مسیر قبلی حذف شد. تعداد فایل‌های PHP مستقیم زیر `src/` در نخستین برش از ۸ به **۷** کاهش یافته بود.
- سه فایل مسطح دیگر نیز بدون تغییر در نام و رفتار توابع به مسیر متناسب `src/controllers` منتقل شدند: `src/otp.php` → `src/controllers/identity-bootstrap.php`، `src/reports.php` → `src/controllers/reports.php` و `src/manage-bookings.php` → `src/controllers/manage-bookings.php`. مسیرهای `__DIR__`، Bootstrap و سه تست وابسته اصلاح شدند؛ فایل‌های اصلی حذف و manifest مالکیت بازنویسی شد. مجموع فایل‌های مستقیم زیر `src/` اکنون **۴** است (از ۸ اولیه).
- `tests/module-ownership.cjs` در CI فهرست Git، مالکیت، دسته‌بندی، ساختار CSS/JS و وجود/نبود مسیر قدیمی را کنترل می‌کند. `tests/asset-layout.cjs` و تست‌های مرورگر الزام عدم full reload و تغییر محدود به `data-ajax-region` را نگه می‌دارند. هیچ Migration دیتابیس در این PR وجود ندارد.

## معیارهای پذیرش M15 (Definition of Done)

| شناسه | معیار | وضعیت | شاهد/مانع |
|---|---|---|---|
| M15-A01 | مالک مشخص برای همه PHP و CSS/JS با تست fail-closed در CI | پیاده‌سازی؛ منتظر CI | `docs/M15_FILE_OWNERSHIP.json`، `tests/module-ownership.cjs` |
| M15-A02 | ساختار استاندارد و قابل‌ردیابی برای CSS/JS و shared واقعی | موجود؛ پذیرش سراسری باز | `tests/asset-layout.cjs`؛ بررسی وابستگی‌های shared |
| M15-A03 | حذف wrapperهای Legacy بدون شکستن قرارداد Route/Autoload | در حال تکمیل | wrapper `src/core.php` حذف؛ ۸۹ فایل در `migration-review` و سایر وابستگی‌ها باز |
| M15-A04 | انتقال تمام فایل‌های مسطح غیرضروری به پوشه مسئول | بخشی انجام‌شده | فقط ۲ فایل مجاز در ریشه `src`: autoload.php و bootstrap.php؛ بقیه فایل‌های Legacy و کنترل مالکیت نیازمند بررسی |
| M15-A05 | قرارداد namespace/autoload و تزریق وابستگی به جای require پراکنده | باز | `src/Application` و `src/{services,repositories,pages}` فعال کنار یکدیگر |
| M15-A06 | تجزیه فایل‌های بزرگ، کاهش تکرار کد و انطباق سبکی/PSR-12 | باز | بازبینی مستقل و تست رگرسیون برای هر برش |
| M15-A07 | آزمون معماری، رفتار AJAX بدون رفرش، نقش/tenant، امنیت و مسیرهای اصلی | بخشی انجام‌شده | آزمون مرورگر کامل و ممیزی نفوذ هنوز وجود ندارد |
| M15-A08 | مستندات نهایی و تأیید همه معیارها با CI موفق روی SHA نهایی | باز | نیازمند شواهد پذیرش تک‌تک موارد و ادغام |

## مسیر مهاجرت بی‌خطر

1. ابتدا فایل‌های `migration-review` بر اساس اهمیت و وابستگی دسته‌بندی شوند؛ `src/views` لزوماً به Namespace PHP منتقل نمی‌شود.
2. هر فایل قدیمی تنها پس از ثبت همه `require`ها/فراخوانی‌های تابع، تعیین Owner و هدف نهایی، آزمون و سازگاری backward-compatible جابه‌جا شود.
3. تست تمام مسیرهای UI و API مرتبط پس از هر برش اجرا شود؛ **کلیک دکمه، فرم، فیلتر، تأیید/لغو و صف فقط پنل مرتبط را با AJAX تغییر دهد**. مستندهای `UI_ASYNC_CONTRACT.fa.md` و Issue #33 برای پذیرش سراسری ملاک‌اند.
4. روی `public/assets/modules/<module>/{css,js}` فقط فایل اختصاصی همان Module و روی `public/assets/shared/{css,js}` فقط وابستگی مشترک قرار گیرد. هر تغییر فایل به `M15_FILE_OWNERSHIP.json` منتقل و با CI تأیید شود.
5. تکمیل و علامت‌زدن تک‌تک معیارهای A01–A08 با SHA/نتیجه CI/بازبینی انسانی، سپس تغییر وضعیت M15 در ماتریس و رفتن سراغ M01.

## وضعیت سایر ماژول‌ها

هیچ‌یک از ۲۱ دامنه به‌طور کامل پذیرش نشده است. ۵ معیار P0، ۱۲ معیار P1 و ۴ معیار P2 باز هستند. درصدهای موجود در `PROJECT_PROGRESS_SCORECARD.fa.md` **تخمینی و دستی** هستند، نه خروجی اندازه‌گیری پذیرش؛ از جمله M15 همچنان **۴۴٪ تخمینی / ۵۶٪ باقی‌مانده** است. نسبت پوشش شواهد تأییدشده در `PROJECT_ACCEPTANCE_EVIDENCE.fa.md` سنجه جداگانه‌ای است؛ افزایش درصد فقط با معیار پذیرفته‌شده و شواهد مجاز است.


## برش بعدی M15 — انتقال Composition Root به پوشه core (۱۵ دسامبر ۲۰۲۶)

- کد راه‌اندازی اصلی از `src/core.php` به `src/core/init.php` منتقل شد. `src/bootstrap.php` مستقیماً مسیر ماژولی را فراخوانی می‌کند؛ `src/core.php` صرفاً یک سازگارکننده با `require_once` برای ۱۳ CLI و تست‌های قدیمی است. ترتیب `autoload`، timezone تهران و وابستگی‌ها بدون تغییر ماند.
- مالکیت `src/core/init.php` به `foundation / core-composition-root / supported` ثبت شد؛ `src/core.php` هنوز `migration-review` است تا بعداً مصرف‌کنندگان CLI بدون شکست مهاجرت کنند. فهرست اکنون ۲۷۳ فایل مالک‌دار و ۹۰ پرونده باز برای بررسی دارد.
- تست‌های `tests/module-ownership.cjs` و `tests/core.php` قرارداد مسیر جدید، عدم تکرار بارگذاری و سازگاری را کنترل می‌کنند. این اصلاح هیچ Migration، تغییر داده، API یا رفتار UI ندارد.
- **الزام بدون رفرش همگانی:** تمام عملیات محلی همچنان با AJAX و فقط `data-ajax-region` مرتبط/وابسته انجام می‌شوند. CSS/JS باید در `public/assets/modules/<module>/{css,js}` باشد. Issue #33 و پذیرش کامل M15 هنوز باز هستند؛ نتیجه CI/ادغام این PR جداگانه بررسی می‌شود.


## اصلاح اجرایی M15 — گارد ارسال AJAX و استثنای دانلود (۱۵ دسامبر ۲۰۲۶)

- کد `public/assets/shared/js/partial-actions.js` اکنون پیش از هر POST در ماژول‌های `manage` و `admin` فهرست مجاز عملیات و پنل‌های وابسته را بررسی می‌کند. عملیات ناشناخته با `preventDefault` و پیام خطا متوقف می‌شود؛ **ارسال کامل فرم و رفرش ناخواسته اتفاق نمی‌افتد**. با غیرفعال بودن JavaScript، fallback معمولی سمت سرور برقرار است.
- فرم‌های GET در صورت درخواست فایل CSV/Excel یا رسید با `blockedQueryKeys` از مسیر AJAX خارج می‌شوند، **پیش از** `preventDefault`؛ دکمهٔ submit حاوی نام/مقدار نیز در تشخیص دانلود لحاظ می‌شود. دانلود معمول مرورگر استثنای مستند قرارداد بدون رفرش است.
- `tests/browser/partial-atomicity.spec.cjs` برای POST ناشناخته و GET دانلود افزوده شد؛ تست‌های `ajax-manage.cjs`، `ajax-admin.cjs` و `ajax-reports.cjs` نیز تقویت شدند. تغییر سرور، Migration یا ساختار دارایی‌ها وجود ندارد.
- **باز:** معیار A07 و Issue #33 تا آزمون همهٔ عملیات همهٔ ماژول‌ها، حفاظت tenant/CSRF و رفتار واقعی در دستگاه‌ها پذیرفته نیستند. درصد M15 همان ۴۴٪ تخمینی؛ ۹۰ پرونده `migration-review` باز است. ثبت CI/ادغام بعد از مشاهده نتیجه واقعی.


## ۱۹ دسامبر ۲۰۲۶ — M15/M06: جداسازی مسیر تغییرات POST مدیریت نوبت

- بلوک بزرگ dispatch درخواست‌های POST از `ManageBookingsController` به کلاس مالک‌دار `ManageBookingsPostController` منتقل شد؛ کنترلر اصلی مسئول مجوز اولیه و خواندن/رندر GET باقی ماند.
- تمام actionهای قبلی شامل ارجاع فردی/گروهی، صدور و اصلاح/بررسی رسید، واردسازی و رسیدگی صورت‌حساب، پذیرش، نقش اپراتور، تخفیف، حساب مقصد، ارسال مجدد SMS و تغییر/لغو نوبت بدون تغییر قرارداد به کلاس جدید منتقل شدند.
- `docs/M15_FILE_OWNERSHIP.json` مالکیت کلاس جدید را به M06 اختصاص می‌دهد؛ تست‌های route/controller و قرارداد مستقل dispatch در CI اضافه شدند.
- هیچ SQL، Migration، schema یا asset مرورگر تغییر نکرده است؛ بنابراین رفتار AJAX موجود و به‌روزرسانی regionهای مدیریت نوبت بدون full reload حفظ می‌شود. پذیرش واقعی همه دکمه‌ها همچنان در Issue #33 باز است.
- این برش بخشی از M15-A06 (تفکیک مسئولیت کنترلر بزرگ) است؛ به معنی پذیرش نهایی M15 یا تکمیل همه ماژول‌ها نیست.


## ۱۹ دسامبر ۲۰۲۶ — M15/M01: جداسازی عملیات POST مدیریت سازمان

- dispatch تمام عملیات POST کنترلر `ManageController` به کلاس مستقل `ManagePostController` منتقل شد؛ احراز دسترسی سازمان و خواندن/رندر GET در کنترلر اصلی باقی ماند.
- سیاست ارجاع، تماس غیبت، تخصص، منابع قابل رزرو، خدمات و تعرفه ارائه‌دهنده، زمان استراحت، نمایشگر و fallback مدیریت سازمان با همان ترتیب و قرارداد قبلی حفظ شدند.
- کلاس جدید در manifest با مالک M01 ثبت شد؛ تست‌های معماری، مالکیت، AJAX و قرارداد مستقل POST برای آن به‌روزرسانی شدند.
- هیچ SQL، Migration، schema یا asset فرانت‌اند تغییر نکرد؛ تعاملات محلی و قرارداد بدون full-page reload دست‌نخورده باقی ماندند. پذیرش واقعی همه دکمه‌ها همچنان در Issue #33 باز است.
- این برش دوم در M15-A06 است و پذیرش نهایی M15 محسوب نمی‌شود.


## ۱۹ دسامبر ۲۰۲۶ — M15/M01: جداسازی عملیات POST مدیریت کل سایت

- تمام عملیات POST کنترلر `AdminController` به `AdminPostController` منتقل شد؛ `superadmin()` همچنان در کنترلر اصلی و پیش از dispatch اجرا می‌شود.
- کنترل CSRF، rate-limit، allowlist عملیات، اعتبارسنجی ورودی، فراخوانی سرویس‌های سازمان/مدیر/اشتراک/استرداد و redirectهای موجود در handler مستقل باقی مانده‌اند.
- مسیرهای GET، رسید پرداخت/استرداد و export مالی در کنترلر اصلی باقی ماندند؛ هیچ منطق GET یا دسترسی رسید/گزارش جابه‌جا نشد.
- مالکیت PSR-4 جدید در manifest ثبت شد و تست‌های architecture، module ownership، AJAX و قرارداد مستقل POST به‌روز شدند.
- هیچ schema، migration، CSS یا JS تغییر نکرده است؛ قرارداد partial AJAX و ناحیه‌های admin بدون full reload حفظ شدند. پذیرش واقعی همه تعاملات همچنان Issue #33 است.
- این برش سوم M15-A06 است و به معنی پذیرش نهایی M15 یا تکمیل ماژول M01 نیست.


## ۱۹ دسامبر ۲۰۲۶ — M06/M15: تزریق وابستگی به عملیات POST مدیریت نوبت (PR #167)

- همان `Database` ساخته‌شده در Composition Root اکنون از `ManageBookingsController` به `ManageBookingsPostController` تزریق می‌شود؛ عملیات POST دیگر اتصال مستقلی با `db()` ایجاد نمی‌کند.
- همه وابستگی‌های عملیات POST شامل `ProviderAssignmentService`، `IssuedReceiptService`، `ReceptionOperatorRoleService`، سرویس‌های صورت‌حساب/مغایرت/بررسی و اصلاح دریافت، تخفیف، مدیریت حساب، `ReceptionService`، `BookingNotificationsRepository` و `BookingMutationService` از همان Database استفاده می‌کنند.
- تست‌های route، POST contract، architecture و module ownership نبود اتصال پنهان و حفظ تمام actionها را enforce می‌کنند. یک assertion معماری قدیمی که به static factory وابسته بود، به constructor injection تغییر یافت.
- CI روی head نهایی PR #167: push `50477328251` و pull_request `50477331985`؛ post-merge main CI `50477470322` هر چهار job را گذراند. Merge SHA `aa61071d738a8334af0ee822ed155412f3db43f5`.
- M15-T01 از ۷٪ به ۸٪ رسید. بدون migration/schema و بدون تغییر CSS/JS؛ CSRF، authorization، rate-limit، tenant scope، تراکنش‌ها و AJAX موجود حفظ شدند.
- این تغییر بخشی از A05 (تزریق وابستگی) و A06 (تفکیک مسئولیت) است؛ M15 هنوز پذیرفته نشده و Issue #33 برای پذیرش واقعی تمام کلیک‌ها باز می‌ماند.


## ۱۹ دسامبر ۲۰۲۶ — M01/M15: تزریق Database مشترک به عملیات POST (PR #169)

- `ManageController` نمونه `Database` ساخته‌شده در `ControllerFactory` را به `ManagePostController` منتقل می‌کند. تمام سرویس‌های mutation ماژول M01/M03/M04/M13 و `OrganizationManagementService` از همان اتصال استفاده می‌کنند.
- `IntegrationSettingsService` و `OrganizationManagementService` به repositoryهای تزریق‌شده بازآرایی شدند؛ ساخت اتصال مستقل و `fromCurrentConnection()` از POST handler حذف شد.
- تست‌های route، POST contract، architecture، module ownership و AJAX به‌روز شدند. CI push `50479838143`، PR `50479842445` و post-merge `50479995785` سبز؛ merge SHA `bfcae069b4495fcbbfdc8beb21efab839fd25b44`.

## ۱۹ دسامبر ۲۰۲۶ — M01/M15: تزریق Database مشترک به read model (PR #171)

- همه queryهای `ManageController` با همان `Database` اجرا می‌شوند؛ هیچ `fromCurrentConnection()`، `db()` یا connection helper در کنترلر باقی نمانده است.
- repositoryهای تخصص، نمایشگر صف، زمان استراحت و اطلاعات سازمان در طول request reuse شدند؛ قرارداد خروجی view و scope tenant تغییر نکرد.
- تست‌های `ajax-manage.cjs`، `module-ownership.cjs` و `architecture.php` مرز جدید را enforce می‌کنند. CI push `50480365966`، PR `50480403294` و post-merge main `50480579013` هر چهار job را گذراندند؛ merge SHA `ab08a1a9ac16129b78d2aa4fd348800583091f9e`.
- M15-T01 از ۸٪ به ۱۰٪ رسید. این دو PR M01 را از نظر اتصال GET/POST یکپارچه کردند؛ M15 کل پروژه هنوز پذیرش نهایی ندارد.


## ۱۹ دسامبر ۲۰۲۶ — M01/M15: تزریق Database مشترک به مدیریت سایت (PR #173)

- مسیر admin در `ControllerFactory` یک Database می‌سازد و به هر دو کنترلر read و POST تزریق می‌کند.
- `SubscriptionRecordsRepository`، `SubscriptionAdministrationService`، `OrganizationDirectoryRepository` و `SiteAdministrationService` به‌همراه `AdministrationRepository` از همان اتصال استفاده می‌کنند؛ هیچ `fromCurrentConnection()` یا `db()` در AdminController/AdminPostController باقی نمانده است.
- تست‌های admin POST، architecture، module ownership و AJAX به‌روز شدند. CI push `50481943237`، PR `50482030411` و post-merge `50482196213` هر چهار job را گذراندند؛ merge SHA `a7368a99a2393358b233c87e000540aace81fe95`.
- M15-T01 از ۱۰٪ به ۱۱٪ رسید؛ این کار M01 را از نظر Composition Root و تزریق Database به مسیرهای مدیریت تکمیل‌تر می‌کند، اما M15 کل پروژه هنوز پذیرفته نشده است.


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


## ۲۱ دسامبر ۲۰۲۶ — M05/M15: اشتراک اتصال داشبورد در احراز هویت و فهرست واحدها
- `DashboardController` همان `Database` ساخته‌شده در composition root را به `requireUser`، `managingOrgs` و `operatorOrganizations` تزریق می‌کند؛ مسیر داشبورد دیگر برای این سه خواندن به factory اتصال پنهان fallback نمی‌کند.
- تست `tests/dashboard-controller-contracts.php` هویت یکسان شیء Database را برای کاربر عادی و مدیرکل کنترل می‌کند و تعداد اتصال PDO هر درخواست را یک نگه می‌دارد. `tests/architecture.php` نیز wiring صریح را enforce می‌کند.
- کوئری‌ها، tenant scope، نقش‌ها، خروجی داشبورد و regionهای AJAX تغییر نکرده‌اند؛ بدون Migration و بدون تغییر CSS/JS. این برش معماری M15 را تقویت می‌کند اما پذیرش نهایی M05/M15 و Issue #33/#68 را نمی‌بندد.

## ۲۶ دسامبر ۲۰۲۶ — M15-A06: جداسازی کنترل پیش‌نیازهای مالی انتقال بین واحدها (PR #290، در انتظار CI)
- بررسی پرداخت‌های اصلی، واحدهای مالی مرتبط با انتقال‌های قبلی، سابقه استرداد، تعهد استرداد و پرداخت باز از `CrossUnitBookingTransferService` به سرویس مستقل و فقط‌خواندنی `CrossUnitTransferPaymentGuard` منتقل شد.
- سرویس انتقال همچنان مالک تراکنش، رزرو ظرفیت مقصد، تغییر نوبت، ایجاد تعهد استرداد، ثبت تاریخچه، اعلان و حسابرسی است؛ قفل‌گذاری و ترتیب بررسی‌ها حفظ شده‌اند.
- تست قرارداد معماری جدید در PHP CI اضافه شد؛ تست MySQL موجود همچنان مسیر انتقال و اختلاف تعرفه/استرداد را پوشش می‌دهد.
- بدون تغییر schema، داده، Migration یا CSS/JS. این برش فقط تفکیک مسئولیت M15-A06 است و درصد پیشرفت را افزایش نمی‌دهد.
- PR #290 با merge SHA `66b9d3b26af254dfea4c1f602358967006d9dc1e` ادغام شد. Push CI `51896196838`، PR CI `51896200268` و post-merge main CI `51896422111` هر چهار job موفق؛ progress sync `51896422094` نیز موفق است. Issue #68 و Issue #33 همچنان باز هستند.
