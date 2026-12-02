# IMPORT_EXPORT_CONTEXT — MODULE IMPORT & EXPORT DỮ LIỆU

## 1. Mục tiêu
Cho phép nhập hàng loạt dữ liệu từ sao kê ngân hàng / Excel / CSV / ứng dụng khác một cách an toàn, chống trùng lặp, ghép được giao dịch chuyển nội bộ và xuất báo cáo/dữ liệu đầy đủ ra Excel/CSV/JSON/PDF ở chế độ nền.

## 2. Phạm vi
- **Import**: XLSX, CSV, JSON export của Money App. Quy trình 14 bước: Upload -> Chọn tài khoản -> Phát hiện cấu trúc -> Mapping cột -> Định dạng ngày/tiền -> Preview -> Validate -> Phát hiện nghi trùng & ghép chuyển tiền -> Xác nhận -> Queue job theo chunk -> Tiến độ -> Báo cáo lỗi từng dòng -> Cho phép hoàn tác batch.
- **Export**: Excel đa sheet (Tổng Quan, Giao Dịch, Thu Nhập, Chi Tiêu, Ví Tiền, Công Nợ, Ngân Sách, Tiết Kiệm, Tài Sản, Dòng Tiền), CSV, JSON, PDF báo cáo in.

## 3. Business rules
- File upload import và file export đều lưu ở **private storage** (`storage/app/private/imports/`, `storage/app/private/exports/`), tuyệt đối không đặt trong `public/`. File export có `expires_at` và chỉ user sở hữu mới tải được.
- Chống import trùng ưu tiên theo `external_id` (`UNIQUE(user_id, source_account_id, external_id)`), sau đó dùng `fingerprint` SHA-256 làm tín hiệu cảnh báo cho người dùng xác nhận (không tự ý bỏ qua 2 giao dịch thật có cùng số tiền và ngày).
- Ghép 2 dòng đối ứng từ 2 file sao kê thành **1 giao dịch `transfer`**, không tạo 1 thu + 1 chi sai nghiệp vụ.
- Hoàn tác batch import (`rollback`) thực hiện bằng quy trình tạo bút toán đảo (`reversal`) trong Ledger, không xóa vật lý bút toán đã ghi sổ.
- Xử lý chunk/streaming để không giữ file lớn trong RAM; không thực thi macro/công thức Excel khi đọc; escape formula injection (`=`, `+`, `-`, `@`, `\t`, `\r`) khi xuất CSV/Excel.

## 4. Data model & Database relationships
- `import_batches` `1-N` `import_rows` (`row_number`, `raw_payload`, `status`, `fingerprint`, `external_id`, `transaction_id`, `error_message`).
- `export_batches` (`export_type`, `format`, `filters`, `file_path`, `status`, `expires_at`, `download_count`).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `imports.*`, `imports.preview`, `imports.confirm`, `imports.rollback`, `exports.*`, `exports.download`.
- **Controllers**: `ImportController`, `ExportController`.
- **Jobs**: `ProcessImportBatchJob`, `ProcessExportBatchJob`.
- **Commands**: `moneyapp:process-imports`, `moneyapp:process-exports`, `moneyapp:cleanup-expired-files`.

## 6. Frontend components & Validation
- Views: Wizard Import từng bước có thanh tiến độ, bảng preview highlight dòng nghi trùng và dòng lỗi; Trang danh sách Export có nút tải về (tự hết hạn sau 24h/7 ngày).
- Validation: Kiểm tra MIME thực tế (`text/csv`, `application/vnd.openxmlformats-officedocument.spreadsheetml.sheet`, `application/json`), giới hạn kích thước file.

## 7. Financial mappings & Công thức tính toán
- Mỗi dòng import hợp lệ gọi qua `CreateTransactionAction` / `LedgerPostingService` với `source_origin = 'import'`.

## 8. Module phụ thuộc
- `TRANSACTION`, `LEDGER`, `TRANSFER`, `SECURITY`, `REPORT`.

## 9. Edge cases & Test cases
- **Edge cases**: Import cùng 1 file sao kê 2 lần; 2 lần đi cà phê 50k cùng ngày (không có `external_id`) phải cho người dùng chọn giữ cả hai; chuỗi tên giao dịch bắt đầu bằng `=HYPERLINK(...)` khi export CSV; file export hết hạn bị từ chối tải.
- **Test cases**: `TC-IMP-01`, `TC-IMP-02`, `TC-IMP-03` (rollback batch tạo bút toán đảo chính xác), `TC-SEC-03` (chống formula injection).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Migration `2026_12_02_000017`, `ImportBatch`, `ImportRow`, `CsvImportExportService` (chống trùng `fingerprint`, ghi sổ idempotent, xuất UTF-8 BOM chống formula injection), `DataTransferController`, `data_transfer/index.blade.php` và `DataTransferReconciliationAndAttachmentsTest`.
- **Chưa hoàn thành**: Hỗ trợ XLSX đa sheet (khi được duyệt thêm thư viện đọc/ghi XLSX).
- **Lỗi đã biết**: Chưa có.
