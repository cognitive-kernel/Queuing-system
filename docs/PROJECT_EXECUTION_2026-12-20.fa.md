## M02/M15 — اتصال تنبل دیتابیس ورود، ثبت‌نام و بازیابی رمز (PR #223، ادغام‌شده)

- PR #223 با merge SHA `61f8ab052a5351e150122406c1401e6ee28c0358` در main ادغام شد.
- `AuthController` و `ResetController` factory تنبل Database از `ControllerFactory` دریافت می‌کنند؛ مسیر `fromCurrentConnection()` از هر دو کنترلر حذف شد.
- ورود پس از CAPTCHA و rate-limit حساب؛ ثبت‌نام پس از اعتبارسنجی نام/موبایل/رمز و OTP؛ بازیابی رمز پس از CAPTCHA، allowlist عملیات، اعتبارسنجی موبایل/رمز و OTP به Database دسترسی پیدا می‌کند.
- GET ورود/ثبت‌نام و مسیر ارسال OTP در reset factory را فراخوانی نمی‌کنند؛ تست auth تعداد PDOهای ساخته‌شده را برای GET و ورودی/OTP نامعتبر بررسی می‌کند.
- تست‌های `auth-controller-contracts.php`، `identity-controllers.php`، `architecture.php`، `module-ownership.cjs`، `ajax-auth.cjs` و `ajax-identity.cjs` موفق‌اند. CI شاخه PR run `50635327160` هر چهار job موفق؛ Browser E2E برابر **۸۱/۸۱**.
- بدون migration/schema، بدون تغییر CSS/JS و بدون تغییر قراردادهای AJAX.

---

## M05/M15 — اتصال مشترک دیتابیس رزرو و Payment Hold (PR #220، ادغام‌شده)

- PR #220 با merge SHA `484d7b85b73433133483b78084254f31d0658368` در main ادغام شد.
- `ReserveController` یک factory تنبل Database دریافت می‌کند؛ factory پس از POST/auth/rate-limit/CAPTCHA/phone/selection/date validation اجرا می‌شود.
- `OrganizationDirectoryRepository`، `BookingPricePolicyRepository`، `BookingRepository`، `PaymentIntentRepository`، `IntegrationPolicyRepository`، `PaymentHoldService`، `PaymentCheckoutService` و `BookingService` از همان Database استفاده می‌کنند؛ اتصال‌های تکراری و `fromCurrentConnection()` از مسیر کنترلر حذف شدند.
- اعتبارسنجی انتخاب خدمت/ارائه‌دهنده/منبع، قیمت server-side، اعتبار سازمان، paid hold، callback امن، منع hold پولی در AJAX، رزرو رایگان و پاسخ JSON محدود حفظ شدند.
- CI شاخه PR run `50634272117` هر چهار job موفق؛ Browser E2E برابر **۸۱/۸۱**. CI پس از merge روی main run `50634437928` در حال تکمیل است.
- بدون migration/schema، بدون تغییر CSS/JS و بدون تغییر قراردادهای AJAX.

---

## M02/M05/M15 — اتصال تنبل حساب و لغو نوبت (PR #217، ادغام‌شده)

- PR #217 با merge SHA `1c0f5aee03b1a0b1c72b4c0ef8d1311ecc22d948` در main ادغام شد.
- `AccountController` اکنون factory تنبل دریافت می‌کند؛ پس از احراز کاربر، CSRF و rate limit در POST اتصال ساخته می‌شود؛ GET حساب هیچ اتصال دیتابیسی باز نمی‌کند.
- `CancelController` نیز factory تنبل دریافت می‌کند؛ ساخت Database فقط پس از بررسی POST، احراز کاربر، CSRF و rate limit انجام می‌شود. همان نمونه به `BookingRepository` و `BookingMutationService` داده می‌شود و نوع خروجی factory کنترل می‌شود.
- تست‌های `account-users-controllers.php`، `cancel-controller-contracts.php`، `architecture.php` و `module-ownership.cjs` موفق‌اند؛ ترتیب محافظتی و عدم اتصال پنهان enforce می‌شود.
- CI شاخه PR run `50633144396` هر چهار job را موفق گذراند؛ PHP، Frontend/AJAX/assets، MySQL integration و Browser E2E سبز.
- بدون migration/schema، بدون تغییر CSS/JS و بدون تغییر قراردادهای AJAX.

---

## M14/M15 — اتصال مشترک دیتابیس گزارش‌ها (PR #209، ادغام‌شده)

- PR #209 با merge SHA `f63d6632bf8b9e854117a6f8f06e28dbf470df01` در main ادغام شد.
- `ReportsController` یک factory تنبل Database از `ControllerFactory` دریافت می‌کند؛ اعتبارسنجی بازه و مجوز مدیر/مدیرکل قبل از ساخت wrapper انجام می‌شود.
- گزارش نوبت، پیامک، پرداخت، تاریخچه پرداخت و دریافت دستی در هر درخواست از یک نمونه Database استفاده می‌کنند؛ scope سازمان/واحد فرزند و بازه حداکثر ۳۶۶ روز در Repositoryها حفظ شده‌اند.
- خروجی CSV نوبت دیگر در `ReportCsvExportService` اتصال پنهان ایجاد نمی‌کند؛ PDOStatement از Repository تزریق‌شده دریافت و به‌صورت کامل stream می‌شود. rate limit، BOM، محافظت formula injection و استثنای دانلود از قرارداد AJAX حفظ شده‌اند.
- تست‌های `architecture.php`، `ajax-reports.cjs`، `report-finance.php` و `manual-receipt-report.php` موفق‌اند. CI شاخه PR run `50632119157` هر چهار job را موفق گذراند؛ Browser E2E برابر **۸۱/۸۱**.
- بدون migration/schema، بدون تغییر CSS/JS و بدون تغییر رابط AJAX.

---

## M01/M15 — تزریق Database به Home و Users (PR #207، ادغام‌شده)

- PR #207 با merge SHA `bf7e383fdc6acfecdc850584c24f33b5dc3106ae` در main ادغام شد.
- `HomeController` یک Database از composition root دریافت می‌کند و آن را به `DirectoryRepository` می‌دهد.
- `UsersController` factory تنبل دریافت می‌کند؛ `superadmin()` پیش از ساخت Database اجرا می‌شود، بنابراین درخواست فاقد مجوز هیچ PDOای ایجاد نمی‌کند.
- `fromCurrentConnection()` از هر دو کنترلر حذف شد؛ محدودیت فهرست عمومی، صفحه‌بندی کاربران، جلوگیری از تغییر حساب superadmin، افزایش `session_version`، audit و قرارداد AJAX حفظ شدند.
- تست‌های `architecture.php`، `account-users-controllers.php` و `route-controller-contracts.php` سبز هستند؛ مورد جدید درخواست غیرمجاز را پیش از ساخت اتصال بررسی می‌کند.
- CI شاخه PR run `50631099729` و CI پس از merge روی main run `50631260347` هر چهار job را موفق گذراندند؛ Browser E2E برابر **۸۱/۸۱**.
- Scorecard پس از ثبت شواهد PR #207: پیشرفت کل **49.510٪** و M15 **67.56٪**؛ M15-T01 برابر ۱۵٪ و M15-T02 برابر ۸٪. پذیرش نهایی ۰/۲۱ باقی است.
- بدون migration/schema، بدون تغییر CSS/JS و بدون تغییر رفتار رابط کاربری.

---

## M09/M15 — اتصال مشترک و lazy در کنترلر پذیرش (PR #204، ادغام‌شده)

- PR #204 با merge SHA `08b024142aa2626e8e759799d5c64603f6f01fd8` در main ادغام شد.
- `ReceptionController` اکنون factory تنبل Database را از `ControllerFactory` دریافت می‌کند. ساخت Database فقط پس از احراز نقش و عبور از CSRF و اعتبارسنجی عملیات/شناسه/تاریخ انجام می‌شود؛ در هر درخواست مجاز فقط یک نمونه ساخته می‌شود.
- همان Database به `WalkInBookingService`، `ReceptionService`، `BookingRepository`، `BookingPricePolicyRepository`، `PublicServiceOfferingsRepository`، `ReceptionBookingListRepository`، `DiscountApprovalService` و `ReceptionAccountRepository` داده می‌شود. ساخت اتصال‌های تکراری و `fromCurrentConnection()` از مسیر کنترلر حذف شد.
- rate limit عمومی عملیات پذیرش و rate limit اختصاصی ثبت مراجعه حضوری حفظ شد. نقش‌های پذیرش/مالی، tenant scope، CSRF و منطق صف/تخفیف/دریافت تغییر نکردند.
- تست‌های `reception-controller-contracts.php` و `architecture.php` سبز هستند؛ درخواست نامعتبر یا غیرمجاز پیش از ساخت اتصال متوقف می‌شود و تست معماری بازگشت اتصال پنهان را ممنوع می‌کند.
- CI شاخه PR run `50629835580` و CI پس از merge روی main run `50630039821` هر چهار job را موفق گذراندند؛ Browser E2E برابر **۸۱/۸۱**، MySQL integration و Frontend/AJAX/assets موفق‌اند.
- پس از ثبت شواهد PR #204 در رجیستری و ادغام مستندات PR #205، Scorecard در commit `eb78ef99b664052aa14c07fffbec4d5b941a6b89` به‌صورت خودکار بازتولید شد: پیشرفت کل **49.497٪**، M15 **67.28٪**؛ M15-T01 برابر ۱۴٪ و M15-T02 برابر ۷٪.
- بدون migration/schema، بدون تغییر CSS/JS و بدون تغییر قراردادهای عدم رفرش صفحه.

---

## M12/P1-03 — برآورد تقریبی زمان انتظار مشتری (PR #202، ادغام‌شده)

- PR #202 با merge SHA `a9b33390f57cc48824c06e9f7e01f462b5372874` در main ادغام شد. `CustomerBookingsRepository::queuePositions` میانگین زمان خدمت تکمیل‌شده هر ارائه‌دهنده در ۳۰ روز اخیر را محاسبه می‌کند؛ اگر سابقه واقعی نباشد از مدت بازه رزرو استفاده می‌شود.
- برآورد شامل زمان باقیمانده بلیت‌های called/serving و تعداد نوبت‌های waiting جلوتر است. برای صف بدون ارائه‌دهنده یا بدون مدت قابل اتکا مقدار تخمینی null می‌ماند؛ مقدار نمایشی SLA نیست.
- داشبورد در همان سلول جایگاه صف، برآورد دقیقه را نشان می‌دهد. دکمه refresh فقط `customer-bookings` را با GET جزئی به‌روزرسانی می‌کند؛ سند، پنل پرداخت و DOM نامرتبط حفظ می‌شوند.
- فایل‌های تغییرکرده: `CustomerBookingsRepository.php`، `dashboard.php`، `customer-queue-position.php`، `customer-queue-repository-contracts.php`، `dashboard-controller-contracts.php`، `ajax-customer.cjs`، `customer-partial.spec.cjs` و `PROGRESS_TASKS.json`.
- CI شاخه PR run `50626960515` و CI پس از merge روی main run `50627272529` هر چهار job را موفق گذراندند؛ بازسازی Scorecard run `50627272474` نیز موفق بود. Browser E2E برابر **۸۱/۸۱** و MySQL integration موفق بود.
- M12-T01 و M12-T02 هرکدام از ۰٪ به **۱٪ درحال‌انجام** رسیدند؛ Scorecard پس از merge برابر **49.483٪** شد: ۱/۶۴ تأییدشده، ۷ درحال‌انجام، ۵۶ pending/blocked و ۰/۲۱ پذیرش نهایی. افزایش امتیاز فقط برای این برش محدود ثبت شده است؛ پذیرش نهایی M12 همچنان باز است.
- بدون migration/schema جدید و بدون تغییر CSS/JS. باقی: ظرفیت قابل تنظیم، اولویت/تأخیر، صف بی‌ارائه‌دهنده، چندواحدی، SLA و UAT عملیاتی.

---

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
