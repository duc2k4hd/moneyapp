# DASHBOARD_CONTEXT — MODULE TỔNG QUAN TÀI CHÍNH

## 1. Mục tiêu
Cung cấp cái nhìn toàn cảnh, trung thực và tức thời về tình hình tài chính cá nhân (tiền khả dụng, tài sản ròng, thu chi hôm nay/tháng, ngân sách, hóa đơn sắp hạn, cảnh báo) kèm khả năng drill-down trực tiếp và Privacy Mode.

## 2. Phạm vi
- Tổng hợp số liệu từ Ledger, Projections, Budgets, Bills, Debts, Savings, Forecast.
- Biểu đồ tương tác (Thu/Chi theo thời gian, Cơ cấu chi tiêu Donut, Biến động Net Worth, Dòng tiền dự kiến 30 ngày).
- Thanh hành động nhanh: Thêm Khoản Chi, Thêm Khoản Thu, Chuyển Tiền, Đối Soát, Xác Nhận Chi Tiêu Hôm Nay.
- Privacy Mode ẩn toàn bộ số tiền nhất quán trên mọi widget.

## 3. Business rules
- Không hardcode số liệu biểu đồ hoặc KPI.
- Mọi con số KPI đều có đường dẫn drill-down tới danh sách giao dịch nguồn khớp tổng đến từng đồng.
- Chế độ Privacy Mode lưu trong `user_settings.privacy_mode` (đồng bộ session/Alpine state để chuyển nhanh không reload).
- Giao dịch `draft` và `pending` không cộng vào số dư thực tế hay thu chi đã thực hiện.

## 4. Data model & Database relationships
- Không tạo bảng riêng độc lập; truy vấn đọc từ `account_balance_projections`, `journal_lines`, `transactions`, `budgets`, `bills`, `savings_goals`, `daily_finance_reviews`.

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `GET /dashboard` (`dashboard`), `POST /dashboard/privacy-toggle` (`dashboard.privacy-toggle`).
- **Controllers**: `DashboardController`.
- **Services**: `DashboardSummaryService`, `AnomalyDetectionService`, `CashFlowForecastService`.
- **Actions**: `TogglePrivacyModeAction`.
- **Events/Jobs/Listeners**: Lắng nghe event cập nhật giao dịch để xóa cache dashboard ngắn hạn (nếu dùng cache theo `user_id` + `date`).

## 6. Frontend components & Validation
- Components: `finance.financial-summary-strip`, `finance.account-balance-card`, `finance.budget-progress`, `finance.transaction-row`, `ui.chart` (lazy load Chart.js), `finance.balance-privacy-toggle`.
- Validation: Kiểm tra tham số lọc kỳ (`today`, `week`, `month`, `year`) hợp lệ theo Enum.

## 7. Financial mappings & Công thức tính toán
- Tuân thủ 100% [REPORT_FORMULAS.md](../REPORT_FORMULAS.md):
  - `AvailableCash` = tổng số dư các ví có `include_in_available_cash = 1`.
  - `NetWorth` = `TotalAssets - TotalLiabilities`.
  - `SavingsRate` = `(NetIncome - NetExpense) / NetIncome * 100` (trả `null` khi `NetIncome <= 0`).

## 8. Module phụ thuộc
- `LEDGER`, `ACCOUNT`, `WALLET`, `TRANSACTION`, `BUDGET`, `BILL`, `DEBT`, `SAVING`, `ASSET`, `DAILY_FINANCE`, `FORECAST`, `REPORT`.

## 9. Edge cases & Test cases
- **Edge cases**: Người dùng mới chưa có tài khoản hay giao dịch (Empty State hướng dẫn tạo ví đầu tiên); tháng không có thu nhập (tỷ lệ tiết kiệm hiển thị `Không áp dụng`); Privacy Mode khi chuyển trang vẫn giữ trạng thái ẩn.
- **Test cases**: `TC-DSH-01` (số liệu Dashboard khớp 100% Kịch bản mục 51), `TC-DSH-02` (click lát cắt Donut mở đúng danh sách giao dịch), `TC-DSH-03` (Privacy Mode ẩn tất cả số tiền).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: `DashboardController`, truy vấn số liệu thực từ Ledger & `account_balance_projections`, bật/tắt Privacy Mode, giao diện `dashboard.blade.php` responsive Desktop/Mobile và tests.
- **Chưa hoàn thành**: Kéo thả tùy biến vị trí widget (tùy chọn mở rộng sau).
- **Lỗi đã biết**: Chưa có.
