# FINANCIAL_RULES — QUY TẮC TÀI CHÍNH TUYỆT ĐỐI

> Tài liệu này quy định các bất biến toán học và tài chính của **Money App**. Mọi thay đổi liên quan đến tiền tệ, số dư, lãi suất, phân bổ hoặc báo cáo phải tuân thủ tuyệt đối các quy tắc dưới đây.

---

## 1. Biểu Diễn Tiền Tệ Và Độ Chính Xác

### 1.1. Đơn vị lưu trữ nội bộ (`minor_unit`)
- **Tuyệt đối cấm** sử dụng `float`, `double`, hoặc `DECIMAL` cho các phép tính trung gian bằng floating-point trong PHP/JS.
- Mọi giá trị tiền lưu trong MySQL bằng `BIGINT` (64-bit có dấu, phạm vi `-9.223.372.036.854.775.808` đến `+9.223.372.036.854.775.807`).
- Số tiền giao dịch luôn dương (`amount_minor > 0` với `BIGINT UNSIGNED` hoặc check constraint `> 0` trên `journal_lines`). Chiều tăng/giảm được quyết định bởi `direction` (`debit` / `credit`) và loại tài khoản.
- **VND**: `decimal_places = 0` -> `1.000.000 ₫` lưu là `1000000`.
- **Ngoại tệ (nếu bật mở rộng)**:
  - Lưu theo đơn vị nhỏ nhất (ví dụ USD `decimal_places = 2` -> `$10.50` lưu `1050`; JPY `decimal_places = 0`).
  - Tại thời điểm ghi sổ, lưu cứng `currency_code`, `exchange_rate` (`DECIMAL(20, 8)`), và `base_amount_minor` (`BIGINT`, quy đổi sang `VND`).
  - **Bất biến lịch sử**: Khi cập nhật tỷ giá mới trong bảng `exchange_rates`, **tuyệt đối không** tính lại `base_amount_minor` của các `journal_lines` hoặc `transactions` đã ghi sổ trong quá khứ.

### 1.2. Phép tính chính xác bằng `bcmath`
Mọi phép nhân/chia liên quan đến tỷ giá, lãi suất, tỷ lệ phân bổ đều dùng `bcmath` với scale trung gian `12` chữ số thập phân, sau đó làm tròn về số nguyên `minor_unit`:
- Hàm chuẩn: `MoneyMath::multiplyAndRound(int $amountMinor, string $factor): int` sử dụng làm tròn `HALF_UP` (cộng/trừ `0.5` tùy dấu rồi cắt phần thập phân).

### 1.3. Quy tắc làm tròn & Bảo toàn tổng (Conservation of Pennies/Dong)
Khi chia một số tiền `T` thành `n` phần (ví dụ: chia đều trả góp, phân bổ tỷ lệ phần trăm, chia hóa đơn):
1. Tính từng phần $p_i$ làm tròn `HALF_UP` cho $i = 1 \dots n-1$.
2. Phần cuối cùng $p_n = T - \sum_{i=1}^{n-1} p_i$.
3. Bắt buộc kiểm chứng hậu điều kiện (post-condition): $\sum_{i=1}^{n} p_i === T$. Nếu sai lệch dù `1 ₫`, ném ngoại lệ `FinancialInvariantException` và rollback transaction.

### 1.4. Phân tách trách nhiệm Frontend / Backend
- JavaScript trên trình duyệt chỉ hỗ trợ định dạng hiển thị (`1.000.000 ₫`) và gợi ý tính nhanh biểu thức (`+ - × ÷`).
- Mọi giá trị số tiền gửi lên server phải là chuỗi chữ số nguyên hợp lệ; Backend xác thực bằng FormRequest, chuyển sang kiểu `int` (64-bit PHP) hoặc `string` cho `bcmath`, và tính toán lại toàn bộ tổng/split/lãi/phí.

---

## 2. Quy Tắc Bất Biến Của Sổ Cái & Số Dư

1. **Cân bằng từng bút toán**:
   $$\sum \text{Debit}(\text{base\_amount\_minor}) = \sum \text{Credit}(\text{base\_amount\_minor}) > 0$$
   Và đối với từng ngoại tệ trong một bút toán nội bộ cùng tiền tệ:
   $$\sum \text{Debit}(\text{amount\_minor}) = \sum \text{Credit}(\text{amount\_minor})$$
2. **Bất biến nhật ký**:
   - `journal_entries` và `journal_lines` chỉ có `INSERT` khi ghi sổ (`posted`).
   - Không có bất kỳ phương thức `update()` hoặc `delete()` nào trên `JournalEntry` (ngoại trừ chuyển `status` từ `posted` sang `reversed` khi đính kèm `reversed_by_entry_id` — hoặc tách trạng thái đảo sang bảng `transaction_reversals` để giữ bảng `journal_entries` append-only 100%).
   - **Quyết định kiến trúc**: Để `journal_entries` và `journal_lines` là **Append-Only 100%**, trạng thái đảo được ghi nhận qua bảng `transaction_reversals` (chứa `original_entry_id` UNIQUE, `reversal_entry_id` UNIQUE, `reason`, `reversed_by`, `reversed_at`). Nhờ đó, không cần sửa bất kỳ dòng nào đã ghi trong `journal_entries` hay `journal_lines`.
3. **Số dư chuẩn theo nhóm tài khoản**:
   - `Asset` & `Expense`: $\text{Balance} = \sum \text{Debit} - \sum \text{Credit}$
   - `Liability`, `Equity` & `Income`: $\text{Balance} = \sum \text{Credit} - \sum \text{Debit}$
4. **Tính nhất quán của Projection**:
   - Mọi `financial_account` có số dư trên `account_balance_projections` phải luôn thỏa mãn:
     $$\text{projection.posted\_balance\_minor} \equiv \text{LedgerBalance}(\text{financial\_account.ledger\_account\_id})$$

---

## 3. Quy Tắc Phân Biệt Các Khái Niệm Tài Chính

| Khái niệm | Định nghĩa trong Money App | Ảnh hưởng đến Tài sản | Ảnh hưởng đến Nợ | Ảnh hưởng đến Thu/Chi | Ảnh hưởng Dòng tiền |
| :--- | :--- | :---: | :---: | :---: | :---: |
| **Số dư ban đầu** | Tiền có sẵn trước khi dùng app | +Asset | +Equity (hoặc +Liability nếu nợ đầu kỳ) | Không | Không tính vào dòng tiền trong kỳ (là Số dư đầu kỳ) |
| **Thu nhập (`income`)** | Tiền nhận được tạo ra giá trị ròng mới (lương, thưởng, lãi, cổ tức) | +Asset | — | +Income | +Dòng tiền vào |
| **Chi phí (`expense`)** | Tiền chi tiêu mất đi giá trị tiêu dùng (ăn uống, hóa đơn, lãi vay, phí) | -Asset | — | +Expense | -Dòng tiền ra |
| **Chuyển nội bộ (`transfer`, `saving_transfer`)** | Dịch chuyển tiền giữa các tài khoản Asset cùng sở hữu | +Asset đích / -Asset nguồn (Ròng = 0) | — | Không | Ròng = 0 nếu cùng phạm vi; có vào/ra nếu chuyển ra ngoài phạm vi lọc |
| **Hoàn tiền (`refund`)** | Nhận lại tiền của một khoản chi/thu trước đó | +Asset (hoặc -Liability nếu hoàn về thẻ) | — | Giảm Expense (hoặc giảm Income) | +Dòng tiền vào (hoặc giảm dòng tiền ra ròng) |
| **Nhận tiền vay (`loan_received`)** | Vay tiền từ bên ngoài | +Asset | +Liability | Không | +Dòng tiền vào (Nhóm Tài chính/Vay nợ) |
| **Trả gốc vay (`loan_repayment` gốc)** | Trả phần nợ gốc | -Asset | -Liability | Không | -Dòng tiền ra (Nhóm Tài chính/Vay nợ) |
| **Trả lãi/phí vay** | Chi phí sử dụng vốn vay | -Asset | — | +Expense (Lãi vay/Phí) | -Dòng tiền ra (Nhóm Tài chính/Sinh hoạt) |
| **Cho vay (`lending`)** | Đưa tiền cho người khác vay | -Asset tiền mặt / +Asset phải thu | — | Không | -Dòng tiền ra (Nhóm Tài chính/Cho vay) |
| **Thu hồi gốc cho vay (`debt_collection` gốc)** | Thu lại tiền gốc đã cho vay | +Asset tiền mặt / -Asset phải thu | — | Không | +Dòng tiền vào (Nhóm Tài chính/Thu hồi nợ) |
| **Mua bằng thẻ tín dụng (`credit_purchase`)** | Tiêu dùng ghi nợ thẻ | — | +Liability (Thẻ tín dụng) | +Expense | Không giảm tiền mặt ngay lúc quẹt; giảm khi thanh toán thẻ |
| **Thanh toán thẻ tín dụng (`credit_payment`)** | Trả tiền từ ngân hàng vào dư nợ thẻ | -Asset | -Liability (Thẻ tín dụng) | Không | -Dòng tiền ra (Thanh toán nợ thẻ) |
| **Mua tài sản đầu tư (`investment_purchase`)** | Đổi tiền lấy cổ phiếu/vàng/tài sản | -Asset tiền / +Asset đầu tư | — | Không (chỉ phí mua tính Expense) | -Dòng tiền ra (Đầu tư) |
| **Bán tài sản đầu tư (`investment_sale`)** | Bán tài sản thu tiền về | +Asset tiền / -Asset giá vốn | — | Chỉ phần Lãi/Lỗ thực hiện tính Income/Expense | +Dòng tiền vào (Đầu tư) |

---

## 4. Quy Tắc Hoàn Tiền (Refund) Chi Tiết

1. Hoàn tiền chi phí:
   - Nếu là hoàn tiền cho khoản chi bằng ví tiền mặt/ngân hàng: `Debit` Ví nhận tiền / `Credit` Tài khoản Expense của danh mục gốc (làm giảm chi phí ròng đúng danh mục đó).
   - Nếu là hoàn tiền vào thẻ tín dụng: `Debit` Dư nợ thẻ tín dụng (giảm nợ) / `Credit` Tài khoản Expense của danh mục gốc.
2. Hoàn tiền từng phần: Một giao dịch chi `100.000 ₫` có thể gắn nhiều giao dịch `refund` miễn sao tổng số tiền hoàn không vượt quá số tiền gốc (`sum(refunds) <= original_amount`).
3. Không thay đổi trạng thái `posted` của giao dịch gốc khi có hoàn tiền; trạng thái hoàn tiền (`unrefunded`, `partially_refunded`, `fully_refunded`) là thuộc tính suy ra.

---

## 5. Quy Tắc Điều Chỉnh Số Dư (Balance Adjustment)

1. Chỉ sử dụng khi đối soát phát hiện chênh lệch không thể truy nguyên giao dịch cụ thể.
2. Bắt buộc nhập `reason` (lý do đối soát).
3. Hạch toán:
   - Mặc định đối ứng với `EQUITY_ADJUSTMENT` (Điều chỉnh đối soát) để không làm méo báo cáo thu nhập/chi tiêu thực tế, **hoặc** nếu người dùng chọn rõ "Ghi nhận vào Thu nhập khác / Chi phí khác (Thất thoát)" thì mới hạch toán vào danh mục tương ứng.
   - Đánh dấu rõ cờ `is_reconciliation_adjustment` để báo cáo có thể lọc/hiển thị minh bạch.

---

## 6. Quy Tắc Sửa, Hủy Giao Dịch & Khóa Kỳ

1. **Giao dịch `draft` / `pending`**: Được phép sửa trực tiếp hoặc xóa mềm/xóa hẳn vì chưa chạm vào Ledger.
2. **Giao dịch `posted`**:
   - Nếu `effective_date` nằm trong `financial_period_locks` đang khóa (`locked`): **TỪ CHỐI** mọi sửa/hủy. Phải mở khóa kỳ (có xác thực lại + audit) hoặc tạo bút toán điều chỉnh tại ngày thuộc kỳ đang mở.
   - Nếu kỳ đang mở:
     - **Hủy (`void`)**: Tạo `JournalEntry` đảo (`reversal`) triệt tiêu bút toán cũ, ghi `transaction_reversals`, cập nhật `transactions.status = 'voided'`, cập nhật `account_balance_projections`, đánh dấu `daily_finance_reviews` ngày đó thành `needs_review`.
     - **Sửa (`edit`)**: Chạy trong 1 DB transaction: (a) tạo `JournalEntry` đảo cho phiên bản cũ, (b) tạo `JournalEntry` mới cho dữ liệu mới, (c) lưu `transaction_audits` ghi nhận snapshot trước/sau, (d) cập nhật `account_balance_projections`, (e) cập nhật `daily_finance_reviews` của cả ngày cũ (nếu đổi ngày) và ngày mới thành `needs_review`.

---

## 7. Quy Tắc Tiêu Chuẩn Về Ranh Giới Ngày & Múi Giờ

- Múi giờ nghiệp vụ duy nhất: `Asia/Ho_Chi_Minh`.
- Ngày hôm nay `today()` được tính bằng `CarbonImmutable::now('Asia/Ho_Chi_Minh')->toDateString()`.
- Giao dịch phát sinh lúc `2026-12-02 23:59:59+07:00` thuộc ngày `2026-12-02`, dù UTC là `2026-12-02 16:59:59Z`.
- Giao dịch phát sinh lúc `2026-12-03 00:05:00+07:00` (tức `2026-12-02 17:05:00Z` UTC) thuộc `effective_date = 2026-12-03`.
- Mọi truy vấn báo cáo theo ngày/tuần/tháng/năm lọc trên `transactions.effective_date` (hoặc `journal_entries.effective_date`), **không lọc theo `created_at` UTC**.
