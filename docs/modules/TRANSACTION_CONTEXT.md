# TRANSACTION_CONTEXT — MODULE QUẢN LÝ GIAO DỊCH LÕI

## 1. Mục tiêu
Quản lý toàn bộ vòng đời giao dịch tài chính cá nhân (15 loại nghiệp vụ, trạng thái nháp/chờ/ghi sổ/hủy, chia nhỏ nhiều danh mục Split Transaction, đính kèm chứng từ, nhân bản, tìm kiếm/lọc đa điều kiện) với tính nhất quán và chống trùng tuyệt đối.

## 2. Phạm vi
- Tạo, xem chi tiết (Right Drawer / Mobile Modal), chỉnh sửa (đảo + thay thế nếu đã ghi sổ), hủy (`void`), nhân bản (`duplicate`), lưu mẫu giao dịch.
- Chia giao dịch thành nhiều danh mục (`transaction_splits`).
- Phân biệt rõ ngày phát sinh (`occurred_at` / `effective_date`), ngày ghi sổ (`posted_at`), hạn thanh toán (`due_date`).

## 3. Business rules
- `draft` và `pending` không ghi Ledger và không đổi số dư thực tế.
- Giao dịch `posted` khi sửa: kiểm tra `PeriodLockGuard`, kiểm tra `version` (Optimistic Locking), tạo bút toán đảo cho phiên bản cũ + bút toán mới cho phiên bản mới, ghi `audit_logs`, đánh dấu `daily_finance_reviews` thành `needs_review`.
- Giao dịch `posted` khi hủy (`void`): tạo bút toán đảo, đổi trạng thái thành `voided`, không xóa vật lý.
- Split Transaction: tổng các dòng `transaction_splits` phải bằng chính xác `amount_minor` của giao dịch.

## 4. Data model & Database relationships
- `transactions` `1-N` `transaction_splits`.
- `transactions` `1-N` `journal_entries`.
- `transactions` `N-M` `tags` (qua `transaction_tags`).
- `transactions` `N-1` `financial_accounts` (`source_account_id`, `destination_account_id`), `categories`, `payees`.
- `transactions` `1-N` `attachments` (polymorphic).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `transactions.*`, `transactions.void`, `transactions.duplicate`, `transactions.quick-add`.
- **Controllers / Livewire**: `TransactionController`, `TransactionList` (Livewire), `TransactionDetailDrawer` (Livewire), `QuickCreateTransaction` (Livewire).
- **Actions**: `CreateTransactionAction`, `UpdateTransactionAction`, `VoidTransactionAction`, `PostPendingTransactionAction`, `DuplicateTransactionAction`.
- **Events/Listeners**: `TransactionPosted`, `TransactionReversed` -> cập nhật `DailyFinanceReview`, kiểm tra `BudgetThreshold`, kiểm tra `LowBalance`.

## 6. Frontend components & Validation
- Components: `finance.transaction-row`, `finance.transaction-detail-drawer`, `finance.transaction-quick-create`, `finance.currency-input`, `ui.filter-panel`.
- Validation: `StoreTransactionRequest`, `UpdateTransactionRequest` (yêu cầu `idempotency_key` UUID, kiểm tra tổng `splits`, kiểm tra `source != destination` với transfer, `amount_minor > 0`).

## 7. Financial mappings & Công thức tính toán
- Tham chiếu toàn bộ bảng 15 ánh xạ tại [TRANSACTION_MAPPING.md](../TRANSACTION_MAPPING.md).

## 8. Module phụ thuộc
- Phụ thuộc: `LEDGER`, `ACCOUNT`, `CATEGORY`, `ATTACHMENT`, `RECONCILIATION` (`PeriodLock`).
- Bị phụ thuộc bởi: `INCOME`, `EXPENSE`, `TRANSFER`, `REFUND`, `DAILY_FINANCE`, `CASH_FLOW`, `BUDGET`, `BILL`, `DEBT`, `REPORT`.

## 9. Edge cases & Test cases
- **Edge cases**: Nhấn Lưu 2 lần liên tiếp; chỉnh sửa đồng thời từ 2 thiết bị (`version` mismatch); sửa giao dịch trong tháng đã khóa kỳ; chia 100.000đ cho 3 phần bằng nhau hoặc nhập số lẻ làm tròn; giao dịch lúc `23:59` chuyển sang `00:01`.
- **Test cases**: `TC-TRX-01` đến `TC-TRX-03`, `TC-IDM-01`, `TC-CON-01`, `TC-TIM-01`.

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Migration & Models (`Transaction`, `TransactionSplit`), `TransactionLedgerMapper`, `CreateTransactionAction`, `UpdateTransactionAction`, `VoidTransactionAction`, `TransactionPolicy`, `TransactionController`, Livewire `QuickCreateTransaction`, views `transactions/*`, và `TransactionManagementTest` + `QuickAddLivewireTest`.
- **Chưa hoàn thành**: Right Detail Drawer tương tác sửa/split đầy đủ từ trang danh sách (hiện đã có bộ lọc server-side và nút hủy qua reversal).
- **Lỗi đã biết**: Chưa có.
