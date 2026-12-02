# DEBT_CONTEXT — MODULE QUẢN LÝ CÔNG NỢ (VAY & CHO VAY)

## 1. Mục tiêu
Theo dõi minh bạch hai chiều công nợ cá nhân (**Tôi đang nợ** và **Người khác đang nợ tôi**), tách biệt chính xác Tiền gốc, Tiền lãi và Phí để không bao giờ làm sai lệch báo cáo Thu nhập và Chi phí.

## 2. Phạm vi
- Tạo khoản vay (`payable` - đi vay) và khoản cho vay (`receivable` - cho vay), ghi nhận giải ngân vào ví.
- Trả nợ / Thu hồi nợ một phần hoặc toàn bộ, hỗ trợ tách Gốc + Lãi + Phí trong cùng một giao dịch.
- Lịch trả nợ (`debt_schedules`), gia hạn ngày đến hạn (giữ audit ngày cũ), tính lãi tham khảo, ghi nhận phí, xóa nợ theo quy tắc (`written_off`).

## 3. Business rules
- Tiền vay nhận được (`loan_received`) là tăng Tài sản & tăng Nợ phải trả -> **KHÔNG** phải Thu nhập.
- Tiền cho vay ra (`lending`) là giảm Tiền mặt & tăng Tài sản phải thu -> **KHÔNG** phải Chi phí.
- Tiền trả gốc vay (`loan_repayment` phần gốc) giảm Tiền & giảm Nợ -> **KHÔNG** phải Chi phí.
- Tiền thu hồi gốc cho vay (`debt_collection` phần gốc) tăng Tiền & giảm Phải thu -> **KHÔNG** phải Thu nhập.
- Chỉ tiền lãi vay phải trả (`EXPENSE_INTEREST`) và phí mới tính vào Chi phí; chỉ tiền lãi cho vay thực nhận (`INCOME_INTEREST`) mới tính vào Thu nhập.
- Không cho phép trả gốc vượt `principal_remaining_minor` (chặn tại Backend trừ khi tách phần vượt sang Lãi/Phí).
- Xóa nợ (`written_off`) phải ghi bút toán điều chỉnh công nợ rõ ràng (với khoản cho vay không đòi được -> ghi nhận tổn thất/điều chỉnh; với khoản được xóa nợ -> ghi nhận minh bạch theo quy tắc kế toán cá nhân).

## 4. Data model & Database relationships
- `debts` (`direction`: `payable|receivable`, `financial_account_id` gắn Ledger `Liability` hoặc `Asset`, `principal_minor`, `principal_paid_minor`, `interest_paid_minor`, `fee_paid_minor`).
- `debt_schedules` & `debt_payments` (gắn `transaction_id`).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `debts.*`, `debts.payments.store`, `debts.extend`, `debts.write-off`.
- **Controllers**: `DebtController`.
- **Services**: `DebtInterestCalculator` (`bcmath` tính lãi cố định / dư nợ giảm dần).
- **Actions**: `CreateDebtAction`, `RecordDebtPaymentAction`, `ExtendDebtAction`, `WriteOffDebtAction`.
- **Command**: `moneyapp:process-debt-reminders`.

## 6. Frontend components & Validation
- Views: 2 tab rõ ràng (`Khoản Tôi Nợ` và `Khoản Người Khác Nợ Tôi`), thanh tiến độ trả gốc, form trả nợ tách riêng ô nhập Gốc / Lãi / Phí.
- Validation: `principal_payment_minor <= (principal_minor - principal_paid_minor)`, tổng thanh toán (`principal + interest + fee`) `> 0`.

## 7. Financial mappings & Công thức tính toán
- **Đi vay**: Debit Ví nhận (`Asset`) / Credit Tài khoản Nợ (`Liability`).
- **Trả nợ**: Debit Tài khoản Nợ (`Liability`, gốc) + Debit `EXPENSE_INTEREST` (lãi) + Debit `EXPENSE_BANK_FEE` (phí) / Credit Ví thanh toán (`Asset`).
- **Cho vay**: Debit Tài khoản Phải thu (`Asset`) / Credit Ví nguồn (`Asset`).
- **Thu hồi nợ**: Debit Ví nhận (`Asset`) / Credit Tài khoản Phải thu (`Asset`, gốc) + Credit `INCOME_INTEREST` (lãi).

## 8. Module phụ thuộc
- `LEDGER`, `TRANSACTION`, `ACCOUNT`, `NET_WORTH`, `NOTIFICATION`.

## 9. Edge cases & Test cases
- **Edge cases**: Giải ngân khoản vay bị trừ phí ngay lúc nhận (nhận thực 9.8M nhưng nợ gốc 10M, phí 200k); trả một đợt chỉ trả lãi chưa trả gốc; cố nhập trả gốc 12M cho khoản nợ 10M.
- **Test cases**: `TC-DEB-01` (vay 10M, trả gốc 2M + lãi 200k -> Thu nhập 0, Chi phí 200k, Dư nợ 8M), `TC-DEB-02` (chặn trả gốc vượt dư nợ), `TC-DEB-03` (cho vay & thu hồi gốc + lãi).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Enums, migration & models (`Debt`, `DebtPayment`), `DebtService` (giải ngân, trả/thu hồi nợ tách gốc-lãi-phí, xóa nợ), `DebtController`, view `debts/index`, và `DebtCreditAndInstallmentTest`.
- **Chưa hoàn thành**: Nhắc nợ đến hạn qua Outbox Email (Phase 10).
- **Lỗi đã biết**: Chưa có.
