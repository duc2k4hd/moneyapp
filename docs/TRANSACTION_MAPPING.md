# TRANSACTION_MAPPING — BẢNG ÁNH XẠ GIAO DỊCH SANG LEDGER & DÒNG TIỀN

> Mọi loại giao dịch nghiệp vụ trong `TransactionType` Enum đều phải tuân thủ chính xác bảng ánh xạ dưới đây. Không cho phép người dùng hoặc module tự chọn phân loại dòng tiền mâu thuẫn với bản chất hạch toán.

---

## 1. Bảng Ánh Xạ Chi Tiết 15 Loại Giao Dịch

| # | `TransactionType` | Tên tiếng Việt | Tài khoản Nợ (Debit) | Tài khoản Có (Credit) | Phí kèm theo (nếu có > 0) | Nhóm Dòng Tiền (`CashFlowGroup`) | Tính Thu / Chi? |
| :- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | `opening_balance` | Số dư ban đầu | Tài khoản Asset (hoặc `EQUITY_OPENING` nếu nợ đầu kỳ) | `EQUITY_OPENING` (hoặc Tài khoản Liability) | Không | `opening` (Số dư đầu kỳ, không phải dòng tiền trong kỳ) | Không |
| 2 | `income` | Khoản thu | Tài khoản đích (`Asset`) | Tài khoản `Income` (theo danh mục thu) | Debit `EXPENSE_BANK_FEE` / Credit Asset nếu bị trừ phí | `operating_inflow` (Dòng tiền thu nhập) | +Thu nhập |
| 3 | `expense` | Khoản chi | Tài khoản `Expense` (theo danh mục chi / các dòng split) | Tài khoản nguồn (`Asset`) | Debit `EXPENSE_BANK_FEE` / Credit Asset nguồn | `operating_outflow` (Dòng tiền sinh hoạt) | +Chi phí |
| 4 | `transfer` | Chuyển tiền nội bộ | Tài khoản đích (`Asset`) | Tài khoản nguồn (`Asset`) | Debit `EXPENSE_BANK_FEE` / Credit Asset nguồn | `internal_transfer` (Loại trừ khi xem gộp; vào/ra nếu lọc 1 ví) | Không (trừ phần phí) |
| 5 | `refund` | Hoàn tiền | Tài khoản nhận (`Asset` hoặc giảm `Liability` thẻ tín dụng) | Tài khoản `Expense` của danh mục gốc (nếu hoàn chi) hoặc Debit `Income` / Credit `Asset` (nếu hoàn trả thu) | Không | `operating_inflow` (hoặc giảm chi tiêu ròng trong kỳ) | Giảm Chi phí ròng (hoặc giảm Thu nhập) |
| 6 | `loan_received` | Nhận tiền vay | Tài khoản nhận (`Asset`) | Tài khoản `Liability` (Nợ phải trả của khoản vay) | Debit `EXPENSE_BANK_FEE` / Credit `Asset` nếu có phí giải ngân | `financing_inflow` (Dòng tiền vay & trả nợ) | Không (trừ phí) |
| 7 | `loan_repayment` | Trả nợ | Debit `Liability` (phần gốc) + Debit `EXPENSE_INTEREST` (phần lãi) + Debit `EXPENSE_BANK_FEE` (phí) | Tài khoản thanh toán (`Asset`) | Gộp trong cùng bút toán tách dòng | Gốc: `financing_outflow`; Lãi/Phí: `operating_outflow` (hoặc `financing_outflow` hiển thị tách gốc/lãi) | Gốc: Không; Lãi & Phí: +Chi phí |
| 8 | `lending` | Cho vay | Tài khoản `Asset` (Khoản phải thu) | Tài khoản nguồn (`Asset`) | Debit `EXPENSE_BANK_FEE` / Credit Asset nguồn | `financing_outflow` (Dòng tiền cho vay) | Không (trừ phí) |
| 9 | `debt_collection` | Thu hồi nợ | Tài khoản nhận (`Asset`) | Credit `Asset` Phải thu (phần gốc) + Credit `INCOME_INTEREST` (phần lãi thu được) | Không | Gốc: `financing_inflow`; Lãi: `operating_inflow` | Gốc: Không; Lãi: +Thu nhập |
| 10 | `credit_purchase` | Mua bằng tín dụng | Tài khoản `Expense` (theo danh mục chi / split) | Tài khoản `Liability` (Thẻ tín dụng) | Debit `EXPENSE_BANK_FEE` / Credit `Liability` thẻ | `credit_spending` (Phát sinh chi phí chưa ra tiền mặt) | +Chi phí |
| 11 | `credit_payment` | Thanh toán tín dụng | Tài khoản `Liability` (Thẻ tín dụng) | Tài khoản thanh toán (`Asset`) | Debit `EXPENSE_BANK_FEE` / Credit Asset nguồn | `financing_outflow` (Thanh toán dư nợ thẻ) | Không (trừ phí/lãi nếu tách dòng) |
| 12 | `saving_transfer` | Chuyển vào tiết kiệm | Tài khoản Tiết kiệm (`Asset` - `saving`) | Tài khoản nguồn (`Asset`) (hoặc ngược lại khi rút về ví) | Debit `EXPENSE_BANK_FEE` / Credit Asset nguồn | `saving_allocation` (Loại trừ khi xem gộp; vào/ra theo phạm vi) | Không |
| 13 | `investment_purchase` | Mua tài sản đầu tư | Tài khoản Đầu tư / Tài sản (`Asset`) | Tài khoản thanh toán (`Asset`) | Debit `EXPENSE_BANK_FEE` (phí giao dịch) / Credit Asset nguồn | `investing_outflow` (Dòng tiền đầu tư) | Không (trừ phí mua) |
| 14 | `investment_sale` | Bán tài sản đầu tư | Tài khoản nhận tiền (`Asset`) + (nếu lỗ: Debit `EXPENSE_INVESTMENT_LOSS`) | Tài khoản Đầu tư (`Asset` theo giá vốn) + (nếu lãi: Credit `INCOME_INVESTMENT_GAIN`) | Debit `EXPENSE_BANK_FEE` / Credit Asset nhận | `investing_inflow` (Dòng tiền đầu tư) | Chỉ Lãi/Lỗ thực hiện tính Thu/Chi |
| 15 | `balance_adjustment` | Điều chỉnh số dư | Tài khoản `Asset` (tăng) hoặc `EQUITY_ADJUSTMENT` (giảm) | `EQUITY_ADJUSTMENT` (tăng) hoặc Tài khoản `Asset` (giảm) | Không | `adjustment` (Tách riêng trong báo cáo, không gộp vào thu/chi thường) | Không (trừ khi chọn điều chỉnh vào Thu/Chi khác) |

---

## 2. Xử Lý Split Transaction Trong Ledger

Khi một giao dịch `expense` hoặc `credit_purchase` có tổng tiền $T = 500.000\text{ ₫}$ được chia thành 3 danh mục:
- Thực phẩm: $300.000\text{ ₫}$
- Đồ dùng cá nhân: $150.000\text{ ₫}$
- Phí vận chuyển: $50.000\text{ ₫}$

Bút toán `JournalEntry` sinh ra gồm 4 dòng `journal_lines`:
1. `Debit` Ledger `Expense - Thực phẩm` (`category_id = Thực phẩm`): `300.000`
2. `Debit` Ledger `Expense - Đồ dùng cá nhân` (`category_id = Đồ dùng cá nhân`): `150.000`
3. `Debit` Ledger `Expense - Phí vận chuyển` (`category_id = Phí vận chuyển`): `50.000`
4. `Credit` Ledger `Ví tiền mặt` (`financial_account_id = Ví tiền mặt`): `500.000`

Tổng Debit (`500.000`) = Tổng Credit (`500.000`). Số dư ví chỉ giảm `500.000` một lần duy nhất; báo cáo theo danh mục lấy trực tiếp từ `transaction_splits` / `journal_lines` nên tổng 3 danh mục khớp `500.000`.

---

## 3. Quy Tắc Ghép Chuyển Tiền Khi Import Sao Kê (`transfer` matching)

Khi người dùng import sao kê ngân hàng A (dòng tiền ra `-2.000.000`) và sao kê ngân hàng B hoặc ví tiền mặt (dòng tiền vào `+2.000.000`) trong cùng khoảng thời gian:
- Hệ thống gợi ý ghép thành **1 giao dịch `transfer`** duy nhất (hoặc liên kết hai dòng `import_rows` vào cùng 1 `transaction_id` loại `transfer`), tránh tạo 1 giao dịch `expense` và 1 giao dịch `income` sai bản chất.
