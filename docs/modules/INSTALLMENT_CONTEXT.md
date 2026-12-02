# INSTALLMENT_CONTEXT — MODULE QUẢN LÝ TRẢ GÓP

## 1. Mục tiêu
Theo dõi các kế hoạch mua sắm trả góp (điện thoại, máy tính, phương tiện, chuyển đổi trả góp thẻ tín dụng, vay tiêu dùng trả góp) với lịch từng kỳ chính xác, phân tách gốc/lãi/phí và không đếm trùng chi phí.

## 2. Phạm vi
- Hỗ trợ 3 phương pháp tính: Lãi suất 0%, Lãi cố định trên dư nợ gốc, Dư nợ giảm dần, kèm khả năng nhập/chỉnh lịch thanh toán thực tế từ tổ chức tín dụng thay thế lịch dự kiến.
- Quản lý giá trị ban đầu, tiền trả trước, số tiền được tài trợ, số kỳ, phí chuyển đổi, trả trước hạn, tất toán.

## 3. Business rules
- Phân biệt 2 kịch bản nghiệp vụ:
  - **Mua hàng tiêu dùng trả góp** (hoặc chuyển đổi trả góp thẻ tín dụng): Toàn bộ giá trị mua đã ghi nhận vào Chi phí (hoặc Tài sản nếu là tài sản lớn như xe/thiết bị) + Dư nợ trả góp tại ngày mua. Các kỳ thanh toán hàng tháng sau đó chỉ trừ gốc dư nợ trả góp (không tính lại thành chi phí mới!), chỉ phần lãi và phí chuyển đổi/hàng tháng tính vào Chi phí.
  - **Mua tài sản có giá trị lớn**: Phần gốc tạo `Asset`, nợ tạo `Liability`, trả kỳ hàng tháng giảm `Liability` và ghi nhận lãi vào `EXPENSE_INTEREST`.
- Tổng tất cả `principal_minor` trên các `installment_schedules` phải bằng chính xác 100% `financed_amount_minor` (bảo toàn đồng lẻ ở kỳ cuối).

## 4. Data model & Database relationships
- `installments` `1-N` `installment_schedules` `1-1` `installment_payments` (gắn `transaction_id`).
- `installments` `N-1` `debts` hoặc `credit_cards` (liên kết khoản nợ tương ứng).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `installments.*`, `installments.pay-period`, `installments.settle`.
- **Controllers**: `InstallmentController`.
- **Services**: `InstallmentScheduleGenerator` (`bcmath` tính bảng lịch 0% / flat / reducing balance).
- **Actions**: `CreateInstallmentAction`, `PayInstallmentScheduleAction`, `EarlySettleInstallmentAction`.

## 6. Frontend components & Validation
- Views: Bảng lịch trả góp từng kỳ (`Kỳ 1..N | Ngày đến hạn | Gốc | Lãi | Phí | Tổng trả | Trạng thái`) cho phép sửa tay số liệu từng kỳ theo sao kê ngân hàng.
- Validation: `down_payment_minor < total_price_minor`, `term_months >= 1 && <= 360`.

## 7. Financial mappings & Công thức tính toán
- $\text{FinancedAmount} = \text{TotalPrice} - \text{DownPayment}$
- Bảo toàn gốc: $\sum_{k=1}^{N} \text{Principal}_k \equiv \text{FinancedAmount}$.

## 8. Module phụ thuộc
- `DEBT`, `CREDIT_CARD`, `TRANSACTION`, `LEDGER`, `FORECAST`, `ASSET`.

## 9. Edge cases & Test cases
- **Edge cases**: Chia `10.000.000đ` thành 3 kỳ (3.333.333 + 3.333.333 + 3.333.334 = 10.000.000đ); tất toán sớm miễn lãi các kỳ chưa tới hạn; trả góp trên thẻ tín dụng làm giảm dần hạn mức bị khóa theo từng kỳ trả.
- **Test cases**: `TC-INS-01` (chia 3 kỳ 10M không mất 1đ), `TC-INS-02` (thanh toán kỳ trả góp không tính lại chi phí gốc mua hàng), `TC-INS-03` (nhập lịch thủ công từ ngân hàng).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Migration & models (`Installment`, `InstallmentSchedule`, `InstallmentPayment`), `InstallmentService` (0% / cố định / dư nợ giảm dần, bảo toàn gốc 1đ), `InstallmentController`, view `installments/index`, và `DebtCreditAndInstallmentTest`.
- **Chưa hoàn thành**: UI sửa tay lịch từng kỳ & tất toán sớm từ trang chi tiết.
- **Lỗi đã biết**: Chưa có.
