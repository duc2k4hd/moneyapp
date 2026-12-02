# LEDGER_CONTEXT — MODULE SỔ CÁI KÉP (FINANCIAL LEDGER CORE)

## 1. Mục tiêu
Đảm bảo trái tim tài chính của Money App vận hành theo chuẩn kế toán kép bất biến (Double-entry Append-only Ledger), cân bằng tuyệt đối mọi bút toán, ngăn race condition và giữ cho mọi báo cáo/số dư thống nhất tại một nguồn chân lý duy nhất.

## 2. Phạm vi
- Quản lý `ledger_accounts`, `journal_entries`, `journal_lines`, `transaction_reversals`, `account_balance_projections`, `idempotency_keys`.
- Dịch vụ ghi sổ (`LedgerPostingService`), đảo bút toán (`LedgerReversalService`), kiểm tra toàn vẹn (`LedgerIntegrityVerifier`), dựng lại bảng chiếu (`RebuildBalanceProjectionsService`).
- Giao diện tra cứu Sổ cái (chế độ chỉ đọc cho Admin kiểm tra khi cần).

## 3. Business rules
- Tổng `base_amount_minor` bên `debit` luôn bằng tổng bên `credit` và `> 0`.
- Không bao giờ sửa (`UPDATE`) hoặc xóa (`DELETE`) `journal_entries` / `journal_lines` đã ghi sổ.
- Mọi thay đổi số dư từ mọi module đều phải đi qua `LedgerPostingService`.
- Khi cần đảo bút toán: tạo `JournalEntry` mới ngược chiều hoàn toàn và ghi `transaction_reversals` (`UNIQUE(original_entry_id)` để không bao giờ đảo 2 lần).
- Khóa dòng `ledger_accounts` theo thứ tự `id ASC` trong `DB::transaction` để phòng chống deadlock.

## 4. Data model & Database relationships
- `ledger_accounts` `1-N` `journal_lines`.
- `journal_entries` `1-N` `journal_lines`.
- `journal_entries` `1-1` `transaction_reversals` (gốc & đảo).
- `transactions` `1-N` `journal_entries` (gồm bút toán gốc + bút toán đảo nếu có).
- `financial_accounts` `1-1` `account_balance_projections`.

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `GET /ledger` (`ledger.index` — read-only), `POST /ledger/verify` (`ledger.verify`), `POST /ledger/rebuild-projections` (`ledger.rebuild`).
- **Controllers**: `LedgerController`.
- **Services**: `LedgerPostingService`, `LedgerReversalService`, `LedgerIntegrityService`, `AccountProjectionService`, `IdempotencyService`.
- **Console Commands**: `moneyapp:reconcile-ledger`, `moneyapp:rebuild-balance-projections`.
- **Events**: `JournalEntryPosted`, `JournalEntryReversed`, `LedgerDiscrepancyDetected`.

## 6. Frontend components & Validation
- Views: Bảng nhật ký bút toán (`entry_number`, ngày hiệu lực, tài khoản Nợ/Có, diễn giải, link sang giao dịch nguồn) + công cụ chạy kiểm tra cân đối.
- Validation: DTO `PostingRequestDTO` kiểm tra tối thiểu 2 dòng, `amount_minor > 0`, `sumDebit === sumCredit`.

## 7. Financial mappings & Công thức tính toán
- `Asset` / `Expense`: $\text{Balance} = \sum \text{Debit} - \sum \text{Credit}$.
- `Liability` / `Equity` / `Income`: $\text{Balance} = \sum \text{Credit} - \sum \text{Debit}$.
- Xem chi tiết tại [LEDGER_DESIGN.md](../LEDGER_DESIGN.md).

## 8. Module phụ thuộc
- Phụ thuộc: `AUTH`, `SYSTEM` (`currencies`).
- Bị phụ thuộc bởi: TẤT CẢ các module tài chính khác.

## 9. Edge cases & Test cases
- **Edge cases**: Ghi 2 request đồng thời trên cùng 2 ví theo chiều ngược nhau (A->B và B->A); đảo cùng một bút toán 2 lần liên tiếp; lỗi DB giữa lúc cập nhật projection; số tiền rất lớn hàng trăm tỷ đồng (`BIGINT`).
- **Test cases**: `TC-LED-01` đến `TC-LED-05`, `TC-ACC-51` (kịch bản 10 giao dịch mục 51).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Migrations (`currencies`, `exchange_rates`, `ledger_accounts`, `journal_entries`, `journal_lines`, `transaction_reversals`, `account_balance_projections`, `idempotency_keys`), Models append-only, `PostingRequestDTO`/`PostingLineDTO`, `SystemLedgerAccountService`, `LedgerPostingService`, `LedgerIntegrityService`, `IdempotencyService`, Commands (`moneyapp:reconcile-ledger`, `moneyapp:rebuild-balance-projections`), `LedgerController`, view `ledger/index`, và `LedgerCoreTest` (bao gồm kịch bản mục 51).
- **Chưa hoàn thành**: Concurrency stress test đa tiến trình trực tiếp trên MySQL test DB (sẽ chạy ở Phase 13).
- **Lỗi đã biết**: Chưa có.
