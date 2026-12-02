# ARCHITECTURE — KIẾN TRÚC HỆ THỐNG MONEY APP

---

## 1. Kiến Trúc Tổng Thể: Modular Monolith

Money App áp dụng kiến trúc **Modular Monolith** trên nền Laravel 13.45 (PHP 8.4 + MySQL 9.1 InnoDB), tách bạch rõ tầng giao tiếp (Presentation), tầng điều phối nghiệp vụ (Application/Actions), tầng cốt lõi miền tài chính (Domain Services & Ledger) và tầng hạ tầng (Infrastructure).

```
+-------------------------------------------------------------------+
|                   PRESENTATION LAYER (Web / PWA)                  |
|  Blade Views | Livewire Components | Alpine.js | Tailwind CSS v4  |
|  Controllers | Form Requests | Policies | Secure Media Controller |
+---------------------------------+---------------------------------+
                                  |
                                  v
+-------------------------------------------------------------------+
|                  APPLICATION LAYER (Actions & Jobs)               |
|  CreateTransactionAction | ReverseTransactionAction               |
|  PayBillAction | PayDebtAction | ReconcileAccountAction           |
|  IdempotencyGuard | PeriodLockGuard | Scheduled Artisan Commands  |
+---------------------------------+---------------------------------+
                                  |
                                  v
+-------------------------------------------------------------------+
|               DOMAIN CORE (Ledger & Financial Engine)             |
|  LedgerPostingService (Single Source of Truth)                    |
|  AccountBalanceProjectionUpdater | SplitAllocationCalculator      |
|  CashFlowClassifier | BudgetEvaluator | NetWorthCalculator        |
+---------------------------------+---------------------------------+
                                  |
                                  v
+-------------------------------------------------------------------+
|                  INFRASTRUCTURE LAYER (MySQL InnoDB)              |
|  Eloquent Models | Row-level Locks | Transactional Outbox         |
|  Queue (DB) | Protected Storage | Encrypted Backup Storage        |
+-------------------------------------------------------------------+
```

---

## 2. Cấu Trúc Thư Mục Source Code Đề Xuất

Tận dụng cấu trúc chuẩn Laravel 13, tổ chức domain sạch gọn, tránh tạo interface/repository dư thừa:

```text
app/
├── Console/Commands/        # Lệnh scheduler & bảo trì (moneyapp:*)
├── Domain/
│   ├── Ledger/              # Sổ cái kép, bút toán, kiểm tra cân đối, rebuild projection
│   ├── Accounts/            # Tài khoản tài chính, ví, đóng/mở tài khoản
│   ├── Transactions/        # 15 loại giao dịch, split, reversal, parser biểu thức an toàn
│   ├── Categories/          # Danh mục đa cấp, tags, payees, gộp danh mục
│   ├── DailyFinance/        # Tổng kết ngày, trạng thái kiểm tra ngày
│   ├── CashFlow/            # Phân loại dòng tiền, dòng tiền thực tế & dự báo
│   ├── Planning/            # Kế hoạch tài chính, ngân sách, rollover
│   ├── Bills/               # Hóa đơn, thanh toán từng phần, liên kết giao dịch
│   ├── Recurrence/          # Quy tắc định kỳ, sinh occurrence
│   ├── Debts/               # Vay, cho vay, lịch trả nợ, thẻ tín dụng, trả góp
│   ├── Savings/             # Quỹ tiết kiệm thực/ảo, mục tiêu tài chính
│   ├── Assets/              # Tài sản, đầu tư, định giá lịch sử, Net Worth
│   ├── Reconciliation/      # Đối soát số dư, khóa kỳ tài chính, audit
│   ├── Reports/             # Báo cáo thu chi, so sánh, drill-down, phát hiện bất thường
│   ├── ImportExport/        # Chunk import XLSX/CSV, chống trùng, export bảo mật
│   ├── Attachments/         # Quản lý chứng từ bảo mật, thumbnail, OCR gợi ý
│   ├── Notifications/       # Outbox, delivery logs, nhắc 22h, cảnh báo
│   └── System/              # Settings, Backup mã hóa, Restore, Health checks
├── Enums/                   # PHP 8.4 Backed Enums chuẩn cho mọi trạng thái/loại
├── Http/
│   ├── Controllers/         # Controllers mỏng, ủy quyền cho Actions/Services
│   ├── Middleware/          # SecurityHeaders, AppPinLock, PrivacyMode, NoIndex
│   └── Requests/            # FormRequests xác thực đầu vào chặt chẽ
├── Livewire/                # Các component tương tác nhanh (QuickAdd, TransactionList...)
├── Models/                  # Eloquent Models
├── Policies/                # Ownership & action authorization
├── Services/                # Tiện ích dùng chung (MoneyFormatter, DateHelper, SafeMathParser)
└── Support/                 # Helper tập trung
```

---

## 3. Nguyên Tắc Thiết Kế Cốt Lõi

### 3.1. Single Source of Truth qua LedgerPostingService
- Mọi module muốn thay đổi tiền (Thu, Chi, Chuyển khoản, Trả nợ, Mua thẻ tín dụng, Đóng góp quỹ thực, Mua bán tài sản, Điều chỉnh số dư) **không bao giờ** tự chạy `$account->increment('balance', ...)` hoặc tự tính cột `balance` trực tiếp.
- Mọi nghiệp vụ tạo giao dịch `posted` phải gọi `LedgerPostingService::post(...)`.
- `LedgerPostingService` nhận vào `PostingRequestDTO` (gồm danh sách dòng Debit/Credit đã kiểm tra `Money`), khóa hàng trên `ledger_accounts` theo thứ tự `id ASC`, kiểm tra kỳ tài chính mở, tạo `JournalEntry` + `JournalLines`, xác nhận `SUM(debit) === SUM(credit)` và cập nhật `account_balance_projections` trong cùng một DB Transaction.

### 3.2. Kiểm Soát Đồng Thời (Concurrency) & Idempotency
1. **Idempotency Key**:
   - Mọi form tạo/chỉnh sửa giao dịch và endpoint quan trọng đều sinh `idempotency_key` (UUID v4) từ client hoặc session form token.
   - Bảng `idempotency_keys` có `UNIQUE(user_id, scope, key_hash)`.
   - Khi request lặp lại (nhấn Lưu 2 lần, mạng chập chờn retry), hệ thống khóa dòng `idempotency_keys`, nếu trạng thái `completed` sẽ trả về đúng kết quả đã lưu mà không tạo giao dịch thứ hai; nếu `processing` sẽ trả HTTP 409/thông báo đang xử lý.
2. **Thứ tự khóa nhất quán (Deadlock Prevention)**:
   - Khi một giao dịch tác động đến từ 2 `ledger_accounts` trở lên (ví dụ chuyển tiền A -> B), danh sách `ledger_account_id` luôn được sắp xếp tăng dần (`sort($ids)`) trước khi thực hiện `SELECT ... FOR UPDATE`. Điều này triệt tiêu deadlock dạng vòng tròn khi A->B và B->A chạy đồng thời.
3. **Optimistic Locking**:
   - Các thực thể quan trọng (`transactions`, `financial_accounts`, `bills`, `debts`, `budgets`) có cột `version` (`INT UNSIGNED`). Khi chỉnh sửa từ 2 tab/thiết bị cùng lúc, câu cập nhật kiểm tra `WHERE id = ? AND version = ?`; nếu `affected_rows === 0`, ném ngoại lệ `StaleObjectException` yêu cầu tải lại dữ liệu mới.

### 3.3. Kiến Trúc Transactional Outbox cho Email & Cảnh Báo
- Việc gửi email (nhắc 22:00, cảnh báo vượt ngân sách, nhắc hóa đơn) không bao giờ gọi SMTP đồng bộ trong HTTP request giao dịch.
- Khi nghiệp vụ kích hoạt thông báo, hệ thống ghi một bản ghi vào `outbox_messages` (cùng `idempotency_key` duy nhất, ví dụ `budget-alert:{budget_id}:{period_id}:{threshold}`) bên trong cùng DB transaction của nghiệp vụ.
- Worker nền đọc `outbox_messages`, đẩy sang Job gửi mail, ghi nhật ký vào `notification_deliveries` (`pending`, `processing`, `sent`, `failed`, `unknown`) kèm exponential backoff.
- Nếu server tắt nhiều ngày rồi khởi động lại, cơ chế TTL (`expires_at`) của outbox ngăn việc gửi hàng loạt email nhắc nhở đã lỗi thời.

### 3.4. Kiến Trúc Bảo Mật Media & Assets
- Hình ảnh lưu trong `storage/app/public/`.
- Cấu hình symlink chọn lọc trong `config/filesystems.php`: chỉ link `branding`, `avatars`, `wallets`, `categories`, `pwa`.
- Thư mục `storage/app/public/protected/` **không** có symlink công khai; truy cập qua route `/media/protected/{attachment}` đi qua `auth` middleware, `AttachmentPolicy`, kiểm tra path canonical (`realpath`) chống traversal, và trả stream file với `X-Content-Type-Options: nosniff`.
- Build assets Vite xuất ra `public/assets/build/`, font Be Vietnam Pro & Inter tự host tại `public/assets/fonts/`.

---

## 4. Ma Trận Phụ Thuộc Giữa Các Module

```
[System / Settings / Auth]
          |
          v
[Ledger Core] <--- [Financial Accounts & Wallets]
     ^
     |--- [Transactions / Categories / Attachments]
     |         |---> [Daily Finance]
     |         |---> [Cash Flow] ---> [Forecast]
     |         |---> [Reports & Anomaly Detection]
     |         |---> [Reconciliation & Period Locks]
     |
     |--- [Budgets & Financial Plans]
     |--- [Bills & Recurring Engine]
     |--- [Debts, Credit Cards & Installments]
     |--- [Savings, Goals, Assets & Investments] ---> [Net Worth]
     |--- [Import / Export]
     |--- [Notifications (Outbox)]
     |--- [Backup & Restore]
```

Nguyên tắc: Module tầng trên được phép đọc Ledger và gọi `LedgerPostingService` / `TransactionService`; **Ledger Core không bao giờ phụ thuộc ngược vào các module báo cáo hay lập kế hoạch**.
