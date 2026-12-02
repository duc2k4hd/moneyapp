# TESTING_PLAN — CHIẾN LƯỢC KIỂM THỬ MONEY APP

---

## 1. Phân Tầng Kiểm Thử

1. **Unit Tests (`tests/Unit/`)**:
   - Kiểm tra `MoneyMath` (`bcmath`, làm tròn `HALF_UP`, bảo toàn tổng phân bổ).
   - Kiểm tra `SafeMathParser` (biểu thức hợp lệ, chia cho 0, chặn input độc hại).
   - Kiểm tra `DateBoundaryHelper` (`Asia/Ho_Chi_Minh`, ranh giới 23:59/00:00, tháng 28/29/30/31, năm nhuận).
   - Kiểm tra `CashFlowClassifier` & `PostingRequestDTO` (từ chối bút toán mất cân bằng).
2. **Feature Tests (`tests/Feature/`)**:
   - Kiểm tra toàn bộ HTTP endpoints, Livewire components, FormRequests, Policies, Rate limit, Auth/2FA, Budgets, Bills, Debts, Credit Cards, Savings, Reports, Import/Export.
3. **Integration Tests (`tests/Integration/`)**:
   - Chạy trên **MySQL 9.1 InnoDB database test riêng** (VD: `moneyapp_test`, tuyệt đối không dùng DB thật hay DB dự án khác) để kiểm chứng `SELECT ... FOR UPDATE`, CHECK constraints, deadlock ordering, `idempotency_keys`, optimistic locking `version`, rollback khi lỗi giữa transaction.
4. **Browser Tests (`tests/Browser/`)**:
   - Playwright / Laravel Dusk kiểm tra luồng người dùng thực tế, Quick Add mobile, Drawer, Bottom Sheet, Biểu đồ drill-down, Privacy Mode, Offline PWA, 0 lỗi JS console, không tràn layout từ `320px` đến `1920px`.

---

## 2. Quy Định Tuyệt Đối Khi Kiểm Thử

- Không sửa test để che giấu lỗi nghiệp vụ.
- Không bỏ qua test thất bại.
- Không gửi email thật (`MAIL_MAILER=array` hoặc `Mail::fake()`).
- Không chạy `migrate:fresh` / `db:wipe` vào database `moneyapp` thật; cấu hình PHPUnit/Integration luôn trỏ rõ tới `:memory:` (Unit/Feature nhẹ) hoặc `moneyapp_test` (MySQL integration).
- Mục tiêu code coverage tối thiểu **>= 90%** cho các domain `Ledger`, `Transactions`, `Debts`, `CreditCards`, `Budgets`, `CashFlow`, `Reconciliation`.
