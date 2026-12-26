## ۲۶ دسامبر ۲۰۲۶ — M06/M15: تفکیک انتخاب مقصد انتقال بین واحدها (PR #289)
- منطق انتخاب خودکار/دستی زمان، ارائه‌دهنده و منبع فیزیکی از `CrossUnitBookingTransferService` به سرویس مستقل `CrossUnitDestinationSelector` منتقل شد.
- سرویس انتقال همچنان مالک تراکنش، رزرو ظرفیت، تغییر نوبت، تاریخچه انتقال، تعهد استرداد و audit است؛ selector فقط انتخاب و بررسی ظرفیت را انجام می‌دهد.
- الگوریتم و قواعد تجاری تغییر نکردند. تست مرز معماری `tests/cross-unit-selector-contracts.php` به CI افزوده شد و تست MySQL انتقال همچنان اجرا می‌شود.
- CI شاخه push run `51894701496` و CI خود PR run `51894706195` هر چهار job را با موفقیت گذراندند.
- بدون تغییر schema/Migration یا CSS/JS. PR با marker صریح `queue-progress: none` ارسال شد؛ درصد پیشرفت و پذیرش ماژول افزایش داده نمی‌شود.

## M11 — رسید استرداد تأییدشده (۲۲ دسامبر ۲۰۲۶)
- صدور رسید `refund` از دفتر append-only `booking_payment_refunds` فعال شد؛ فقط استردادهایی وارد رسید می‌شوند که به پرداخت دارای `paid_at` و مرجع تأییدشده متصل باشند.
- snapshot شامل مجموع و تعداد استردادها و جزئیات هر ردیف (مرجع پرداخت/استرداد، مبلغ، علت و زمان) است؛ جمع هر پرداخت از مبلغ تأییدشده آن بیشتر نمی‌شود و تغییرات بعدی ledger رسید قبلی را تغییر نمی‌دهد.
- صفحه پذیرش فقط در صورت وجود استرداد تأییدشده گزینه صدور رسید استرداد را نشان می‌دهد. PDF فارسی نیز جمع و جزئیات استرداد را در چهار قطع پشتیبانی‌شده نمایش می‌دهد؛ صفحه عمومی فقط مجموع و تعداد را بدون افشای شناسه‌های تراکنش ارائه می‌کند.
- enum موجود `issued_receipts.receipt_type` از ابتدا `refund` را پشتیبانی می‌کرد؛ Migration جدید لازم نیست. CSS/JS جدیدی ایجاد نشد و عملیات صدور در همان region پذیرش AJAX باقی ماند.
- تست‌های MySQL `tests/issued-receipts.php` و PDF `tests/receipt-pdf.php` برای صدور، مرز tenant، عدم وجود استرداد، snapshot immutable و خروجی PDF به‌روز شدند. درصد پروژه در این PR افزایش داده نمی‌شود؛ پذیرش چاپگر واقعی و رسید تغییر/لغو همچنان باز است.

## ۲۱ دسامبر ۲۰۲۶ — PR #266 در حال بررسی: تزریق صریح Database به workerهای CLI

- حذف IntegrationPolicyRepository::fromCurrentConnection() و OrganizationDirectoryRepository::fromCurrentConnection() پس از بررسی call-siteهای واقعی.
- worker پیامک یک Database مشترک می‌سازد و آن را به BookingRepository و IntegrationPolicyRepository تزریق می‌کند؛ worker اعتبار سازمان نیز Database را صریح به OrganizationDirectoryRepository می‌دهد.
- guard معماری برای جلوگیری از بازگشت factoryهای پنهان به دو worker افزوده شد.
- بدون تغییر منطق ارسال/تلاش مجدد پیامک، SQL اعتبار سازمان، schema/migration یا UI/CSS/JS.
- PR #266 باز است؛ CI push 50772757006 هنوز queued است. این تغییر تا موفقیت چهار job و CI پس از merge تکمیل‌شده محسوب نمی‌شود.

## ۲۱ دسامبر ۲۰۲۶ — M15: حذف ۲۴ factory بی‌مصرف و افزودن scanner
- PR #257 چهار، PR #258 سیزده و PR #259 هفت factory اتصال پنهان بدون call-site را حذف کردند.
- تست `tests/unused-db-factory-contracts.php` به PHP CI اضافه شد؛ در CI تعداد ۱۴ factory باقی‌مانده با call-site واقعی PHP تأیید شدند.
- هر چهار CI push/PR/post-merge برای هر سه بسته موفق شد؛ progress sync نیز موفق بود.
- M15-T01=۲۴٪، M15-T02=۱۶٪، M15=۷۰٫۰۵٪ و پیشرفت کل=۴۹٫۷۲۵٪. پذیرش نهایی ماژول‌ها هنوز ۰/۲۱ است.

## ۲۱ دسامبر ۲۰۲۶ — M15: حذف هفت factory بدون مصرف‌کننده
- scanner خودکار هفت factory دیگر را بدون call-site واقعی PHP تشخیص داد؛ هر هفت factory حذف و در تست معماری محافظت شدند.
- constructorهای دارای Database تزریق‌شده حفظ شدند؛ مسیرهای CLI واقعی تغییر نکردند.
- تست scanner در CI باقی می‌ماند تا factory بلااستفاده جدید وارد main نشود.

## ۲۱ دسامبر ۲۰۲۶ — M15: تست خودکار مصرف‌کننده factoryهای دیتابیس
- تست جدید `tests/unused-db-factory-contracts.php` به PHP CI اضافه شد تا factoryهای بدون call-site واقعی را شناسایی کند.
- comment و string literal در تشخیص مصرف‌کننده نادیده گرفته می‌شوند؛ factoryهای مورد استفاده واقعی حفظ می‌شوند.
- پذیرش نهایی M15 همچنان باز است.

## ۲۱ دسامبر ۲۰۲۶ — M15: حذف ۱۳ factory اتصال بلااستفاده
- پس از جست‌وجوی call-site، ۱۳ factory ایستا از repository/serviceها حذف شدند؛ constructorهای تزریق‌شده بدون تغییر ماندند.
- `tests/architecture.php` بازگشت این factoryها را ممنوع می‌کند.
- بدون migration/schema و بدون تغییر UI/CSS/JS؛ پذیرش نهایی M15 همچنان باز است.

## ۲۱ دسامبر ۲۰۲۶ — M15: حذف چهار factory اتصال بلااستفاده
- سه factory سرویس بدون call-site حذف شدند و factory مخزن پروفایل که فقط از یکی از آن‌ها فراخوانی می‌شد نیز حذف شد.
- تست معماری از بازگشت هر چهار factory جلوگیری می‌کند؛ تست‌های قراردادی موجود رفتارهای واقعی را پوشش می‌دهند.
- هیچ migration/schema یا تغییر UI/CSS/JS انجام نشد. پذیرش نهایی M15 همچنان باز است.



## ۲۱ دسامبر ۲۰۲۶ — M15: حذف شش factory اتصال بلااستفاده (PR #249)
- شش factory بدون call-site حذف شدند و تست معماری از بازگشت آن‌ها جلوگیری می‌کند.
- Push CI `50752232134`، PR CI `50752284284` و post-merge main CI `50752707867` هر چهار job موفق شدند.
- M15-T01 از ۲۰٪ به ۲۱٪ درحال‌انجام رسید؛ این کار هنوز verified نیست.


## ۲۱ دسامبر ۲۰۲۶ — M14/M15: حذف factory اتصال بلااستفاده (PR #247)
- `SystemDashboardRepository::fromCurrentConnection()` که هیچ مصرف‌کننده‌ای نداشت حذف شد.
- تست معماری از ساخت دوباره Database پنهان در این repository جلوگیری می‌کند.
- CI push `50750782878`، PR `50750807371` و post-merge main `50751093814` هر چهار job موفق؛ scorecard `50751093865` موفق.
- `M15-T01` از ۱۹٪ به ۲۰٪ درحال‌انجام رسید؛ پذیرش نهایی M15 باز است.


## ۲۱ دسامبر ۲۰۲۶ — M14/P2-01: تازه‌سازی جزئی آمار داشبورد مدیرکل (PR #244)

- دکمه تازه‌سازی GET در داشبورد مدیرکل فقط region `system-dashboard-metrics` را به‌روزرسانی می‌کند؛ document و پنل‌های نامرتبط ثابت می‌مانند.
- پاسخ ناقص/تکراری و redirect رد می‌شود؛ خطای HTTP مقدار قبلی را حفظ می‌کند.
- تست Playwright و قرارداد ساختاری AJAX اضافه شدند.
- CI push `50748801074`، PR `50748809855` و post-merge main `50749119196` هر چهار job موفق؛ scorecard `50749119257` موفق.
- `M14-T03` از ۰٪ به ۱٪ درحال‌انجام رسید؛ پذیرش سراسری Issue #33 و تکمیل M14 باز است.
## ۲۱ دسامبر ۲۰۲۶ — M10/M16/M15: حسابرسی با Database درخواست (PR #241)

- `audit()` اکنون Database اختیاری دریافت می‌کند و actor lookup و insert حسابرسی را با همان نمونه اجرا می‌کند؛ fallback قبلی برای فراخوانی‌های موجود حفظ شد.
- guardهای tenant و audit در `BankStatementImportService` و `BankStatementDisputeService` به Database تزریق‌شده متصل شدند.
- تست قراردادی جدید در PHP CI اضافه شد.
- Push CI `50745119366`، PR CI `50745126109` و post-merge main CI `50745568750` هر چهار job موفق؛ Scorecard workflow `50745568789` موفق.
- merge SHA: `b5dfe3d9d4c6420ca2e8faddf90b0594821bc221`.
- بدون migration/schema و بدون تغییر UI/CSS/JS. این کار تأیید بانکی واقعی یا استرداد API را تکمیل نمی‌کند.

---

## ۲۱ دسامبر ۲۰۲۶ — M02/M06/M15: اتصال مشترک مدیریت نوبت (PR #238)

- `ManageBookingsController` یک factory تنبل Database دریافت می‌کند و همان نمونه را به authorization، tenant lookup، read/post handlers و محاسبه slotها می‌دهد.
- guardهای reception/finance امکان دریافت Database مشترک را پیدا کردند؛ فراخوانی‌های قدیمی سازگار ماندند.
- Push CI `50743536641`، PR CI `50743544133` و post-merge main CI `50743777412` هر چهار job موفق؛ Scorecard workflow `50743777440` موفق.
- merge SHA: `c70c12677ee53a874ba9edd3317639ce300f64cf`.
- بدون migration/schema و بدون تغییر UI/CSS/JS؛ پذیرش عملیاتی M06 همچنان باز است.

---

## ۲۱ دسامبر ۲۰۲۶ — M01/M02/M15: اشتراک اتصال در احراز هویت و مدیریت (PR #236)

- توابع identity/authorization امکان دریافت Database مشترک را پیدا کردند؛ فراخوانی‌های قدیمی بدون آرگومان سازگار ماندند.
- کنترلرهای admin و manage همان Database را برای احراز هویت، بررسی tenant، findOrg، handlerهای POST و repository/serviceها استفاده می‌کنند.
- اتصال‌های پنهان اضافی `fromCurrentConnection()` در مسیرهای admin/manage حذف شدند.
- Push CI `50741373840`، PR CI `50741379256` و post-merge main CI `50741616618` هر چهار job موفق؛ Scorecard workflow `50741616826` موفق.
- merge SHA: `6bd9a5ea8e91b0e28d1b2fd790e3a18355a546f0`.
- بدون migration/schema و بدون تغییر UI/CSS/JS؛ پذیرش عملیاتی و نهایی ماژول‌ها همچنان باز است.

---

## ۲۱ دسامبر ۲۰۲۶ — M01/M15: اتصال تنبل کنترلرهای مدیریت کل سایت (PR #234)

- `AdminController` و `AdminPostController` از `ControllerFactory` factory تنبل Database دریافت می‌کنند.
- احراز superadmin، CSRF، rate-limit، allowlist و اعتبارسنجی شناسه‌ها پیش از ساخت اتصال اجرا می‌شوند؛ Database هر درخواست reuse می‌شود.
- تست‌های PHP/معماری/مالکیت/AJAX قراردادهای جدید را enforce می‌کنند.
- Push CI `50738755841` و PR CI `50738760985` هر چهار job موفق؛ merge SHA: `4367078bdfaa49240ff91843b5360e3c756a674c`.
- post-merge main CI run `50738983587` در زمان ثبت این یادداشت در حال اجرا بود.
- بدون migration/schema و بدون تغییر UI/CSS/JS؛ پذیرش نهایی M01/M15 و Issue #33/#68 باز هستند.

---

## ۲۱ دسامبر ۲۰۲۶ — M08/M15: اتصال تنبل کنترلرهای شارژ و بازگشت پرداخت (PR #231)

- `TopUpController` و `PaymentReturnController` از `ControllerFactory` factory تنبل Database دریافت می‌کنند.
- guardهای احراز، rate-limit، پیکربندی، callback، booking ID، token و authority قبل از ساخت اتصال حفظ شدند؛ یک نمونه Database در هر درخواست مجاز بین repository/serviceها مشترک است.
- تست معماری wiring و نبود اتصال پنهان را کنترل می‌کند.
- Push CI `50731581728` و PR CI `50731585464` هر چهار job موفق؛ merge SHA: `84133ce250a73f9e0d32f135baf6cbc1012b5002`.
- post-merge main CI run `50736918698` در زمان ثبت این یادداشت هنوز در حال اجرا بود.
- بدون migration/schema و بدون تغییر UI/CSS/JS؛ پذیرش عملیاتی PSP/بانک/refund همچنان باز است.

---

## ۲۱ دسامبر ۲۰۲۶ — M20/M15: اشتراک از Database مشترک درخواست استفاده می‌کند (PR #229)

- `SubscriptionController` و `SubscriptionReturnController` اکنون factory تنبل Database از `ControllerFactory` دریافت می‌کنند.
- `SubscriptionRecordsRepository` و `SubscriptionService` در مسیر تمدید از همان Database استفاده می‌کنند؛ ساخت اتصال مستقل و تکراری حذف شد.
- callback پرداخت فقط پس از اعتبارسنجی token و authority اتصال را می‌سازد.
- تست قراردادی جدید در PHP CI اجرا می‌شود؛ CI push `50729757701` و PR `50729764518` هر چهار job را موفق گذراندند.
- بدون migration/schema و بدون تغییر UI/CSS/JS. پذیرش واقعی PSP/بانک و refund همچنان باز است.

## ۲۰ دسامبر ۲۰۲۶ — M02/M15: اتصال تنبل دیتابیس ورود و بازیابی رمز (PR #223، ادغام‌شده)

- AuthController و ResetController factory تنبل Database دریافت می‌کنند؛ repository فقط بعد از challenge، rate limit و اعتبارسنجی ورودی/OTP ساخته می‌شود.
- مسیرهای `fromCurrentConnection()` از این دو کنترلر حذف شدند؛ session/CSRF/OTP و AJAX حفظ شدند.
- CI PR `50635327160` هر چهار job موفق؛ Browser E2E برابر ۸۱/۸۱.
- بدون migration/schema و بدون تغییر CSS/JS.

---

## ۲۰ دسامبر ۲۰۲۶ — M05/M15: اتصال مشترک دیتابیس رزرو و Payment Hold (PR #220، ادغام‌شده)

- `ReserveController` factory تنبل Database دریافت می‌کند؛ repositoryها، BookingService، PaymentHoldService و PaymentCheckoutService یک نمونه مشترک را استفاده می‌کنند.
- اتصال‌های تکراری و `fromCurrentConnection()` از کنترلر حذف شد؛ رزرو رایگان، مسیر paid hold و قرارداد AJAX حفظ شدند.
- CI PR `50634272117` هر چهار job موفق؛ Browser E2E برابر ۸۱/۸۱.
- بدون migration/schema و بدون تغییر CSS/JS.

---

## ۲۰ دسامبر ۲۰۲۶ — M02/M05/M15: تزریق lazy Database به حساب و لغو نوبت (PR #217، ادغام‌شده)

- AccountController و CancelController دیگر از `fromCurrentConnection()` استفاده نمی‌کنند؛ factory تنبل از composition root دریافت می‌کنند.
- درخواست GET حساب بدون اتصال باقی می‌ماند؛ لغو نوبت اتصال را فقط پس از POST gate، احراز کاربر، CSRF و rate limit باز می‌کند.
- تست‌های PHP/معماری/مالکیت و CI چهارگانه PR #217 موفق شدند.
- بدون migration/schema و بدون تغییر CSS/JS.

---

## ۲۰ دسامبر ۲۰۲۶ — M14/M15: اتصال مشترک دیتابیس گزارش‌ها (PR #209، ادغام‌شده)

- `ReportsController` factory تنبل Database می‌گیرد و تمام Repositoryهای گزارش از یک نمونه مشترک استفاده می‌کنند.
- CSV نوبت PDOStatement تزریق‌شده را stream می‌کند؛ اتصال پنهان `fromCurrentConnection()` از سرویس CSV حذف شد.
- tenant/date guards، rate limit، خروجی کامل، BOM و formula-injection guard حفظ شدند.
- CI PR run `50632119157` هر چهار job موفق؛ Browser E2E برابر ۸۱/۸۱؛ تست‌های مالی و دریافت دستی موفق.
- بدون migration/schema و بدون تغییر CSS/JS.

---

## ۲۰ دسامبر ۲۰۲۶ — M01/M15: تزریق Database به Home و Users (PR #207، ادغام‌شده)

- `HomeController` اکنون Database تزریق‌شده را به DirectoryRepository می‌دهد؛ `UsersController` Database را فقط پس از superadmin authorization می‌سازد.
- تست معماری اتصال‌های پنهان را ممنوع می‌کند؛ تست مستقل ثابت می‌کند درخواست فاقد مجوز پیش از ایجاد PDO رد می‌شود.
- CI شاخه PR `50631099729` و main پس از merge `50631260347` هر چهار job موفق؛ Browser E2E برابر ۸۱/۸۱.
- Scorecard پس از ثبت شواهد PR #207: پیشرفت کل **49.510٪** و M15 **67.56٪**؛ M15-T01 برابر ۱۵٪ و M15-T02 برابر ۸٪.
- بدون migration/schema و بدون تغییر CSS/JS.

---

## ۲۰ دسامبر ۲۰۲۶ — M09/M15: اتصال مشترک دیتابیس در کنترلر پذیرش (PR #204، ادغام‌شده)

- `ReceptionController` یک factory تنبل Database از composition root دریافت می‌کند؛ اتصال تنها پس از مجوز، CSRF و اعتبارسنجی عملیات/شناسه/تاریخ ساخته می‌شود.
- یک نمونه Database در هر درخواست مجاز بین Service و Repositoryهای پذیرش مشترک است؛ ساخت اتصال‌های تکراری و `fromCurrentConnection()` از مسیر کنترلر حذف شد.
- rate limit عمومی و اختصاصی walk-in و تمام کنترل‌های نقش/tenant/CSRF حفظ شدند.
- تست‌های PHP، معماری، MySQL و Browser E2E موفق‌اند؛ CI PR `50629835580` و main پس از merge `50630039821` هر چهار job موفق، Browser E2E برابر ۸۱/۸۱.
- Scorecard پس از ثبت شواهد: پیشرفت مهندسی **49.497٪** و M15 **67.28٪**؛ M15-T01 برابر ۱۴٪ و M15-T02 برابر ۷٪. پذیرش نهایی M15 و Issue #68 باز هستند.
- بدون migration/schema و بدون تغییر CSS/JS.

---

## ۲۰ دسامبر ۲۰۲۶ — M12/P1-03: برآورد تقریبی زمان انتظار صف (PR #202، ادغام‌شده)

- `CustomerBookingsRepository::queuePositions` اکنون میانگین زمان خدمت تکمیل‌شده هر ارائه‌دهنده در ۳۰ روز اخیر را محاسبه می‌کند؛ در نبود داده واقعی، مدت بازه رزرو مبنا قرار می‌گیرد.
- زمان باقیمانده بلیت‌های called/serving و تعداد نوبت‌های waiting جلوتر در برآورد لحاظ می‌شوند. صف بدون ارائه‌دهنده یا بدون مدت معتبر، زمان تخمینی ندارد.
- داشبورد مشتری برآورد را داخل همان `customer-bookings` نشان می‌دهد؛ دکمه به‌روزرسانی صف فقط همین ناحیه را جایگزین می‌کند و سند/پنل پرداخت را reload نمی‌کند.
- تست‌های MySQL، PHP repository/dashboard contracts، Node و Playwright توسعه یافتند. PR #202 با merge SHA `a9b33390f57cc48824c06e9f7e01f462b5372874` در main ادغام شد. CI PR run `50626960515` و CI پس از merge روی main `50627272529` هر چهار job را موفق گذراندند؛ بازسازی Scorecard `50627272474` نیز موفق بود؛ Browser E2E برابر **۸۱/۸۱**.
- بدون migration/schema و بدون تغییر CSS/JS. این برآورد SLA نیست؛ ظرفیت، اولویت، چندواحدی و UAT واقعی همچنان در P1-03 بازند.

---

## ۲۰ دسامبر ۲۰۲۶ — M11: تولید محلی QR رسید (PR #196)

- PR #196 با SHA نهایی شاخه `dce244bc70e89796d20fbbcc3887a23e64132bfe` توسعه یافت؛ کد QR لینک اعتبارسنجی HMAC-SHA256 در مرورگر و داخل ماژول receipt تولید می‌شود. هیچ سرویس بیرونی URL امضاشده را دریافت نمی‌کند.
- کتابخانه `qrcode-generator` با مجوز MIT و اعلان حق نشر در همان فایل ماژول نگهداری شده است؛ لینک متنی اعتبارسنجی نیز به‌عنوان fallback باقی است. CSS در `public/assets/modules/receipt/css/receipt.css` و JavaScript در `public/assets/modules/receipt/js/receipt.js` قرار دارد.
- تست Playwright تولید SVG و چاپ بدون ناوبری را بررسی می‌کند. CI شاخه push run `50608561252` و PR run `50608565832` هر چهار job را موفق گذراندند؛ Browser E2E برابر **۸۱/۸۱ موفق** بود.
- M11-T01 با شواهد PR #194 و PR #196 از ۵٪ به **۱۰٪** رسید. پیشرفت مهندسی پویا **49.453٪** و باقی‌مانده **50.547٪** است؛ ۱/۶۴ تأییدشده، ۵ درحال‌انجام، ۵۸ شروع‌نشده/مسدود و پذیرش نهایی **۰/۲۱** است.
- **باقی:** PDF دانلودی فارسی و پذیرش چاپگر واقعی. این PR هیچ migration/schema دیتابیسی ندارد.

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

## ۱۹ دسامبر ۲۰۲۶ — M05/M15: تزریق Database مشترک به رزرو عمومی (PR #180)

- `BookController`، `findOrg()` و `availableSlots()` از یک Database تزریق‌شده استفاده می‌کنند؛ Repositoryهای سازمان، زمان‌بندی، تقویم، تعطیلات، تعرفه، پروفایل، شبکه‌های اجتماعی، قیمت و خدمات اتصال مشترک را reuse می‌کنند.
- تست‌های PHP و معماری/مالکیت مسیر رزرو عمومی، tenant guard و جلوگیری از اتصال پنهان را بررسی می‌کنند.
- PR #180 با SHA `e487b2935188779a5cc8f4e7cc13421f8ac35243` ادغام شد؛ push `50494973958`، PR `50494979155` و post-merge main `50495138551` هر چهار job موفق شدند.
- M15-T01 از ۱۲٪ به ۱۳٪ رسید؛ پیشرفت پویا 49.279٪ و M15 برابر 66.34٪. بدون migration/schema یا تغییر CSS/JS.

## ۱۹ دسامبر ۲۰۲۶ — M06/M18: پذیرش مرورگری فیلتر مدیریت نوبت (PR #178)

- Playwright مسیر GET فیلتر تاریخ در مدیریت نوبت را بررسی می‌کند؛ فقط چهار ناحیه تاریخ، تقویم، نوبت‌ها و ارجاع گروهی جایگزین می‌شوند و document، مالی و پذیرش ثابت می‌مانند.
- پاسخ 422 نیز بررسی می‌شود؛ هیچ ناحیه‌ای تغییر نمی‌کند و full-page reload رخ نمی‌دهد.
- CI شاخه push `50492724470` و PR `50492735744` هر چهار Job را با موفقیت گذراندند. PR در main با SHA `e1ebb5fda32bfabfecbcbb04ff9321eb2de24df5` ادغام شد.
- CI پس از merge در run `50492932658` هر چهار Job را با موفقیت گذراند و بازسازی scorecard در run `50492932635` نیز موفق شد.
- M18-T03 برای این برش پذیرش ۱٪ پیشرفت ثبت کرد؛ scorecard پویا ۴۹٫۲۷۰٪ پیشرفت کل و ۵۰٫۷۳۰٪ باقی‌مانده را محاسبه می‌کند.
- این فقط یک برش پذیرش است؛ Issue #33 و پذیرش کل برنامه همچنان باز است.

## ۱۹ دسامبر ۲۰۲۶ — M15: حذف factoryهای اتصال دیتابیس بلااستفاده (PR #177)

- سه Service دیگر factory اتصال پنهان ندارند؛ تست معماری از بازگشت این الگو جلوگیری می‌کند.
- PR #177 با SHA `fee6fa7de78a68c7ff2cab11904b27b016992efe` ادغام شد؛ CI پس از merge `50492580766` و scorecard `50492580748` موفق شدند.


## ۱۹ دسامبر ۲۰۲۶ — M15: حذف factoryهای اتصال پنهان بلااستفاده

- factoryهای `fromCurrentConnection()` از `ReminderSettingsService`، `SmsTemplatesService` و `OrganizationManagementService` حذف شدند؛ ساخت اتصال باید در Composition Root انجام شود و Serviceها وابستگی تزریق‌شده دریافت کنند.
- تست معماری این قرارداد را enforce می‌کند؛ بدون تغییر schema، migration یا CSS/JS.
## ۱۹ دسامبر ۲۰۲۶ — M05/M08/M14/M15/M20: تزریق اتصال مشترک به داشبورد (PR #175 — ادغام‌شده)

- DashboardController اکنون یک Database تزریق‌شده را برای خواندن اطلاعات اشتراک، داشبورد مدیرکل، رزرو/صف مشتری و سوابق پرداخت reuse می‌کند.
- CustomerTopUpPresentationService دیگر اتصال جداگانه نمی‌سازد و از Database مسیر داشبورد استفاده می‌کند.
- تست‌های معماری، مالکیت و PDO ایزوله برای یک اتصال در هر درخواست اضافه شدند؛ ساختار CSS/JS و قرارداد AJAX تغییر نکرده است.
- PR #175 در main ادغام شد؛ CI پس از merge (`50487541003`) هر چهار Job را گذراند و scorecard workflow (`50487540977`) موفق شد. بدون migration/schema.
 
## ۱۹ دسامبر ۲۰۲۶ — M06/M15: تزریق Database مشترک به تمام عملیات POST مدیریت نوبت (PR #167)

- `ManageBookingsPostController` همان نمونه `Database` مسیر را دریافت می‌کند؛ تمام Service/Repositoryهای عملیات POST از اتصال مشترک استفاده می‌کنند.
- حذف ساخت اتصال پنهان `new Database(db())` و فراخوانی `fromCurrentConnection()` از POST handler؛ actionها و مرزهای امنیتی قبلی حفظ شدند.
- تست‌های PHP، route، architecture، module ownership، MySQL و Browser E2E سبز؛ push CI `50477328251`، PR CI `50477331985` و post-merge main CI `50477470322`؛ scorecard refresh `50477470309`.
- M15-T01: ۷٪ ← ۸٪؛ پیشرفت کل ۴۹٫۲۳۱٪ و M15 برابر ۶۵٫۴۴٪؛ بدون Migration/schema یا تغییر assetهای CSS/JS.

## ۱۹ دسامبر ۲۰۲۶ — M06/M15: تزریق اتصال مشترک به تمام وابستگی‌های read-side (PR #165)

- `ManageBookingsReadController` دیگر هیچ `fromCurrentConnection()` ندارد؛ چهار Repository/Service باقیمانده همان `Database` تزریق‌شده را دریافت می‌کنند.
- تست‌های PHP، معماری/مالکیت، MySQL و Browser E2E در CI شاخه و پس از merge سبز شدند.
- M15-T01 به ۷٪ رسید؛ scorecard پویا: ۴۹٫۲۲۲٪ کل و ۶۵٫۲۶٪ M15. پذیرش نهایی همچنان ۰/۲۱ است.

## ۱۹ دسامبر ۲۰۲۶ — مستندسازی PR #162 و همگام‌سازی پیشرفت (PR #163)

- مرجع وضعیت جاری، backlog و مسیر M15 به SHA اصلی و CI واقعی به‌روزرسانی شدند.
- رجیستری پیشرفت M15-T01 را با evidence قابل‌ردیابی از PR #162 از ۵٪ به ۶٪ رساند؛ scorecard پویا ۴۹٫۲۱۴٪ کل و ۶۵٫۰۸٪ M15 را نشان می‌دهد.
- این درصد برآورد مهندسی است؛ ۰/۲۱ ماژول پذیرش نهایی دارند و Issueهای #33 و #68 باز هستند.

## ۱۹ دسامبر ۲۰۲۶ — M06/M15: تزریق وابستگی پایگاه‌داده

- PR #162 اتصال `Database` را در `ControllerFactory` ایجاد و از `ManageBookingsController` به `ManageBookingsReadController` تزریق کرد؛ نمونه‌های تکراری wrapper حذف شدند.
- قراردادهای PHP، معماری، route، مالکیت ماژول، MySQL و Browser E2E در CI شاخه و پس از ادغام main موفق شدند.
- هیچ migration یا تغییر CSS/JS لازم نبود؛ ساختار دارایی‌های ماژولی و قرارداد به‌روزرسانی جزئی UI حفظ شد.



- **نمایش هر پیشرفت کوچک:** درصد کل پروژه با دقت سه رقم اعشار منتشر می‌شود؛ آزمون رگرسیون تضمین می‌کند حتی پیشرفت ۱٪ یک کار نیز در شاخص کل قابل مشاهده باشد. درصد ماژول‌ها و ریزکارها همچنان با دقت مستقل خود نمایش داده می‌شوند.


## ۱۹ دسامبر ۲۰۲۶ — پوشش پویا و کامل assetهای JavaScript ماژول‌ها برای منع رفرش صفحه

- آزمون `tests/partial-no-reload-contracts.cjs` دیگر فهرست ثابت ۱۲ ماژول ندارد؛ فهرست را مستقیماً از `docs/M15_FILE_OWNERSHIP.json` می‌خواند.
- هر asset از نوع `module-js-asset` به‌صورت خودکار parse می‌شود و نبود `location.reload()`، مسیر پوشه/نام فایل مطابق ماژول و یکتایی مالکیت بررسی می‌شود. در snapshot فعلی ۱۳ فایل JS ماژولی تحت پوشش قرار می‌گیرند؛ اضافه‌شدن ماژول جدید بدون تغییر دستی فهرست آزمون خواهد شد.
- این تغییر تست رگرسیون و پوشش CI را تقویت می‌کند؛ پذیرش واقعی همه کلیک‌ها و عملیات در مرورگر/موبایل همچنان باز است و Issue #33 بسته نمی‌شود.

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

# تاریخچه توسعه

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


**شاهد تکمیلی تست M09:** `tests/reception-controller-contracts.php` با stub بدون دیتابیس، رد نقش واحد دیگر، روش GET/POST، تاریخ نامعتبر، CSRF و rate-limit، action ناشناخته، دسترسی مالی رسید، و شناسه نوبت نامعتبر را پیش از هر اجرای SQL/تغییر وضعیت کنترل می‌کند. این مورد در CI ثبت شده؛ پذیرش تمام عملیات پذیرش در نشست واقعی همچنان باز است.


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


## ۱۶ دسامبر ۲۰۲۶ — M15/M14: حذف کنترلر Legacy گزارش
- انجام‌شده در شاخه: `src/controllers/reports.php` حذف؛ دریافت و آماده‌سازی گزارش از مسیر PSR-4 `ReportsController` انجام می‌شود. `reportScope` به `src/repositories/reports.php` انتقال یافت و Bootstrap وابستگی‌های گزارش را مستقیم بار می‌کند. کنترل نقش/سازمان و دوره معتبر، مسیر کامل CSV و داده‌های پنل HTML و `data-ajax-region` حفظ شده‌اند.
- تست‌ها: `tests/route-controller-contracts.php`، `tests/ajax-reports.cjs`، `tests/module-ownership.cjs`، `tests/report-finance.php` و `tests/manual-receipt-report.php` با مالک جدید هماهنگ شدند؛ نتیجه CI همین PR باید روی SHA نهایی تأیید شود.
- موجودی این برش: **۲۲۱ PHP**، **۳۶ CSS/JS**، **۲۵۷ مدخل مالکیت**، **۷۴ migration-review**. این کاهش به معنی رفع ۷۴ باگ یا پذیرش کامل معماری نیست. پروژه **۴۸٪** و M15 **۴۴٪** تخمینی باقی می‌مانند؛ پنج P0، دوازده P1، چهار P2، Issue #33 و #68 بازند.
- **الزام بدون رفرش:** همه عملیات و فیلترهای محلی AJAX روی region مرتبط و داده‌های وابسته، بدون تعویض Document؛ CSV/دانلود مسیر مجاز مستقل دارد. JS/CSS اختصاصی زیر `public/assets/modules/<module>/{css,js}` می‌ماند. هیچ migration یا تغییر داده/پرداخت در این PR وجود ندارد.


## ۱۶ دسامبر ۲۰۲۶ — ممیزی فعلی و تقویت گیت بدون رفرش

- مبنای قابل بازتولید: `main` در tree SHA `1aba9d010b44ecd88ead92638b5bb6fba01105cf`؛ CI پایه [49561798031](https://github.com/cognitive-kernel/Queuing-system/actions/runs/49561798031) موفق. فهرست واقعی: ۴۵۵ فایل، ۲۲۲ PHP در `src`، ۳۶ CSS/JS، ۲۵۸ ownership entry شامل **۷۵ migration-review**، ۵۶ فایل SQL migration و ۶۷ فایل در `tests`. ارقام قدیمی این سند مربوط به برش‌های قبلی‌اند.
- گزارش ۲۱ ماژول، کارهای انجام‌شده/در جریان/باز، پنج P0، دوازده P1، چهار P2 و درصدهای تخمینی در `docs/PROJECT_AUDIT_2026-12-16.fa.md` ثبت شد؛ پیشرفت تخمینی کل ۴۸٪ و M15 برابر ۴۴٪ بدون تغییر است.
- `tests/asset-layout.cjs` برای کشف برخی روش‌های self-navigation/reload در JS ماژولی تقویت شده است. این یک محافظ کد است و **اثبات no-reload تمام کلیک‌ها نیست**؛ Issue #33 و معیارهای پذیرش M15 باز می‌مانند.
- فایل‌های اختصاصی CSS/JS باید همیشه زیر `public/assets/modules/<module>/{css,js}` بمانند؛ تعامل داخلی فقط DOM پنل اثرپذیرفته و وابستگی‌هایش را با AJAX تغییر دهد. پاسخ نامعتبر/تکراری نباید هیچ DOM زنده‌ای را تغییر دهد.
- CI همین شاخه و وضعیت merge باید بر اساس SHA نهایی و نتیجه Actions بررسی و پس از تحقق جداگانه ثبت شوند؛ این تغییر schema، داده یا جریان پولی ندارد.


## ۱۵ دسامبر ۲۰۲۶ — M15/M05: BookController بدون صفحه واسط

- حذف `src/pages/book.php` و انتقال کامل منطق رزرو نمایشی GET به PSR-4 `BookController` بدون تغییر سیاست قیمت/خدمت/پرداخت.
- افزودن تست مستقل PHP (`tests/book-controller-contracts.php`) و سناریوی Playwright برای رد `booking-slots` تکراری بدون full reload، تعویض fragment دیگر یا تغییر تاریخچه مرورگر.
- اصلاح `tests/ajax-customer.cjs`، `tests/architecture.php`، `tests/module-ownership.cjs`، manifest و CI.
- شمار جدید ۲۲۲ PHP، ۳۶ CSS/JS، ۲۵۸ ownership entry، **۷۵ migration-review**. Schema، migration، JS/CSS و flow تراکنش بانکی تغییری نکرده‌اند. ۵ P0/۱۲ P1/۴ P2 و Issue #33 بازند.



## ۱۵ دسامبر ۲۰۲۶ — M15/M05: حذف واسط داشبورد

- حذف `src/pages/dashboard.php` و پیاده‌سازی مستقیم `DashboardController` با حفظ `requireUser`، مدیریت مجموعه‌ها، پذیرش مجاز، اشتراک، صف مشتری، پرداخت‌ها و branch مدیرکل.
- افزودن تست مستقل `tests/dashboard-controller-contracts.php` به CI: queryهای customer-scoped، عدم دسترسی ناشناس، تفکیک dashboard مشتری و مدیرکل و وجود fragmentهای AJAX.
- اصلاح source checks در `tests/ajax-customer.cjs` و `tests/architecture.php` و ownership guard برای جلوگیری از بازگشت adapter.
- بدون تغییر سرویس بانکی، schema، migration، CSS/JS یا رفتار partial dashboard. inventory: ۲۲۳ PHP، ۳۶ CSS/JS، ۲۵۹ مدخل مالکیت و **۷۶ migration-review**.
- موفقیت CI به معنی اتمام پروژه و معیارهای پذیرش all-actions نیست.



## ۱۵ دسامبر ۲۰۲۶ — M15/M05: حذف واسط لغو

- حذف `src/pages/cancel.php` و انتقال منطق به `src/Application/Controller/CancelController.php` با حفظ POST-only، احراز، CSRF، rate limit، سرویس تراکنشی، flash و redirect.
- افزودن تست مستقل PHP `tests/cancel-controller-contracts.php` به CI و محافظت از احیای adapter در ownership test؛ مسیر تست AJAX مشتری به کنترلر جدید منتقل شد.
- بدون تغییر سرویس مالی، schema، migration، CSS/JS یا قرارداد partial dashboard؛ عملیات لغو همچنان باید تنها پنل‌های مرتبط داشبورد را update کند.
- شمار جدید ۲۲۴ PHP، ۳۶ asset CSS/JS، ۲۶۰ ownership entries و **۷۷ migration-review**. معیارهای پذیرش کل UI و M15 هنوز باز هستند.



## ۱۵ دسامبر ۲۰۲۶ — M15: حذف واسط حساب/کاربران و تست بدون رفرش

- حذف دو فایل `src/pages/{account,users}.php` و انتقال منطق به کنترلرهای PSR-4؛ محافظت CSRF/تجدید نشست تغییر رمز و محدودسازی دسترسی مدیرکل/ابطال نشست حساب مسدودشده حفظ شد.
- رفع مشکل init دیرهنگام در اسکریپت ماژولی `public/assets/modules/users/js/users.js`، بدون جابه‌جایی فایل دارایی یا تغییر CSS.
- افزودن تست `tests/account-users-controllers.php` به workflow و دو آزمون مرورگر `tests/browser/users-partial.spec.cjs` برای تعویض فقط `user-directory`، حفظ نواحی دیگر، offset و no retry در شکست POST.
- هم‌راستاسازی `tests/ajax-account.cjs`، `tests/ajax-reception-users.cjs`، `tests/architecture.php`، `tests/module-ownership.cjs` و JSON مالکیت.
- کاهش `migration-review` از ۸۰ به **۷۸**؛ بدون تغییر SQL/Migration/پرداخت. M15 و پروژه هنوز آماده پذیرش نهایی نیستند.



## ۱۵ دسامبر ۲۰۲۶ — M15: حذف چهار Route Adapter

- حذف `src/pages/home.php`، `src/pages/logout.php`، `src/pages/reports.php` و `src/pages/manage-bookings.php` و جایگزینی مستقیم با کنترلرهای PSR-4 موجود. مسیرهای عمومی Route و Middleware بدون تغییرند.
- حفظ عنوان/فهرست عمومی home، خروج فقط POST با خالی‌کردن session و `session_regenerate_id(true)`، و انتقال org به عملیات مدیریت و گزارش.
- افزودن تست مستقل `tests/route-controller-contracts.php` به CI و محافظت از حذف واسط‌ها در تست ownership.
- کاهش `migration-review` از ۸۴ به **۸۰**؛ ۲۲۷ PHP / ۳۶ دارایی CSS/JS / ۲۶۳ ورودی مالکیت؛ بدون تغییر Schema، Migration، UI و منطق مالی/پرداخت.
- M15 و پروژه هنوز کامل نیستند؛ Issue #33 سراسری AJAX و معیارهای امنیتی/پذیرش نهایی بازند.



## ۱۵ دسامبر ۲۰۲۶ — M15: حذف واسط‌های قدیمی هویت و بازیابی رمز

- انتقال کامل منطق `otpPage()` و `resetPage()` به کنترلرهای PSR-4 مالک M02، با حفظ validation، CAPTCHA، محدودسازی کد، محدودیت عملیات، نشست و پاسخ‌های GET/POST.
- حذف پنج فایل `src/controllers/{identity-bootstrap,otp,reset}.php` و `src/pages/{otp,reset}.php`؛ جایگزینی Bootstrap با require مستقیم `src/services/otp.php`.
- اضافه‌شدن `tests/identity-controllers.php` و اجرای آن در workflow CI؛ به‌روزرسانی `tests/ajax-identity.cjs` و `tests/module-ownership.cjs` برای کنترل رگرسیون.
- کاهش `migration-review` از ۸۹ به **۸۴**؛ مالکیت همه ۲۳۱ فایل PHP و ۳۶ دارایی CSS/JS حفظ شد. بدون Migration، تغییر منطق UI/JS/CSS، تغییر پرداخت یا دسترسی؛ انتقال فایل JS اختصاصی هویت به `public/assets/modules/identity/js/identity.js` و اصلاح Layout و Playwright ثبت شد. پروژه و M15 هنوز در حال توسعه و معیار جهانی AJAX (#33) باز است.



## وضعیت جاری M15 — حذف دو ورودی Legacy و تثبیت مسیرهای Core (۱۵ دسامبر ۲۰۲۶)

**این بخش نسبت به اعداد قدیمی‌تر همین سند جدیدتر است؛ اعداد بخش‌های تاریخی زیر فقط baseline مراحل قبل‌اند.** در برش جاری، همه ۱۳ فرمان CLI و ۲۶ تست PHP دارای وابستگی به `src/core.php` به `src/core/init.php` منتقل شدند؛ فایل wrapper `src/core.php` حذف شد. Route allowlist بدون تغییر معنایی از `src/routes.php` به `src/core/routes.php` منتقل و `public/index.php`، `tests/ajax-auth.cjs`، `tests/module-ownership.cjs` اصلاح شدند. فقط `src/autoload.php` و `src/bootstrap.php` در ریشه `src` می‌مانند.

**آمار پس از تغییر:** ۲۳۶ فایل PHP در `src` (۷۳ namespaced، ۱۶۳ بیرون از Application)، ۳۶ دارایی CSS/JS در assetهای ماژولی یا مشترک، **۲۷۲ ورودی مالکیت**: ۷۳ namespaced، ۳۶ modular، ۷۴ supported، **۸۹ migration-review**. این ۸۹ مورد الزاماً باگ نیستند و برای انتقال امن باید فراخوانی‌ها و dependencyها بررسی شوند. M15 همچنان **۴۴٪ تخمینی / ۵۶٪ باقی** و کل پروژه حدود **۴۸٪ تخمینی / ۵۲٪ باقی**؛ شواهد پذیرش نهایی A01–A08 هنوز کامل نیست. این تغییر بدون Migration دیتابیس و بدون تغییر UI/JS/CSS است. الزام سراسری همه کلیک‌ها و عملیات محلی: **AJAX فقط روی پنل مرتبط و وابسته، بدون reload کامل**؛ دانلود/ناوبری واقعی استثناست و باید تست شود. محل CSS/JS هر ماژول `public/assets/modules/<module>/{css,js}` است. **۵ P0، ۱۲ P1، ۴ P2 و Issue #33 همچنان بازند.** موفقیت CI، PR و ادغام باید بر پایه شواهد GitHub مستقل تأیید شود.


## M15 — توسعه متمرکز و مالکیت قابل‌اندازه‌گیری (۱۵ دسامبر ۲۰۲۶)

**ماژول فعال M15 است؛ بعدی M01 و فقط پس از تکمیل تمام معیارهای پذیرش M15.** سند مرجع: `docs/M15_ARCHITECTURE_WORKSTREAM.fa.md`. ممیزی شاخه مبنا: ۲۳۶ فایل PHP در `src` (۷۳ فایل Namespaced و ۱۶۳ فایل بیرون از `src/Application`) و ۳۶ دارایی CSS/JS. `docs/M15_FILE_OWNERSHIP.json` برای **تمام ۲۷۲ فایل** مالک، لایه و وضعیت Lifecycle ثبت کرده است (۷۳ namespaced، ۳۶ modular، ۷۳ supported، ۹۰ migration-review). `tests/module-ownership.cjs` در CI نبود/افزودن فایل بدون مالک و عدم رعایت مسیر ماژولی را رد می‌کند. فایل `src/form-helpers.php` به `src/core/form-helpers.php` منتقل و Bootstrap و تست فراخوان آن اصلاح شد؛ فایل‌های PHP مسطح از ۸ به ۷ رسیدند. دیتابیس/Migration تغییر نکرده است.

**باز و در حال اجرا:** مهاجرت ۹۰ فایل نیازمند بررسی، حذف wrapperهای Legacy، تزریق وابستگی، تجزیه فایل‌های بزرگ، انطباق سبکی و قبولی انتهابه‌انتها. Viewهای فعال خارج Namespace لزوماً خطا نیستند. درصد M15 فعلاً همان **۴۴٪ تخمینی** است و بدون پذیرش A01–A08 و شواهد تست افزایش نمی‌یابد. همه معیارهای P0/P1/P2 قبلی همچنان بازند. حفظ کامل AJAX بدون full reload، ناحیه‌های وابسته، CSRF/tenant/idempotency و asset اختصاصی ماژول **الزام دائمی** است؛ ادغام فقط با CI موفق روی آخرین SHA انجام می‌شود.

این تاریخچه خلاصه مراحل قبلی است، نه تایید آزمون.
- MVP: شرکت/واحد، حساب، تقویم، رزرو، لغو، حفاظت اولیه.
- معماری: جداسازی صفحات، کلاس‌ها، repository، MVC اولیه، Docker و آزمون‌ها.
- پروفایل و امنیت: migration 001–004، پروفایل، شبکه اجتماعی، نشست و بازیابی.
- پیامک: migration 005–009 و 015، صف، قالب، یادآوری و بازیابی.
- اتصال مالی: migration 010–016، سیاست API، پرداخت، نگهداشت، بازیابی و ثبت استرداد.
- پذیرش: migration 017، 6165037 و 556a587، مدل و سرویس اولیه.
- شخص و رسید: migration 018–019، 6475ab1 و 577709f، مدل و ظرفیت اولیه.
- زمان‌بندی: migration 020، 21f7b19، افق و فاصله.
- تقویم مدیر: 816a271، Drag & Drop اولیه با POST.
- این تغییر: ایجاد مرجع الزامات M01–M18، وضعیت، تاریخچه و قواعد نگهداری مستندات؛ صف زنده و نمایشگر در دامنه پروژه ثبت شدند. هیچ آزمون جدیدی اجرا نشده است.

- M05/M09/M10: حفظ هزینه خدمت در رزرو بدون پیش‌پرداخت، نمایش تفکیک هزینه، حذف fallback تعرفه متغیر در پذیرش و افزودن عملیات تخفیف مبلغی در سرویس پذیرش. بدون migration و بدون آزمون؛ فرم و مجوزهای اختصاصی هنوز باقی است.

- M09/M10: فرم روزانه پذیرش و تسویه در مدیریت نوبت، اتصال عملیات به سرویس، نمایش مانده و ثبت شناسه و تاریخ دریافت. بدون migration؛ آزمون نشده.

- M10: مدیریت حساب و پایانه اختصاصی، جلوگیری از حذف تاریخچه و ثبت حسابرسی. بدون migration و بدون آزمون.

- M10: migration 021، سیاست حساب مشترک/مستقل/ترکیبی، کنترل مجوز مقصد در فرم و سرویس، قفل والد و واحد. آزمون نشده.

- M10: migration 022، تخفیف درصدی و سقف تجمعی واحد، جلوگیری از تکرار درخواست، فرم تنظیم و ثبت تخفیف. آزمون نشده.

- M19: ثبت دامنه تاییدشده، migration 023، موتور اولیه تعرفه نسخه‌دار واحد و فرم مدیریت، اتصال به availability. آزمون نشده.

- M12: migration 024، بلیت و رویداد صف، اتصال پذیرش و کنترل تغییر وضعیت، پایان خدمت مستقل از تسویه؛ مستند الزامات تکمیلی نمایشگر. آزمون نشده.

- M13 / migration 025: نمایشگر محدود به ارائه‌دهندگان همان واحد، کلید تصادفی هش‌شده و قابل ابطال، فرم ایجاد/ابطال، API JSON با هدر کلید، صفحه مستقل RTL، grid/slide/hybrid/single، polling بدون reload و تایمر مستقل اسلاید، ساعت شمسی، حفظ داده هنگام قطع و پاکسازی در 403. باقی: نمایش مرکزی چندواحدی، صف بدون شخص، ویرایش تنظیمات، اعلان رویداد و صوت، تخمین، محدودسازی نرخ API، آزمون دستگاه و امنیت. آزمون نشده.

- M13: دریافت رویدادهای call/recall با cursor رشته‌ای و صفحه‌بندی 100، محدود به ارائه‌دهندگان مجاز؛ صف اعلان تصویری، توقف گردش اسلاید و ادامه همان اسلاید، صدای اختیاری با فعال‌سازی کاربر و صدای فارسی مرورگر، پاکسازی اعلان هنگام ابطال. اتصال نخست رویدادهای تاریخی را پخش نمی‌کند. محدودیت: ترتیب commit همزمان رویدادها هنوز نیازمند تضمین cursor، کنترل رویداد قدیمی پس از قطعی، تنظیمات اعلان و تست دستگاه باقی است. آزمون نشده.

- M13: snapshot تراکنشی با قفل واحد مشترک با نویسندگان صف، بررسی مجدد مجوز پس از قفل، ابطال تراکنشی، آزادسازی session، محدودیت نرخ IP (1800/min) و نمایشگر (90/min)، عقب‌نشینی در 429، حذف اعلان قدیمی‌تر از 60 ثانیه و اعلان نوبت خارج از called، انقضای اعلان منتظر در مرورگر. سیاست 60 ثانیه ثابت فعلاً؛ قفل واحد ممکن است در بار بالا هزینه داشته باشد و نیازمند آزمون همزمانی است. هنوز چندواحدی و تنظیمات تکمیلی باقی است. آزمون نشده.

- اصلاح معماری: انتقال SQL مدیریت نمایشگر به repository با کنترل مجوز؛ محدودسازی CSS نمایشگر به کلاس صفحه. علت خطای CI 48975357847 شناسایی شد. قواعد آزمون بدون تغییر؛ نتیجه اجرای بعدی هنوز تایید نشده است.

- M04: فرم ایجاد ارائه‌دهنده، تخصص و اتاق، ثبت ساعات هفتگی و ظرفیت بدون هم‌پوشانی، ثبت عدم حضور با تقویم شمسی و منع تداخل با رزرو تخصیص‌یافته؛ repository خواندن و service تراکنشی با مجوز و audit. بدون migration جدید. باقی: ویرایش/غیرفعال‌سازی، حذف/ویرایش ساعات و عدم حضور، تخصیص از فرم رزرو و مدیر، تعرفه شخص/خدمت، حساب اختصاصی و ظرفیت پرداخت. آزمون نشده.

- M04/M06: ویرایش مشخصات، فعال/غیرفعال‌سازی، حذف ساعات و عدم حضور با کنترل مالکیت و قفل واحد؛ منع غیرفعال‌سازی یا حذف ساعات در صورت نوبت آینده یا صف فعال (سیاست محافظه‌کارانه). فرم تخصیص دستی پزشک به رزرو و نمایش آخرین تخصیص، استفاده از سرویس ظرفیت موجود. باقی: ویرایش مستقیم بازه‌ها، انتخاب مشتری و تخصیص خودکار، تعرفه اختصاصی و snapshot، ظرفیت hold پرداخت، پنل پزشک، اطلاع‌رسانی تغییر پزشک و آزمون جامع. بدون migration جدید؛ آزمون نشده.

- M01 / 026: اعتبار شرکت اصلی با تاریخ شروع/پایان شمسی در پنل مدیر کل (ذخیره میلادی)، پایان شامل کل روز تهران، NULL پایان یعنی نامحدود، manual_enabled مستقل از اعتبار؛ همگام‌سازی وضعیت موثر قبل از درخواست HTTP و CLI bin/refresh-organization-validity.php برای زمان‌بندی هر دقیقه حتی بدون بازدید. دسترسی مدیر واحد با وضعیت والد کنترل می‌شود؛ سوابق و حساب مشترک مشتری حذف نمی‌شوند. شرکت‌های موجود بدون محدودیت تاریخی مهاجرت می‌کنند. باقی: نصب job روی سرور، بررسی تمام workerها و رقابت مرز انقضا با پرداخت/رزرو، آزمون جامع، سایر موارد M04–M19 قبلی. آزمون نشده.

- M20 / 027: اشتراک شرکت با پلن 1/3/6/12 ماه، قیمت ریالی و فعال بودن توسط مدیر کل، لینک پنل مدیر شرکت حتی منقضی، درگاه مستقل مالک سامانه، snapshot مبلغ و merchant رمزگذاری شده، تایید سمت سرور و تمدید تراکنشی idempotent. تمدید از امروز یا روز بعد پایان اعتبار موجود (هرکدام دیرتر)، ماه میلادی با clamp انتهای ماه فعلاً؛ مسدودسازی دستی پابرجا و شرکت نامحدود خرید نمی‌کند. پلن‌ها و درگاه پیش‌فرض غیرفعال. باقی: ماه شمسی در صورت نیاز، بازیابی پرداخت نامشخص و گزارش درآمد مدیر کل، جلوگیری از درخواست تکراری، رسید/بازپرداخت، تنظیمات درگاه و آزمون واقعی، تمام موارد ناقص قبلی. آزمون نشده.

- M01/M20 / 028 (جایگزین سیاست انقضای 026): is_active فقط وضعیت عملیاتی/مسدودسازی دستی؛ اعتبار زمانی شرط مستقل رزرو جدید در فهرست عمومی، صفحه book، POST reserve و قفل تراکنشی BookingRepository برای رزرو رایگان و hold پرداخت (والد سپس واحد). انقضا نباید مدیریت نوبت موجود، تغییر زمان مجاز، پذیرش، تسویه، صف، TV، پیامک و تایید پرداخت hold قبلی را مسدود کند. Migration 028 وضعیت عملیاتی را از manual_enabled بازیابی می‌کند؛ بررسی تاریخ به‌صورت زنده در هر رزرو، بدون UPDATE سراسری در middleware. تمدید فقط تاریخ اعتبار را تغییر می‌دهد. باقی: بررسی همه مسیرهای عملیاتی و workerها، آزمون مرز انقضا و همزمانی، گزارش و بازیابی اشتراک، ماه شمسی، سایر نواقص قبلی. آزمون نشده.

- M20: محاسبه پایان اشتراک با تقویم Persian ICU و محدود کردن روز به آخر ماه مقصد، پایان شامل روز قبل سالگرد؛ PHP intl پیش‌نیاز خرید و تمدید، بدون fallback میلادی. گزارش ناخالص پرداخت تاییدشده کل دوره به تفکیک پلن و آخرین ۲۰۰ تراکنش فقط مدیر کل، بدون نمایش توکن یا merchant. وضعیت رزرو جدید در داشبورد شرکت. باقی: بازیابی/تطبیق پرداخت، بازپرداخت و گزارش خالص، فاکتور، فیلتر تاریخ/CSV، آزمون مرز ماه و کبیسه و انقضا، سایر نواقص M01–M19. بدون migration جدید؛ آزمون اجرا نشده.

- M20 / 029: جلوگیری از ایجاد پرداخت اشتراک دوم تا تعیین تکلیف پرداخت باز، ثبت زمان آخرین تلاش و محدودیت تلاش تایید، بازیابی CLI حداکثر ۲۵ پرداخت در هر اجرا، بستن دستی پرداخت صرفاً پس از تایید قطعی عدم پرداخت و ثبت مدرک در audit. زمان‌بندی recover-subscriptions.php هر ۱۰ دقیقه هنگام استقرار. پرداخت نامشخص بدون authority نیازمند تطبیق دستی است؛ هیچ تمدید یا بازپرداخت فرضی انجام نمی‌شود. باقی: اتصال ابزار تطبیق در پنل، بازپرداخت/فاکتور/CSV، آزمون رقابت و درگاه، سایر نواقص قبلی. آزمون نشده.

- M20: بررسی مجدد بانکی از پنل مدیر کل برای پرداخت دارای authority، کنترل CSRF و مجوز، ثبت audit نتیجه، خروجی CSV تمام تراکنش‌ها بدون محدودیت ۲۰۰ ردیف، BOM فارسی و محافظت فرمول، بدون افشای توکن/merchant. باقی: تطبیق بدون authority، بازپرداخت و رسید، فیلتر تاریخ، آزمون جامع و سایر نواقص قبلی. بدون migration؛ آزمون نشده.

- CI 48977930329 (9a779ef): lint/core/OTP موفق؛ architecture خطای Unscoped page style: manage-bookings؛ مراحل تقویم/MySQL/concurrency/browser اجرا نشده. CSS تقویم مدیریت نوبت scope شد؛ آزمون دست نخورده. تایید رفع خطا منوط به CI جدید؛ همه نواقص قبلی پابرجا.

- مستندسازی: README بازنویسی شد؛ امکانات M01–M20، نقش‌ها، سیاست انقضا، نصب و وضعیت واقعی توسعه به تفکیک کد موجود و موارد باقی‌مانده. تغییر اجرایی یا آزمون جدید ندارد.

- CI 48978572912 (46824af): lint/core/OTP/architecture/calendar/schema موفق؛ MySQL در full slot خط 29 ناموفق، concurrency/browser اجرا نشده. علت: availableSlots بازه پر را حذف می‌کرد در حالی که قرارداد قبلی و UI بازه با remaining=0 را انتظار دارند. بازه پر حفظ شد؛ کنترل ظرفیت تراکنشی دست نخورده. هشدار HTTP در CLI نیز رفع شد. آزمون‌ها تغییر نکردند؛ تایید اصلاح منوط به CI جدید است. سایر نواقص پابرجا.

- CI 48978988223 در 8d1c780: همه مراحل موجود موفق (lint/core/OTP/architecture/calendar/schema/MySQL/concurrency/browser). این تایید شامل پوشش کامل امکانات جدید نیست.
- M20 / 030: دفتر استرداد اشتراک با ثبت مرجع بانکی، عامل، علت، سقف تجمعی و قفل والد/پرداخت، فرم مدیر کل و گزارش ناخالص/استرداد/خالص. فقط ثبت استرداد خارجی انجام‌شده است، نه انتقال وجه. اعتبار شرکت و نوبت‌های موجود خودکار تغییر نمی‌کنند؛ پرداخت review تاییدشده پس از استرداد کامل بسته می‌شود؛ تایید مجدد پرداخت دارای paid_at ممنوع شد. باقی: سیاست تغییر اعتبار پس از استرداد با تایید مدیر، رسید، CSV استرداد، تطبیق بدون authority، آزمون اختصاصی و سایر نواقص. migration و CI جدید هنوز تایید نشده‌اند.


### M03 — زمان استراحت (Migration 031)
تعریف چند بازه هفتگی یا تاریخ خاص برای نماز، ناهار و توقف خدمت در شرکت/واحد؛ اجتماع بازه‌های شرکت و واحد، حذف هر نوبت با همپوشانی حتی جزئی در تولید زمان‌های قابل رزرو سمت سرور؛ حفظ نوبت‌ها و holdهای قبلی. مدیر واحد حق حذف بازه شرکت را ندارد. افزودن/حذف با CSRF، مجوز، قفل شرکت سپس واحد و audit. باقی: ویرایش مستقیم، هشدار دقیق نوبت‌های متداخل، بازه عبوری از نیمه‌شب (فعلا دو بازه جدا)، آزمون اختصاصی رزرو و انتقال همزمان با تغییر استراحت و بررسی قفل مسیرهای پرداخت/انتقال. کد جدید هنوز تایید CI نشده؛ سایر نواقص قبلی پابرجاست.

- M03: CI های 48979427502 و 48979209828 موفق. ویرایش مستقیم استراحت با همان مجوز و قفل ثبت، و گزارش حداکثر ۱۰۰ بازه آینده دارای رزرو تاییدشده متداخل در شرکت و واحدهای مجاز اضافه شد؛ بدون لغو خودکار. بدون migration جدید. باقی: هشدار پیش از ذخیره، نمایش hold پرداخت، آزمون اختصاصی و بررسی قفل مسیر انتقال؛ سایر نواقص قبلی پابرجاست. CI تغییر جدید هنوز تایید نشده.

- CI 48979625584 برای 6296e0f موفق. M20: خروجی کامل CSV پرداخت‌ها با مجموع استرداد و خالص تاییدشده، و خروجی مستقل جزئیات تمام استردادها شامل عامل، علت، مرجع و زمان ثبت؛ محدود به مدیر کل، بدون محدودیت ۲۰۰ ردیف پنل، با محافظت CSV injection. گزارش کل دوره است؛ فیلتر تاریخ، فاکتور، تطبیق بدون authority و آزمون اختصاصی باقی است. بدون migration جدید؛ CI تغییر جدید هنوز تایید نشده.

- CI 48979790813 برای 161bb45 موفق. M20: فیلتر اختیاری تاریخ شمسی گزارش اشتراک و CSV، تبدیل مرز روز تهران به UTC با پایان انحصاری؛ درآمد دوره بر اساس paid_at و استرداد بر اساس recorded_at مستقل (خالص ممکن است منفی باشد). تاریخ ایجاد برای فهرست و CSV پرداخت، مجموع استرداد هر پرداخت در کل عمر؛ CSV استرداد بر اساس ثبت. بدون migration. باقی: رسید، تطبیق بدون authority، تاریخ واقعی بانکی استرداد جدا از ثبت، آزمون اختصاصی مرز تاریخ و سایر نواقص. CI جدید هنوز تایید نشده.

- M20: نمایش رسید دریافت وجه تاییدشده با شماره داخلی پایدار SUB-ID، مبلغ، مرجع بانکی، زمان UTC و تاریخ تمدید؛ دسترسی مدیر کل و مدیر مستقیم شرکت، حتی پس از انقضا؛ چاپ/ذخیره PDF از مرورگر. رسید از رکورد پرداخت خوانده می‌شود و نام فعلی شرکت را نشان می‌دهد، نه snapshot مستقل؛ فاکتور رسمی، snapshot تغییرناپذیر نام، رسید استرداد، PDF اختصاصی و تطبیق بدون authority باقی است. بدون migration؛ CI قبلی هنگام شروع در حال اجرا بود و تغییر جدید هنوز آزمون نشده است.

- CI 48980095983 و 48980250319 موفق. M20 / migration 032: snapshot مستقل رسید اشتراک در همان تراکنش تایید پرداخت، شامل نام شرکت، مبلغ، مرجع، مدت و تاریخ اعتبار؛ نمایش از snapshot بدون تغییر با نام جدید یا استرداد. رسیدهای تاریخی در migration با نام موجود و پرچم historical_backfill ثبت می‌شوند؛ نام زمان پرداخت قدیمی قابل بازیابی نیست. تغییرناپذیری در مسیرهای برنامه است نه در برابر مدیر مستقیم دیتابیس. اجرای migration در توقف سرویس/worker پرداخت لازم است. باقی: رسید استرداد، فاکتور رسمی، PDF اختصاصی، تطبیق بدون authority، آزمون اختصاصی و سایر نواقص M01–M19. CI جدید هنوز تایید نشده.

- CI 48980435632 برای 0ce5c15 موفق. M20: رسید مستقل هر استرداد SUB-R-ID از دفتر ثبت استرداد و نام ثابت رسید اولیه؛ فهرست رسیدهای مرتبط در رسید پرداخت، دسترسی مدیر کل و مدیر مستقیم شرکت، چاپ مرورگر. بدون migration؛ مبلغ و اعتبار اولیه و نوبت‌ها تغییر نمی‌کنند. رسید تایید مستقل بانک نیست؛ زمان ثبت نه زمان بانکی. باقی: تطبیق بدون authority، تاریخ واقعی بانکی، فاکتور رسمی، PDF اختصاصی، آزمون اختصاصی و سایر نواقص M01–M19. CI جدید هنوز تایید نشده.

- CI 48980685201 برای 6d1d22f موفق. M20: بازیابی دستی Authority مفقود صرفاً برای پرداخت review بدون شناسه و بدون تایید مالی، پس از ۱۰ دقیقه، با مستند تطبیق گزارش درگاه و مجوز مدیر کل، CSRF، قفل شرکت، قید یکتایی موجود و audit. ثبت شناسه به معنی پرداخت نیست؛ بررسی مستقل verify با مبلغ و merchant اصلی همچنان لازم است. باقی: تطبیق خودکار گزارش درگاه، اثبات مستقل ارتباط Authority با درخواست اصلی (تطبیق دستی ممکن است اشتباه باشد)، تاریخ واقعی استرداد، فاکتور رسمی، آزمون اختصاصی و سایر نواقص M01–M19. بدون migration؛ CI جدید هنوز تایید نشده.

- M19 / migration 033: کاتالوگ اولیه انواع خدمات مستقل هر مجموعه، نام یکتا، مدت ۵ تا ۲۴۰ دقیقه، تعرفه پایه ریالی، ایجاد/ویرایش/فعال‌سازی/غیرفعال‌سازی با مجوز، CSRF، قفل مجموعه و audit. حذف فیزیکی ندارد. هنوز در رزرو یا پرداخت اعمال نمی‌شود و رفتار قبلی حفظ شده است. باقی: اتصال پزشک به خدمت و تعرفه اختصاصی، ارث‌بری شرکت، مدت و ظرفیت در رزرو و hold، snapshot قیمت، انتقال و اختلاف قیمت، آزمون اختصاصی. نواقص M20 و سایر ماژول‌ها پابرجاست. CI جدید تایید نشده؛ migration عملیاتی اجرا نشده.

- M19/M04 / migration 034: ارتباط چندبه‌چند خدمت و ارائه‌دهنده همان واحد، تعرفه اختصاصی اختیاری (NULL ارث از پایه، صفر رایگان)، فعال/غیرفعال و ویرایش، مجوز و CSRF و قفل واحد و audit. هنوز در موتور رزرو اعمال نمی‌شود. باقی: انتخاب خدمت/پزشک، کنترل فعال بودن هر سه رکورد در رزرو، مدت و ظرفیت مستقل، hold و snapshot مالی، ارث‌بری شرکت و تعرفه زمانی، انتقال و اختلاف قیمت، آزمون اختصاصی. سایر نواقص قبلی پابرجاست. CI و migration عملیاتی تایید نشده‌اند.

- M04/M06 — عدم حضور اضطراری خدمت‌دهنده: ثبت عدم حضور حتی با نوبت تاییدشده متداخل، بدون لغو یا تغییر مالی؛ کنترل ظرفیت تخصیص پزشک از مسیر موجود، فهرست پویا و محدود به واحد از آخرین تخصیص و تداخل بازه، لینک مدیریت نوبت‌ها. نیازمندی تکمیلی: پرونده پایدار رسیدگی، پیامک فوری و توقف یادآور قبلی، جلوگیری از پذیرش نوبت متداخل، پیشنهاد جایگزین واجد شرایط با رضایت مشتری، انتقال تاریخ با حفظ پرداخت، لغو و استرداد، لینک امن مشتری، رسیدگی به صف فعال و hold، ثبت چندروزه و آزمون همزمانی. این مرحله فقط ثبت اضطراری و شناسایی تداخل است؛ حذف عدم حضور می‌تواند فهرست پویا را پاک کند، تاریخچه مستقل هنوز ندارد. CI بررسی نشده؛ سایر نواقص پابرجاست.

- CI 49070061616 برای b74324b موفق. M04/M06 migration 035: پرونده پایدار هر نوبت/عدم حضور با زمان اولیه و شناسه ارائه‌دهنده، ثبت اتمیک با عدم حضور، backfill تداخل‌های موجود، نمایش وضعیت جاری بدون ادعای تسویه یا رضایت. شناسه عدم حضور عمداً FK ندارد تا حذف بازه سوابق را حذف نکند. باقی: گردش کار و ثبت تماس/رضایت، پیامک و یادآور، انتقال/استرداد، پذیرش و صف، رزرو اختصاصی و همه نواقص قبلی. CI جدید و migration عملیاتی تایید نشده‌اند.

- CI 49072182486 برای c45900c موفق. M04/M06/M09: منع پذیرش، عدم مراجعه، فراخوان/فراخوان مجدد و شروع خدمت در صورت تداخل آخرین تخصیص با عدم حضور؛ پایان خدمت و تسویه جاری مسدود نمی‌شود. ثبت نتیجه تماس یا تلاش برای تماس در پرونده پایدار با زمان UTC، مجوز، CSRF، قفل واحد و audit تاریخچه. ثبت تماس به معنی رضایت مشتری یا تسویه نیست. باقی: پیامک فوری، توقف یادآور، گردش تایید و استرداد، جایگزینی و انتقال، صف فعال و نمایشگر، رزرو اختصاصی و همه نواقص قبلی. بدون migration جدید؛ CI جدید تایید نشده.


## M21 — ارجاع نوبت
سیاست مستقل هر واحد، پیش‌فرض غیرفعال؛ migration 036، فرم تنظیمات و کنترل سمت سرور برای تغییر مستقیم تکی ارائه‌دهنده موجود، بدون تغییر تخصیص اولیه. تعرفه و پرداخت قبلی حفظ می‌شوند. ارجاع گروهی، توافقی، ظرفیت موقت، صلاحیت خدمت، پیامک، تاریخچه رضایت، انتقال بین واحدها، سیاست ارث‌بری و آزمون اختصاصی هنوز باقی‌اند. گزینه‌های گروهی و توافقی فعلاً فقط تنظیمات هستند و اجرا نمی‌شوند.


### M21 — ارجاع گروهی مستقیم
انتقال حداکثر ۱۰۰ نوبت تخصیص‌یافته در همان واحد، با سیاست فعال، تراکنش واحد، کنترل ظرفیت هر نوبت و بازگشت کامل در خطا. زمان و تعرفه ثابت؛ صلاحیت تخصصی فعلاً بررسی دستی مدیر. رضایت مشتری، پیامک، انتقال بین واحدها و آزمون اختصاصی باقی است.


- M04/M21: اصلاح ستون مرجع رزرو و نام مستعار تاریخ در گزارش پرونده‌های عدم حضور؛ رفع ناسازگاری SQL با ساختار جدول رزرو. آزمون جامع در مرحله پذیرش انجام خواهد شد.


## M04/M07 — حفاظت یادآوری هنگام غیبت اضطراری (شاخهٔ اصلاحی ۱۴۰۵/۰۹)
ثبت غیبت، یادآوری‌های زمان‌بندی‌شدهٔ نوبت‌های دارای آخرین تخصیص متداخل را در همان تراکنش حذف و پیامک‌های در صفِ ارسال را supersede می‌کند. ساخت یادآوری جدید در Repository و worker نیز در زمان غیبت متوقف می‌شود؛ worker ارسال پیامک هم برای نوع reminder قبل از dispatch تعارض را کنترل می‌کند. آزمون یکپارچهٔ tests/absence-reminders.php و اجرای آن در CI افزوده شد. تغییرات نیازمند تایید CI هستند. پیامک فوری هشدار غیبت، اطلاع‌رسانی رضایت/انتقال، مدیریت نتیجه نامشخص SMS و پنجرهٔ رقابتی حین ارسال خارجی، جایگزینی امن و تکمیل جریان بازپرداخت همچنان باقی است. این اصلاح به معنی تضمین توقف پیامک در حال ارسال یا آمادگی تولید نیست.


## M04/M07/M12/M21 — ارجاع با رضایت و اعلان (۱۳ دسامبر ۲۰۲۶)
در شاخه feat/referral-consent-notification-20261213 پس از اصلاح یادآوری غیبت، تغییر ارائه‌دهنده موجود به ثبت تایید رضایت مشتری در فرم نیاز دارد؛ شناسه تخصیص قبلی در قفل تراکنشی واحد تطبیق داده می‌شود. ارجاع گروهی تا ۱۰۰ نوبت با رضایت مشترک، تمام یا هیچ، کنترل ظرفیت و عدم پذیرش قبلی انجام می‌شود. در ارجاع موفق پیامک «تغییر ارائه‌دهنده» با قالب قابل تنظیم در outbox ثبت و پیامک ارجاع قدیمیِ ارسال‌نشده supersede می‌شود. رزرو دارای بلیت صف فعال پیش از تخصیص رد می‌شود تا صف و نمایشگر قدیمی ناسازگار نشوند. Migration 037_referral_notifications.sql برای ارتقای ENUM پیامک و تغییر schema نصب جدید الزامی است. tests/referral.php به CI اضافه شد؛ موفقیت CI و migration عملیاتی هنوز باید بررسی شوند. رضایت فعلاً تایید مدیر از دریافت رضایت مشتری است، نه امضای رمزنگاری‌شده مشتری. ارجاع بین واحدها، ارجاع توافقی، پیامک غیبت اضطراری و توقف مطلق ارسال درحال انجام، صف فعال قابل انتقال، استرداد مالی و تست سرویس واقعی همچنان باقی است. هیچ ادعای آمادگی تولید یا انتشار نسخه 1.0.0 وجود ندارد.


## M04/M05/M08/M19 — انتخاب خدمت و ارائه‌دهنده در رزرو (۱۳ دسامبر ۲۰۲۶)
- شاخه توسعه: feat/service-provider-booking-20261213، بر مبنای feat/referral-consent-notification-20261213. کد در main ادغام نشده.
- migration 038_booking_service_selection.sql: فیلدهای service_id و provider_id با FK در bookings و booking_payment_intents؛ رکوردهای قدیمی NULL می‌مانند، مبلغ و پرداخت تاریخی تغییر نمی‌کنند. schema.sql برای نصب تمیز اصلاح شد.
- مسیر انتخاب عمومی: src/repositories/public-service-offerings.php، src/pages/book.php و src/views/book.php؛ نمایش گزینه‌های خدمت/شخص/زمان با کنترل مدت خدمت، ساعت کاری شخص، عدم حضور، ظرفیت نوبت و شخص و وضعیت پرداخت. قیمت خدمت مستقل از زمان‌بندی واحد از provider_services / service_types استخراج و پیش‌نمایش می‌شود. در واحد دارای خدمت فعال، رزرو بدون انتخاب خدمت و شخص رد می‌شود.
- مسیر ثبت: src/pages/reserve.php، src/services/booking.php، BookingRequest، BookingService، BookingRepository؛ اعتبارسنجی دوباره داخل تراکنش و قفل واحد، ثبت snapshot مبلغ در bookings، فیلد خدمت و ارائه‌دهنده و سابقه تخصیص اولیه، زمان‌بندی یادآور. هزینه صفر حتی در سیاست پرداخت بیعانه‌ای، رزرو رایگان را ممکن می‌کند.
- مسیر پرداخت: PaymentHoldService، PaymentIntentRepository، PaymentConfirmationService؛ فیلدهای خدمت و شخص روی hold ثبت شده، تایید بانکی مجدداً صلاحیت و ظرفیت را ارزیابی می‌کند؛ در صورت عدم امکان ایجاد نوبت پس از تایید بانک، پرداخت برای بررسی مالی می‌ماند و استرداد خودکار فرض نمی‌شود. ProviderAvailabilityRepository رزرو تاییدشده و holdهای فعال را می‌شمارد و برای تایید همان hold آن را مستثنا می‌کند.
- تست: tests/service-booking.php برای جداسازی واحدها، تعرفه اختصاصی، نگهداری انتخاب، اشغال ظرفیت با hold و آزادسازی؛ به .github/workflows/php-lint.yml متصل شد.
- محدودیت‌های باقیمانده: فواصل زمانی خدمت در این مرحله باید دقیقاً با مدت slot واحد برابر باشند؛ ساخت بازه‌های مستقل و متغیر خدمت/پزشک، انتخاب خودکار ارائه‌دهنده، ظرفیت‌های همپوشان مقیاس‌پذیر و بهینه‌سازی N+1 پیش‌نمایش، جابه‌جایی/ارجاع بین واحدها با حفظ مالیات و اختلاف تعرفه، بازپرداخت و تطبیق مالی، SMS واقعی، تست بار و تست عملیاتی درگاه و نصب/ارتقا همچنان بازند. ساخت قیمت ثابت در hold انجام می‌شود اما جابه‌جایی و نسخه‌بندی کامل سیاست تعرفه هنوز ناقص است.
- شواهد: CI روی commitهای پیشین موفق بوده است؛ اجرای جدید tests/service-booking.php و اجرای migration روی پایگاه‌داده واقعی قبل از پذیرش نهایی باید به صورت مستقل تایید شود. آمادگی نسخه 1.0.0 ادعا نمی‌شود.


## M04/M07 — هشدار پیامکی غیبت اضطراری (۱۳ دسامبر ۲۰۲۶)
- شاخه: feat/absence-customer-alerts-20261213؛ مبنا feat/service-provider-booking-20261213. هیچ تغییری در main یا تنظیمات Apache کاربر انجام نشد.
- فایل‌های تغییر: src/services/providers.php، src/Application/Repository/BookingRepository.php، src/Application/Domain/NotificationTemplate.php، src/views/partials/sms-templates.php، database/schema.sql، migration 039_provider_absence_sms.sql، tests/absence-alerts.php، CI.
- ثبت غیبت جدید با قفل واحد و تراکنش: بازه‌های هم‌پوشان همان ارائه‌دهنده رد می‌شوند؛ برای نوبت‌های تاییدشده و دارای آخرین تخصیص متداخل، پرونده پایدار غیبت حفظ، یادآوری متوقف، و فقط برای نوبت‌هایی که پایانشان در آینده است هشدار SMS در outbox ثبت می‌شود. بدون شماره همراه، پیامک در صف ثبت نمی‌شود. متن پیش‌فرض به‌صراحت می‌گوید نوبت هنوز لغو نشده و نیازمند هماهنگی است.
- قالب پیامک absence مستقل هر واحد قابل ویرایش است؛ migration 039 نوع جدید را به ENUM قالب‌ها اضافه می‌کند؛ outbox.event_type از قبل VARCHAR است. ارسال واقعی تنها از طریق worker و تنظیمات مربوط صورت می‌گیرد و صرف درج در صف، تحویل به مشتری نیست.
- اگر غیبت حذف شود و دیگر تعارض فعالی باقی نماند، هشدار ارسال‌نشده supersede و یادآوری واجد شرایط مجدداً زمان‌بندی می‌شود؛ لغو/تغییر نوبت و ارجاع موفق نیز هشدار کهنهٔ ارسال‌نشده را supersede می‌کند. پروندهٔ غیبت حتی پس از حذف بازه محفوظ می‌ماند.
- تست یکپارچهٔ tests/absence-alerts.php: ایجاد پرونده و هشدار، جلوگیری از همپوشانی، نبود هشدار تکراری، حذف غیبت و بازسازی یادآور. به GitHub Actions افزوده شد؛ نتیجه نهایی تست روی آخرین commit باید کنترل شود.
- باقی‌مانده: پیامک ارسال‌شده قابل بازپس‌گیری نیست؛ در صورت تغییر تصمیم بعد از ارسال باید مشتری جداگانه مطلع شود. تضمین توقف پیامک در حال dispatch به سرویس بیرونی وجود ندارد. تایید مستقیم مشتری، مدیریت ظرفیت نوبت‌های در صف، استرداد/تسویه و تشخیص قطعی تحویل SMS و سرویس واقعی همچنان ناقص‌اند. CI مثبت به معنی تست عملیاتی تحویل SMS یا آمادگی نسخه 1.0.0 نیست.

- شواهد آزمون: GitHub Actions run 49096557874 برای commit b2acb67fdd7d884509197ad12b30f14c7e6c0dc9 در ۱۳ دسامبر ۲۰۲۶ موفق شد؛ شامل PHP lint، آزمون‌های MySQL (از جمله service-flow و absence-alerts)، همزمانی و مرورگر در محیط CI. این نتیجه معادل تست تحویل SMS یا پرداخت با سرویس واقعی یا اجرای upgrade روی دیتابیس عملیاتی نیست.

- 2026-12-13 — M05/M07/M08/M12: رد لغو یا انتقال در صف فعال، منع انتقال مالی نوبت پرداخت‌شده تا تعیین تکلیف، supersede هشدار غیبت و ارجاع ارسال‌نشده هنگام لغو، تست رگرسیون و ثبت محدودیت‌ها. بدون migration؛ تست عملیاتی پرداخت/بازپرداخت هنوز انجام نشده است.

- 2026-12-13 — M04/M08: آزادسازی ظرفیت ارائه‌دهنده از review دارای paid_at، حفظ ظرفیت review پرداخت نامشخص، ثبت پایدار مرجع و زمان پرداخت تأییدشده هنگام تعارض رزرو، بدون صدور نوبت نادرست و بدون استرداد فرضی؛ تست رگرسیون ظرفیت، مستندات. پذیرش واقعی درگاه باقی است.

- 2026-12-13 — M01/M05: اعتبار والد و واحد برای رزرو در روز محلی تهران محاسبه می‌شود، نه ساعت سرور؛ آزمون مرز پایان اعتبار و تغییر منطقه زمانی میزبان به MySQL test افزوده شد. آزمون عملیاتی و مرز همزمانی پرداخت هنوز باقی‌اند.

- 2026-12-13 — M06: فیلتر تاریخ فهرست مدیریت نوبت‌های آینده با منطقهٔ زمانی تهران مستقل از timezone میزبان؛ تست معماری و مستندات افزوده شدند. انتقال کامل بین واحدها و تسویه مالی همچنان ناقص‌اند.

- 2026-12-13 — دامنه عمومی نوبت‌دهی: محصول محدود به پزشکی نیست؛ تعریف کسب‌وکارهای سالن، تعمیرگاه، خدمات آموزشی و مشاوره، اصلاح README/Requirements/Status، آزمون معماری واژگان عمومی در فرم رزرو و مدیریت ارائه‌دهندگان. مدل منابع مستقل و استقرار عملیاتی هنوز تکمیل نشده‌اند.

- 2026-12-13 — M06: جابه‌جایی زمان نوبت با همان ارائه‌دهنده و خدمت در همان واحد، کنترل مجدد ظرفیت و مبلغ و مدت، حفظ snapshot، ثبت تاریخچه اتمیک در migration 041 و تست همزمانی ظرفیت در service-flow. جابه‌جایی پولی و بین واحدها هنوز نیازمند گردش مالی و رضایت است.

- 2026-12-13 — M06: اعتبارسنجی سمت سرور بازهٔ زمانی مقصد جابه‌جایی نوبت، رد فاصلهٔ زمانی نامعتبر بدون تغییر ظرفیت یا تاریخچه، و یکسان‌سازی تاریخ پیش‌فرض پنل مدیریت و برگشت پذیرش با منطقهٔ زمانی تهران؛ تست رگرسیون افزوده شد. فیلتر اختصاصی ارائه‌دهنده در تمام گزینه‌های UI و انتقال مالی هنوز باقی است.

- 2026-12-13 — M04/M05: مدل منبع قابل رزرو مستقل هر زیرمجموعه (صندلی، اتاق، دستگاه و جایگاه)، اتصال اختیاری به خدمات، migration 042، شناسهٔ اختیاری منبع در رزرو و hold؛ گیت‌های ظرفیت/فرم/تایید بانک و آزمون عملیاتی در حال توسعه‌اند.

- 2026-12-13 — تکمیل مرحله M04/M05/M08 منابع فیزیکی: پنل مدیریت صندلی/اتاق/دستگاه/جایگاه و اتصال به خدمات، انتخاب منبع در رزرو، حفظ منبع در hold/نوبت، کنترل ظرفیت بازه‌های هم‌پوشان، recheck تایید بانک و جابه‌جایی، و تست MySQL. آزمون واقعی درگاه/بار و استقرار هنوز انجام نشده است.

- 2026-12-13 — M03/M04: تقویم کاری و تعطیلی اختیاری مستقل برای اتاق/صندلی/دستگاه/جایگاه؛ migration 043، ارث‌بری ساعات واحد در نبود تقویم اختصاصی، کنترل ظرفیت و زمان در مسیرهای رزرو/پرداخت، فرم تقویم شمسی و تست MySQL. تعطیلی اضطراری با رزرو موجود، عبور از نیمه‌شب، استثناهای افزایشی و آزمون عملیاتی درگاه همچنان باقی است.


## M04/M05 — نگهبان ظرفیت معتبر و آزمون هم‌پوشانی (۱۳ دسامبر ۲۰۲۶)
- در Repositoryهای ظرفیت ارائه‌دهنده و منبع، مقدار ظرفیت غیرمثبت به‌صورت صریح رد می‌شود؛ منطق شمارش رویدادهای پایان/شروع هم‌زمان بدون تغییر حفظ شده است.
- تست MySQL جدید برای منبع با ظرفیت ۲، پذیرش دومین استفاده و رد سومین تخصیص هم‌پوشان را بررسی می‌کند. هیچ migration لازم نیست؛ اجرای CI شاخه و آزمون همزمانی واقعی هنوز لازم‌اند. سایر نواقص M03–M21 همچنان باز هستند.


## M03/M04 — ساعت اضافه منبع در یک تاریخ معین (۱۳ دسامبر ۲۰۲۶)
- Migration 044 و schema نصب تمیز، جدول `resource_date_openings` را با کلید خارجی مرکب مالکیت سازمان/منبع و نمایه تاریخ اضافه کردند.
- پنل مدیر واحد برای ثبت و حذف ساعت اضافه در تاریخ شمسی توسعه یافت. کنترل CSRF، سطح دسترسی، قفل سازمانی، جلوگیری از همپوشانی، محدودیت تاریخ گذشته و audit اعمال می‌شوند. حذف بازه با تخصیص آینده به‌صورت محافظه‌کارانه رد می‌شود.
- ResourceAvailabilityRepository ساعت اضافه را در کنار ساعت هفتگی بررسی می‌کند؛ تنها یک پنجره کامل برای زمان رزرو معتبر است و تعطیلی اولویت دارد. تست MySQL برای بازکردن ساعت اضافه، مرز بازه، اولویت تعطیلی، سرایت نکردن به روز دیگر و حذف اضافه شد.
- ساعت اضافه فقط محدودیت منبع را گسترش می‌دهد، نه محدودیت ساعت خود واحد و ارائه‌دهنده، قواعد خدمت، یا افق رزرو؛ در نتیجه ایجاد slot اضافهٔ سراسری خارج از برنامه واحد هنوز نیازمند طراحی جداگانه است. بازه عبوری از نیمه‌شب، workflow تعطیلی اضطراری، توافق مالی و پیامک واقعی، تست بار/امنیت و درگاه همچنان بازند. نتیجه CI جدید هنوز تأیید نشده و migration در سرور عملیاتی اجرا نشده است.


## M04/M21 — آزمون ظرفیت پس از ارجاع (۱۳ دسامبر ۲۰۲۶)
- تست MySQL tests/referral.php صریحاً بررسی می‌کند پس از ارجاع با رضایت مشتری، ظرفیت ارائه‌دهنده قبلی آزاد و ظرفیت ارائه‌دهنده جدید اشغال شود؛ منبع حقیقت همچنان آخرین سطر booking_provider_assignments است. تغییر رفتار رزرو یا انتقال مالی در این مرحله انجام نشده است.
- این تغییر تست رگرسیون و مستندسازی است؛ CI نهایی commit باید بررسی شود و انتقال دارای پرداخت، جابه‌جایی بین واحدها، ارجاع همزمان و شرایط واقعی درگاه همچنان ناقص‌اند.


## M06/M07 — اعلان لغو مدیر با زمان اصلی نوبت (۱۳ دسامبر ۲۰۲۶)
- در BookingMutationService هنگام لغو مدیر، تاریخ/ساعت از اسلات قفل‌شده همان نوبت به enqueueNotification پاس داده می‌شود؛ مقادیر مقصد خالی درخواست برای رویداد cancel دیگر استفاده نمی‌شوند. مسیر move با زمان مقصد بدون تغییر باقی می‌ماند.
- تست MySQL service-flow برای لغو مدیر با پارامترهای خالی تاریخ/ساعت، ایجاد اعلان و آزادسازی ظرفیت اضافه شد. خروجی پیش‌فرض پیام لغو از تاریخ استفاده نمی‌کند؛ تغییر برای قالب سفارشی مجاز دارای date/time هم پایدار است. هیچ migration لازم نیست؛ CI این commit و ارسال عملی SMS هنوز باید تأیید شوند و سایر نواقص M06/M07 باقی‌اند.


## M03/M04 — جلوگیری از رزرو خارج از بازه استثنای تاریخ منبع (۱۳ دسامبر ۲۰۲۶)
- در ResourceAvailabilityRepository حالت منبع بدون جدول ساعت هفتگی مستقل اصلاح شد: پیش‌فرض ارث‌بری ساعات واحد فقط در تاریخی که هیچ ساعت اضافه ثبت نشده برقرار است؛ اگر برای همان تاریخ پنجره اختصاصی تعریف شد، خود آن پنجره باید کل بازه رزرو را پوشش دهد. در منبع دارای تقویم مستقل، ساعات هفتگی و پنجره تاریخ به‌صورت افزایشی معتبرند. تعطیلی و ظرفیت همچنان اولویت و محدودیت خود را دارند.
- تست MySQL جدید در tests/service-booking.php برای پنجره تک‌تاریخ، بازه خارج از پنجره، پوشش ناقص، عدم سرایت به روز دیگر و بازگشت رفتار ارث‌بری پس از حذف اضافه شد. هیچ migration لازم نیست. این سیاست تاریخ‌دار هنوز مستقل از ساعات مجاز خود واحد و ارائه‌دهنده است؛ توسعه واحد خارج از ساعت اصلی و سایر موارد M03/M04 هنوز بازند. نتیجه CI همین commit باید بررسی شود.


## M06/M07 — جلوگیری از ارسال اعلان قدیمی پس از لغو یا انتقال (۱۳ دسامبر ۲۰۲۶)
- BookingRepository::supersedeAppointmentNotifications در تراکنش رزرو، اعلان‌های ارسال‌نشده created/move/reassigned/absence/reminder/legacy را با superseded_at غیرقابل ارسال می‌کند؛ اعلان‌های قبلاً ارسال‌شده حذف یا بازنویسی نمی‌شوند. BookingMutationService آن را برای cancel و move صدا می‌زند و پیام جدید در لغو مدیر پس از بی‌اعتبارسازی ثبت می‌شود.
- تست MySQL service-flow برای صف شدن اعلان created و لغو نوبت، بررسی superseded_at اضافه شد. هیچ migration لازم نیست؛ فرض لازم این است که worker پیامک ستون superseded_at را رعایت کند (طبق قرارداد موجود). ارسال واقعی SMS و تمام سناریوهای همزمانی/درگاه پرداخت همچنان نیازمند آزمون است و نسخه نهایی اعلام نمی‌شود. نتیجه CI این commit باید بررسی شود.


## M07 — بازبینی وضعیت نوبت پیش از ارسال پیامک (۱۳ دسامبر ۲۰۲۶)
- در bin/send-booking-sms.php پس از resolve کردن integration و بلافاصله پیش از آغاز فراخوانی سرویس بیرونی، وضعیت superseded_at اعلان و وضعیت فعلی نوبت دوباره خوانده می‌شود؛ اعلان created/move/reassigned/reminder برای نوبت غیرتأییدشده و cancel برای نوبت غیرلغوشده بدون ارسال fail/supersede می‌شود. از شمارنده تلاش همان claim استفاده می‌شود و وضعیت ارسال نامشخص بعد از آغاز درخواست همچنان به reconciliation سپرده می‌شود.
- تست معماری برای وجود guard وضعیت صف و booking افزوده شد؛ تست CI بعد از commit لازم است. این بازبینی، race کامل در فاصله کوتاه بین آخرین SELECT و dispatch بیرونی را حذف نمی‌کند؛ تحقق تضمین قوی‌تر به lease/transactional dispatch protocol و هماهنگی provider نیاز دارد. تست واقعی SMS و بار و امنیت هنوز باز هستند. بدون migration.


## M07 — خطای پیش از ارسال پیامک و اعلان منسوخ (۱۳ دسامبر ۲۰۲۶)
- در bin/send-booking-sms.php، هنگام خطای قبل از ارسال بیرونی، به‌روزرسانی وضعیت صف مقدار superseded_at را به‌شکل اتمیک در خود SQL بررسی می‌کند. اگر اعلان پس از claim با تغییر یا لغو رزرو منسوخ شده باشد، status='failed' می‌گیرد و دیگر به pending بازنمی‌گردد؛ پیام معتبر تا پنج تلاش مطابق سیاست فعلی قابل تکرار است.
- تست معماری برای جلوگیری از حذف guard افزوده شد. Migration جدید لازم نیست. انجام واقعی dispatch و همزمانی در لحظهٔ تماس با provider، تایید SMS و سناریوهای مالی هنوز از موارد پذیرش نهایی هستند؛ نتیجه CI این commit باید بررسی شود.


## M13 — بازیابی Cursor آینده یا نامعتبر در نمایشگر صف (۱۳ دسامبر ۲۰۲۶)
- DisplayRepository::snapshot بیشینه شناسه رویداد قابل مشاهده برای همان نمایشگر/واحد را محاسبه می‌کند و Cursor رشته‌ای دریافتی را با مقایسه دهدهی مستقل از overflow عدد صحیح محدود می‌کند؛ صفرهای آغازین عادی‌سازی و Cursor جلوتر از جدیدترین رویداد به آخرین رویداد برمی‌گردد تا فراخوان‌های بعدی از دست نروند. ورودی غیرعددی در repository هم رد می‌شود، علاوه بر کنترل HTTP موجود. اولین اتصال همچنان رویدادهای قبلی را پخش نمی‌کند.
- تست معماری guard اضافه شد، بدون migration. این راه‌حل برای cursor معتبر ولی جابه‌جاشده از نمایشگر دیگر رویدادهای قدیمی را بازیابی نمی‌کند؛ cursor امضاشده/نسخه‌دار، تست چندنمایشگری و همزمانی واقعی هنوز بازند. CI آخرین commit باید تأیید شود.


## M06/M08/M19 — انتقال زمان نوبت با پرداخت قطعی و بدون اختلاف مبلغ (۱۳ دسامبر ۲۰۲۶)
- BookingMutationService در همان تراکنش و پس از قفل واحد و نوبت، رکوردهای پرداخت مرتبط با booking را FOR UPDATE می‌خواند. انتقال زمان نوبت با پرداخت بانکی فقط وقتی مجاز است که همه رکوردهای مرتبط status=paid و total_irr برابر snapshot مبلغ نوبت باشند؛ سابقه بانکی شامل slot_id اولیه، booking_id، provider_reference، paid_at و مبلغ پرداخت‌شده تغییر نمی‌کند. کنترل‌های قبلی ظرفیت، صلاحیت خدمت، مدت، تعرفه، همان ارائه‌دهنده و منبع و ثبت تاریخچه انتقال همچنان برقرارند.
- وضعیت‌های review/refunded/unresolved، دریافت/تخفیف پذیرش و صف فعال همچنان رد می‌شوند؛ انتقال بین واحدها، تغییر ارائه‌دهنده/خدمت، تفاوت تعرفه و استرداد خودکار هنوز نیازمند گردش مالی و رضایت مستقل است. تست MySQL جدید برای سناریوی پرداخت قطعی با حفظ تاریخچه بانکی افزوده شد؛ CI این commit باید تأیید شود. بدون migration.


## M06/M08 — اصلاح شکست CI انتقال نوبت پرداخت‌شده (۱۳ دسامبر ۲۰۲۶)
- هر دو اجرای CI commit 2bf2f0d در tests/service-flow.php خط 116 با پیام «ارائه‌دهنده در ساعت مقصد ظرفیت آزاد ندارد» شکست خوردند؛ علت این بود که تست، همان مقصد 09:30 را که در ابتدای سناریو به نوبت تاییدشده دیگر تخصیص یافته بود برای نوبت پرداخت‌شده انتخاب می‌کرد. این نتیجه گواه درست عمل‌کردن کنترل ظرفیت است و نباید ProviderAvailabilityRepository را تضعیف کرد.
- تست اصلاح شد: نخست انتقال پرداخت‌شده به مقصد اشغال‌شده 09:30 باید با 409 و بدون تغییر slot رد شود؛ سپس پس از آزادشدن مقصد از طریق انتقال نوبت قبلی به 09:00، انتقال پرداخت‌شده موفق شود و سوابق بانکی بدون تغییر باقی بمانند. کد تولیدی تغییر نکرده و migration لازم نیست؛ CI جدید باید تایید شود. سناریوهای همزمانی واقعی، استرداد، اختلاف تعرفه و انتقال بین واحدها هنوز باز هستند.


## M06/M08 — اصلاح دوم تست انتقال پرداخت‌شده پس از CI (۱۳ دسامبر ۲۰۲۶)
- CI commit 97b86c9 همچنان در خط 126 تست service-flow با خطای ظرفیت مقصد شکست خورد: انتقال نوبت قبلی از 09:30 به 09:00 ممکن نبود، زیرا نوبت پولی در 09:00 بود. این یک اشتباه در طراحی fixture بود نه اشکال کنترل ظرفیت.
- تست اکنون پس از اثبات رد مقصد اشغال‌شده 09:30، ساعت هفتگی test-provider را تا 10:30 افزایش می‌دهد و انتقال پرداخت‌شده را به بازه واقعا آزاد 10:00–10:30 با callback مخصوص fixture اجرا می‌کند. تست حفظ snapshot و reference پرداخت و جلوگیری از ظرفیت متداخل باقی است. هیچ منطق تولیدی و migration تغییر نکرده است؛ CI نهایی باید بررسی شود.


## M08 — جلوگیری از آزادسازی دوباره ظرفیت هنگام ثبت استرداد تأییدشده (۱۳ دسامبر ۲۰۲۶)
- در `bin/record-payment-refund.php` هنگام رسیدن مجموع استردادهای یک پرداخت دارای `status=review` و `booking_id=NULL` به کل مبلغ، دیگر `slots.booked_count` کاهش نمی‌یابد. در `PaymentConfirmationService::recordVerifiedReview` نگهداشت ظرفیت هنگام تأیید دریافت بانکی و عدم ایجاد رزرو آزاد شده است؛ کسر مجدد موقع استرداد می‌توانست ظرفیت نوبت/hold دیگری در همان slot را کم کند، یا استرداد را به‌اشتباه ناموفق سازد.
- یک آزمون یکپارچهٔ واقعی `tests/payment-refund.php` به CI افزوده شد: با ظرفیت دیگری که از قبل اشغال است، استرداد جزئی و کامل، وضعیت `refunded`، تغییرنکردن `booked_count` و جلوگیری از ثبت تکراری مبلغ بررسی می‌شود. سوابق مالی و قفل سازمان/پرداخت در همان تراکنش حفظ شده‌اند. هیچ Migration نیاز نیست و انتقال واقعی وجه همچنان خارج از سامانه و وابسته به تأیید مستقل است.
- محدودیت‌های باز: بازیابی تمام حالت‌های پرداخت/استرداد نامشخص، اثبات دقیق مالکیت هر capacity hold در گذرگاه تأیید و انقضا، آزمون واقعی درگاه/بانک و سناریوهای همزمانی باید جداگانه بررسی شوند. اجرای CI این commit باید تأیید شود؛ قابلیت تکمیل نسخه 1.0.0 محسوب نمی‌شود.


## M08/M10 — وضعیت نهایی استرداد و گزارش تطبیق مالی هر واحد (۱۳ دسامبر ۲۰۲۶)
- `bin/record-payment-refund.php`: پس از ثبت استرداد **کاملاً تأییدشدهٔ بیرونی** و رسیدن مجموع مبالغ دفتر `booking_payment_refunds` به `payable_irr`، وضعیت پرداخت چه در `review` و چه در `paid` به `refunded` می‌رود. این تغییر تنها مالی است: رزرو تأییدشده، ظرفیت slot، رسید و تاریخچه بانک دست‌نخورده باقی می‌مانند؛ هیچ انتقال وجه خودکار یا لغو رزرو انجام نمی‌شود. سقف استرداد و قفل‌های سازمان/پرداخت قبلی حفظ شده‌اند.
- `bin/audit-booking-finances.php` یک گزارش JSON فقط‌خواندنی، با ورودی اجباری شناسه واحد، شامل تعداد و خالص وجوه تأییدشده، جمع استردادها و مغایرت‌ها/نیازهای بررسی دستی ارائه می‌دهد. گزارش به همان سازمان محدود است، کلید بانک و مشخصات شخصی را افشا نمی‌کند و حداکثر ۱۰۰۰ ردیف جزئیات را با شمارش کل و پرچم truncated برمی‌گرداند. شیوه استفاده در `docs/FINANCE_RECONCILIATION.fa.md` آمده است.
- `tests/payment-refund.php` اکنون سناریوی پرداخت قطعی دارای رزرو را هم با استرداد جزئی/کامل، حفظ رزرو و ظرفیت، ممنوعیت استرداد اضافی و آزمون خروجی گزارش مالی پوشش می‌دهد. همان تست از workflow موجود اجرا می‌شود. بدون Migration جدید و بدون دست‌زدن به Apache/دیتابیس عملیاتی.
- **باقی:** تایید CI این Commit، استرداد واقعی در درگاه، سیاست‌های حقوقی استرداد، تطبیق گردش حساب بانکی مستقل، گزارش UI با مجوز نقش، سناریوهای همزمانی و انتقال با اختلاف تعرفه. این قابلیت به تنهایی تکمیل M08/M10 یا آمادگی نسخه 1.0.0 محسوب نمی‌شود.


## M09/M12 — کنترل شروع خدمت صف و قفل واحد (۱۳ دسامبر ۲۰۲۶)
- `src/Application/Repository/QueueTicketRepository.php`: عملیات `serve` فقط روی بلیت فراخوانی‌شده `called` پذیرفته می‌شود و عبور مستقیم از `waiting` به `serving` ممنوع است. در صورت وجود ارائه‌دهنده، صحت فعال‌بودن و مالکیت واحد با `FOR UPDATE` بررسی می‌شود؛ اگر بلیت دیگری برای همان ارائه‌دهنده در وضعیت `serving` باشد، شروع خدمت دوم با 409 و بدون ثبت رویداد رد می‌شود. `finish` همچنان ظرفیت سرویس بعدی را آزاد می‌کند.
- `src/Application/Service/ReceptionService.php`: تمام عملیات پذیرش/صف یک واحد ابتدا ردیف سازمان را با `FOR UPDATE` قفل می‌کنند تا درخواست‌های همزمان بلیت‌های مختلف یک واحد به‌شکل سریال بررسی شوند. مسیرهای مالی و وضعیت حضور همچنان در همان تراکنش و در صورت شکست rollback می‌شوند.
- `tests/queue-flow.php` با MySQL واقعی، عبور غیرمجاز `waiting→serving`، منع خدمت همزمان یک ارائه‌دهنده، صحت رویدادها، امکان خدمت پس از پایان بلیت قبلی و جدا‌سازی واحد را بررسی می‌کند؛ فایل به CI اضافه شد. هیچ Migration جدید لازم نیست.
- **باقی:** تایید CI این Commit، صف بدون ارائه‌دهنده و صف مرکزی چندواحدی، ظرفیت همزمان قابل تنظیم بالاتر از یک، تخمین انتظار و اولویت، آزمون بار و چنداتصالی واقعی و قفل‌های مشترک با همه مسیرهای تغییر رزرو. محدودیت فعلی برای هر ارائه‌دهنده در هر واحد **یک** خدمت فعال است؛ قابل تنظیم نیست. بدون آزمون واقعی و معیارهای پذیرش کامل نمی‌توان نسخه 1.0.0 را آماده دانست.


## M08/M09/M10 — جمع همه پرداخت‌ها و استردادها در مانده پذیرش (۱۳ دسامبر ۲۰۲۶)
- `src/Application/Service/ReceptionService.php` دیگر نخستین `booking_payment_intents` متصل به رزرو را به‌عنوان کل دریافت آنلاین انتخاب نمی‌کند. به‌جای آن تمام پرداخت‌های تأییدشدهٔ سرور با `paid_at` و `provider_reference` و وضعیت `paid` یا `refunded` برای همان `booking_id` جمع می‌شوند؛ استردادهای هر پرداخت ابتدا به تفکیک `payment_id` تجمیع و سپس یک بار از مبلغ دریافت کسر می‌شوند. تغییر به روش پارامتری و فقط‌خواندنی است و سوابق بانکی/ظرفیت را تغییر نمی‌دهد.
- `tests/payment-refund.php` یک پرداخت دوم دارای رزرو را با استرداد کامل پرداخت اول و استرداد جزئی دوم آزمایش می‌کند؛ دو بار تغییر مانده و تطبیق با خروجی گزارش مالی آزموده می‌شود. بدون Migration؛ فایل تست از قبل در CI اجرا می‌شود.
- محدودیت‌ها: این پیاده‌سازی اعتبارسنجی زنجیره تولید پرداخت دوم، سیاست استرداد، تطبیق واقعی بانک، تکمیل دریافت نقدی/کارتخوان و مجوز مدیریتی گزارش را جایگزین نمی‌کند. نتیجه CI این Commit باید بررسی شود و تا قبل از پذیرش امنیت/استقرار و تست واقعی پرداخت ادعای تکمیل M08/M10 یا انتشار 1.0.0 نداریم.


## M08/M09/M10 — اصلاح schema چندپرداختی و خطای CI مانده پذیرش (۱۳ دسامبر ۲۰۲۶)
- در CI commit `667aebc`، `tests/payment-refund.php` با خطای MySQL 1062 `Duplicate entry ... booking_payment_intents.booking_id` شکست خورد؛ دلیل محدودیت UNIQUE در migration 012 و schema اصلی بود، نه جمع‌زدن SQL. نسخه هدف تسویه چندمرحله‌ای است، بنابراین محدودیت ساختاری اصلاح شد؛ قبلاً هر رزرو فقط یک intent متصل می‌پذیرفت.
- `database/migrations/045_multiple_booking_payments.sql` ابتدا شاخص غیرمنحصربه‌فرد `idx_payment_booking(booking_id,id)` را می‌سازد و سپس unique قدیمی `booking_id` را حذف می‌کند. `database/schema.sql` برای نصب جدید با همین مدل هماهنگ شده است. FK رزرو و unique توکن/authority بانکی پابرجاست؛ هیچ رکورد یا سابقه مالی بازنویسی نمی‌شود. به علت خالی‌بودن دیتابیس توسعه، اجرای migration مجاز است، اما در این تغییر هیچ دیتابیس کاربر مستقیماً دست‌کاری نشده است.
- `ReceptionService::balance()` همهٔ پرداخت‌های سرور-تأییدشدهٔ متصل به رزرو را پس از محدودسازی همان رزرو، به تفکیک `payment_id` و پس از کسر استردادها جمع می‌کند. یک پرداخت با چند سطر refund چندبار شمرده نمی‌شود؛ خروجی برای تسویه و درخواست دریافت دستی استفاده می‌شود.
- `tests/payment-refund.php` وجود شاخص غیر unique روی booking_id، ثبت دو پرداخت متصل به یک رزرو، استرداد کامل اول و جزئی دوم، مانده ۳۰/۲۰ هزار ریال، و سازگاری گزارش مالی با مانده را بررسی می‌کند. تست در CI قبلی فعال است؛ **نتیجه CI جدید باید تأیید شود**.
- **باقی:** مسیر عمومی ایجاد و تسویه قسط آنلاین دوم هنوز پیاده‌سازی نشده و این تغییر تنها schema و جمع حساب را برای آن آماده می‌کند. سیاست انتقال رزرو دارای چند پرداخت، اختلاف تعرفه، استرداد واقعی در درگاه، تست ارتقای migration 045 از دیتابیس قدیمی دارای داده، نظارت/مجوز نقش، و سناریوهای همزمانی باید تکمیل شوند. این اصلاح به‌تنهایی تکمیل M08/M10 یا آمادگی انتشار نیست.


## M08/M10 — اصلاح fixture استرداد دوم پس از CI (۱۳ دسامبر ۲۰۲۶)
- CI commit `03aae03` پس از عبور از اسکریپت نصب schema و ساخت دو پرداخت، در `tests/payment-refund.php` با خطای MySQL `Unknown column actor_id` شکست خورد. ستون `actor_id` در جدول `booking_payment_refunds` وجود ندارد و تست جدید به اشتباه آن را در INSERT استفاده کرده بود.
- تست با چهار ستون واقعی `payment_id`، `amount_irr`، `external_reference` و `reason` هماهنگ شد. قرارداد دیتابیس/منطق مالی production تغییر نکرده؛ Migration 045 از مرحله خطای اولیه عبور کرده، اما آزمون CI این commit باید دوباره تأیید شود. بررسی واقعی انتقال وجه و باقی الزامات M08/M10 همچنان بازند.


## M08/M10 — رفع فرض نادرست ترتیب ردیف‌های گزارش در آزمون مالی (۱۳ دسامبر ۲۰۲۶)
- CI commit `d495e3a` در سناریوی `payment-refund.php` با پیام `finance audit highlights verified payment lacking booking` شکست خورد؛ پس از ثبت استرداد جزئی دوم، نخستین سطر گزارش به `partial_refund` اختصاص دارد و لزوماً خطای `paid_without_booking` نیست.
- آزمون اصلاح شد تا در کل `findings` به دنبال `paid_without_booking` مربوط به شناسه پرداخت آزمایشی بگردد، نه اندیس صفر؛ همچنان دقیقاً یک مغایرت بحرانی لازم است. کد گزارش، Schema و محاسبات مالی تغییر نکردند. نتیجه CI اصلاح جدید نیازمند تایید است.


## M08/M10/M17 — آزمون ارتقای migration 045 از ساختار قدیمی (۱۳ دسامبر ۲۰۲۶)
- `tests/sql/045_booking_payment_legacy_fixture.sql` فقط در CI یک دیتابیس MySQL مجزا با جدول‌های والد حداقلی ایجاد می‌کند. WorkFlow ابتدا migration 012 را روی آن اجرا می‌کند، یک پرداخت متصل به booking را قبل از تغییر ساختار وارد می‌کند، migration 045 را اجرا و سپس پرداخت دوم همان booking را می‌سازد. حفظ دو ردیف، نبود کلید unique روی booking_id و وجود شاخص غیرمنحصربه‌فرد با assertions واقعی information_schema بررسی می‌شوند.
- این آزمون، مسیر ارتقای قدیمی را از مسیر نصب تمیز جدا و از بازنویسی داده‌ها جلوگیری می‌کند. وابستگی‌های خارجی بانکی و ظرفیت production در این fixture حضور ندارند؛ تست امنیت، snapshot واقعی بانک، داده تاریخی و همزمانی کامل همچنان باقی است. نتیجه CI این Commit باید تایید شود.


## M06/M08/M10 — اصلاح انتقال رزرو دارای چند قسط تأییدشده (۱۳ دسامبر ۲۰۲۶)
- `src/Application/Service/BookingMutationService.php`: پس از migration 045 یک booking می‌تواند چند پرداخت تأییدشده داشته باشد. کنترل قدیمی به‌اشتباه برابری `total_irr` **تک‌تک** رکوردها با کل تعرفه را می‌خواست. کنترل جدید تمام intentهای مرتبط را با `FOR UPDATE` می‌خواند، `status=paid`، `paid_at`، `provider_reference` و مالکیت واحد/مشتری را بررسی می‌کند؛ مجموع `payable_irr` از `bookings.fee_irr` بیشتر نباشد. وجود حتی یک سطر در `booking_payment_refunds` یا hold/review بدون رزرو برای مشتری در slot قبلی، انتقال را مسدود می‌کند. کنترل طول بازهٔ اصلی و مقصد برای تمام رزروهای پرداخت‌شده افزوده شد؛ تعرفه خدمت همچنان با `selectedService` بررسی می‌شود. هیچ رکورد بانکی یا مبلغ تاریخی بازنویسی و هیچ Migration اضافه نشد.
- `tests/service-flow.php` اکنون برای رزرو آزمون دو رکورد پرداخت هرکدام `payable_irr=250000` با snapshot کل ۵۰۰هزار ریال درج می‌کند؛ تلاش انتقال به زمان پُر را رد، انتقال به زمان مجاز را تایید، ثابت‌ماندن هر دو اثبات بانک/slot قدیمی و جلوگیری از انتقال هنگام ثبت استرداد جزئی را بررسی می‌کند. حذف دفتر استرداد قبل از intent در پاکسازی آزمون انجام می‌شود.
- **باقی:** طراحی رسمی checkout قسط دوم، استرداد واقعی در درگاه، انتقال با اختلاف قیمت/بین واحدها، مجوزهای UI، محافظت از همزمانی تمام مسیرهای استرداد و اسناد بانکی، آزمون امنیت/بار و معیارهای پذیرش M18. این تغییر تکمیل پروژه یا انتشار 1.0.0 نیست. نتیجه CI جدید باید تأیید شود.


## M06/M08 — مستندسازی محدودیت انتقال پرداخت‌شده (۱۳ دسامبر ۲۰۲۶)
- در `BookingMutationService` توضیح کنار guard مدت/تعرفه اصلاح شد تا روشن باشد برای رزروهای بدون خدمت، تعرفه callback مقصد با snapshot مبلغ booking مقایسه می‌شود و برای رزروهای دارای خدمت، eligibility از ارائه‌دهنده و fee موجود کنترل می‌شود؛ هر دو مورد مدت بازه اصلی و مقصد را نیز برابر نگه می‌دارند. منطق عملیاتی از commit قبلی تغییری نکرده است.
- `tests/service-flow.php` در commit پیشین کنترل چند قسط، حفظ مستندات بانکی و عدم تغییر هنگام استرداد را پوشش داد و هر دو اجرای GitHub Actions برای commit `dfc60dd` موفق بودند. وضعیت این اصلاح مستنداتی باید از CI این commit تایید شود.
- طبق AGENTS و الزامات M18، سبزبودن CI به تنهایی برابر با تکمیل نسخه 1.0.0 نیست. PR شماره 18 همچنان دارای موارد باز مالی، امنیت، رسید، نمایشگر و استقرار است؛ لذا تا عبور از تمام گیت‌های پذیرش نسخه 1.0.0 در حالت Draft نگه داشته می‌شود. `main` نباید صرفاً با تایید تست‌های موجود به عنوان نسخه آماده انتشار تغییر داده شود.


## M08/M10 — پرداخت تکمیلی رزرو موجود و تفکیک ظرفیت (۱۳ دسامبر ۲۰۲۶)
- `database/migrations/046_payment_topup_purpose.sql` و `database/schema.sql`: افزوده‌شدن `booking_payment_intents.purpose ENUM('booking','topup') DEFAULT 'booking'`. پرداخت‌های قدیمی به صورت خودکار `booking` باقی می‌مانند. `topup` بر خلاف hold اولیه، ظرفیت جدیدی تخصیص نمی‌دهد و هنگام expire/reconcile/review نباید `slots.booked_count` را کاهش دهد.
- `PaymentTopUpService` و `PaymentIntentRepository::createTopUp`: برای نوبت تأییدشدهٔ متعلق به مشتری، با قفل شرکت/واحد و خود رزرو، مانده خالص تسویه محاسبه و یک درخواست درگاه برای **تمام مانده واقعی ریالی** ساخته می‌شود. پرداخت باز یا نیازمند بررسی قبلی، تغییر مالکیت، تاریخ گذشته، واحد غیرفعال و مانده صفر رد می‌شوند. snapshot درگاه رمزگذاری می‌شود؛ پرداخت مرحله دوم به `booking_id` اصلی متصل است و `slot_id` و تاریخچه پرداخت قبلی بازنویسی نمی‌شود.
- `TopUpController` با مسیر POST `topup`، محافظ CSRF موجود، محدودکننده دفعات، اعتبارسنجی HTTPS callback و درگاه مؤثر واحد، فرم «پرداخت مانده» در داشبورد مشتری را فعال می‌کند. مبلغ فرم صرفاً نمایشی است؛ در POST، مبلغ فقط از بانک اطلاعاتی محاسبه می‌شود. هیچ وابستگی CDN و تغییری در Apache نیست.
- `PaymentGateway` قرارداد جداشده از `ZarinpalGateway` برای آزمون بدون شبکه است. `PaymentCheckoutService` پیش از درخواست به بانک وضعیت/مالکیت رزرو موجود و مانده را کنترل می‌کند. `PaymentConfirmationService` پس از تأیید سمت سرور بانک برای `purpose=topup` همان رزرو را تسویه می‌کند، نه رزرو دوم ایجاد و نه ظرفیت آزاد/اشغال می‌کند. اگر رزرو یا مانده تغییر کرده باشد، سند دریافت بانکی به وضعیت `review` منتقل می‌شود و رسیدگی دستی لازم است. Callback تکراری `paid` شناسه همان رزرو را برمی‌گرداند.
- `bin/expire-payment-holds.php`، `bin/reconcile-payment.php`، کنترل active hold اولیه و محاسبات ظرفیت ارائه‌دهنده/منبع فقط برای `purpose=booking` از ظرفیت کم/به آن اضافه می‌کنند. استرداد مالی همچنان فقط بعد از تایید خارجی و ثبت immutable ledger مجاز است.
- `tests/payment-topup.php` با fake gateway بدون درخواست شبکه و MySQL، مانده از یک پرداخت قبلی، شروع مرحله دوم، جلوگیری از درخواست تکراری، تفکیک مشتری، callback موفق/تکراری، باقی‌ماندن ظرفیت، callback پس از لغو و expire بدون آزادسازی ظرفیت را بررسی می‌کند. CI آزمون migration 046 روی ساختار 012→045 همراه با داده موجود را نیز اجرا می‌کند. **نتیجه CI این Commit باید بررسی شود.**
- محدودیت‌های باز: درگاه واقعی/وب‌هوک و مغایرت بانکی، قفل توزیع‌شده در فرآیند بازیابی verification، دریافت جزئی اختیاری از UI، پرداخت پس از شروع خدمت، اسناد و گزارش‌های جامع رسید/استرداد، سیاست اختلاف تعرفه و انتقال بین واحدها، تست امنیت/بار و گیت‌های M18. این تغییر تکمیل همه ماژول‌ها یا تأیید انتشار نسخه 1.0.0 نیست.


## M08/M10/M15 — اصلاح مرزبندی MVC در پرداخت مانده (۱۳ دسامبر ۲۰۲۶)
- CI commit `49d2ccb` در `tests/architecture.php` به دلیل استفاده مستقیم از `db()` در `src/pages/dashboard.php` شکست خورد. `attachCustomerTopUpBalances` به `src/repositories/customer-topups.php` منتقل شد؛ صفحه فقط داده‌های نمایشی را دریافت می‌کند. مسیر پرداخت تکمیلی و Schema بدون تغییر مانده‌اند. نتیجه CI جدید باید تایید شود.


## M08/M10/M15 — حذف بلوک قدیمی محاسبه داشبورد پس از CI (۱۳ دسامبر ۲۰۲۶)
- CI commit `5e9be97` همچنان `SQL in controller: dashboard` را نشان داد، چون بلوک قبلی `db()` پس از افزودن Repository تازه، در صفحه باقی مانده بود. این بلوک تکراری حذف شد و صرفاً `attachCustomerTopUpBalances($rows)` در کنترلر ماند. هیچ تغییر در منطق تسویه، بانک یا Schema در این اصلاح انجام نشد. نتیجه CI جدید باید تایید شود.


## M08 — سازگاری آزمون قدیمی با فیلد purpose (۱۳ دسامبر ۲۰۲۶)
- CI commit `c558d41` در `tests/service-booking.php` شکست خورد: Fixture بازتابی `recordVerifiedReview` فقط `id` را پاس می‌دهد، نه ستون جدید `purpose`. برای سازگاری داده‌های قدیمی، فقدان purpose به معنی `booking` در نظر گرفته شد؛ پرداخت واقعی `topup` همچنان ظرفیت را آزاد نمی‌کند. نتیجه CI جدید باید تایید شود.


## M04/M03 — تاریخ‌های اضافه‌کاری مستقل ارائه‌دهنده (۱۴ دسامبر ۲۰۲۶)
- `database/migrations/047_provider_date_openings.sql` و `database/schema.sql`: جدول `provider_date_openings` با قید ارائه‌دهنده، واحد، تاریخ، شروع/پایان، ظرفیت ۱ تا ۱۰۰۰ و یادداشت؛ سازگار با نصب تمیز و migration بعد از 046. رکوردهای هفتگی/گذشته بازنویسی نمی‌شوند.
- `ProviderAvailabilityRepository` ساعات اضافهٔ تاریخ را در کنار برنامه هفتگی بررسی می‌کند. بازه باید کامل پوشش داده شود؛ اگر هر دو برنامه همزمان پوشش دهند، حداقل ظرفیت به‌عنوان سقف محافظه‌کارانه استفاده می‌شود. `provider_absences` همچنان بر همه ساعات اولویت دارد؛ ظرفیت اشغال‌شده رزروهای تأییدشده و hold اولیه (نه topup) را همزمان بررسی می‌کند.
- `src/services/providers.php` با `provider_opening` و `provider_delete_opening`، validation بازه/روز/ظرفیت، بررسی عدم هم‌پوشانی، احراز مدیر و قفل واحد را انجام می‌دهد؛ `src/pages/manage.php` و `src/views/partials/providers.php` با فرم شمسی RTL و فهرست حذف متصل شدند؛ `src/repositories/providers.php` فهرست tenant-scoped تاریخ‌های جاری/آتی را می‌خواند.
- `tests/service-booking.php` پوشش ارائه‌دهنده بدون نوبت هفتگی، تاریخ خارج از محدوده، عدم حضور مقدم، hold درگاه، حذف تاریخ و استقلال ارائه‌دهندهٔ واحد دیگر را اضافه کرده است؛ CI migration 047 روی schema قبلی را نیز می‌آزماید.
- این تغییر **فقط ساعت اضافهٔ تاریخ‌دار** است؛ به‌صورت خودکار زمان کاری پایهٔ واحد را افزایش نمی‌دهد و نوبت‌های موجود را تغییر نمی‌دهد. طراحی تعطیلی روز کامل، ظرفیت بدون ساعت هفتگی در UI، تغییر تعرفه در تاریخ خاص، فروش واقعی، تست بار و سایر گیت‌های M18 هنوز باقی‌اند. نتیجه CI آخرین commit نیازمند تأیید است.


## M08/M16 — حفاظت تأیید پرداخت از پاسخ‌های دیررس و نگهداری شواهد بانکی (۱۴ دسامبر ۲۰۲۶)
- `database/migrations/048_payment_verification_fencing.sql` و `database/schema.sql`: ستون nullable `booking_payment_intents.verification_claim CHAR(32)` و جدول افزایشی `booking_payment_verification_evidence` با قید یکتای (payment_id,verification_claim) ثبت می‌شوند. داده‌های قبلی در ارتقا حفظ شده و claim آنها NULL است.
- `PaymentConfirmationService`: هر تلاش تأیید بانکی پیش از تماس خارجی یک claim تصادفی ۱۶بایتی ثبت می‌کند. پاسخ تأییدشدهٔ درگاه ابتدا در دفتر شواهد ذخیره می‌شود؛ پس از اخذ قفل واحد و پرداخت، تطبیق claim فعلی با `hash_equals` شرط تغییر وضعیت مالی و ساخت نوبت است. تلاش منسوخ دیگر نمی‌تواند تلاش جدید را به `review` ببرد یا نوبت ثبت کند. این دفتر **سند تأیید مستقل** است و در تراز مالی تا حل مغایرت به‌تنهایی دریافت قطعی منظور نمی‌شود.
- `bin/recover-payments.php`: stale claim پس از حد انقضای قبلی (۱۰ دقیقه) با تغییر به review باطل می‌شود. در صورت وجود شواهد تأیید بانکی، Worker از تلاش خودکار مجدد برای آن پرداخت صرف‌نظر می‌کند تا اپراتور وضعیت واقعی بانک را تطبیق دهد.
- `bin/reconcile-payment.php`: دستور «بسته‌شدهٔ بی‌وجه» وقتی پاسخ تأییدشدهٔ بانک در دفتر شواهد وجود دارد، امکان آزادسازی ظرفیت و ثبت failed ندارد. `bin/audit-booking-finances.php` مغایرت `bank_verified_attempt_needs_reconciliation` را در موارد نیازمند رسیدگی نمایش می‌دهد.
- `tests/payment-verification-fencing.php`: آزمون MySQL و درگاه شبیه‌سازی‌شده برای callback idempotent، ثبت شواهد، از دست رفتن claim در طول verify، عدم ساخت نوبت/آزادسازی ظرفیت با پاسخ دیررس، بازیابی، گزارش حسابرسی و جلوگیری از بستن پرداخت تأییدشده به‌عنوان بدون وجه. `tests/payment-topup.php` پاکسازی دفتر شواهد را هم اضافه می‌کند؛ CI آزمون migration 048 را روی fixture ارتقایی 012→045→046 و تست جدید را اجرا می‌کند.
- **باقی:** شواهد در خطای شبکه پس از برداشت وجه و پیش از بازگشت پاسخ verify ممکن است در برنامه ثبت نشوند و باید از بانک به صورت مستقل تطبیق شوند؛ مسیر خودکار استرداد، تطبیق مستقیم صورت‌حساب، سیاست نگهداری شواهد بانکی، آزمون استرس طولانی، درگاه زنده و دیگر گیت‌های M18 هنوز بازند. این اقدام جایگزین ممیزی کامل مالی و انتشار نهایی نیست؛ نتیجهٔ CI Commit باید جداگانه بررسی شود.


## M08/M16 — مالکیت صریح ظرفیت payment hold و Backlog پروژه (۱۴ دسامبر ۲۰۲۶)
- `database/migrations/049_payment_capacity_ownership.sql` و `database/schema.sql`: افزوده‌شدن `capacity_reserved TINYINT UNSIGNED` با CHECK صفر/یک به `booking_payment_intents`؛ مهاجرت قبلی‌ها بر پایهٔ purpose، وضعیت، `paid_at` و `booking_id` بدون بازنویسی مبلغ یا حذف دریافت‌ها مقدار اولیه را تعیین می‌کند. فقط booking intent اولیهٔ نامشخص و بدون دریافتِ هنوز باز ظرفیت را مالک می‌داند؛ topup و paid/refunded و review تأییدشده فاقد hold هستند.
- `PaymentIntentRepository`: ایجاد پرداخت اولیه `capacity_reserved=1` و پرداخت تکمیلی `capacity_reserved=0`. `PaymentConfirmationService`: تنها پرداختِ مالک می‌تواند `booked_count` را کاهش دهد؛ مالکیت در همان تراکنشِ ثبت اثبات بانک پاک می‌شود. در پرداخت موفق، شمارش از مالکیت intent به booking منتقل می‌شود و flag صفر است. تکرار رسیدگی ظرفیت رزرو دیگری را آزاد نمی‌کند؛ تناقض شمارنده با مالکیت rollback و پروندهٔ مالی را بدون تخریب ظرفیت نگه می‌دارد.
- `bin/expire-payment-holds.php` و `bin/reconcile-payment.php`: آزادسازی ظرفیت به `purpose='booking' AND capacity_reserved=1` مشروط شده و وضعیت terminal و مالکیت صفر در یک تراکنش ثبت می‌شوند. `ProviderAvailabilityRepository` و `ResourceAvailabilityRepository` فقط hold واقعاً مالک ظرفیت را در اشغال همزمان لحاظ می‌کنند. شمارندهٔ `slots.booked_count` همچنان شامل رزرو تأییدشده و hold اولیه است.
- `tests/service-booking.php` اثبات می‌کند رسیدگی تکراری به پرداختِ review ظرفیت رزرو فرد دیگر را کم نمی‌کند؛ `tests/service-flow.php` مالکیت hold اولیه؛ `tests/payment-topup.php` عدم مالکیت topup و پس از موفقیت؛ `tests/payment-verification-fencing.php` انتقال مالکیت موفق و عدم تغییر مالکیت تلاش منسوخ؛ `tests/architecture.php` قراردادهای ایمنی را بررسی می‌کند. CI migration 049 را روی fixture نسخه 012→045→046→048 با سه پرداخت دارای وضعیت‌های تاریخی آزمایش می‌کند.
- **فهرست نواقص فعلی:** `docs/REMAINING_WORK.fa.md` با ۶ مانع P0 و ۱۲ قابلیت P1 و ۴ اقدام P2، بر پایهٔ requirements و مرور کد تا HEAD قبلی، ایجاد شد. برخی نیازمندی‌ها پایه دارند ولی هنوز معیار پذیرش نهایی ندارند؛ این سند مانع حذف ناخواسته الزامات باز است.
- **محدودیت/تصمیم:** در پایگاه‌های دارای سوابق مغایرت قدیمی که وضعیت intent و شمارندهٔ slot قبلاً دستی مخدوش شده، flag مهاجرت به‌تنهایی وضعیت واقعی حساب/ظرفیت را ثابت نمی‌کند و نیازمند audit قبل از استقرار است؛ قواعد استرداد، درگاه زنده، تقویم انتقال چندواحدی و M18 هنوز بازند. این Commit توسعه‌ای است، نه انتشار نسخه 1.0.0. نتیجه CI جدید هنوز باید بررسی شود.


## M08/M16 — نتیجه CI مالکیت ظرفیت و آماده‌سازی PR #21 (۱۴ دسامبر ۲۰۲۶)
- commit `6f1b87cc088b85f5d1cddff7820879057c48f05a` در GitHub Actions run `49215154133` **success** ثبت شد؛ شامل PHP lint، آزمون معماری، ارتقای 049 روی fixture نسخه قبلی، آزمون MySQL رزرو/پرداخت، و مرورگر. گزارش نواقص `docs/REMAINING_WORK.fa.md` بر اساس شواهد جدید به‌روزرسانی شد و P0-03 دیگر به عنوان مانع باز محسوب نمی‌شود. [PR #21](https://github.com/cognitive-kernel/Queuing-system/pull/21) هنوز به merge و CI پس از merge نیاز دارد. ادغام نسخهٔ توسعه‌ای به معنی تأیید انتشار 1.0.0 نیست.


## ۱۴ دسامبر ۲۰۲۶ — M14: اعتبارسنجی بازه گزارش
- تفکیک بررسی معتبر بودن تاریخ‌های `from`/`to` از ساخت شیء تاریخ در `ReportPeriod`؛ حفظ خطای 422 برای تاریخ نامعتبر، معکوس و فاصلهٔ بالای ۳۶۶ روز.
- افزودن تست مرزی به `tests/core.php` برای ۳۶۶/۳۶۷ روز، روز کبیسه و تاریخ/ترتیب نامعتبر.
- بدون migration و بدون تغییر ساختار یا دادهٔ دیتابیس. تأیید CI و ادغام باید جداگانه بررسی شوند. ماژول M14 و سایر موارد `REMAINING_WORK` همچنان بازند.


## ۱۴ دسامبر ۲۰۲۶ — M14: اعتبارسنجی یکپارچه گزارش‌های مالی
- اعمال `ReportPeriod` به خلاصه پرداخت و تاریخچه مالی مدیر؛ رد کردن تاریخ غیرمعتبر، معکوس و فاصله بالای ۳۶۶ روز با کد 422.
- اعتبارسنجی زودهنگام بازه در `reportPage` برای خروجی CSV و نمایش HTML با قواعد یکسان.
- افزودن تست یکپارچه MySQL برای جداسازی داده سازمان‌ها، صادرات مالی، رد دسترسی غیرمجاز و خطاهای بازه؛ ثبت در GitHub Actions.
- بدون migration و بدون تماس با بانک واقعی. وضعیت تست CI/ادغام باید بعد از اجرای PR ارزیابی شود؛ P1-05 همچنان باز است.


## ۱۴ دسامبر ۲۰۲۶ — M11: رسیدهای ثابت پذیرش
- افزودن `IssuedReceiptService`، صدور رسید رزرو/دریافت ثبت‌شده/تسویه و ذخیره JSON snapshot با شماره ۳۲ کاراکتری تصادفی در جدول موجود `issued_receipts`؛ خواندن فقط در scope واحد مجاز.
- ثبت مسیر GET رسید، کنترل نمایش و چاپ مرورگر، فرم صدور و تاریخچه در پذیرش.
- آزمون MySQL برای تغییرناپذیری snapshot، حفاظت بین مستاجرها، خطای دریافت و تسویه بدون مبنای مالی و CI.
- بدون migration جدید؛ این مرحله گواهی پرداخت بانک، رسید PDF، QR یا قالب‌های چاپ تخصصی نیست. نتیجه CI و PR باید جداگانه بررسی شود.


## ۱۴ دسامبر ۲۰۲۶ — M09/M10/M16: جداسازی دسترسی پذیرش و مالی
- migration 050 جدول نقش‌های محلی اپراتور را با `reception`/`finance` و ثبت اعطاکننده ایجاد می‌کند؛ ثبت در schema نصب پاک.
- افزودن guardهای سمت سرور و مسیر محدود پذیرش با فرم‌های نقش‌محور؛ مسئول مالی ثبت دریافت/تخفیف انجام می‌دهد و نقش پذیرش دسترسی به ثبت مالی یا تنظیمات مدیر نمی‌گیرد.
- ابزار مدیریت و لغو نقش توسط مدیر واحد، لینک داشبورد، تست اختصاصی MySQL و کنترل اجرای migration در CI.
- سایر امکانات M09/M10 به‌خصوص تایید تخفیف، تفکیک بانک و صندوق و اصلاح غیرحذفی باز هستند؛ نتیجه PR و CI باید جداگانه تأیید شود.


## ۱۴ دسامبر ۲۰۲۶ — M10/M16: صف تأیید تخفیف و کنترل سقف مستقیم
- migration 051 و schema نصب پاک: جدول append-only درخواست/تصمیم تخفیف، سقف جداگانه اختیار مستقیم اپراتور مالی.
- ثبت مستقیم تخفیف تا سقف مصوب یا درخواست pending بالاتر از سقف بدون اثر در balance؛ تصمیم مدیر با قفل تراکنشی و ارزیابی مجدد مبلغ و وضعیت؛ جلوگیری از تأیید دوباره و تأیید توسط درخواست‌کننده.
- UI مدیر برای سقف مستقیم/تأیید/رد، وضعیت در پنل مالی، آزمون یکپارچه و تست migration.
- موارد کامل‌نشده P1-02 و P0 مالی برقرارند؛ تأیید CI و ادغام باید جداگانه مشاهده شود.


## ۱۴ دسامبر ۲۰۲۶ — M10/M11: برگشت اصلاحی دریافت بدون حذف تاریخچه
- افزودن `database/migrations/052_manual_receipt_corrections.sql` و clean schema برای دفتر اصلاح حسابداری دریافت‌های دستی؛ نگهداری دریافت اصلی، علت اصلاح، درخواست و تأییدکننده و توکن یکتا.
- سرویس اصلاح محدود به مدیر واحد و پذیرش باز، با قفل تراکنشی و جلوگیری از اضافه اصلاح؛ نمای مدیریت تاریخچه و ثبت اصلاح.
- محاسبه دریافت خالص در تسویه و رسیدهای تازه بر اساس مبلغ دریافت کمتر از اصلاحات؛ آزمون MySQL و ارتقا در GitHub Actions.
- این قابلیت تأیید یا استرداد بانکی نیست؛ سایر نیازمندی‌های P1-02 و P0 مالی برقرارند و CI/ادغام باید مستقل بررسی شود.


## ۱۴ دسامبر ۲۰۲۶ — M10/M11/M16: تفکیک دریافت غیرنقدی معلق و بررسی داخلی مستقل
- Migration 053 جدول تصمیم حسابداری برای رسیدهای کارتخوان و واریز را با یک تصمیم نهایی، مرجع مدرک داخلی، دلیل و تصمیم‌گیر ثبت می‌کند؛ رکورد دریافت و اصلاح قبلی بازنویسی نمی‌شود و دریافت‌های غیرنقدی قدیمی خودکار تأیید نمی‌شوند.
- دفتر محاسبه مشترک: نقد ثبت‌شده در حسابداری منظور می‌شود و POS/واریز فقط بعد از بررسی مستقل به وصول قابل‌احتساب اضافه می‌شود؛ مبلغ معلق برای جلوگیری از دریافت و تخفیف مضاعف رزرو می‌شود.
- کارتابل مدیر برای بررسی/رد، منع پذیرش توسط ثبت‌کننده، محافظت از tenant و درخواست تکراری، نمایش وضعیت و جلوگیری از تسویه با بررسی معلق؛ آزمون یکپارچه و upgrade در CI.
- پذیرش دستی مدیر جای تأیید خودکار بانک نیست و قابلیت تسویه واقعی بانک، صندوق و گزارش مغایرت هنوز باقی است. نتیجه CI/ادغام بعد از مشاهده ثبت خواهد شد.


## ۱۴ دسامبر ۲۰۲۶ — M14: گزارش تفصیلی وضعیت مالی دریافت‌های دستی
- افزودن خلاصه و خروجی کامل دریافت نقدی، کارتخوان و واریزی بر اساس واحد و تاریخ نوبت؛ نمایش مبلغ اولیه، اصلاحات ثبت‌شده، خالص، وضعیت بررسی داخلی، مبلغ معلق، ردشده و پذیرفته‌شده.
- افزودن CSV کامل مستقل از تعداد ردیف‌های صفحه و سازگار با Excel (BOM UTF-8) همراه با محافظت در برابر فرمول‌های ورودی.
- تست MySQL برای دامنه مجوز، جمع اصلاحات، تفکیک وضعیت و بازه گزارش؛ CI به‌روزرسانی شد. این گزارش تأیید بانکی یا مغایرت‌گیری خودکار نیست؛ نتیجه CI/ادغام بعد از مشاهده ثبت خواهد شد.


## ۱۴ دسامبر ۲۰۲۶ — M10/M14/M16: واردکردن CSV صورت‌حساب و تطبیق یک‌به‌یک
- Migration 054 + schema برای فایل‌های صورت‌حساب و ردیف‌های آن با شناسه خارجی یکتا به ازای حساب و شناسه فایل SHA-256؛ اجرای تراکنشی و عدم حذف دریافت اصلی.
- اعتبارسنجی CSV چهارستونی، جلوگیری از آپلود تکراری، محدودیت حجم/تعداد ردیف، کنترل سازمان و نقش مدیر، و تطبیق دقیق مبلغ/شناسه/روش/حساب بدون تأیید مصنوعی بانک.
- کارتابل مدیر برای آپلود و مشاهده نتایج؛ تست یکپارچه ساختگی، تست migration upgrade در CI؛ نتایج CI/ادغام پس از مشاهده ثبت خواهند شد.
- تطبیق فایل دستی به معنای تأیید API بانکی نیست. import مستقیم بانک، تراکنش خروجی، مبالغ مرکب و روال رفع مغایرت همچنان بازند.


## ۱۴ دسامبر ۲۰۲۶ — M10/M16: ثبت حسابرسی تصمیم مغایرت صورت‌حساب
- Migration 055 و schema برای یک تصمیم غیرحذفی به ازای ردیف بدون تطبیق با سند/علت و شناسه مسئول؛ جلوگیری از تطبیق دوباره یک دریافت.
- سرویس و فرم مدیریتی برای `investigate`، `unmatched_final` و `manual_link` با تفکیک سازمان، کنترل مبلغ/حساب، منع تأیید توسط ثبت‌کننده و محافظت CSRF.
- آزمون MySQL اختصاصی و آزمون ارتقای migration در CI. این تصمیم تأیید بانک نیست و نیازهای استرداد، تطبیق چندمرحله‌ای و دو امضا هنوز باقی است؛ نتیجه CI/ادغام پس از مشاهده ثبت خواهد شد.


## ۱۴ دسامبر ۲۰۲۶ — M06/P2-01: تعامل AJAX و به‌روزرسانی پنل به‌جای رفرش صفحه
- opt-in پاسخ JSON برای صفحه `manage-bookings` با حفظ مجوز/CSRF و fallback POST/Redirect/GET بدون JS؛ خطاها با status و متن ایمن در همان صفحه نمایش داده می‌شوند.
- JavaScript با Event Delegation برای فرم‌های مدیریتی، تصمیم‌های مالی، آپلود CSV، تغییر تقویم و Drag/Drop؛ فقط `data-ajax-region` های مرتبط تغییر می‌کنند و handlerهای تاریخ/تأیید مجدد نصب می‌شوند. محافظت از دوبار submit و پرهیز از تلاش مجدد خودکار مالی.
- ثبت الزام سراسری «هیچ عملیات محلی UI باعث reload کل صفحه نشود» در AGENTS، نیازمندی‌ها و سند جدید `UI_ASYNC_CONTRACT.fa.md`. تست Node ساختاری و redirect و CI اضافه می‌شوند. صفحه‌های دیگر، تست مرورگر end-to-end و مشکلات احتمالی UX باز هستند؛ نتیجه CI/merge فقط پس از مشاهده ثبت خواهد شد.


## ۱۴ دسامبر ۲۰۲۶ — M09/M06/P2-01: تعامل جزءبه‌جزء پذیرش و فهرست کاربران
- پاسخ JSON/redirect محدود برای `reception` و `users` در کنار `manage-bookings`، بدون تضعیف CSRF/مجوز سمت سرور و با fallback عادی در نبود JavaScript.
- بخش‌های مستقل `data-ajax-region`، Event Delegation، جلوگیری از ارسال همزمان، حفظ دکمه انتخاب‌شده و تاریخ/offset و بازگرداندن focus به کارت نوبت؛ بدون reload کامل سند.
- آزمون ساختاری Node/PHP جدید و CI؛ مستند معیار پذیرش سراسری AJAX به‌روز شد. تست مرورگر واقعی و پوشش سایر پنل‌ها هنوز باقی است؛ نتیجه نهایی PR/CI پس از مشاهده ثبت خواهد شد.


## ۱۴ دسامبر ۲۰۲۶ — M14/M01/P2-01: گزارش‌گیری AJAX بدون رفرش کامل
- رفع ارسال GET معمولی برای «نمایش گزارش» و «اعمال فیلتر درآمد اشتراک»؛ بازسازی فقط پنل فیلتر/نتایج مربوط به گزارش یا پنل اشتراک، بدون تغییر سایر تنظیمات صفحه.
- `src/core/http.php` و `public/index.php`: اجازه محدود JSON fragment فقط برای GET و رد پردازش خروجی CSV/رسید/عملیات POST در حالت AJAX. خروجی دانلود مثل قبل با لینک واقعی مرورگر باقی می‌ماند.
- اسکریپت‌های صفحه `reports.js` و `admin.js`، پشتیبانی Back/Forward و بازگرداندن focus پس از گزارش. افزودن تست Node/PHP برای محدودیت مسیر و Playwright برای رفتار واقعی DOM، خطا و دانلود فایل؛ پذیرش CI/ادغام بعد از مشاهده ثبت خواهد شد.
- ثبت مجدد شرط گزارش‌های آینده در `AGENTS.md`، نیازمندی‌ها و قرارداد UI. تمام گزارش‌ها/صفحات دیگر و تست‌های جامع امنیت/کارایی هنوز باقی هستند.


## ۱۴ دسامبر ۲۰۲۶ — M01/M03/M04/P2-01: ثبت تنظیمات واحد با AJAX
- صفحه `manage` به ۱۸ محدوده مستقل تبدیل شد؛ AJAX تمام فرم‌های داخل صفحه را بدون رفرش سند ارسال کرده و فقط بخش تأثیرپذیرفته و پنل‌های وابسته را به‌روزرسانی می‌کند. مسیر بدون JavaScript، مجوز سازمان، CSRF و جلوگیری از ارسال دوباره حفظ شد.
- نگاشت action به region در `public/assets/pages/manage.js`، رندر مجدد نقشه و انتخاب موقعیت با rebind در `location-map.js` و `location-picker.js`؛ خطاها در همان صفحه نمایش داده می‌شوند و فایل لوگو با FormData آپلود می‌شود.
- تست Node/PHP و Playwright درباره no-reload، isolation، focus و cross-tenant redirect؛ به‌روزرسانی CI و مستندات. نتیجه اجرای واقعی CI/ادغام بعد از مشاهده ثبت خواهد شد. سایر صفحات و معیار جامع P2-01 همچنان بازند.


## ۱۴ دسامبر ۲۰۲۶ — M02/P2-01: ثبت امن و AJAX تغییر رمز عبور
- اضافه شدن بررسی اجباری CSRF به `src/pages/account.php` قبل از احراز رمز و تغییر hash، با حفظ rate limit، session regeneration و چرخش توکن.
- فرم `account` تنها منطقه مرتبط را از پاسخ JSON همان صفحه جایگزین می‌کند و خطاهای 403/419/422 بدون reload نمایان می‌شوند؛ مسیر بدون JS همچنان برقرار است. تست Node و Playwright و lint JS در CI اضافه شدند؛ وضعیت merge باید جداگانه تأیید شود.


## ۱۴ دسامبر ۲۰۲۶ — M06/P2-01: تقویم رزرو و لغو مشتری بدون رفرش کامل
- به‌روزرسانی با AJAX فیلتر تاریخ در `book` و بازسازی فقط روز و ساعت‌های قابل رزرو با پشتیبانی History، بدون تغییر پنل معرفی مجموعه؛ فیلتر org پس از ادغام فیلدهای فرم دوباره اعتبارسنجی می‌شود.
- لغو مشتری از داشبورد با POST همان route امن، سپس GET جزئی داشبورد؛ فقط فهرست نوبت‌ها و وضعیت مالی وابسته جایگزین می‌شوند. `checkCsrf()` سمت سرور به مسیر لغو اضافه شد. خطاها در همان صفحه، بدون ارسال مجدد خودکار عملیات ثبت‌شده احتمالی، نمایش داده می‌شوند.
- تست Node/PHP و Playwright درباره no-reload، خطا، CSRF، کنترل سازمان و تفکیک عملیات رزرو/پرداخت، و اجرای آنها در GitHub CI. نتیجه CI/ادغام بعد از مشاهده ثبت خواهد شد؛ P2-01 تا پوشش همه صفحات باز است.


## ۱۴ دسامبر ۲۰۲۶ — M01/M20/P2-01: ثبت عملیات مدیر کل با AJAX محدود
- تبدیل فرم‌های `admin` به پاسخ جزئی پنج پنل مستقل و تأثیرپذیرفته: ایجاد مجموعه/مدیر، فهرست شرکت‌ها، اعتبار، پلن و تراکنش اشتراک. وضعیت فرم‌های نامرتبط هنگام ذخیره از بین نمی‌رود. POST تنها برای actionهای مشخص و همان superadmin/CSRF/rate-limit موجود مجاز است.
- حفظ فیلترهای گزارش پس از POST و انتقال نوع پیام flash مالی `notice_type` برای نمایش خطای صحیح؛ دانلود CSV و رسید از AJAX مستثنا باقی ماندند. تست Node/PHP، Playwright و CI اضافه شدند؛ وضعیت موفقیت PR/ادغام باید پس از اجرا ثبت شود.


## ۱۴ دسامبر ۲۰۲۶ — M06/P2-01: ثبت رایگان نوبت بدون بارگذاری مجدد صفحه
- انتخاب‌های واقعاً بدون مبلغ پرداخت با نشانه server-rendered از رزرو پولی تفکیک شدند؛ POST رایگان با AJAX و پاسخ کد رهگیری قطعی و تازه‌سازی فقط ظرفیت ساعت‌ها انجام می‌شود. سیاست و تعرفه در سرور پیش از هر درخواست درگاه دوباره بررسی می‌شود؛ پرداخت غیررایگان همچنان به PSP هدایت می‌شود.
- کنترل CSRF مرکزی، CAPTCHA، احراز هویت، محدودسازی درخواست و رزرو تراکنشی موجود حفظ شد. خطاهای ظرفیت و CSRF در همان فرم نمایش داده می‌شوند؛ در قطع شبکه یا عدم قطعیت پس از commit، POST تکرار خودکار ندارد. فعال‌سازی مجدد Turnstile پس از رندر محدود ساعت‌ها اضافه شد.
- تست Node/PHP، Playwright و lint مربوط به کد، خطا، قطع اتصال، حفظ DOM و مرز درگاه به CI افزوده شد؛ نتیجه واقعی تست و ادغام باید جداگانه بررسی شود.


## ۱۴ دسامبر ۲۰۲۶ — M02/P2-01: ثبت خطاهای ورود و ثبت‌نام با AJAX
- فرم ورود/ثبت‌نام با region مستقل و header محدود `auth-workspace` در خطا فقط پیام داخل همان فرم را تازه می‌کند؛ دیگر به دلیل رمز نادرست، موبایل تکراری یا نقص اعتبارسنجی، reload کامل سند لازم نیست. در موفقیت، navigation عادی به `dashboard`/`account` مجاز و امن است.
- CSRF/CAPTCHA/OTP، rate-limit، بازسازی session و چرخش توکن سمت سرور حفظ شدند. خطای شبکه یا نتیجه مبهم بدون تکرار خودکار POST؛ در خطای مشخص، CAPTCHA reset می‌شود. تست Node/PHP، Playwright و lint در CI افزوده شدند و نتیجه واقعی PR/ادغام باید بررسی شود.


## M13 / P2-01 — بازیابی بدون رفرش نمایشگر (۱۴ دسامبر ۲۰۲۶)
- شاخه `fix/m13-queue-display-reconnect-20261214`: در `public/assets/pages/queue-display.js` عقب‌نشینی تلاش بعدی در قطع شبکه و 429، کنترل شکل JSON قبل از تغییر state/cursor، و حذف اعلان‌های گذشته پس از reconnect انجام شده است. نمایشگر همچنان فقط DOM مرتبط را تغییر می‌دهد و هیچ فراخوان صف از نمایشگر ارسال نمی‌شود.
- `tests/queue-display-reconnect.cjs` و `docs/M13_DISPLAY_RECOVERY.fa.md` ایجاد و اجرای آنها در GitHub CI ثبت شد. تا زمانی که اجرای CI روی HEAD این شاخه و ادغام بررسی نشود «آزموده/ادغام‌شده» محسوب نمی‌شود. تست روی دستگاه، مرورگر، بار و نشست حقیقی باقی است. هیچ migration لازم نبوده و هیچ دیتابیس خارجی تغییر نکرده است.


## ۱۴ دسامبر ۲۰۲۶ — M02/P2-01: ارسال OTP و بازیابی رمز با فرم‌های جزئی
- ارسال کد موبایل و بازیابی رمز به `identity-workspace` و `identity-form` مجهز شدند؛ خطای ورودی بدون refresh کامل نمایش داده می‌شود. موفقیت ارسال کد بازیابی تنها فرم ورود کد را با GET امن عوض می‌کند و بازه‌های نامرتبط صفحه حفظ می‌شوند؛ پیمایش بعد از OTP ثبت‌نام و تغییر موفق رمز به صفحه دیگر استثناست.
- کنترل سمت سرور actionهای `send/reset` و حفظ CSRF/CAPTCHA/verifyOtp/rate-limit و نشست؛ جلوگیری از ارسال خودکار مجدد SMS هنگام قطع شبکه. آزمون Node/PHP و Playwright و lint مربوط به این مسیرها به CI افزوده شده‌اند؛ نتیجه PR/CI باید مشاهده شود.


## M17/P2-01 — تفکیک دارایی‌های هر ماژول (۱۴ دسامبر ۲۰۲۶)
- بر شاخه `refactor/modular-assets-and-partial-contract-20261214` پوشه‌های `public/assets/modules/<module>/css` و `js` و `public/assets/shared/css` و `js` برای ۳۵ فایل ایجاد شده‌اند و نسخه‌های قدیمی حذف خواهند شد. `src/views/layout.php` و نمایشگر تلویزیونی `src/views/queue-display.php` و ارجاع‌های تست/CI به مسیر جدید متصل شده‌اند. `tests/asset-layout.cjs` فایل‌های غایب، مسیرهای legacy و رفرش کل صفحه را بررسی می‌کند. قواعد مستند در `docs/ASSET_MODULE_LAYOUT.fa.md` و `AGENTS.md` قرار دارند.
- تغییر خالص ساختار دارایی‌هاست؛ منطق CSRF، سطح دسترسی، ارسال پیامک، پرداخت، پایگاه داده و migrationها تغییر نمی‌کنند. نتیجه CI و ادغام در گزارش نهایی ملاک خواهد بود؛ آزمون دستی دستگاه/شبکه/بانک جزو پذیرش باز باقی است.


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


## M11 / P1-01 — اصلاح نمایش دکمه چاپ رسید (۱۵ دسامبر ۲۰۲۶)
- **یافته:** CSS پیشین ماژول رسید `.page-receipt button{display:none!important}` را در تمام رسانه‌ها اعمال می‌کرد؛ بنابراین دکمه «چاپ» روی صفحه قابل مشاهده نبود. سربرگ و پاورقی نیز حتی پیش از چاپ مخفی می‌شدند.
- **اصلاح:** پنهان‌سازی chrome فقط در `@media print` انجام می‌شود و دکمه مشخص `.receipt-print-control` در نمایش عادی قابل‌مشاهده است. مسیر مالکیت CSS همچنان `public/assets/modules/receipt/css/receipt.css` و View در `src/views/receipt.php` است. تست ساختاری برای محافظت از print-only و اجرای بدون reload اضافه شد؛ migration نیاز نیست.
- **محدودیت:** این اصلاح به‌تنهایی چاپگر فیزیکی، PDF فارسی، QR، نسخه‌های چاپ 58/80/A4/A5 یا صدور انواع تکمیلی رسید را پیاده‌سازی نمی‌کند. P1-01 و تمام موانع انتشار باز می‌مانند. CI و نتیجه ادغام مستقل ثبت شود.


## M12 / P1-03 — ثبت نوبت حضوری منشی (۱۵ دسامبر ۲۰۲۶)
- منشی و مدیر دارای مجوز `requireReception` می‌توانند با شماره موبایل نرمال‌شده، پرونده مشتری موجود را بدون تغییر نام بازیابی یا برای شماره جدید پرونده با رمز تصادفی ناشناخته ایجاد کنند. شماره تکراری، پرونده غیرفعال، انتخاب خدمت خارج از واحد و رزرو تکراری رد می‌شود. دسترسی مستقیم به مسیر سرویس هم نقش را دوباره بررسی می‌کند. رمز پیش‌فرض قابل حدس، ارسال رمز به منشی یا تغییر اطلاعات مشتری موجود وجود ندارد؛ مالک حساب بعداً فقط از مسیر بازیابی هویت مجاز آن را فعال می‌کند.
- نوبت حضوری در جدول عادی `bookings` ثبت و ظرفیت عادی `slots`، ارائه‌دهنده، خدمت و منبع در تراکنش دارای قفل سازمان کنترل می‌شود؛ تعرفه نهایی به‌عنوان بدهی رزرو ثبت می‌شود، بدون آنکه پرداخت بانکی/دریافت جعلی ثبت شود. پرداخت واقعی صرفاً از قسمت مالی پذیرش با مجوز `requireFinance` ممکن است.
- برای روز جاری، انتخاب «مشتری حاضر است» در همان تراکنش `booking_receptions` و `queue_tickets` و رویداد صف را می‌سازد؛ روز آینده صرفاً رزرو می‌شود و در مراجعه ثبت حضور لازم دارد. نوبت گذشته یا خارج از پنجره زمان‌بندی و ظرفیت پذیرفته نمی‌شود. `reception_walkin_bookings` در migration 056 و schema مبدأ رزرو و شناسه یکتای درخواست را نگه می‌دارد؛ ارسال مجدد همان POST دوباره رزرو یا افزایش ظرفیت نمی‌سازد.
- فرم در `src/views/partials/reception-walkin.php` و CSS اختصاصی در `public/assets/modules/reception/css/reception.css` قرار دارد. نمایش روز یا ثبت نوبت فقط fragmentهای `walkin-create`، `reception-date` و `reception-operations` را با AJAX به‌روزرسانی می‌کند؛ بارگذاری کامل صفحه یا ارسال دوباره خودکار POST ممنوع است. `AGENTS.md` و تست‌های CI هم این قرارداد را کنترل می‌کنند.
- ثبت حضوری **خارج از ظرفیت زمانی تعریف‌شده**، انتظار بدون ساعت و تخصیص خودکار فوری به شلوغ‌ترین باجه، تخمین زمان، POS/رسید خودکار و ارسال پیامک تأیید تحویل‌شده هنوز پیاده نشده‌اند. این زیرمسیر مرحله اول P1-03 است و کل P1-03/P2-01 بسته محسوب نمی‌شود. تست با مرورگر نشست واقعی و دستگاه چاپ/نمایشگر همچنان باید انجام شود.


### اصلاح رگرسیون انتخاب ساعت خدمت (۱۵ دسامبر ۲۰۲۶)
- در رشته انتخاب HH:MM|service|provider|resource گروه شماره ۱ regex تنها ساعت بدون دقیقه را می‌گرفت؛ در هر دو مسیر عمومی `reserve` و حضوری `WalkInBookingService` استخراج دقیق پنج نویسه اول HH:MM پس از تأیید کامل regex جایگزین شد. تست Node جلوی بازگشت این باگ را می‌گیرد. تغییر مستقل از schema، پرداخت یا انتقال نوبت است.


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


## ۱۵ دسامبر ۲۰۲۶ — M15: ممیزی قابل پیگیری و محافظ ساختار PHP

- آزمون مالکیت جدید مانع ایجاد فایل PHP مسطح اضافی در `src/` و علامت‌گذاری نابهنگام controllerهای Legacy به‌عنوان supported می‌شود. چهار bootstrap/entrypoint بنیادین مستثنی‌اند؛ Viewهای لازم تغییر نمی‌کنند.
- سند `docs/PROJECT_AUDIT_2026-12-15.fa.md` وضعیت ۲۱ دامنه، ۵ P0، ۱۲ P1، ۴ P2، برآورد پیشرفت و قرارداد دائمی به‌روزرسانی AJAX بدون full reload و assetهای مخصوص ماژول را ثبت می‌کند. ۹۰ پرونده migration-review همچنان نیازمند بررسی‌اند.
- هیچ schema/داده/مسیر کاربر تغییر نکرده است؛ نتیجه نهایی تست و ادغام پس از دریافت CI ثبت می‌شود.


## ۱۵ دسامبر ۲۰۲۶ — M15: تفکیک Core Composition Root

- افزودن `src/core/init.php` برای گردآوری `autoload`، پیکربندی، ابزار HTTP/Identity، تاریخ تهران، Repository و Service با ترتیب قبلی.
- تغییر `src/bootstrap.php` به بارگیری مستقیم init جدید؛ تبدیل `src/core.php` به shim کم‌خطر با `require_once` برای ۱۳ اسکریپت CLI و تست‌های موجود.
- اصلاح `docs/M15_FILE_OWNERSHIP.json` برای مالکیت ۲۷۳ فایل و ثبت لایه foundation؛ تست `tests/module-ownership.cjs` و smoke `tests/core.php` تقویت شدند.
- بدون Migration دیتابیس، تغییر مالی، API یا UI. قرارداد عدم رفرش و ساختار CSS/JS ماژولی تغییر نکرد و همچنان لازم‌الاجراست. ۹۰ مورد legacy بررسی‌نشده و ۵ P0، ۱۲ P1، ۴ P2 همچنان بازند؛ CI و Merge بعد از بررسی نتیجه ثبت می‌شوند.


## ۱۵ دسامبر ۲۰۲۶ — M15: گارد فرم‌های AJAX و مسیر دانلود

- رفع رفتار نامعتبر در `public/assets/shared/js/partial-actions.js`: عملیات POST ناشناخته در مدیریت مجموعه و ادمین با اعلام خطا، **بدون ارسال فرم معمولی و بدون reload** متوقف می‌شود. fallback بدون JS حفظ است.
- فرم‌های GET که دکمه submit آن‌ها درخواست export می‌دهد، پیش از `preventDefault` از AJAX عبور نمی‌کنند؛ CSV/رسید با دانلود استاندارد مرورگر دریافت می‌شوند.
- افزودن تست‌های مرورگر Playwright برای نبود درخواست و نبود جایگزینی DOM در POST نامعلوم و تست دانلود CSV با نبود هدر `X-Queue-Partial`؛ به‌روزرسانی تست‌های Node برای action allowlist و preflight خروجی فایل.
- بدون Migration دیتابیس، تغییر مالی، ساختار فایل PHP یا جابه‌جایی CSS/JS. شرط همیشگی عدم reload صفحه و دارایی ماژولی همچنان لازم‌الاجرا و پذیرش سراسری باز است.


## ۱۹ دسامبر ۲۰۲۶ — PR #158: جداسازی read/render مدیریت نوبت

- کنترلر ورودی M06 پس از authorization، عملیات POST را به handler موجود و خواندن/رندر GET را به `ManageBookingsReadController` واگذار می‌کند.
- تمام queryها و متغیرهای view، tenant scope، تاریخ تهران و سرویس‌های مالی حفظ شدند؛ تست مستقل و تست‌های architecture/module/route/AJAX به‌روزرسانی شدند.
- CI چهارگانه PR روی push و pull_request و CI پس از merge روی main سبز شدند. بدون migration، schema یا تغییر CSS/JS.


## ۱۹ دسامبر ۲۰۲۶ — PR #160: جداسازی queryهای read-side مدیریت نوبت

- query فهرست پذیرش و حساب‌های دریافت به Repositoryهای مالک منتقل شدند؛ کنترلر خواندن مدیریت نوبت دیگر SQL مستقیم ندارد.
- تست‌های repository، architecture و module ownership تقویت شدند. CI چهارگانه PR و main موفق؛ بدون migration یا تغییر CSS/JS.


## ۱۹ دسامبر ۲۰۲۶ — M06/M15: تزریق Database مشترک به عملیات POST (PR #167)

- `ManageBookingsPostController` همان نمونه `Database` مسیر را دریافت می‌کند؛ تمام Service/Repositoryهای عملیات POST از اتصال مشترک استفاده می‌کنند.
- حذف ساخت اتصال پنهان `new Database(db())` و فراخوانی `fromCurrentConnection()` از POST handler؛ actionها و مرزهای امنیتی قبلی حفظ شدند.
- تست‌های PHP، route، architecture، module ownership، MySQL و Browser E2E سبز؛ push CI `50477328251`، PR CI `50477331985` و post-merge main CI `50477470322`.
- M15-T01: ۷٪ ← ۸٪؛ بدون Migration/schema یا تغییر assetهای CSS/JS.


## ۱۹ دسامبر ۲۰۲۶ — M01/M15: تزریق Database مشترک به GET و POST مدیریت سازمان (PR #169 و #171)

- `ManageController` و `ManagePostController` همان نمونه Database ساخته‌شده در `ControllerFactory` را دریافت می‌کنند؛ read model و تمام actionهای POST دیگر اتصال پنهان نمی‌سازند.
- `OrganizationManagementService` و `IntegrationSettingsService` نیز repositoryهای تزریق‌شده را استفاده می‌کنند؛ queryهای GET از repositoryهای مالک و reuse در سطح request بهره می‌برند.
- تست‌های architecture، module ownership، AJAX، POST contract و PDO ایزوله به‌روزرسانی شدند. push/PR/post-merge CI برای PR #169 و #171 هر چهار job را موفق گذراندند.
- M15-T01: ۸٪ ← ۱۰٪؛ بدون Migration/schema یا تغییر CSS/JS.


## ۱۹ دسامبر ۲۰۲۶ — M01/M15: تزریق Database مشترک به کنترلرهای مدیریت سایت (PR #173)

- `AdminController` و `AdminPostController` همان Database ساخته‌شده در `ControllerFactory` را دریافت می‌کنند؛ readها، export، subscription actions و organization mutations اتصال پنهان ندارند.
- `SiteAdministrationService` و `AdministrationRepository` از اتصال تزریق‌شده استفاده می‌کنند.
- قراردادهای admin POST، architecture، module ownership و AJAX به‌روز شدند؛ push/PR/post-merge CI هر چهار job را موفق گذراندند.
- M15-T01: ۱۰٪ ← ۱۱٪؛ بدون Migration/schema یا تغییر CSS/JS.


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

## ۲۱ دسامبر ۲۰۲۶ — M15: composition صریح workerهای CLI (PR #266، ادغام‌شده)
- حذف factoryهای اتصال پنهان IntegrationPolicyRepository و OrganizationDirectoryRepository؛ هر دو worker اکنون Database صریح تزریق می‌کنند.
- منطق ارسال/تلاش مجدد پیامک و به‌روزرسانی اعتبار سازمان تغییر نکرد؛ بدون migration/schema و بدون تغییر CSS/JS.
- Push `50773010261`، PR `50773016204` و post-merge main `50774298914` هر چهار job موفق؛ progress sync `50774299453` موفق.


## ۲۱ دسامبر ۲۰۲۶ — M11/P1-01: اقدام مستقل ذخیره PDF رسید (PR #272، ادغام‌شده)

- در src/views/receipt.php دکمه مستقل «ذخیره PDF (از پنجره چاپ)» اضافه شد؛ شماره رسید به‌صورت امن به نام پیشنهادی فایل تبدیل می‌شود و حروف/اعداد فارسی حفظ می‌شوند.
- public/assets/modules/receipt/js/receipt.js عنوان سند را هنگام چاپ به receipt-<شماره> تغییر می‌دهد و پس از afterprint آن را برمی‌گرداند. انتخاب اندازه کاغذ ۵۸/۸۰/A4/A5 و QR امضاشده بدون تغییر باقی ماند.
- Playwright در tests/browser/receipt-print-profiles.spec.cjs نام فارسی فایل، دکمه چاپ، بازگردانی عنوان و حفظ document/URL را بررسی می‌کند؛ هیچ full-page reload یا جابه‌جایی asset رخ نمی‌دهد.
- CI نهایی PR 50785529600 و post-merge main 50785783861 هر چهار job را با موفقیت گذراندند. Progress sync 50785783776 موفق شد.
- Merge SHA: a898f489aa536f34b69ba70c86645a9de809157c. M11-T01 از ۱۰٪ به ۱۱٪ و پیشرفت کل از ۴۹٫۸۱۵٪ به ۴۹٫۸۲۸٪ رسید.
- محدودیت باز: این قابلیت پنجره چاپ مرورگر را باز می‌کند؛ کاربر باید «Save as PDF» را انتخاب کند. تولید و دانلود خودکار PDF فارسی با موتور سمت سرور/کتابخانه دارای فونت مجاز هنوز تکمیل نشده و P1-01 باز است.


## ۲۱ دسامبر ۲۰۲۶ — M05/M15: اشتراک اتصال داشبورد در احراز هویت و فهرست واحدها
- `DashboardController` همان `Database` ساخته‌شده در composition root را به `requireUser`، `managingOrgs` و `operatorOrganizations` تزریق می‌کند؛ مسیر داشبورد دیگر برای این سه خواندن به factory اتصال پنهان fallback نمی‌کند.
- تست `tests/dashboard-controller-contracts.php` هویت یکسان شیء Database را برای کاربر عادی و مدیرکل کنترل می‌کند و تعداد اتصال PDO هر درخواست را یک نگه می‌دارد. `tests/architecture.php` نیز wiring صریح را enforce می‌کند.
- کوئری‌ها، tenant scope، نقش‌ها، خروجی داشبورد و regionهای AJAX تغییر نکرده‌اند؛ بدون Migration و بدون تغییر CSS/JS. این برش معماری M15 را تقویت می‌کند اما پذیرش نهایی M05/M15 و Issue #33/#68 را نمی‌بندد.


## ۲۱ دسامبر ۲۰۲۶ — اصلاح همگام‌سازی پیشرفت پس از ادغام PR
- اجرای progress sync برای PR #274 به دلیل race بین رویداد بسته‌شدن PR و تکمیل آخرین check تکراری Browser E2E شکست خورد؛ هر چهار job اجرای push و PR در نهایت موفق بودند.
- workflow اکنون وضعیت آخرین check هر چهار گروه الزامی را تا ۱۰ دقیقه بررسی می‌کند و فقط پس از تکمیل موفق همه آن‌ها، پیشرفت را همگام می‌کند؛ شکست قطعی یا timeout همچنان مانع ثبت پیشرفت است.
- هدف این اصلاح جلوگیری از جاافتادن پیشرفت واقعی پس از ادغام است؛ مقدار task فقط از marker معتبر PR و پس از CI موفق ثبت می‌شود و از روی تعداد commit یا خطوط کد افزایش نمی‌یابد.

## ۲۶ دسامبر ۲۰۲۶ — PR #290 (در انتظار CI)
- مسئولیت بررسی پیش‌نیازهای مالی انتقال بین واحدها به `CrossUnitTransferPaymentGuard` منتقل شد.
- سرویس انتقال همچنان تراکنش و تغییر داده‌ها را مدیریت می‌کند؛ رفتار، ترتیب قفل‌ها و پیام‌های خطا تغییر نکرده‌اند.
- تست مرز معماری در PHP CI موفق شد؛ تست MySQL، Frontend/AJAX و Browser نیز در CI شاخه، PR و main موفق شدند. PR #290 با merge SHA `66b9d3b26af254dfea4c1f602358967006d9dc1e` ادغام شد. بدون Migration و تغییر assetها؛ progress sync `51896422094` موفق و درصد بدون تغییر ماند.
