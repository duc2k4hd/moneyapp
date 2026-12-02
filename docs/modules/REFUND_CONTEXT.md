# REFUND_CONTEXT — MODULE HOÀN TIỀN (REFUND)

## 1. Mục tiêu
Ghi nhận các khoản hoàn tiền thực tế phát sinh sau giao dịch mua hàng/chi tiêu (toàn phần hoặc từng phần) vào ví tiền hoặc thẻ tín dụng, giúp giảm đúng chi phí ròng và ngân sách thay vì tính nhầm thành thu nhập mới.

## 2. Phạm vi
- Hoàn tiền cho giao dịch `expense` hoặc `credit_purchase` (và xử lý trường hợp hoàn trả thu nhập `income` nếu có).
- Hoàn tiền toàn phần hoặc nhiều lần hoàn từng phần.
- Suy ra trạng thái hoàn tiền của giao dịch gốc (`unrefunded`, `partially_refunded`, `fully_refunded`).

## 3. Business rules
- Phân biệt rạch ròi: **Hoàn tiền thực tế (`refund`)** phát sinh tại ngày nhận lại tiền (giao dịch mới liên kết qua `related_transaction_id`) vs **Đảo giao dịch do nhập sai (`void`/`reversal`)**.
- Tổng số tiền các giao dịch `refund` gắn với cùng một giao dịch gốc không được vượt quá `amount_minor` của giao dịch gốc.
- Tài khoản nhận hoàn tiền phải phù hợp (ví tiền hoặc thẻ tín dụng đã mua hàng).
- Không thay đổi trạng thái `posted` của giao dịch gốc.

## 4. Data model & Database relationships
- `transactions`: `type = 'refund'`, `related_transaction_id` -> `transactions.id` (giao dịch gốc), `destination_account_id` (tài khoản nhận tiền hoàn / thẻ tín dụng giảm nợ), `category_id` (danh mục gốc).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `POST /transactions/{transaction}/refund` (`transactions.refund.store`) hoặc chọn loại Hoàn Tiền gắn giao dịch gốc.
- **Actions**: `CreateRefundAction`.
- **Services**: `RefundEligibilityService` (tính số tiền còn có thể hoàn).

## 6. Frontend components & Validation
- Components: Nút `"Ghi nhận hoàn tiền"` trong `TransactionDetailDrawer`, modal nhập số tiền hoàn tối đa `<= refundable_remaining`.
- Validation: `amount_minor > 0 && amount_minor <= remaining_refundable_minor`, `related_transaction_id` phải ở trạng thái `posted`.

## 7. Financial mappings & Công thức tính toán
- Hoàn tiền chi phí về ví: `Debit` Ví nhận (`Asset`) / `Credit` Tài khoản `Expense` của danh mục gốc.
- Hoàn tiền về thẻ tín dụng: `Debit` Dư nợ Thẻ tín dụng (`Liability`) / `Credit` Tài khoản `Expense` của danh mục gốc.
- Chi phí ròng danh mục = $\sum \text{Debit}(\text{Expense}) - \sum \text{Credit}(\text{Expense})$.

## 8. Module phụ thuộc
- `TRANSACTION`, `LEDGER`, `BUDGET`, `CREDIT_CARD`, `REPORT`.

## 9. Edge cases & Test cases
- **Edge cases**: Hoàn tiền cho giao dịch Split nhiều danh mục (phải chỉ định hoàn vào danh mục nào hoặc phân bổ tỷ lệ); hoàn tiền khác ngày/tháng với ngày mua (ngân sách kỳ nhận hoàn hoặc kỳ gốc theo rule nhất quán); cố hoàn vượt số tiền đã chi.
- **Test cases**: `TC-REF-01` (hoàn 50k cho khoản ăn 100k -> Tiền mặt +50k, Chi phí ròng ăn uống = 50k, Thu nhập = 0), `TC-REF-02` (chặn hoàn 120k cho khoản chi 100k).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: `CreateRefundAction`, mapping `TransactionLedgerMapper::mapRefund`, endpoint `transactions.refund`, kiểm tra tổng hoàn không vượt gốc, và kiểm thử `test_refund_reduces_net_expense_and_blocks_over_refund`.
- **Chưa hoàn thành**: Modal nhập hoàn tiền trực tiếp từ Detail Drawer (sẽ bổ sung cùng Drawer chi tiết).
- **Lỗi đã biết**: Chưa có.
