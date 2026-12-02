# CREDIT_CARD_CONTEXT — MODULE QUẢN LÝ THẺ TÍN DỤNG

## 1. Mục tiêu
Quản lý toàn diện thẻ tín dụng (hạn mức, dư nợ hiện tại, kỳ sao kê, ngày đến hạn, số tối thiểu, lãi/phí, đối soát sao kê) đảm bảo nguyên tắc: **hạn mức không phải tài sản** và **không tính chi phí 2 lần**.

## 2. Phạm vi
- Quản lý nhiều thẻ tín dụng (`credit_cards` mở rộng từ `financial_accounts` loại `credit_card`).
- Ghi nhận mua hàng bằng thẻ (`credit_purchase`), hoàn tiền về thẻ (`refund`), thanh toán dư nợ (`credit_payment`), lãi/phí phát sinh.
- Theo dõi kỳ sao kê (`credit_statements`), giao dịch chưa lên sao kê (unbilled), đối soát sao kê thực tế từ ngân hàng và nhắc hạn thanh toán.

## 3. Business rules
- Hạn mức tín dụng (`credit_limit_minor`) **tuyệt đối không** tính vào Tổng Tài Sản hay Tiền Khả Dụng.
- Số dư tài khoản thẻ trong Ledger là `Liability`: dư nợ hiện tại = $\sum \text{Credit} - \sum \text{Debit}$.
- Hạn mức còn lại khả dụng của thẻ = `credit_limit_minor - current_debt_minor`.
- Mua hàng bằng thẻ (`credit_purchase`): tăng Chi phí + tăng Dư nợ thẻ; chưa giảm tiền ngân hàng.
- Thanh toán thẻ (`credit_payment`): giảm Tiền ngân hàng + giảm Dư nợ thẻ; **không** ghi nhận thêm chi phí mua hàng.
- Không áp đặt 1 công thức cứng tính số tiền thanh toán tối thiểu hoặc lãi phạt cho mọi ngân hàng; cho phép nhập số liệu trực tiếp từ bảng sao kê thực tế của ngân hàng.

## 4. Data model & Database relationships
- `credit_cards` `1-1` `financial_accounts` (`account_type = 'credit_card'`, Ledger `Liability`).
- `credit_cards` `1-N` `credit_statements`.

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `credit-cards.*`, `credit-cards.pay`, `credit-cards.statements.reconcile`.
- **Controllers**: `CreditCardController`.
- **Services**: `CreditStatementCalculator` (xác định kỳ sao kê theo `statement_day` & `payment_due_day`).
- **Actions**: `CreateCreditCardAction`, `CloseCreditStatementAction`, `PayCreditCardAction`.
- **Command**: `moneyapp:process-credit-card-reminders`.

## 6. Frontend components & Validation
- Views: Thẻ trực quan hiển thị Hạn mức / Dư nợ hiện tại / Thanh tiến độ sử dụng hạn mức / Ngày chốt sao kê / Ngày đến hạn / Giao dịch chưa chốt.
- Validation: `statement_day` 1..28/31, `last_four` 4 chữ số, `credit_limit_minor > 0`.

## 7. Financial mappings & Công thức tính toán
- **Quẹt thẻ**: Debit `Expense` (theo danh mục) / Credit `CreditCard Liability`.
- **Thanh toán thẻ**: Debit `CreditCard Liability` / Credit `Bank Asset`.
- **Lãi / Phí thẻ**: Debit `EXPENSE_INTEREST` hoặc `EXPENSE_BANK_FEE` / Credit `CreditCard Liability`.

## 8. Module phụ thuộc
- `ACCOUNT`, `LEDGER`, `TRANSACTION`, `BILL`, `INSTALLMENT`, `NOTIFICATION`, `NET_WORTH`.

## 9. Edge cases & Test cases
- **Edge cases**: Hoàn tiền về thẻ làm dư nợ thẻ âm (thẻ đang dư tiền trả trước -> vẫn xử lý chính xác ở bên Debit của Liability); thanh toán 1 phần sao kê; giao dịch phát sinh đúng ngày chốt sao kê.
- **Test cases**: `TC-CC-01` (mua 500k + trả thẻ 500k: tổng chi phí = 500k, dư nợ = 0), `TC-CC-02` (hạn mức thẻ không cộng vào Tổng tiền khả dụng), `TC-CC-03` (hoàn tiền về thẻ làm giảm dư nợ và giảm chi phí ròng).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Migration & models (`CreditCard`, `CreditStatement`), `CreditCardService`, `CreditCardController`, view `credit_cards/index`, và `DebtCreditAndInstallmentTest`.
- **Chưa hoàn thành**: Nhắc hạn sao kê qua Outbox Email (Phase 10).
- **Lỗi đã biết**: Chưa có.
