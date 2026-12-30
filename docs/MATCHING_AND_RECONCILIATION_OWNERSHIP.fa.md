# فهرست حوزه‌های تطبیق، تخصیص و رفع مغایرت

این سند مالک منطق هر جریان و شواهد تست شناخته‌شده را ثبت می‌کند. «مالک» یعنی سرویس/Repository مسئول تصمیم یا ثبت نتیجه در کد، نه مالک سازمانی یا فردی.

| حوزه | مالک منطق در کد | رفتار پیش‌فرض و مرز تصمیم | اصلاح/رسیدگی دستی | تست‌های مرتبط |
|---|---|---|---|---|
| انتخاب و جایگزینی ارائه‌دهنده | PublicServiceOfferingsRepository, ProviderAvailabilityRepository, ProviderAssignmentService, BookingMutationService, CrossUnitProviderSelector | انتخاب خودکار در رزرو؛ هنگام جابه‌جایی، اگر ارائه‌دهنده فعلی آزاد نباشد و رضایت مشتری ثبت شده باشد، جایگزین واجد شرایط با همان تعرفه انتخاب می‌شود؛ بدون رضایت، تغییر متوقف می‌شود | reassignment دستی یا خودکار نیازمند رضایت مشتری و علت ثبت‌شده است؛ تاریخچه شامل ارائه‌دهنده قبلی/جدید، مدیر و زمان و audit است | tests/service-booking.php, tests/service-flow.php, tests/referral.php, tests/browser/manage-bookings-partial.spec.cjs |
| انتخاب منبع فیزیکی رزرو | \`PublicServiceOfferingsRepository\`, \`ResourceAvailabilityRepository\`, \`ResourceAssignmentService\` | انتخاب خودکار منبع واجد شرایط و آزاد؛ کنترل تداخل و ظرفیت | تغییر منبع نیازمند علت؛ تاریخچه قبلی/جدید، مدیر، زمان و علت را ثبت می‌کند | \`tests/service-booking.php\`, \`tests/resource-assignment.php\`, \`tests/browser/manage-bookings-partial.spec.cjs\` |
| تطبیق خدمت و انتقال بین واحدها | \`CrossUnitServiceMatcher\`, \`CrossUnitDestinationSelector\`, \`CrossUnitBookingTransferService\`, \`CrossUnitServiceMappingService\` | تطبیق خدمت بر اساس معیارهای قطعی کد/نام و انتخاب خودکار مقصد واجد شرایط | مدیر می‌تواند نگاشت خدمت را ایجاد/اصلاح/حذف کند؛ اصلاح/حذف علت دارد. انتخاب دستی منبع مقصد اختیاری است و اعتبار/ظرفیت در سرور کنترل می‌شود | \`tests/cross-unit-service-mapping.php\`, \`tests/cross-unit-service-mapping-management.php\`, \`tests/browser/manage-partial.spec.cjs\`, \`tests/browser/manage-bookings-partial.spec.cjs\` |
| تطبیق صورت‌حساب بانکی | \`BankStatementImportService\`, \`BankStatementDisputeService\`, \`BankStatementMatchRevisionService\`, \`BankStatementDisputeRevisionService\` | تطبیق خودکار فقط برای نامزد قطعی؛ موارد چندگزینه‌ای/مبهم به رسیدگی انسانی می‌روند | تصمیم و اصلاح قبلی append-only است؛ علت/مدرک، مدیر، زمان و مقادیر قبل/بعد ثبت می‌شوند؛ تصمیم دستی از auto-match بعدی کنار گذاشته می‌شود | \`tests/statement-disputes.php\` |
| پرداخت منقضی یا با نتیجه نامشخص | \`PaymentReconciliationService\` | timeout یا انقضای صرف، اثبات عدم وصول نیست؛ رکورد دارای claim یا مدرک تأییدشده بسته نمی‌شود | مدیر مالی با مدرک مستقل و علت تعیین تکلیف می‌کند؛ ظرفیت فقط در حالت رزروشده مجاز آزاد می‌شود | \`tests/payment-reconciliation.php\`, \`tests/payment-verification-fencing.php\` |
| پیامک با وضعیت نامشخص | \`BookingSmsReconciliationService\` | وضعیت sending قدیمی به‌تنهایی نتیجه عدم پذیرش را ثابت نمی‌کند | مدیر با شناسه مدرک استعلام provider و علت، نتیجه را ثبت می‌کند؛ رویداد append-only است | \`tests/booking-sms-reconciliation.php\` |
| رسید و اصلاح رسید | \`ManualReceiptReviewService\`, \`ManualReceiptCorrectionService\` | تأیید خودکارِ مدرک مبهم انجام نمی‌شود؛ بررسی انسانی برای شواهد مالی حفظ می‌شود | بازبینی/اصلاح با علت، مدرک و audit ثبت می‌شود؛ سابقه اصلاح حفظ می‌شود | \`tests/manual-receipt-reviews.php\`, \`tests/manual-receipt-corrections.php\` |
| تعهد بازپرداخت و اتصال بازپرداخت بانکی | \`RefundObligationSettlementService\`, \`BankStatementMatchRevisionService\` | اتصال خودکار فقط در صورت تطبیق بانکی قطعی؛ موارد مبهم نیازمند بررسی هستند | تسویه/اصلاح دستی با تصمیم و شواهد ثبت می‌شود؛ اتصال قبلی قابل بازبینی و اصلاح append-only است | \`tests/refund-obligation-settlement.php\`, \`tests/payment-refund.php\`, \`tests/statement-disputes.php\` |
| درخواست تخفیف | \`DiscountApprovalService\`, \`ReceptionDiscountPolicyService\` | محاسبه و سقف تخفیف از سیاست واحد پیروی می‌کند؛ تصمیم تأیید/رد، تصمیم مدیریتی است نه تطبیق حدسی | تصمیم مدیر در مسیر کنترل‌شده و audit ثبت می‌شود | \`tests/discount-approval.php\`, \`tests/discount-policy-contracts.php\` |

## مرز پوشش و وضعیت پذیرش

- جریان‌های فوق حوزه‌های تطبیق/تخصیص/رفع مغایرتی هستند که در ممیزی فعلی کد و تست‌ها شناسایی شده‌اند؛ این فهرست به‌تنهایی اثبات نمی‌کند تمام تعاملات هر ۲۱ ماژول مرورگری بررسی شده‌اند.
- برای reassignment ارائه‌دهنده/منبع و نگاشت دستی بین واحدها، علت تغییر در لایه سرویس اعتبارسنجی می‌شود و در تاریخچه ثبت می‌شود. Migrationهای مربوط: 071، 072 و 073.
- Browser E2E عدم full-page reload و حفظ regionهای نامرتبط را برای جریان‌های مشخص‌شده در تست‌ها بررسی می‌کند؛ پذیرش تمام فرم‌ها، دکمه‌ها و دستگاه‌های موبایل هنوز کامل نیست.
- مواردی که به مدرک خارجی، بررسی رسید یا تصمیم مالی نیاز دارند عمداً خودکار resolve نمی‌شوند؛ خودکارسازی فقط برای قواعد قطعی و قابل توضیح است.
- Issue #293 تا تکمیل ممیزی تمام ماژول‌ها و Issue #33 تا پذیرش مرورگری تمام عملیات محلی باز می‌مانند. این سند درصد پیشرفت را تغییر نمی‌دهد.

## قواعد تغییر

هر تغییر جدید باید در سرویس مالک همان حوزه انجام شود؛ controller فقط ورودی/مجوز را بررسی و به سرویس واگذار کند. تغییر schema با migration شماره‌دار و schema نصب تازه همراه باشد. تست MySQL، قرارداد، AJAX و Browser متناسب با دامنه لازم است. marker پیشرفت فقط با شواهد پذیرش کامل قابل تغییر است.
