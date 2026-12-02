# CHANGELOG — LỊCH SỬ THAY ĐỔI DỰ ÁN MONEY APP

Tất cả các thay đổi đáng chú ý của dự án sẽ được ghi nhận tại đây theo chuẩn [Keep a Changelog](https://keepachangelog.com/vi/1.1.0/).

---

## [Unreleased] — Phase 14 (`P14-01`) (2026-12-02)

### Added
- Cài đặt favicon mặc định từ ảnh được cung cấp (`public/assets/branding/favicon.png`), xây dựng trang **Cài Đặt Hệ Thống** trong Admin (`/admin/settings` — `AdminSettingsController`, `SystemSettingsService`) hỗ trợ thay Favicon, Logo, Tên website, Tagline, Màu chủ đạo, Thông báo toàn hệ thống và phân quyền thành viên (`members_can_edit_transactions`, `members_can_export_csv`), kèm `AdminSystemSettingsTest` (**99/99 tests passed**, 470 assertions).
- Sửa lỗi truy vấn `recurring_occurrences.user_id` trong `ForecastService::forecast()` (`/forecast`).
- Hệ thống **Đồng Bộ Ngân Hàng từ Google Sheet (SePay)** chống trùng tuyệt đối và chống lộ sao kê: migration `2026_12_02_000020` (`bank_sheet_syncs`, `bank_sheet_sync_logs`), `GoogleSheetBankSyncService` (Append-Only theo `Mã tham chiếu`, lọc theo `Số tài khoản` & mốc thời gian mới nhất, tự động phân loại Tiền vào = Thu / Tiền ra = Chi), lệnh `moneyapp:sync-bank-sheets` chạy 1 lần/ngày theo giờ Admin cài đặt và riêng cuối tháng chạy từ 22:00, trang quản trị `/admin/bank-sync` (chỉ Admin, khóa UNIQUE số tài khoản chuẩn hóa toàn hệ thống), bổ sung nút Sửa giao dịch inline (`PATCH /transactions/{transaction}`), và `GoogleSheetBankSyncTest` (**97/97 tests passed**, 455 assertions).
- Màn hình **Báo Cáo & Giám Sát Đội Nhóm** (`/admin/reports` — chỉ Admin): tổng hợp thu/chi/tiền khả dụng/số giao dịch theo **Ngày / Tuần / Tháng** cho từng thành viên và toàn nhóm, kèm dòng giao dịch phát sinh và dòng hoạt động (`Audit Logs`) thời gian thực (`AdminTeamOverviewService`, `AdminTeamReportController`, **94/94 tests passed**, 434 assertions).
- Triển khai quản lý đội nhóm **Mô hình 1** (1 Admin toàn quyền + nhiều thành viên có dữ liệu tài chính cô lập theo `user_id`): migration `2026_12_02_000019` (`is_active`, `managed_by_admin_id`), middleware `admin` & `active.user`, `AdminUserController` (`/admin/users`: tạo thành viên, khóa/mở khóa, đặt lại mật khẩu, chế độ Giám sát Impersonation có banner thoát 1 chạm), mở rộng `AuditLogController` lọc theo thành viên, và `TeamManagementTest` (**93/93 tests passed**, 426 assertions).
- Màn hình Nhật Ký Kiểm Toán chỉ đọc (`AuditLogController`, `/audit-logs`, `audit_logs/index.blade.php`), kiểm thử `AuditLogPageTest` (**90/90 tests passed**, 402 assertions) và đồng bộ 100% 35/35 tài liệu module context.
- Tối ưu hiệu năng frontend bằng lazy dynamic import cho `resources/js/charts.js` (tách riêng chunk `charts` 184 kB, chỉ tải trên trang có biểu đồ, giảm bundle chính xuống dưới 500 kB).
- Xây dựng Tìm Kiếm Toàn Cục (`SearchController`, `/search`, `search/index.blade.php`) và kiểm thử `GlobalSearchTest` (**89/89 tests passed**, 399 assertions).
- Tích hợp biểu đồ tương tác **Chart.js** (`resources/js/charts.js`): biểu đồ Donut Cơ cấu chi tiêu (`reports/index`), biểu đồ Đường Dự báo dòng tiền có đoạn cảnh báo đỏ khi âm số dư (`forecast/index`), và biểu đồ Đường Xu hướng Tài sản ròng (`net_worth/index`).
- Lệnh `moneyapp:production-check` kiểm tra tự động `APP_KEY`, kết nối DB, Vite/PWA assets, phát hiện symlink cấm `public/storage/protected`, quyền ghi storage/cache và toàn vẹn Sổ Cái Kép.
- Gói cấu hình triển khai production: `deploy/nginx-moneyapp.conf`, `deploy/supervisor-moneyapp-worker.conf`, `deploy/deploy.sh`.
- Kiểm thử toàn bộ hệ thống: **88/88 tests passed** (395 assertions) và `moneyapp:production-check` đạt 100%.

---

## [Unreleased] — Phase 13 (`P13-01..P13-02`) (2026-12-02)

### Added
- Migration `2026_12_02_000018` cho `backup_records` và model `BackupRecord`.
- `EncryptedBackupService` (mã hóa AES-256 bằng `Crypt::encryptString`, đối chiếu checksum SHA-256, phát hiện chỉnh sửa tệp, kiểm tra cân bằng Ledger) và lệnh `moneyapp:backup`.
- Cấu hình 5 lịch cron hằng ngày trong `routes/console.php` theo múi giờ `Asia/Ho_Chi_Minh` (`generate-recurring`, `reconcile-notifications`, `reconcile-ledger`, `backup`, `send-daily-expense-reminders`).
- Kiểm thử toàn trình `BackupAndEndToEndAcceptanceTest`: **88/88 tests passed** (394 assertions).

---

## [Unreleased] — Phase 12 (`P12-01`) (2026-12-02)

### Added
- `public/manifest.webmanifest`, biểu tượng `public/assets/icons/moneyapp-icon.svg`, và `public/sw.js` (chỉ cache tài nguyên tĩnh `/assets/build/`, `/assets/fonts/`, `/assets/icons/` và `/offline`; không cache dữ liệu tài chính).
- Route & view `resources/views/offline.blade.php` kèm header `X-Robots-Tag: noindex, nofollow, noarchive`.
- Nhúng thẻ PWA vào `resources/views/layouts/app.blade.php` và đăng ký Service Worker trong `resources/js/app.js`.
- Kiểm thử `PwaAndOfflineTest`: **85/85 tests passed** (371 assertions).

---

## [Unreleased] — Phase 11 (`P11-01..P11-03`) (2026-12-02)

### Added
- Migration `2026_12_02_000017` cho `import_batches`, `import_rows`, `reconciliations`, `attachments` và các models tương ứng.
- `CsvImportExportService`: phân tích xem trước CSV chống trùng lặp bằng `fingerprint` SHA-256, ghi sổ qua `CreateTransactionAction`, xuất CSV chuẩn UTF-8 BOM chống CSV Injection.
- `ReconciliationService`: so sánh số dư sao kê với số dư sổ cái tại ngày đối soát và tùy chọn tạo bút toán `BalanceAdjustment` cân bằng Ledger.
- `AttachmentService` & `AttachmentController`: lưu chứng từ JPEG/PNG/WEBP/PDF trong `storage/app/public/protected/` (`protected_media`) và phục vụ có xác thực, phân quyền chủ sở hữu, header `nosniff` và `no-store`.
- Kiểm thử `DataTransferReconciliationAndAttachmentsTest`: **82/82 tests passed** (358 assertions).

---

## [Unreleased] — Phase 10 (`P10-01`) (2026-12-02)

### Added
- Migration `2026_12_02_000016` cho `notifications`, `outbox_messages`, `notification_deliveries`, `scheduler_runs` và các models `AppNotification`, `OutboxMessage`, `NotificationDelivery`, `SchedulerRun`.
- `NotificationOutboxService`, `DispatchOutboxMessageJob`, `MoneyAppNotificationMail` (hỗ trợ `email_privacy_mode` ẩn số tiền, chống gửi trùng theo `idempotency_key`, tự động đánh dấu `expired` nếu quá hạn sau downtime).
- Commands `moneyapp:send-daily-expense-reminders` và `moneyapp:reconcile-notifications`.
- `NotificationController` và giao diện `notifications/index.blade.php` (lọc chưa đọc, đánh dấu đã đọc từng mục / tất cả, gửi email thử).
- Kiểm thử `NotificationsAndOutboxTest`: **78/78 tests passed** (329 assertions).

---

## [Unreleased] — Phase 9 (`P9-01..P9-02`) (2026-12-02)

### Added
- Migration `2026_12_02_000015` cho `report_snapshots` và model `ReportSnapshot`.
- `CashFlowService` (tính dòng tiền thực tế loại trừ chuyển nội bộ cùng phạm vi $S$, bảo toàn `Closing = Opening + NetCashFlow`).
- `ForecastService` (dự báo 7–365 ngày theo 3 kịch bản `baseline` / `conservative` / `stress` bằng `bcmath`, chống đếm trùng giữa giao dịch `pending`, hóa đơn, lịch nợ/trả góp và quy tắc định kỳ).
- `ReportService` (tính thu nhập, chi tiêu ròng sau hoàn tiền, tỷ lệ tiết kiệm, cơ cấu danh mục và phát hiện chi tiêu đột biến > 25% / giao dịch nghi trùng).
- `CashFlowController`, `ForecastController`, `ReportController`, views `cash_flow/index`, `forecast/index`, `reports/index`.
- Kiểm thử `CashFlowForecastAndReportsTest`: **73/73 tests passed** (311 assertions).

---

## [Unreleased] — Phase 8 (`P8-01..P8-02`) (2026-12-02)

### Added
- Enums `SavingFundType`, `GoalStatus`, `AssetType`.
- Migration InnoDB `2026_12_02_000014` cho `savings_goals`, `savings_allocations`, `savings_contributions`, `assets`, `asset_transactions`, `asset_valuations`, `investment_holdings`, `investment_transactions`, `balance_snapshots`.
- `SavingsService` (phân tách quỹ tiết kiệm thực gắn `saving_transfer` vs quỹ ảo `virtual_allocation` không đụng Ledger), `InvestmentService` (Weighted Average Cost bằng `bcmath`, hạch toán lãi/lỗ thực hiện & phí), `AssetAndNetWorthService` (định giá theo ngày `asset_valuations`, tính Net Worth lịch sử chống đếm trùng `is_standalone`, chụp `balance_snapshots`).
- `SavingController`, `AssetController`, `NetWorthController`, views `savings/index`, `assets/index`, `net_worth/index`.
- Kiểm thử `SavingsAssetsAndNetWorthTest`: **69/69 tests passed** (285 assertions).

---

## [Unreleased] — Phase 7 (`P7-01..P7-03`) (2026-12-02)

### Added
- Enums `DebtDirection`, `DebtStatus`, `InterestMethod`.
- Migration InnoDB `2026_12_02_000013` cho `debts`, `debt_schedules`, `debt_payments`, `credit_cards`, `credit_statements`, `installments`, `installment_schedules`, `installment_payments`.
- `DebtService`, `CreditCardService`, `InstallmentService` (tách bạch gốc/lãi/phí, hạn mức thẻ không vào tiền khả dụng, trả góp bảo toàn 1đ ở kỳ cuối).
- `DebtController`, `CreditCardController`, `InstallmentController`, views `debts/index`, `credit_cards/index`, `installments/index`.
- Kiểm thử `DebtCreditAndInstallmentTest`: **64/64 tests passed** (249 assertions).

## [Unreleased] — Phase 6 (`P6-01..P6-02`) (2026-12-02)

### Added
- Enums `BillStatus`, `RecurrenceFrequency`, `RecurrenceStatus`, `OccurrenceStatus`.
- Migration InnoDB `2026_12_02_000012` cho `recurring_rules`, `bills`, `bill_payments`, `recurring_occurrences` (`UNIQUE(recurring_rule_id, scheduled_date)`).
- `RecurrenceDateCalculator` (xử lý chuẩn ngày 31 qua tháng 2 nhuận/thường), `RecurringEngineService`, `BillService`, `GenerateRecurringOccurrencesCommand`.
- `BillController`, `RecurringRuleController`, views `bills/index` & `recurring/index`.
- Kiểm thử `BillsAndRecurringTest`: **61/61 tests passed** (231 assertions).

## [Unreleased] — Phase 5 (`P5-01..P5-02`) (2026-12-02)

### Added
- Enums `PlanPeriodType`, `BudgetRolloverMode`, `PlanItemType`.
- Migrations InnoDB cho `financial_plans`, `financial_plan_items`, `budgets`, `budget_rules`, `budget_periods`, `budget_rollovers`, `budget_alert_logs`.
- `BudgetEvaluationService` (tính từ Ledger, bao gồm danh mục con, hạn mức 0 trả `null`, hoàn tiền giảm chi tiêu ròng, chống trùng cảnh báo qua `budget_alert_logs`).
- `BudgetRolloverService` & `FinancialPlanService` (clone, carry-over chỉ dời mục dự kiến, so sánh thực tế).
- `BudgetController`, `FinancialPlanController`, views `budgets/index` & `plans/index`.
- Kiểm thử `BudgetAndPlanTest`: **58/58 tests passed** (214 assertions).

## [Unreleased] — Phase 4 (`P4-01..P4-02`) (2026-12-02)

### Added
- `DailyReviewStatus` Enum, migration & model `daily_finance_reviews`.
- `DailyFinanceService` (tính số dư đầu/cuối ngày từ Ledger, xác nhận `confirmed`/`no_activity`, mở lại ngày, tự động chuyển `needs_review` khi thêm/sửa/hủy giao dịch trên ngày đã xác nhận).
- `DailyFinanceController` (`/daily/{date?}`) & `CalendarController` (`/calendar` Desktop Grid + Mobile Agenda).
- Kiểm thử `DailyFinanceAndCalendarTest`: **56/56 tests passed** (197 assertions).

## [Unreleased] — Phase 3 (`P3-01..P3-03`) (2026-12-02)

### Added
- Enums: `TransactionType` (15 loại), `TransactionStatus`, `ReconciliationStatus`, `CashFlowGroup`, `CategoryType`, `ExpenseNature`.
- Migrations InnoDB cho `categories`, `tags`, `payees`, `transactions`, `transaction_splits`, `transaction_tags`, `transaction_links`.
- `DefaultCategoriesService` (bộ danh mục Thu/Chi chuẩn Việt Nam), `ManageCategoryAction` (chống vòng lặp cha-con, gộp danh mục bảo toàn lịch sử).
- `TransactionLedgerMapper`, `CreateTransactionAction`, `UpdateTransactionAction`, `VoidTransactionAction`, `CreateRefundAction`, `CategoryPolicy`, `TransactionPolicy`.
- `CategoryController`, `TransactionController`, Livewire `QuickCreateTransaction` (bàn phím số mobile + `SafeMathParser` + idempotency), Dashboard đọc số liệu thực từ Ledger.
- Kiểm thử `CategoryManagementTest`, `TransactionManagementTest`, `QuickAddLivewireTest`: **53/53 tests passed** (185 assertions).

## [Unreleased] — Phase 2 (`P2-01..P2-03`) (2026-12-02)

### Added
- Enums tài chính (`LedgerAccountType`, `FinancialAccountType`, `FinancialAccountStatus`, `JournalEntryType`, `JournalDirection`).
- Migrations InnoDB cho `currencies`, `exchange_rates`, `ledger_accounts`, `financial_accounts`, `account_balance_projections`, `journal_entries`, `journal_lines`, `transaction_reversals`, `idempotency_keys` kèm MySQL `CHECK` constraints.
- `LedgerPostingService`, `LedgerIntegrityService`, `SystemLedgerAccountService`, `IdempotencyService`, `ReconcileLedgerCommand`, `RebuildBalanceProjectionsCommand`.
- Module Ví Tiền & Tài Khoản (`CreateFinancialAccountAction`, `UpdateFinancialAccountAction`, `ArchiveFinancialAccountAction`, `RestoreFinancialAccountAction`, `FinancialAccountPolicy`, `FinancialAccountController`, `LedgerController`, Blade views).
- Kiểm thử `LedgerCoreTest` và `FinancialAccountTest` (bao gồm nghiệm thu kịch bản mục 51 đến 1đ): **45/45 tests passed**.

## [Unreleased] — Phase 1 (`P1-02..P1-04`) (2026-12-02)

### Added
- Cài đặt `livewire/livewire` (`v4.4.10`), `lucide`, `chart.js`, `@fontsource/be-vietnam-pro` (self-hosted tại `public/assets/fonts/`).
- Cấu hình Vite xuất bản build vào `public/assets/build/` và cấu hình `config/filesystems.php` disk `protected_media` cùng symlink chọn lọc (không lộ `protected/`).
- Migrations: `users` (2FA TOTP, App PIN, avatar, admin flag), `user_settings`, `audit_logs` (append-only).
- Hệ thống Auth Admin (`moneyapp:create-admin`, Login, Logout, Reset Password, 2FA TOTP chuẩn RFC 6238 + recovery codes, App PIN, Rate limiting) và Security Middleware (`SecurityHeadersMiddleware`, `NoIndexPrivatePagesMiddleware`, `EnsureAppPinUnlockedMiddleware`).
- Application Shell Desktop (Sidebar thu gọn, Topbar, Privacy Mode) & Mobile (Bottom Navigation 5 mục, More Bottom Sheet) cùng thư viện UI/Finance components (`ui.button`, `ui.icon-button`, `ui.modal`, `ui.empty-state`, `finance.amount-display`, `finance.balance-privacy-toggle`) và Settings 5 tab.
- 36/36 PHPUnit tests passed (122 assertions) và Laravel Pint passed.

## [Unreleased] — Phase 1 (`P1-01`) (2026-12-02)

### Added
- `config/moneyapp.php`: Cấu hình tập trung thương hiệu, domain, múi giờ `Asia/Ho_Chi_Minh`, tiền tệ `VND`, định dạng ngày/giờ và tiêu đề trang.
- `app/Services/MoneyMath.php`: Thư viện tính toán tiền tệ `BIGINT` minor unit kết hợp `bcmath`, làm tròn `HALF_UP` và bảo toàn tổng phân bổ.
- `app/Services/MoneyFormatter.php`: Định dạng chuẩn `1.000.000 ₫`, hỗ trợ Privacy Mode và kiểm tra định dạng nhập liệu VND.
- `app/Services/SafeMathParser.php`: Bộ phân tích biểu thức nhập nhanh theo thuật toán Shunting-yard + `bcmath` (không dùng `eval`).
- `app/Services/DateBoundaryHelper.php` & `app/Services/PageTitleHelper.php`.
- Unit tests cho toàn bộ 5 service lõi trong `tests/Unit/` (23/23 tests passed).

## [Unreleased] — Phase 0 (2026-12-02)

### Added
- Hoàn tất kiểm toán cấu trúc dự án Laravel `13.45.0` / PHP `8.4.4` / MySQL `9.1.0`.
- Khởi tạo hệ thống tài liệu nền tảng (`/docs/*.md`): `CONTEXT`, `REQUIREMENTS`, `ARCHITECTURE`, `BUSINESS_RULES`, `FINANCIAL_RULES`, `LEDGER_DESIGN`, `TRANSACTION_MAPPING`, `DATABASE_DESIGN`, `ERD`, `REPORT_FORMULAS`, `ROUTES`, `DESIGN_SYSTEM`, `UI_UX_GUIDELINES`, `DEVELOPMENT_PLAN`, `PROGRESS`, `TESTING_PLAN`, `TEST_MATRIX`, `SECURITY`, `DEPLOYMENT`, `DECISIONS`, `KNOWN_ISSUES`, `CHANGELOG`.
- Khởi tạo tài liệu ngữ cảnh cho toàn bộ 35 module nghiệp vụ trong `/docs/modules/`.
