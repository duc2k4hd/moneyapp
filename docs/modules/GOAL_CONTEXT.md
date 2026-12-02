# GOAL_CONTEXT — MODULE MỤC TIÊU TÀI CHÍNH

## 1. Mục tiêu
Giúp người dùng đặt mục tiêu tài chính dài hạn/ngắn hạn (mua xe, mua nhà, quỹ khẩn cấp, giáo dục, du lịch), theo dõi tiến độ tích lũy và ước tính thời gian hoàn thành dựa trên kế hoạch đóng góp thực tế.

## 2. Phạm vi
- Thiết lập số tiền mục tiêu, ngày bắt đầu, ngày mục tiêu, khoản đóng góp định kỳ dự kiến, tiến độ %, số tiền còn thiếu, ước tính ngày đạt được.
- Tạm dừng, tiếp tục, thay đổi mục tiêu, hoàn thành, tích hợp vào Dự báo dòng tiền (nếu bật đóng góp định kỳ).

## 3. Business rules
- Chia sẻ mô hình dữ liệu với `savings_goals` để tránh tách đôi logic quỹ tiết kiệm và mục tiêu.
- Nếu mục tiêu đã đạt (`current_amount_minor >= target_amount_minor`), gợi ý chuyển trạng thái `completed` (không tự động khóa tiền bên trong quỹ nếu người dùng chưa rút/sử dụng).
- Nếu `planned_contribution_minor == 0`, thời gian dự kiến đạt mục tiêu trả về `null` ("Chưa có kế hoạch đóng góp").

## 4. Data model & Database relationships
- `savings_goals` (`target_amount_minor`, `current_amount_minor`, `planned_contribution_minor`, `start_date`, `target_date`, `status`).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `GET /goals` (`goals.index` — dùng chung hoặc chuyên biệt hóa view mục tiêu từ `SavingController` / `GoalController`).
- **Services**: `GoalProjectionService` (tính tiến độ %, số tháng còn lại, cảnh báo chậm tiến độ).

## 6. Frontend components & Validation
- Views: Thẻ mục tiêu với thanh tiến độ, ngày dự kiến đạt vs ngày mục tiêu, nhãn cảnh báo `"Chậm tiến độ"` nếu ngày dự kiến vượt `target_date`.
- Validation: `target_amount_minor > 0`, `target_date >= start_date`.

## 7. Financial mappings & Công thức tính toán
- $\text{Progress}(\%) = \min(100, \text{RoundHalfUp}(\text{Current} / \text{Target} \times 100, 1))$
- $\text{Remaining} = \max(0, \text{Target} - \text{Current})$
- $\text{MonthsToGoal} = \lceil \text{Remaining} / \text{PlannedMonthlyContribution} \rceil$ (khi `PlannedMonthlyContribution > 0`).

## 8. Module phụ thuộc
- `SAVING`, `FORECAST`, `NOTIFICATION`, `DASHBOARD`.

## 9. Edge cases & Test cases
- **Edge cases**: Hạ mục tiêu xuống thấp hơn số tiền đã tích lũy; tạm dừng đóng góp định kỳ (không đưa vào Forecast trong lúc tạm dừng); rút bớt tiền làm tiến độ lùi lại.
- **Test cases**: `TC-GOL-01` (tính chính xác số tháng còn lại khi đóng góp đều), `TC-GOL-02` (cảnh báo chậm tiến độ), `TC-GOL-03` (trả `null` khi đóng góp dự kiến = 0).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Theo dõi tiến độ mục tiêu (`SavingsGoal::progressPercent()`, `estimatedMonthsToTarget()`), tự động chuyển trạng thái `Completed`, UI `savings/index.blade.php`, và tests.
- **Chưa hoàn thành**: Mô phỏng điều chỉnh kịch bản mục tiêu theo dòng tiền (Phase 9).
- **Lỗi đã biết**: Chưa có.
