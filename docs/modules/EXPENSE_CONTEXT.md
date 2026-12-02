# EXPENSE_CONTEXT — MODULE QUẢN LÝ KHOẢN CHI & NHẬP CHI TIÊU NHANH

## 1. Mục tiêu
Tối ưu hóa tốc độ ghi nhận khoản chi hàng ngày (3–5 thao tác trên mobile qua Quick Add kèm bàn phím số và biểu thức tính nhanh an toàn), đồng thời phân tích chính xác cơ cấu chi tiêu (cố định, biến đổi, thiết yếu, không thiết yếu).

## 2. Phạm vi
- Giao diện Quick Add mobile-first (chọn số tiền, danh mục lưới icon, ví tiền, ngày, ghi chú, Tùy chọn nâng cao).
- Mẫu giao dịch thường dùng (Ăn sáng, Ăn trưa, Cà phê, Đổ xăng, Tiền điện...).
- Hỗ trợ biểu thức đơn giản (`35.000 + 20.000`, `150.000 × 2`) bằng parser an toàn (không `eval`).
- Hỗ trợ Split Transaction nhiều danh mục, ảnh hóa đơn, tags, phí giao dịch.

## 3. Business rules
- Khoản chi thanh toán từ ví `Asset` tạo giao dịch `expense`; khoản chi quẹt thẻ tín dụng (`credit_card`) tự động ánh xạ sang `credit_purchase`.
- Không đưa trả gốc nợ vay hay chuyển tiền vào tiết kiệm vào danh mục Chi phí tiêu dùng.
- Không tự động ghi sổ khi người dùng chưa bấm xác nhận Lưu.
- Khi bật kiểm soát số dư âm (`allow_negative = false` trên ví), từ chối ghi nhận chi vượt quá số dư ví.

## 4. Data model & Database relationships
- `transactions` (`type = 'expense'` hoặc `'credit_purchase'`), `transaction_splits`, `categories` (`type = 'expense'`, `expense_nature`), `attachments`.

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `GET /expenses` (`expenses.index`), `GET /transactions/quick-add` (`transactions.quick-add`).
- **Controllers / Livewire**: `ExpenseController`, `QuickCreateTransaction` (Livewire).
- **Services**: `SafeMathParser` (Shunting-yard algorithm), `ExpenseAnalyticsService`.
- **Actions**: `CreateTransactionAction`, `SplitTransactionAction`.

## 6. Frontend components & Validation
- Components: `finance.transaction-quick-create` (bàn phím số mobile `1-9, 000, 0, backspace`, nút phép tính, lưới danh mục), `finance.currency-input`, `ui.accordion` ("Tùy Chọn Nâng Cao").
- Validation: Biểu thức đầu vào chỉ chấp nhận chữ số, dấu `.`, `+`, `-`, `*`, `/`, `(`, `)`; Backend tính lại từ `amount_minor` nguyên dương.

## 7. Financial mappings & Công thức tính toán
- Thanh toán từ ví Asset: `Debit` `Expense` (hoặc từng dòng Split) / `Credit` `Asset` (Ví nguồn).
- $\text{NetExpense} = \sum \text{Debit}(\text{Expense}) - \sum \text{Credit}(\text{Expense})$.

## 8. Module phụ thuộc
- `TRANSACTION`, `LEDGER`, `CATEGORY`, `ACCOUNT`, `BUDGET`, `DAILY_FINANCE`, `CREDIT_CARD`.

## 9. Edge cases & Test cases
- **Edge cases**: Nhập biểu thức chia cho 0 hoặc cú pháp lỗi (`50000 / 0`, `50++20`); nhấn nút "Lưu và Thêm Tiếp" liên tiếp trên mạng chậm; chi phí phát sinh bằng ngoại tệ.
- **Test cases**: `TC-EXP-01` (SafeMathParser tính đúng `35.000 + 20.000 = 55000` và từ chối code injection), `TC-EXP-02` (chọn thẻ tín dụng tự thành `credit_purchase`), `TC-EXP-03` (Quick Add mobile tạo đúng 1 giao dịch).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: `SafeMathParser` (không dùng `eval()`), Livewire `QuickCreateTransaction`, `CreateTransactionAction`, `TransactionLedgerMapper`, `TransactionController`, views và `QuickAddLivewireTest` / `TransactionManagementTest`.
- **Chưa hoàn thành**: Không còn hạng mục cốt lõi.
- **Lỗi đã biết**: Chưa có.
