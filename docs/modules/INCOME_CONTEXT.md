# INCOME_CONTEXT — MODULE QUẢN LÝ KHOẢN THU

## 1. Mục tiêu
Ghi nhận, phân loại và phân tích chính xác các nguồn thu nhập thực tế (Tiền lương, Thưởng, Làm thêm, Freelance, Kinh doanh, Tiền lãi, Cổ tức, Quà tặng, Thu nhập khác) mà không bị lẫn với tiền vay, rút tiết kiệm hay chuyển khoản nội bộ.

## 2. Phạm vi
- Danh sách và màn hình chuyên biệt Khoản Thu (lọc theo nguồn thu, tài khoản nhận, kỳ thời gian).
- Thêm nhanh khoản thu, liên kết khoản thu với `recurring_rules` (ví dụ ngày nhận lương hàng tháng) và `financial_plan_items`.
- Xử lý khoản giảm trừ/hoàn trả thu nhập hợp lệ.

## 3. Business rules
- Chỉ các giao dịch `type = 'income'` (hoặc lãi đầu tư/lãi cho vay thực nhận) mới được tính vào Thu Nhập.
- Tuyệt đối không cho phép hạch toán tiền vay (`loan_received`), thu hồi gốc cho vay (`debt_collection` phần gốc), rút tiền từ quỹ tiết kiệm (`saving_transfer`), hay chuyển tiền giữa các ví (`transfer`) vào danh mục Thu nhập thông thường.
- Khoản lương dự kiến trong kế hoạch/định kỳ không được tự động tính là thu nhập thực tế cho đến khi người dùng xác nhận đã nhận tiền (`posted`).

## 4. Data model & Database relationships
- Lưu trong `transactions` với `type = 'income'`, `destination_account_id` (ví nhận tiền), `category_id` (danh mục `type = 'income'`), `payee_id` (công ty/khách hàng trả tiền).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `GET /income` (`income.index` — view chuyên biệt lọc từ `TransactionQueryService`), tạo/sửa tái sử dụng `CreateTransactionAction` / `UpdateTransactionAction`.
- **Controllers**: `IncomeController` (hoặc view chuyên biệt gắn với `TransactionService`).
- **Services**: `IncomeAnalyticsService` (thống kê theo nguồn thu, so sánh kỳ).

## 6. Frontend components & Validation
- Components: `finance.transaction-quick-create` (tab Khoản Thu), `finance.category-selector` (lọc `type=income`), `ui.chart` (biểu đồ cơ cấu nguồn thu).
- Validation: `destination_account_id` bắt buộc thuộc loại `Asset`, `category_id` bắt buộc có `type = 'income'`.

## 7. Financial mappings & Công thức tính toán
- Bút toán: `Debit` Tài khoản đích (`Asset`) / `Credit` Tài khoản `Income` của danh mục.
- $\text{NetIncome} = \sum \text{Credit}(\text{Income}) - \sum \text{Debit}(\text{Income})$.

## 8. Module phụ thuộc
- `TRANSACTION`, `LEDGER`, `CATEGORY`, `ACCOUNT`, `RECURRING`, `REPORT`.

## 9. Edge cases & Test cases
- **Edge cases**: Nhận thu nhập có kèm phí chuyển tiền/phí nền tảng bị trừ tại nguồn; nhận ngoại tệ quy đổi VND tại ngày nhận; hoàn trả lại một phần thu nhập đã nhận nhầm.
- **Test cases**: `TC-INC-01` (nhận lương 15M tăng Asset + Income đúng 15M), `TC-INC-02` (kiểm tra tiền vay 10M không xuất hiện trong báo cáo Thu nhập), `TC-INC-03` (thu nhập có phí).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Ghi nhận thu nhập qua `CreateTransactionAction` (`TransactionType::Income`), Livewire `QuickCreateTransaction`, báo cáo thu nhập (`ReportService`), và `TransactionManagementTest`.
- **Chưa hoàn thành**: Không còn hạng mục cốt lõi.
- **Lỗi đã biết**: Chưa có.
