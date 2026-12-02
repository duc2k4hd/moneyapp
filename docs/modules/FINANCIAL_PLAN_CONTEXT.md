# FINANCIAL_PLAN_CONTEXT — MODULE KẾ HOẠCH TÀI CHÍNH

## 1. Mục tiêu
Cho phép người dùng chủ động lập bản kế hoạch tài chính theo kỳ (ngày, tuần, tháng, quý, năm) bao gồm thu nhập dự kiến, chi tiêu dự kiến, tiết kiệm, nghĩa vụ trả nợ, đầu tư và so sánh kế hoạch với thực tế.

## 2. Phạm vi
- Tạo kế hoạch mới hoặc sao chép cấu trúc từ kỳ trước.
- Theo dõi các mục dự kiến (`financial_plan_items`) và liên kết với giao dịch thực tế khi phát sinh.
- Chuyển các khoản dự kiến chưa thực hiện (`planned`) sang kỳ kế hoạch tiếp theo (`carry-over`).
- Tổng kết kỳ và xem lịch sử kế hoạch.

## 3. Business rules
- Kế hoạch tài chính không tự động tạo giao dịch Ledger và không làm thay đổi số dư ví.
- **Tuyệt đối không** dời ngày phát sinh (`effective_date`) của giao dịch đã `posted` hay dời `due_date` của hóa đơn quá hạn thông qua chức năng carry-over; chỉ được dời `planned_date` của `financial_plan_items` chưa thực hiện.
- Khi liên kết `financial_plan_item` với các khoản đã có trong `bills` / `recurring_rules`, gắn tham chiếu để module Dự báo dòng tiền không đếm trùng 2 lần.

## 4. Data model & Database relationships
- `financial_plans` `1-N` `financial_plan_items`.
- `financial_plan_items` `N-1` `categories`, `financial_accounts`, `transactions` (`linked_transaction_id`), self-ref `carried_from_item_id`.

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `plans.*`, `plans.carry-over`.
- **Controllers**: `FinancialPlanController`.
- **Services**: `FinancialPlanComparisonService` (tính Kế hoạch vs Thực tế theo từng nhóm).
- **Actions**: `CreateFinancialPlanAction`, `CloneFinancialPlanAction`, `CarryOverPlanItemsAction`.

## 6. Frontend components & Validation
- Views: Bảng so sánh Dự kiến | Thực tế | Chênh lệch (%) cho Thu nhập, Chi tiêu, Tiết kiệm, Trả nợ.
- Validation: `start_date <= end_date`, `planned_amount_minor >= 0`.

## 7. Financial mappings & Công thức tính toán
- $\text{Variance} = \text{ActualAmount} - \text{PlannedAmount}$
- $\text{CompletionRate}(\%) = \text{ActualAmount} / \text{PlannedAmount} \times 100$ (trả `null` nếu `PlannedAmount == 0`).

## 8. Module phụ thuộc
- `TRANSACTION`, `CATEGORY`, `BILL`, `RECURRING`, `DEBT`, `FORECAST`.

## 9. Edge cases & Test cases
- **Edge cases**: Sao chép kế hoạch tháng trước sang tháng 2 (28 ngày) đối với mục có ngày 31; carry-over mục đã gắn hóa đơn quá hạn.
- **Test cases**: `TC-PLN-01` (sao chép cấu trúc kỳ trước), `TC-PLN-02` (carry-over chỉ chuyển mục `planned`, giữ nguyên ngày giao dịch thực tế).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Migrations & Models (`FinancialPlan`, `FinancialPlanItem`), `FinancialPlanService` (clone, carry-over chỉ dời mục dự kiến, so sánh với Ledger thực tế), `FinancialPlanController`, view `plans/index`, và `BudgetAndPlanTest`.
- **Chưa hoàn thành**: Nút giao diện kích hoạt clone/carry-over trực tiếp trên trang chi tiết kế hoạch (logic backend đã hoàn tất & test).
- **Lỗi đã biết**: Chưa có.
