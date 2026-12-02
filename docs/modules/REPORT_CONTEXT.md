# REPORT_CONTEXT — MODULE BÁO CÁO, PHÂN TÍCH & PHÁT HIỆN BẤT THƯỜNG

## 1. Mục tiêu
Cung cấp hệ thống báo cáo tài chính đa chiều chính xác tuyệt đối, mọi con số đều có khả năng **drill-down** tới từng giao dịch nguồn và phát hiện bất thường chi tiêu bằng quy tắc thống kê minh bạch.

## 2. Phạm vi
- **Báo cáo Thu Chi**: Tổng thu, tổng chi, thu/chi ròng, theo danh mục, theo ví, phương thức thanh toán, cửa hàng, tag, ngày trong tuần, khung giờ, chi tiêu trung bình, cố định/biến đổi, thiết yếu/không thiết yếu.
- **Báo cáo Tài chính**: Dòng tiền, số dư tài khoản, Net Worth, tiết kiệm, công nợ, thẻ tín dụng, trả góp, đầu tư, ngân sách.
- **So sánh**: Hôm nay vs hôm qua, tuần này vs tuần trước, tháng này vs tháng trước, cùng kỳ năm trước, năm nay vs năm trước, khoảng tùy chỉnh.
- **Drill-down**: Nhấn vào bất kỳ số liệu/biểu đồ nào mở danh sách đúng các giao dịch cấu thành số tiền đó.
- **Phát hiện bất thường thống kê**: Chi phí danh mục tăng đột biến (> ngưỡng % so với trung bình 3 kỳ trước), khoản định kỳ tăng giá, giao dịch nghi trùng, phí ngân hàng bất thường, khoản chi vượt ngưỡng lớn.

## 3. Business rules
- Mọi công thức tuân thủ tuyệt đối [REPORT_FORMULAS.md](../REPORT_FORMULAS.md).
- Khi mẫu số bằng `0`, hiển thị `"Chưa có dữ liệu"` / `"Không áp dụng"`, không trả `0%` hoặc `100%` sai lệch.
- Tổng số tiền các giao dịch khi drill-down bắt buộc bằng chính xác `100%` con số hiển thị trên báo cáo (kể cả khi có Split Transaction và Refund).
- Phát hiện bất thường chỉ dựa trên số liệu thực tế; gắn nhãn `"Nghi trùng"` chứ không khẳng định chắc chắn trùng và không tự ý xóa giao dịch.

## 4. Data model & Database relationships
- Truy vấn tối ưu trên `journal_lines`, `journal_entries`, `transactions`, `transaction_splits`, `categories` (có index composite `(user_id, effective_date, status)`).
- `report_snapshots`: lưu snapshot báo cáo định kỳ đã chốt (tuần/tháng/quý/năm).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `reports.index`, `reports.drill-down`, `reports.anomalies`.
- **Controllers**: `ReportController`.
- **Services**: `IncomeExpenseReportService`, `CategoryBreakdownService`, `PeriodComparisonService`, `DrillDownQueryService`, `StatisticalAnomalyDetector`.

## 6. Frontend components & Validation
- Views: Các tab báo cáo kèm bộ lọc kỳ, biểu đồ Donut / Line / Bar (`ui.chart` lazy loaded), panel cảnh báo bất thường, drawer/trang drill-down.
- Validation: `start_date <= end_date`, giới hạn khoảng báo cáo hợp lý để tránh truy vấn bất thường.

## 7. Financial mappings & Công thức tính toán
- Toàn bộ công thức quy định tại [REPORT_FORMULAS.md](../REPORT_FORMULAS.md).

## 8. Module phụ thuộc
- `LEDGER`, `TRANSACTION`, `CATEGORY`, `BUDGET`, `CASH_FLOW`, `DEBT`, `ASSET`.

## 9. Edge cases & Test cases
- **Edge cases**: Giao dịch Split thuộc 2 danh mục khác nhau (drill-down danh mục A chỉ tính phần tiền của danh mục A, không hiển thị cả tổng giao dịch gây hiểu nhầm tổng cột); kỳ tháng trước thu nhập = 0 (tính % tăng trưởng trả `null`).
- **Test cases**: `TC-RPT-01` (tổng drill-down từng danh mục khớp 100% biểu đồ Donut), `TC-RPT-02` (mẫu số = 0 không chia 0), `TC-RPT-03` (phát hiện subscription tăng giá 99k->149k và chi tiêu tăng >25%).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: `report_snapshots`, `ReportService::incomeExpenseReport()` (thu chi ròng sau hoàn tiền, tỷ lệ tiết kiệm, cơ cấu danh mục, phát hiện bất thường), `ReportController`, `reports/index.blade.php` và `CashFlowForecastAndReportsTest`.
- **Chưa hoàn thành**: Xuất file báo cáo CSV/XLSX/PDF (Phase 11).
- **Lỗi đã biết**: Chưa có.
