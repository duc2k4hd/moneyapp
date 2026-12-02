# CONTEXT — MONEY APP PERSONAL FINANCE MANAGEMENT SYSTEM

> Tài liệu ngữ cảnh trung tâm của hệ thống **Money App** (`https://moneyapp.id.vn`). Mọi AI Coding Agent và lập trình viên bắt buộc phải đọc tài liệu này trước khi thực hiện bất kỳ thay đổi mã nguồn nào.

---

## 1. Tổng Quan Dự Án

- **Tên dự án**: Money App
- **Tên website**: Quản Lý Chi Tiêu & Dòng Tiền Cá Nhân Thông Minh | Money App
- **Domain dự kiến**: `https://moneyapp.id.vn`
- **Đối tượng sử dụng**: Cá nhân (Single-user Admin). Không multi-tenant, không quản lý nhân viên, không đăng ký công khai, không kế toán doanh nghiệp/ERP/hóa đơn thuế, không chuyển tiền thật qua cổng ngân hàng.
- **Ngôn ngữ mặc định**: Tiếng Việt (`vi`)
- **Múi giờ nghiệp vụ**: `Asia/Ho_Chi_Minh` (UTC+7). Lưu trữ database theo UTC; các ngày nghiệp vụ dạng lịch (`effective_date`, `due_date`, `budget_date`) dùng kiểu `DATE` tính theo múi giờ nghiệp vụ.
- **Tiền tệ mặc định**: `VND` (`1.000.000 ₫`)
- **Định dạng hiển thị**: Ngày `dd/MM/yyyy`, Giờ `HH:mm`, Ngày giờ `dd/MM/yyyy HH:mm`, Ngày đầu tuần Thứ Hai (`Monday`).
- **Giao diện mặc định**: Light Mode (có hỗ trợ Privacy Mode ẩn toàn bộ số tiền).
- **Cấu hình tập trung**: Toàn bộ thông tin thương hiệu, domain, locale, timezone, currency mặc định được quản lý tập trung trong `config/moneyapp.php` (đọc từ `.env`), tuyệt đối không hardcode rải rác trong source code.

---

## 2. Mục Tiêu Sản Phẩm

Hệ thống phải trả lời chính xác, truy xuất được đến từng giao dịch nguồn cho 20 câu hỏi tài chính cốt lõi:
1. Hiện tại tôi có bao nhiêu tiền (tiền khả dụng, tiền mặt, ngân hàng, tiết kiệm)?
2. Tiền đang nằm ở những tài khoản nào?
3. Tôi đã tiêu bao nhiêu tiền hôm nay / tuần này / tháng này?
4. Tiền của tôi chủ yếu được sử dụng vào việc gì?
5. Thu nhập thực tế (thu nhập ròng) của tôi là bao nhiêu?
6. Tôi có bao nhiêu tài sản và giá trị tài sản ròng đang tăng hay giảm?
7. Tôi đang nợ bao nhiêu tiền? Có ai đang nợ tiền tôi không?
8. Tháng này tôi còn bao nhiêu ngân sách?
9. Có khoản chi nào bất thường hoặc nghi trùng không?
10. Tôi có đang chi tiêu vượt mức thu nhập không?
11. Sắp tới tôi phải thanh toán những khoản nào và có đủ tiền thanh toán không?
12. Khi nào tôi nhận được lương?
13. Tôi đã tiết kiệm được bao nhiêu và còn bao lâu để đạt mục tiêu tài chính?
14. Trong 7, 30, 60, 90 ngày tới, dòng tiền dự kiến như thế nào?
15. Tôi có quên nhập chi tiêu ngày hôm nay không?

---

## 3. Tech Stack Hiện Tại (Đã Kiểm Chứng Từ Dự Án)

- **Backend**: PHP `8.4.4`, Laravel Framework `13.45.0` (`^13.17`)
- **Database**: MySQL `9.1.0` (bắt buộc engine `InnoDB`, charset `utf8mb4`, collation `utf8mb4_unicode_ci`, strict mode)
- **Extensions PHP sẵn có**: `bcmath`, `intl`, `gd`, `mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `zip`, `fileinfo`
- **Frontend**: Blade, Livewire (sẽ cài ở Phase 1 theo kiến trúc chính thức), Alpine.js, Tailwind CSS `^4.0.0`, Vite `^8.0.0`, Lucide Icons, Chart.js, Font self-hosted Be Vietnam Pro / Inter
- **Queue / Cache / Session**: Database driver (Laravel `jobs`, `job_batches`, `failed_jobs`, `cache`, `sessions`)
- **Testing**: PHPUnit `12.5.12` (sẽ bổ sung integration tests trên MySQL test database riêng và browser tests Playwright/Dusk)
- **Node.js / npm**: `v24.18.0` / `11.16.0`

---

## 4. Kiến Trúc Hệ Thống

- **Mô hình**: Modular Monolith trên Laravel 13, tổ chức theo Domain (`app/Domain/<Module>/`) hoặc phân lớp rõ ràng (`Actions`, `Services`, `Models`, `Enums`, `DTOs`, `Policies`, `Http/Requests`, `Livewire`, `Jobs`, `Events`, `Listeners`, `Console/Commands`).
- **Nguồn chân lý duy nhất (Single Source of Truth)**: Mọi biến động số dư tài chính **bắt buộc** đi qua `LedgerPostingService` để ghi cặp bút toán kép (`journal_entries` + `journal_lines`). Tuyệt đối không tạo nhiều hệ thống số dư độc lập cho từng module.
- Chi tiết kiến trúc xem tại: [ARCHITECTURE.md](ARCHITECTURE.md).

---

## 5. Quy Tắc Cốt Lõi Không Được Vi Phạm

### 5.1. Quy tắc tiền tệ & làm tròn
- **Tuyệt đối không dùng `float` hoặc `double`** cho bất kỳ phép tính tiền nào.
- Lưu trữ bằng số nguyên `BIGINT` theo **đơn vị nhỏ nhất** (`amount_minor`): đối với `VND` là đồng (`decimal_places = 0`).
- Các phép tính lãi suất, tỷ giá, phần trăm ngân sách dùng `bcmath` (chuỗi số chính xác) và làm tròn `HALF_UP` tại bước cuối.
- Tổng các phần phân bổ (`transaction_splits`, `installment_schedules`) phải bằng chính xác 100% số tiền gốc (phần dư làm tròn dồn về dòng phân bổ cuối theo quy tắc minh bạch).
- Frontend không là nguồn tính toán chính thức; mọi tính toán do Backend xác thực và thực thi.
- Parser biểu thức nhập nhanh phải dùng bộ phân tích cú pháp an toàn (Shunting-yard), tuyệt đối không dùng `eval()`.
- Chi tiết xem tại: [FINANCIAL_RULES.md](FINANCIAL_RULES.md).

### 5.2. Quy tắc Sổ Cái Kép (Double-entry Ledger)
- 5 nhóm tài khoản: `Asset`, `Liability`, `Equity`, `Income`, `Expense`.
- Mọi `JournalEntry` đã ghi sổ phải cân bằng tuyệt đối: `SUM(Debit) === SUM(Credit)` và `> 0`.
- Bút toán đã `posted` là **bất biến (immutable)**: không cập nhật trực tiếp hoặc xóa vật lý `journal_entries` / `journal_lines`. Sửa hoặc hủy phải tạo bút toán đảo (`reversal`) và bút toán thay thế.
- `account_balance_projections` chỉ là bảng chiếu tăng tốc đọc, cập nhật đồng bộ trong cùng DB transaction với `journal_entries` và luôn có thể dựng lại (`rebuild`) 100% từ `journal_lines`.
- Chi tiết xem tại: [LEDGER_DESIGN.md](LEDGER_DESIGN.md) và [TRANSACTION_MAPPING.md](TRANSACTION_MAPPING.md).

### 5.3. Quy tắc thống kê & báo cáo
- Không tính số dư ban đầu (`opening_balance`) là thu nhập.
- Không tính chuyển tiền nội bộ (`transfer`, `saving_transfer`), nhận vay (`loan_received`), thu hồi gốc cho vay (`debt_collection` phần gốc), trả gốc vay (`loan_repayment` phần gốc), thanh toán thẻ tín dụng (`credit_payment`) vào Thu nhập hoặc Chi phí.
- Hoàn tiền (`refund`) làm giảm chi phí ròng (hoặc giảm thu nhập nếu hoàn thu), không tính thành thu nhập mới.
- Không dùng `created_at` để thống kê; luôn dùng `occurred_at` / `effective_date` theo `Asia/Ho_Chi_Minh`.
- Giao dịch `draft` và `pending` không làm thay đổi số dư thực tế và không vào Ledger.
- Chi tiết xem tại: [REPORT_FORMULAS.md](REPORT_FORMULAS.md).

### 5.4. Quy tắc bảo mật & lưu trữ file
- Toàn bộ trang tài chính yêu cầu đăng nhập (`auth`), gắn meta `noindex, nofollow`, `Cache-Control: private, no-store`, không để số dư/giao dịch trên URL hay `<title>`.
- Hình ảnh nằm trong `storage/app/public/`, nhưng thư mục `storage/app/public/protected/` **tuyệt đối không** symlink ra `public/`. Chỉ symlink chọn lọc `/branding`, `/avatars`, `/wallets`, `/categories`, `/pwa`. Mọi chứng từ nhạy cảm phục vụ qua Controller có xác thực + phân quyền.
- CSS/JS/Font build output phục vụ trình duyệt đặt trong `public/assets/` (`public/assets/build/`, `public/assets/fonts/`), self-hosted, không phụ thuộc CDN.
- Chi tiết xem tại: [SECURITY.md](SECURITY.md).

### 5.5. Quy tắc testing & Git
- Không sửa test để che giấu lỗi, không bỏ qua test thất bại, không dùng DB thật để test.
- Mọi nghiệp vụ locking/concurrency bắt buộc có integration test trên MySQL/InnoDB.
- **Quy tắc Git**: AI chỉ đề xuất commit message tiếng Việt có dấu chuẩn Conventional Commits trong đoạn chat (không in dưới dạng lệnh shell, không tự chạy `git add`/`git commit`/`git push`).

---

## 6. Danh Sách Module Và Tài Liệu Liên Kết

### Tài liệu nền tảng
- [REQUIREMENTS.md](REQUIREMENTS.md) — Đặc tả yêu cầu nghiệp vụ & phi chức năng
- [ARCHITECTURE.md](ARCHITECTURE.md) — Kiến trúc Modular Monolith, Domain & Concurrency
- [BUSINESS_RULES.md](BUSINESS_RULES.md) — Quy tắc nghiệp vụ tổng thể
- [FINANCIAL_RULES.md](FINANCIAL_RULES.md) — Quy tắc tiền tệ, làm tròn, khóa kỳ, bất biến tài chính
- [LEDGER_DESIGN.md](LEDGER_DESIGN.md) — Thiết kế Sổ Cái Kép & quy trình ghi/đảo bút toán
- [TRANSACTION_MAPPING.md](TRANSACTION_MAPPING.md) — Bảng ánh xạ 15 loại giao dịch sang Debit/Credit & Cash Flow
- [DATABASE_DESIGN.md](DATABASE_DESIGN.md) — Thiết kế bảng, kiểu dữ liệu, chỉ mục, ràng buộc
- [ERD.md](ERD.md) — Sơ đồ thực thể quan hệ Mermaid
- [REPORT_FORMULAS.md](REPORT_FORMULAS.md) — Công thức báo cáo, ngân sách, tài sản ròng, tỷ lệ
- [ROUTES.md](ROUTES.md) — Quy ước đặt tên và cấu trúc toàn bộ routes
- [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md) — Bảng màu, typography, spacing, component tokens
- [UI_UX_GUIDELINES.md](UI_UX_GUIDELINES.md) — Quy tắc giao diện Desktop, Mobile, PWA, Accessibility
- [DEVELOPMENT_PLAN.md](DEVELOPMENT_PLAN.md) — Kế hoạch triển khai 14 Phase chi tiết theo task
- [PROGRESS.md](PROGRESS.md) — Nhật ký tiến độ thực tế
- [TESTING_PLAN.md](TESTING_PLAN.md) — Chiến lược kiểm thử Unit/Feature/Integration/Browser
- [TEST_MATRIX.md](TEST_MATRIX.md) — Ma trận ca kiểm thử & kịch bản nghiệm thu tài chính
- [SECURITY.md](SECURITY.md) — Kiến trúc bảo mật, CSP, upload, session, 2FA, mã hóa
- [DEPLOYMENT.md](DEPLOYMENT.md) — Hướng dẫn triển khai production, Cron, Queue, Backup
- [DECISIONS.md](DECISIONS.md) — Architectural Decision Records (ADR)
- [KNOWN_ISSUES.md](KNOWN_ISSUES.md) — Danh sách vấn đề đã biết & giới hạn
- [CHANGELOG.md](CHANGELOG.md) — Lịch sử thay đổi theo phiên bản

### Tài liệu ngữ cảnh 35 Module (`/docs/modules/`)
1. [AUTH_CONTEXT.md](modules/AUTH_CONTEXT.md) — Xác thực, 2FA, phiên đăng nhập
2. [DASHBOARD_CONTEXT.md](modules/DASHBOARD_CONTEXT.md) — Tổng quan tài chính & Privacy Mode
3. [ACCOUNT_CONTEXT.md](modules/ACCOUNT_CONTEXT.md) — Tài khoản tài chính tổng quát & đóng/mở tài khoản
4. [WALLET_CONTEXT.md](modules/WALLET_CONTEXT.md) — Ví tiền mặt, ngân hàng, ví điện tử
5. [LEDGER_CONTEXT.md](modules/LEDGER_CONTEXT.md) — Sổ cái kép, Journal Entries/Lines, Projection
6. [TRANSACTION_CONTEXT.md](modules/TRANSACTION_CONTEXT.md) — Giao dịch lõi, Split, Trạng thái, Idempotency
7. [INCOME_CONTEXT.md](modules/INCOME_CONTEXT.md) — Quản lý khoản thu
8. [EXPENSE_CONTEXT.md](modules/EXPENSE_CONTEXT.md) — Quản lý khoản chi & nhập nhanh
9. [TRANSFER_CONTEXT.md](modules/TRANSFER_CONTEXT.md) — Chuyển tiền nội bộ & phí chuyển
10. [REFUND_CONTEXT.md](modules/REFUND_CONTEXT.md) — Hoàn tiền toàn phần & từng phần
11. [CATEGORY_CONTEXT.md](modules/CATEGORY_CONTEXT.md) — Danh mục thu chi đa cấp & gộp danh mục
12. [DAILY_FINANCE_CONTEXT.md](modules/DAILY_FINANCE_CONTEXT.md) — Tài chính hàng ngày & xác nhận không phát sinh
13. [CASH_FLOW_CONTEXT.md](modules/CASH_FLOW_CONTEXT.md) — Dòng tiền thực tế & phân loại dòng tiền
14. [BUDGET_CONTEXT.md](modules/BUDGET_CONTEXT.md) — Ngân sách, ngưỡng cảnh báo & chuyển dư
15. [FINANCIAL_PLAN_CONTEXT.md](modules/FINANCIAL_PLAN_CONTEXT.md) — Kế hoạch tài chính theo kỳ
16. [RECURRING_CONTEXT.md](modules/RECURRING_CONTEXT.md) — Giao dịch định kỳ & Recurrence Engine
17. [BILL_CONTEXT.md](modules/BILL_CONTEXT.md) — Hóa đơn & khoản phải thanh toán
18. [DEBT_CONTEXT.md](modules/DEBT_CONTEXT.md) — Công nợ vay & cho vay
19. [CREDIT_CARD_CONTEXT.md](modules/CREDIT_CARD_CONTEXT.md) — Thẻ tín dụng & sao kê
20. [INSTALLMENT_CONTEXT.md](modules/INSTALLMENT_CONTEXT.md) — Trả góp & lịch trả nợ
21. [SAVING_CONTEXT.md](modules/SAVING_CONTEXT.md) — Quỹ tiết kiệm thực tế & quỹ ảo
22. [GOAL_CONTEXT.md](modules/GOAL_CONTEXT.md) — Mục tiêu tài chính & ước tính hoàn thành
23. [ASSET_CONTEXT.md](modules/ASSET_CONTEXT.md) — Tài sản & định giá
24. [INVESTMENT_CONTEXT.md](modules/INVESTMENT_CONTEXT.md) — Đầu tư & lợi nhuận thực hiện/chưa thực hiện
25. [RECONCILIATION_CONTEXT.md](modules/RECONCILIATION_CONTEXT.md) — Đối soát số dư & kiểm tra toàn vẹn Ledger
26. [REPORT_CONTEXT.md](modules/REPORT_CONTEXT.md) — Báo cáo chi tiết, so sánh & Drill-down
27. [FORECAST_CONTEXT.md](modules/FORECAST_CONTEXT.md) — Dự báo dòng tiền 7–365 ngày & kịch bản
28. [IMPORT_EXPORT_CONTEXT.md](modules/IMPORT_EXPORT_CONTEXT.md) — Nhập/Xuất Excel, CSV, JSON, PDF
29. [ATTACHMENT_CONTEXT.md](modules/ATTACHMENT_CONTEXT.md) — Ảnh hóa đơn, chứng từ bảo mật & OCR gợi ý
30. [NOTIFICATION_CONTEXT.md](modules/NOTIFICATION_CONTEXT.md) — Email 22h, nhắc hạn, Outbox & Delivery logs
31. [SEARCH_CONTEXT.md](modules/SEARCH_CONTEXT.md) — Tìm kiếm toàn cục, bộ lọc đã lưu
32. [AUDIT_CONTEXT.md](modules/AUDIT_CONTEXT.md) — Nhật ký kiểm toán & khóa kỳ tài chính
33. [SETTINGS_CONTEXT.md](modules/SETTINGS_CONTEXT.md) — Cài đặt hệ thống tập trung
34. [PWA_CONTEXT.md](modules/PWA_CONTEXT.md) — Progressive Web App & chế độ ngoại tuyến an toàn
35. [BACKUP_CONTEXT.md](modules/BACKUP_CONTEXT.md) — Sao lưu mã hóa, checksum & khôi phục dữ liệu

---

## 7. Trạng Thái Hiện Tại

- **Phase đang thực hiện**: `Phase 13 — Hardening, Backup/Restore & Acceptance Scenarios` (Đã hoàn thành 100%, toàn bộ mã nguồn sẵn sàng cho `Phase 14 — Production Deployment` trên `moneyapp.id.vn`)
- **Source code hiện tại**: Đã hoàn tất Foundation + Ledger Core + Ví Tiền + Danh Mục + Giao Dịch + Quick Add + Tài Chính Hàng Ngày + Lịch + Kế Hoạch + Ngân Sách + Hóa Đơn & Định Kỳ + Công Nợ, Thẻ Tín Dụng & Trả Góp (64/64 PHPUnit tests pass).
- **Trạng thái chi tiết**: Xem [PROGRESS.md](PROGRESS.md).
