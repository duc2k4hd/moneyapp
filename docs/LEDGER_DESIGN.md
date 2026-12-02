# LEDGER_DESIGN — THIẾT KẾ SỔ GIAO DỊCH KÉP (DOUBLE-ENTRY LEDGER)

---

## 1. Mục Tiêu Kiến Trúc

Thiết kế hệ thống kế toán kép làm **nguồn dữ liệu tài chính duy nhất và chính thức** của Money App, đồng thời che giấu hoàn toàn độ phức tạp kế toán khỏi giao diện người dùng (người dùng chỉ chọn Khoản thu, Khoản chi, Chuyển tiền, Vay, Trả nợ, Hoàn tiền...).

---

## 2. Hệ Thống Tài Khoản Sổ Cái (`ledger_accounts`)

### 2.1. Phân nhóm (`LedgerAccountType` Enum)
| Giá trị Enum | Tên tiếng Việt | Số dư tự nhiên | Công thức tính số dư |
| :--- | :--- | :--- | :--- |
| `asset` | Tài sản | Debit | $\sum \text{Debit} - \sum \text{Credit}$ |
| `liability` | Nợ phải trả | Credit | $\sum \text{Credit} - \sum \text{Debit}$ |
| `equity` | Vốn & Điều chỉnh | Credit | $\sum \text{Credit} - \sum \text{Debit}$ |
| `income` | Thu nhập | Credit | $\sum \text{Credit} - \sum \text{Debit}$ |
| `expense` | Chi phí | Debit | $\sum \text{Debit} - \sum \text{Credit}$ |

### 2.2. Tài khoản hệ thống mặc định (`is_system = true`)
Được seed tự động khi khởi tạo người dùng:
- `EQUITY_OPENING` (`equity`): Vốn đối ứng số dư ban đầu
- `EQUITY_ADJUSTMENT` (`equity`): Điều chỉnh cân đối đối soát
- `ASSET_LOANS_RECEIVABLE` (`asset`): Khoản phải thu cho vay (tổng hợp hoặc gắn từng tài khoản phải thu)
- `LIABILITY_LOANS_PAYABLE` (`liability`): Nợ phải trả tiền vay
- `INCOME_UNCATEGORIZED` (`income`): Thu nhập chưa phân loại / mặc định
- `INCOME_INTEREST` (`income`): Thu nhập tiền lãi & cổ tức
- `INCOME_INVESTMENT_GAIN` (`income`): Lãi đầu tư đã thực hiện
- `EXPENSE_UNCATEGORIZED` (`expense`): Chi phí chưa phân loại / mặc định
- `EXPENSE_BANK_FEE` (`expense`): Phí ngân hàng / phí chuyển tiền
- `EXPENSE_INTEREST` (`expense`): Chi phí lãi vay / lãi thẻ tín dụng
- `EXPENSE_INVESTMENT_LOSS` (`expense`): Lỗ đầu tư đã thực hiện

### 2.3. Tài khoản liên kết động
- Mỗi `financial_accounts` sở hữu **đúng 1** `ledger_account_id`:
  - Ví tiền mặt, ngân hàng, ví điện tử, tiết kiệm, đầu tư, phải thu, tài sản khác -> `asset`.
  - Thẻ tín dụng, khoản phải trả -> `liability`.
- Mỗi `categories` (`income` / `expense`) ánh xạ tới một `ledger_account_id` tương ứng (`income` hoặc `expense`), giúp truy vấn báo cáo trực tiếp từ Ledger khớp 100% với truy vấn theo giao dịch.

---

## 3. Cấu Trúc Bút Toán (`journal_entries` & `journal_lines`)

### 3.1. Tính chất Bất Biến (Append-Only)
- `journal_entries` và `journal_lines` **không bao giờ** bị sửa hoặc xóa sau khi đã ghi sổ (`INSERT ONLY`).
- Mỗi `JournalEntry` bắt buộc:
  1. Có ít nhất 2 `journal_lines`.
  2. `total_debit_minor === total_credit_minor > 0`.
  3. Tất cả `journal_lines.amount_minor > 0` và `journal_lines.base_amount_minor > 0`.
  4. Kiểm tra cân bằng ở cả tầng PHP (`LedgerPostingService`) và MySQL 9.1 CHECK constraint.

### 3.2. Quy trình ghi sổ (`LedgerPostingService::post()`)
```text
1. Validate PostingRequestDTO (entries >= 2, sum(debit) == sum(credit) > 0).
2. Mở DB::transaction(attempts: 3).
3. Kiểm tra PeriodLockGuard::ensureDateIsOpen($effectiveDate).
4. Thu thập tất cả ledger_account_id liên quan, sort($ids) tăng dần.
5. Khóa dòng: SELECT id FROM ledger_accounts WHERE id IN (...) ORDER BY id ASC FOR UPDATE.
6. Nếu có transaction_id: khóa dòng transaction và kiểm tra chưa có active journal_entry cho giao dịch này (chống ghi trùng).
7. Tạo sequence entry_number duy nhất (JE-YYYYMM-XXXXXX).
8. INSERT journal_entries & INSERT journal_lines.
9. Cập nhật account_balance_projections tương ứng với các financial_account_id có mặt trong bút toán (cộng/trừ delta chính xác bằng integer).
10. Kiểm tra hậu điều kiện cân bằng và COMMIT.
```

### 3.3. Quy trình Đảo Bút Toán (`LedgerPostingService::reverse()`)
Khi hủy (`void`) hoặc sửa (`edit`) một giao dịch đã `posted`:
1. Kiểm tra `transaction_reversals` để chắc chắn `original_entry_id` chưa từng bị đảo trước đó (`UNIQUE(original_entry_id)`).
2. Kiểm tra kỳ tài chính của `original_entry.effective_date` (và `reversal_date`) đang mở.
3. Tạo một `JournalEntry` mới (`entry_type = 'reversal'`) có các `journal_lines` đảo ngược `direction` (`debit` -> `credit`, `credit` -> `debit`) với giá trị `amount_minor` và `base_amount_minor` y hệt bản gốc.
4. Ghi bản ghi vào `transaction_reversals` (`original_entry_id`, `reversal_entry_id`, `reason`, `reversed_by`, `reversed_at`).
5. Cập nhật `account_balance_projections` theo các dòng đảo.

---

## 4. Cơ Chế Projection & Đối Soát Toàn Vẹn

### 4.1. Bảng `account_balance_projections`
- Mục đích: Giúp Dashboard và danh sách Ví hiển thị số dư tức thời trong `< 5ms` mà không cần `SUM()` hàng triệu `journal_lines` trên mỗi request.
- Cột chính:
  - `financial_account_id` (PK)
  - `ledger_account_id` (UNIQUE)
  - `posted_balance_minor` (`BIGINT` — tổng hợp mọi bút toán đã ghi sổ)
  - `cleared_balance_minor` (`BIGINT` — các giao dịch `cleared` + `reconciled`)
  - `reconciled_balance_minor` (`BIGINT` — các giao dịch `reconciled`)
  - `version` (`INT UNSIGNED`)

### 4.2. Lệnh Kiểm Tra & Khôi Phục (`moneyapp:reconcile-ledger` & `moneyapp:rebuild-balance-projections`)
- Tính trực tiếp từ `journal_lines`:
  - Kiểm tra mọi `journal_entries` thỏa `SUM(debit) = SUM(credit)`.
  - Tính số dư thực từ `journal_lines` cho từng `ledger_account` và so sánh với `account_balance_projections`.
  - Nếu phát hiện bất kỳ sai lệch `!= 0`: ghi log mức `CRITICAL`, phát cảnh báo hệ thống và cho phép chạy lệnh rebuild khóa bảng/khóa dòng dựng lại projection chính xác từ `journal_lines`.

---

## 5. Kiểm Chứng Kịch Bản Nghiệm Thu Tài Chính (Section 51)

Áp dụng trực tiếp lên thiết kế trên:
1. Số dư ban đầu: Ngân hàng `+20.000.000`, Tiền mặt `+2.000.000`, Tiết kiệm `+5.000.000` (đối ứng `EQUITY_OPENING` `27.000.000`).
2. Nhận lương `15.000.000` -> Debit Bank `15.000.000` / Credit Income Lương `15.000.000`.
3. Chi ăn uống `100.000` -> Debit Expense Ăn uống `100.000` / Credit Cash `100.000`.
4. Rút ATM `2.000.000` -> Debit Cash `2.000.000` / Credit Bank `2.000.000`.
5. Chuyển tiết kiệm `5.000.000` -> Debit Saving `5.000.000` / Credit Bank `5.000.000`.
6. Vay `10.000.000` -> Debit Bank `10.000.000` / Credit Loan Liability `10.000.000`.
7. Trả gốc `2.000.000` -> Debit Loan Liability `2.000.000` / Credit Bank `2.000.000`.
8. Trả lãi `200.000` -> Debit Expense Lãi vay `200.000` / Credit Bank `200.000`.
9. Mua thẻ tín dụng `500.000` -> Debit Expense Mua sắm `500.000` / Credit CreditCard Liability `500.000`.
10. Thanh toán thẻ `500.000` -> Debit CreditCard Liability `500.000` / Credit Bank `500.000`.
11. Hoàn tiền ăn uống `50.000` -> Debit Cash `50.000` / Credit Expense Ăn uống `50.000`.

Kết quả đối chiếu từ công thức Ledger:
- **Ngân hàng (`asset`)**: `20M + 15M - 2M - 5M + 10M - 2M - 200k - 500k = 35.300.000 ₫`
- **Tiền mặt (`asset`)**: `2M - 100k + 2M + 50k = 3.950.000 ₫`
- **Tiết kiệm (`asset`)**: `5M + 5M = 10.000.000 ₫`
- **Tổng tài sản**: `49.250.000 ₫`
- **Dư nợ vay (`liability`)**: `10M - 2M = 8.000.000 ₫`
- **Dư nợ thẻ (`liability`)**: `500k - 500k = 0 ₫`
- **Tài sản ròng (`Net Worth`)**: `49.250.000 - 8.000.000 = 41.250.000 ₫`
- **Thu nhập (`income`)**: `15.000.000 ₫`
- **Chi phí ròng (`expense`)**: `(100k - 50k) + 200k + 500k = 750.000 ₫`
- **Chênh lệch thu chi**: `15.000.000 - 750.000 = 14.250.000 ₫`
- Kiểm tra cân bằng kế toán tổng thể: $\text{Asset}(49.250.000) - \text{Liability}(8.000.000) = \text{Equity}(27.000.000) + [\text{Income}(15.000.000) - \text{Expense}(750.000)] = 41.250.000\text{ ₫}$. Khớp tuyệt đối đến 1 đồng!
