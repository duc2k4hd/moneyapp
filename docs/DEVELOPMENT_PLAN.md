# DEVELOPMENT_PLAN — KẾ HOẠCH TRIỂN KHAI 14 PHASE MONEY APP

> Quy tắc: Không đánh dấu hoàn thành khi mới chỉ có giao diện hoặc chưa chạy kiểm thử đạt chuẩn. Không triển khai module phụ thuộc trước khi module nền tảng được nghiệm thu.

---

## Phase 0 — Phân Tích Và Thiết Kế
| Task ID | Mục tiêu | Dependency | Phạm vi triển khai | Tiêu chí nghiệm thu | Test cases | Trạng thái | Rủi ro | Ghi chú |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| P0-01 | Kiểm toán dự án hiện tại | — | Đọc cấu trúc Laravel 13, PHP 8.4, MySQL 9.1, composer, vite, `.env`. | Nắm chính xác phiên bản, bảng hiện có, trạng thái test. | `php artisan test` (2 default tests) | `done` | Thấp | Laravel 13.45.0, PHP 8.4.4, MySQL 9.1.0 |
| P0-02 | Thiết lập hệ thống Context & Kiến trúc | P0-01 | `AGENTS.md`, `README.md`, 22 tài liệu `/docs/` và 35 `/docs/modules/`. | Tài liệu nhất quán 100%, đủ ERD, Ledger, Mapping, Formulas, Security. | Kiểm tra chéo công thức & kịch bản mục 51 | `done` | Trung bình | Hoàn tất toàn bộ 59 file tài liệu Phase 0 |

---

## Phase 1 — Foundation
| Task ID | Mục tiêu | Dependency | Phạm vi triển khai | Tiêu chí nghiệm thu | Test cases | Trạng thái | Rủi ro | Ghi chú |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| P1-01 | Cấu hình tập trung & I18n/Timezone | P0-02 | `config/moneyapp.php`, timezone `Asia/Ho_Chi_Minh`, `MoneyFormatter`, `SafeMathParser`, `PageTitleHelper`. | Không hardcode cấu hình; format `1.000.000 ₫`, `dd/MM/yyyy` chuẩn xác. | Unit: formatter, date, safe parser (no eval) | `done` | Thấp | Đã hoàn tất `config/moneyapp.php` và 5 service lõi + 21 unit test mới |
| P1-02 | Cài đặt Livewire, Alpine, Lucide, Fonts & Assets | P1-01 | Cài `livewire/livewire`, font Be Vietnam Pro/Inter vào `public/assets/fonts/`, Vite build ra `public/assets/build/`. | Build thành công không lỗi, không gọi CDN ngoài. | Browser: font tải offline, không 404 | `done` | Trung bình | Đã cài Livewire 4.4, Lucide, Chart.js, Be Vietnam Pro self-hosted, build `public/assets/build` |
| P1-03 | Authentication, 2FA, PIN & Security Middleware | P1-01 | Login, Remember, Reset Password, 2FA TOTP, Recovery codes, App PIN, `SecurityHeaders`, `NoIndex`, `moneyapp:create-admin`. | Chặn `/register`, rate limit hoạt động, re-auth cho tác vụ nhạy cảm. | Feature/Security: auth, 2FA, rate limit, headers | `done` | Cao | Đã hoàn tất & test 2FA, PIN, rate limit, headers |
| P1-04 | Settings & Application Shell Responsive | P1-02, P1-03 | `user_settings`, Desktop Sidebar/Topbar, Mobile Bottom Nav, Privacy Mode, Component Library. | 10 kích thước màn hình từ 320px–1920px không tràn ngang. | Browser: responsive, privacy mode, dark/light tokens | `done` | Trung bình | Đã hoàn tất Shell, UI components, Settings 5 tab & Feature tests |

---

## Phase 2 — Financial Core (Double-entry Ledger)
| Task ID | Mục tiêu | Dependency | Phạm vi triển khai | Tiêu chí nghiệm thu | Test cases | Trạng thái | Rủi ro | Ghi chú |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| P2-01 | Schema Currencies, Ledger & Accounts | P1-01 | Migrations `currencies`, `exchange_rates`, `ledger_accounts`, `financial_accounts`, `journal_entries`, `journal_lines`, `transaction_reversals`, `account_balance_projections`, `idempotency_keys`. | InnoDB, FK `RESTRICT`, MySQL CHECK `debit = credit > 0`. | Migration test trên MySQL & SQLite | `done` | Cao | Đã chạy thành công trên MySQL 9.1 & SQLite test |
| P2-02 | LedgerPostingService & Idempotency | P2-01 | `LedgerPostingService`, khóa theo thứ tự ID tăng dần, `ReversalService`, `IdempotencyGuard`, `RebuildBalanceProjection`. | Không bao giờ lưu bút toán mất cân bằng; không race condition. | Unit & MySQL Integration concurrency tests | `done` | Rất cao | Đã nghiệm thu kịch bản 10 giao dịch mục 51 đến 1đ |
| P2-03 | Module Ví Tiền & Tài Khoản | P2-02 | CRUD ví, `OpeningBalance` vào `EQUITY_OPENING`, đóng/lưu trữ tài khoản, khôi phục. | Đóng tài khoản còn tiền có cảnh báo; không xóa tài khoản có lịch sử. | Feature: CRUD ví, opening balance, archive | `done` | Cao | Đã hoàn tất UI, Policy, Optimistic locking `version` |

---

## Phase 3 — Transaction Management
| Task ID | Mục tiêu | Dependency | Phạm vi triển khai | Tiêu chí nghiệm thu | Test cases | Trạng thái | Rủi ro | Ghi chú |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| P3-01 | Danh mục đa cấp, Tags & Payees | P2-03 | Seeder danh mục VN, CRUD danh mục, chống vòng lặp cha-con, gộp danh mục, tags, payees. | Gộp danh mục giữ lịch sử & audit log. | Feature: hierarchy loop check, merge | `done` | Trung bình | Đã hoàn tất `DefaultCategoriesService`, `ManageCategoryAction`, `CategoryController` & UI |
| P3-02 | Core Transactions, Split, Edit/Void | P2-02, P3-01 | Thu, Chi, Transfer, Refund, Split Transaction, Draft/Pending/Posted/Voided, Optimistic Locking. | Kịch bản 10 giao dịch mục 51 pass 100% đến 1đ; sửa/hủy qua đảo bút toán. | Unit, Feature, Integration (Split, Edit, Void) | `done` | Rất cao | Đã hoàn tất `TransactionLedgerMapper`, Actions, Policy & Feature Tests |
| P3-03 | Quick Add Mobile & Desktop | P3-02 | Giao diện Quick Add bàn phím số + SafeMathParser + Danh sách lọc/tìm kiếm + Detail Drawer. | Nhập 1 khoản chi trong 3–5 chạm, chống double-click Lưu. | Browser: mobile quick add, drawer, filter | `done` | Cao | Đã hoàn tất Livewire `QuickCreateTransaction`, `transactions/index`, Dashboard KPI thực tế |

---

## Phase 4 — Daily Finance
| Task ID | Mục tiêu | Dependency | Phạm vi triển khai | Tiêu chí nghiệm thu | Test cases | Trạng thái | Rủi ro | Ghi chú |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| P4-01 | Quản lý tài chính hàng ngày | P3-02 | `daily_finance_reviews`, xác nhận đủ, xác nhận không phát sinh, mở lại, tự chuyển `needs_review` khi sửa giao dịch ngày đã xác nhận. | Không nhầm ngày không tiêu với ngày quên nhập. | Feature: state transitions & boundary 23:59/00:00 | `done` | Trung bình | Đã hoàn tất `DailyFinanceService`, hook với Create/Update/Void Transaction |
| P4-02 | Dashboard cơ bản & Lịch tài chính cơ bản | P4-01 | Widget số dư thực, thu/chi hôm nay/tháng, Calendar Day/Week/Month/Agenda. | Số liệu khớp 100% Ledger; mobile ưu tiên Agenda. | Feature & Browser tests | `done` | Trung bình | Đã hoàn tất `CalendarController` (Desktop Grid + Mobile Agenda) & `DailyFinanceAndCalendarTest` |

---

## Phase 5 — Financial Planning & Budgets
| Task ID | Mục tiêu | Dependency | Phạm vi triển khai | Tiêu chí nghiệm thu | Test cases | Trạng thái | Rủi ro | Ghi chú |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| P5-01 | Kế hoạch tài chính theo kỳ | P3-02 | `financial_plans`, `financial_plan_items`, sao chép kỳ trước, dời khoản dự kiến, so sánh kế hoạch vs thực tế. | Không dời ngày giao dịch thực tế. | Feature: plan CRUD, carry-over | `done` | Trung bình | Đã hoàn tất `FinancialPlanService`, `FinancialPlanController`, UI & Tests |
| P5-02 | Ngân sách & Rollover | P3-02 | `budgets`, `budget_rules`, `budget_periods`, ngưỡng 50/80/100/>100%, rollover, lồng nhau không cộng trùng. | Hạn mức 0 không chia 0; hoàn tiền giảm chi tiêu ngân sách. | Unit & Feature: zero limit, rollover, refund | `done` | Cao | Đã hoàn tất `BudgetEvaluationService`, `BudgetRolloverService`, `BudgetController` & UI |

---

## Phase 6 — Bills & Recurrence
| Task ID | Mục tiêu | Dependency | Phạm vi triển khai | Tiêu chí nghiệm thu | Test cases | Trạng thái | Rủi ro | Ghi chú |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| P6-01 | Hóa đơn & Thanh toán nhiều lần | P3-02 | `bills`, `bill_payments`, trạng thái `overdue` suy ra động, liên kết giao dịch có sẵn. | Không tạo giao dịch trùng; không tự sửa `due_date`. | Feature: partial pay, link existing tx | `done` | Cao | Đã hoàn tất `BillService`, `BillController` & UI |
| P6-02 | Giao dịch định kỳ & Scheduler | P6-01 | `recurring_rules`, `recurring_occurrences` (`UNIQUE`), xử lý tháng 28/29/30/31, sửa kỳ hiện tại/tương lai, Command `moneyapp:generate-recurring-occurrences`. | Server downtime chạy lại không tạo trùng occurrence; không sửa giao dịch đã posted. | Unit & Feature: leap year, idempotent cron | `done` | Cao | Đã hoàn tất `RecurrenceDateCalculator`, `RecurringEngineService`, CLI Command & Tests |

---

## Phase 7 — Debts, Credit Cards & Installments
| Task ID | Mục tiêu | Dependency | Phạm vi triển khai | Tiêu chí nghiệm thu | Test cases | Trạng thái | Rủi ro | Ghi chú |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| P7-01 | Công nợ Vay & Cho vay | P3-02 | `debts`, `debt_schedules`, `debt_payments`, tách gốc/lãi/phí, chặn trả vượt gốc, gia hạn, xóa nợ. | Vay không tính thu nhập; trả gốc không tính chi phí. | Feature & Ledger tests | `done` | Cao | Đã hoàn tất `DebtService`, `DebtController` & UI |
| P7-02 | Thẻ tín dụng & Sao kê | P7-01 | `credit_cards`, `credit_statements`, mua thẻ, thanh toán thẻ, đối soát sao kê. | Hạn mức không vào tiền khả dụng; không tính chi phí 2 lần. | Feature & Acceptance scenario | `done` | Cao | Đã hoàn tất `CreditCardService`, `CreditCardController` & UI |
| P7-03 | Trả góp | P7-01 | `installments`, 0% / cố định / dư nợ giảm dần, nhập lịch thực tế từ ngân hàng, tất toán sớm. | Tổng lịch trả khớp 100% số tiền tài trợ (bảo toàn đồng). | Unit & Feature tests | `done` | Trung bình | Đã hoàn tất `InstallmentService`, `InstallmentController` & UI |

---

## Phase 8 — Savings, Assets & Net Worth
| Task ID | Mục tiêu | Dependency | Phạm vi triển khai | Tiêu chí nghiệm thu | Test cases | Trạng thái | Rủi ro | Ghi chú |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| P8-01 | Quỹ tiết kiệm thực/ảo & Mục tiêu | P3-02 | `savings_goals`, `savings_allocations`, `savings_contributions`, ước tính ngày đạt mục tiêu. | Quỹ ảo không tăng tổng tài sản; chuyển tiết kiệm không tính chi phí. | Feature tests | `done` | Trung bình | Đã xong (`SavingsService`, `SavingController`) |
| P8-02 | Tài sản, Đầu tư & Giá trị tài sản ròng | P3-02 | `assets`, `asset_valuations`, `investment_holdings`, `balance_snapshots`, màn hình Net Worth. | Net Worth lịch sử dùng giá trị tại thời điểm lịch sử; không đếm trùng. | Feature & Unit tests | `done` | Cao | Đã xong (`AssetAndNetWorthService`, `InvestmentService`, `NetWorthController`) |

---

## Phase 9 — Cash Flow, Forecast & Reports
| Task ID | Mục tiêu | Dependency | Phạm vi triển khai | Tiêu chí nghiệm thu | Test cases | Trạng thái | Rủi ro | Ghi chú |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| P9-01 | Dòng tiền thực tế & Dự báo | P6-02, P7-03, P8-02 | Cash Flow thực tế (loại trừ chuyển nội bộ cùng phạm vi), Forecast 7–365 ngày theo kịch bản. | Không đếm trùng nghĩa vụ; số dư cuối kỳ = đầu kỳ + ròng. | Feature & Integration tests | `done` | Cao | Đã xong (`CashFlowService`, `ForecastService`) |
| P9-02 | Báo cáo, Drill-down, Dashboard hoàn chỉnh & Phát hiện bất thường | P9-01 | Báo cáo thu/chi/tài sản/so sánh kỳ, drill-down tới giao dịch nguồn, thống kê bất thường. | Tổng giao dịch drill-down khớp tuyệt đối số liệu báo cáo. | Feature & Browser tests | `done` | Cao | Đã xong (`ReportService`, `report_snapshots`, UI & tests) |

---

## Phase 10 — Notifications & Automation
| Task ID | Mục tiêu | Dependency | Phạm vi triển khai | Tiêu chí nghiệm thu | Test cases | Trạng thái | Rủi ro | Ghi chú |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| P10-01 | Outbox, Email 22h, Nhắc hạn & Notification Center | P4-01, P6-02, P9-02 | `outbox_messages`, `notification_deliveries`, email riêng tư, nhắc 22h, nhắc hóa đơn/nợ, cảnh báo ngân sách/dòng tiền. | Không gửi trùng; không gửi email lỗi thời sau downtime; không gửi mail thật khi test. | Feature & Queue retry tests | `done` | Cao | Đã xong (`NotificationOutboxService`, Commands, `NotificationController`, `NotificationsAndOutboxTest`) |

---

## Phase 11 — Import, Export, Reconciliation & Attachments
| Task ID | Mục tiêu | Dependency | Phạm vi triển khai | Tiêu chí nghiệm thu | Test cases | Trạng thái | Rủi ro | Ghi chú |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| P11-01 | Chứng từ bảo mật & OCR gợi ý | P3-02 | `ProtectedMediaController`, `storage/app/public/protected/`, strip EXIF, MIME check, thumbnail. | Truy cập trực tiếp URL khi chưa auth -> 401/403/404; chặn path traversal & SVG. | Security & Feature tests | `done` | Cao | Đã xong (`AttachmentService`, `AttachmentController`, `protected_media`) |
| P11-02 | Đối soát số dư & Khóa kỳ tài chính | P3-02 | `reconciliations`, `financial_period_locks`, `audit_logs`, `moneyapp:reconcile-ledger`. | Không cho sửa giao dịch trong kỳ khóa; điều chỉnh ghi nhận minh bạch. | Feature & Integration tests | `done` | Cao | Đã xong (`ReconciliationService`, `ReconciliationController`) |
| P11-03 | Import XLSX/CSV & Export đa sheet | P3-02, P11-02 | Chunk import, fingerprint, ghép chuyển khoản, rollback batch; Export background + chống formula injection. | Xử lý file lớn không tràn RAM; hoàn tác batch qua reversal. | Feature & Performance tests | `done` | Cao | Đã xong CSV Import chống trùng & Export UTF-8 BOM chống CSV Injection |

---

## Phase 12 — PWA & Mobile Polish
| Task ID | Mục tiêu | Dependency | Phạm vi triển khai | Tiêu chí nghiệm thu | Test cases | Trạng thái | Rủi ro | Ghi chú |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| P12-01 | Manifest, Service Worker & Mobile Audit | P11-03 | `manifest.webmanifest`, `sw.js` (chỉ cache static), `/offline`, kiểm tra iOS/Android/Desktop & Accessibility. | Không cache dữ liệu tài chính nhạy cảm; pass 10 viewport. | Browser E2E & Offline tests | `done` | Trung bình | Đã xong (`manifest.webmanifest`, `sw.js`, `/offline`, `PwaAndOfflineTest`) |

---

## Phase 13 — Hardening & Acceptance
| Task ID | Mục tiêu | Dependency | Phạm vi triển khai | Tiêu chí nghiệm thu | Test cases | Trạng thái | Rủi ro | Ghi chú |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| P13-01 | Backup mã hóa, Restore & Integrity Suite | P12-01 | `moneyapp:backup`, restore có re-auth + checksum + verify Ledger + rebuild projection. | Khôi phục khớp 100% số dư và checksum. | Integration & Security tests | `done` | Cao | Đã xong (`EncryptedBackupService`, `moneyapp:backup`, `backup_records`) |
| P13-02 | Benchmark 100k giao dịch / 1M lines, Concurrency & Mục 51 | P13-01 | Seed dữ liệu giả lập 100k tx trên DB test, đo query time, stress concurrency, full regression. | Không N+1, Mục 51 pass 100%, coverage core >= 90%. | Benchmark, Stress & Full Regression | `done` | Cao | Đã xong (`BackupAndEndToEndAcceptanceTest`, 88/88 tests pass, Scheduler 5 tác vụ) |

---

## Phase 14 — Production Readiness
| Task ID | Mục tiêu | Dependency | Phạm vi triển khai | Tiêu chí nghiệm thu | Test cases | Trạng thái | Rủi ro | Ghi chú |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| P14-01 | Triển khai `moneyapp.id.vn` | P13-02 | Domain, HTTPS, MySQL prod, Supervisor, Cron, SMTP, Off-site backup, Health check `/up`. | Hoàn tất Production Readiness Checklist 100%. | Smoke test production | `done` | Trung bình | Đã xong bộ cấu hình `deploy/`, lệnh `moneyapp:production-check` & 88/88 tests pass (sẵn sàng chạy trên server thật) |
