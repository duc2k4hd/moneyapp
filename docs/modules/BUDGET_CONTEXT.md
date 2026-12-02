# BUDGET_CONTEXT — MODULE QUẢN LÝ NGÂN SÁCH

## 1. Mục tiêu
Giúp người dùng thiết lập hạn mức chi tiêu theo kỳ (ngày, tuần, tháng, quý, năm, sự kiện), theo dõi mức tiêu thụ theo thời gian thực dựa trên dữ liệu Ledger, cảnh báo sớm khi chạm ngưỡng và hỗ trợ chuyển phần dư (rollover).

## 2. Phạm vi
- Ngân sách theo danh mục, nhóm danh mục, tài khoản hoặc sự kiện (VD: Du lịch 10.000.000đ).
- Hỗ trợ ngân sách tổng & ngân sách danh mục con lồng nhau (`parent_budget_id`).
- Cấu hình ngưỡng cảnh báo (mặc định 50%, 80%, 100%, >100%) và chế độ rollover (`none`, `surplus_only`, `surplus_and_deficit`, kèm `rollover_cap_minor`).

## 3. Business rules
- Ngân sách là hạn mức kế hoạch; tạo/chỉnh sửa/rollover ngân sách **không** tác động tới Ledger hay số dư ví.
- Chỉ các khoản chi tiêu ròng hợp lệ (chi tiêu + mua thẻ tín dụng - hoàn tiền chi phí) mới tính vào `BudgetSpent`. Chuyển tiền nội bộ, tiết kiệm, trả gốc nợ, cho vay, thanh toán thẻ tín dụng không tính vào ngân sách.
- Nếu giao dịch có Split Transaction, chỉ cộng phần split thuộc danh mục của ngân sách đó.
- Khi `effective_limit_minor == 0`, tỷ lệ sử dụng trả về `null` (không chia cho 0).
- Mỗi ngưỡng cảnh báo chỉ gửi thông báo 1 lần duy nhất cho mỗi `budget_period_id` (lưu `budget_alert_logs`).
- Khi có ngân sách cha-con, giao diện hiển thị quan hệ lồng nhau rõ ràng và không cộng trùng 2 lần vào tổng hạn mức chung.

## 4. Data model & Database relationships
- `budgets` `1-N` `budget_rules` (`category|account|tag`), `1-N` `budget_periods`, `budget_rollovers`, `budget_alert_logs`.

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `budgets.*`.
- **Controllers**: `BudgetController`.
- **Services**: `BudgetEvaluationService`, `BudgetRolloverService`.
- **Actions**: `CreateBudgetAction`, `CloseBudgetPeriodAndRolloverAction`, `EvaluateBudgetAlertsAction`.
- **Commands / Listeners**: `moneyapp:check-budget-thresholds` + Listener sau `TransactionPosted`/`TransactionReversed`.

## 6. Frontend components & Validation
- Components: `finance.budget-progress` (thanh tiến độ xanh `<80%`, cam `80–100%`, đỏ `>100%`, hiển thị `"Còn ... đ"` hoặc `"Vượt ... đ"` và `%`).
- Validation: `limit_amount_minor >= 0`, `alert_thresholds` mảng số nguyên tăng dần.

## 7. Financial mappings & Công thức tính toán
- $\text{EffectiveLimit} = \text{BaseLimit} + \text{Rollover}$
- $\text{Remaining} = \text{EffectiveLimit} - \text{BudgetSpent}$
- $\text{Utilization}(\%) = \text{BudgetSpent} / \text{EffectiveLimit} \times 100$ (nếu `EffectiveLimit > 0`).

## 8. Module phụ thuộc
- `TRANSACTION`, `CATEGORY`, `ACCOUNT`, `NOTIFICATION`.

## 9. Edge cases & Test cases
- **Edge cases**: Ngân sách hạn mức `0đ`; hoàn tiền làm giảm mức chi tiêu từ `102%` xuống `90%` sau đó tăng lại `101%`; ngân sách cha 10tr và 2 ngân sách con 4tr + 3tr.
- **Test cases**: `TC-BUD-01`, `TC-BUD-02`, `TC-BUD-03` (hoàn tiền giảm chi tiêu ngân sách), `TC-BUD-04` (rollover không đổi số dư ví).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Migrations & Models (`Budget`, `BudgetRule`, `BudgetPeriod`, `BudgetRollover`, `BudgetAlertLog`), `BudgetEvaluationService` (hạn mức 0 trả `null`, hoàn tiền giảm chi tiêu, chống trùng cảnh báo), `BudgetRolloverService`, `BudgetController`, view `budgets/index`, và `BudgetAndPlanTest`.
- **Chưa hoàn thành**: Đẩy cảnh báo ngưỡng ngân sách ra `Outbox` gửi email (sẽ kết nối tại Phase 10).
- **Lỗi đã biết**: Chưa có.
