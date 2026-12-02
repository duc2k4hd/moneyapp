# CASH_FLOW_CONTEXT — MODULE QUẢN LÝ DÒNG TIỀN THỰC TẾ

## 1. Mục tiêu
Theo dõi chính xác sự dịch chuyển tiền thật vào và ra khỏi phạm vi tài khoản người dùng đang xem, phân biệt rõ Thu/Chi kế toán với Dòng tiền (Cash Flow) gồm cả vay nợ, đầu tư, tiết kiệm và chuyển tiền nội bộ.

## 2. Phạm vi
- Báo cáo dòng tiền thực tế theo Ngày, Tuần, Tháng, Quý, Năm, Khoảng tùy chỉnh.
- Lọc theo phạm vi tài khoản (tất cả tài khoản tiền, chỉ ngân hàng, hoặc từng ví cụ thể), theo nhóm dòng tiền, theo danh mục.
- Hiển thị: Số dư đầu kỳ, Tổng tiền vào, Tổng tiền ra, Dòng tiền ròng, Số dư cuối kỳ, chi tiết theo ngày và theo nhóm dòng tiền.

## 3. Business rules
- Khi xem tổng hợp trên tập tài khoản $S$: giao dịch chuyển nội bộ mà cả tài khoản nguồn và tài khoản đích đều thuộc $S$ **không** được tính vào Dòng tiền vào hay Dòng tiền ra (chỉ tính phần phí nếu có).
- Khi xem phạm vi hẹp (chỉ lọc 1 ví `A`), chuyển tiền từ `B -> A` là Dòng tiền vào của phạm vi `A`, và `A -> B` là Dòng tiền ra của phạm vi `A`. Báo cáo phải công bố rõ phạm vi tài khoản đang áp dụng.
- Phân loại `cash_flow_group` tự động ánh xạ theo `TransactionType` (xem [TRANSACTION_MAPPING.md](../TRANSACTION_MAPPING.md)), người dùng không được tự chọn sai bản chất.
- Mua bằng thẻ tín dụng chưa làm tiền rời khỏi tài khoản ngân hàng lúc quẹt thẻ; dòng tiền ra thực tế xảy ra khi thanh toán thẻ (`credit_payment`).

## 4. Data model & Database relationships
- Truy vấn trực tiếp trên `journal_lines` + `journal_entries` (chưa đảo) + `transactions` (theo `cash_flow_group` và `effective_date`).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `GET /cash-flow` (`cash-flow.index`).
- **Controllers**: `CashFlowController`.
- **Services**: `CashFlowStatementService`, `CashFlowClassifier`.

## 6. Frontend components & Validation
- Views: Bảng dòng tiền chuẩn (Đầu kỳ / Tiền vào theo nhóm / Tiền ra theo nhóm / Ròng / Cuối kỳ), biểu đồ cột Vào-Ra-Ròng, công bố phạm vi tài khoản đang chọn.
- Validation: `start_date <= end_date`, danh sách `account_ids` thuộc `user_id`.

## 7. Financial mappings & Công thức tính toán
- $\text{ClosingBalance} = \text{OpeningBalance} + \text{TotalInflow} - \text{TotalOutflow}$ (chi tiết ở [REPORT_FORMULAS.md](../REPORT_FORMULAS.md)).

## 8. Module phụ thuộc
- `LEDGER`, `TRANSACTION`, `ACCOUNT`, `FORECAST`, `REPORT`.

## 9. Edge cases & Test cases
- **Edge cases**: Chuyển tiền giữa Ngân hàng (trong phạm vi mặc định) và Tài khoản đầu tư (ngoài phạm vi nếu lọc chỉ ví thanh khoản); giao dịch `voided` không được xuất hiện; hoàn tiền chi tiêu hiển thị tách bạch hoặc giảm dòng tiền ra ròng mà vẫn bảo toàn $\text{Đầu kỳ} + \text{Ròng} = \text{Cuối kỳ}$.
- **Test cases**: `TC-CSH-01` (chuyển nội bộ cùng phạm vi không làm phình Inflow/Outflow), `TC-CSH-02` (kiểm chứng bất biến Closing == Opening + Net trên tập dữ liệu mục 51), `TC-CSH-03` (lọc 1 ví hiển thị đúng tiền vào/ra của ví đó).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: `CashFlowService::analyze()` (loại trừ chuyển nội bộ cùng phạm vi $S$, chuỗi ngày), `CashFlowController`, `cash_flow/index.blade.php` và `CashFlowForecastAndReportsTest`.
- **Chưa hoàn thành**: Xuất báo cáo dòng tiền ra PDF/Excel (Phase 11).
- **Lỗi đã biết**: Chưa có.
