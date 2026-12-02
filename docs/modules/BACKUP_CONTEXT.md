# BACKUP_CONTEXT — MODULE SAO LƯU MÃ HÓA & KHÔI PHỤC DỮ LIỆU

## 1. Mục tiêu
Bảo vệ toàn bộ tài sản dữ liệu tài chính qua nhiều năm bằng cơ chế sao lưu định kỳ có mã hóa AES-256, kiểm tra toàn vẹn checksum SHA-256 và quy trình khôi phục an toàn tuyệt đối.

## 2. Phạm vi
- Phạm vi dữ liệu backup: Database MySQL (`moneyapp`), toàn bộ Ledger & Transactions, ảnh hóa đơn/chứng từ (`storage/app/public/protected/`), avatars/wallets/categories, cấu hình cần thiết.
- Chức năng: Backup thủ công, Backup tự động hàng ngày/tuần/tháng (retention policy), kiểm tra checksum, tải về an toàn (xác thực lại mật khẩu), xuất toàn bộ dữ liệu, và quy trình Restore (xác thực lại + tạo pre-restore backup + verify schema & checksum + verify Ledger + rebuild projections + đối chiếu số dư trước/sau).

## 3. Business rules
- File backup lưu trong `storage/app/private/backups/` (tuyệt đối không nằm trong `public/`).
- Mã hóa dữ liệu nhạy cảm bằng AES-256; **không** lưu khóa giải mã cùng thư mục với bản backup.
- Restore là thao tác cực kỳ nhạy cảm:
  1. Bắt buộc xác thực lại mật khẩu (`password.confirm`) và xác nhận 2 bước rõ ràng.
  2. Tự động tạo 1 bản backup an toàn trước khi restore (`pre_restore_snapshot`).
  3. Kiểm tra `SHA-256` checksum và tương thích `schema_version` trước khi ghi đè.
  4. Sau khi restore: chạy tự động `moneyapp:reconcile-ledger` và `moneyapp:rebuild-balance-projections`, ghi `audit_logs`.
- Tuyệt đối không tự động restore trên production khi chưa có xác nhận tường minh từ người dùng.
- Khuyến nghị và hỗ trợ đồng bộ bản backup ra lưu trữ ngoài server chính (off-site).

## 4. Data model & Database relationships
- `backup_archives` (`user_id`, `file_path`, `size_bytes`, `sha256`, `encryption_algo`, `schema_version`, `retention_tier`, `status`, `verified_at`, `expires_at`, `timestamps`).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `backups.index`, `backups.store`, `backups.download`, `backups.verify`, `backups.restore`.
- **Controllers**: `BackupController`.
- **Services**: `EncryptedBackupService`, `BackupIntegrityVerifier`, `RestoreExecutionService`.
- **Command**: `moneyapp:backup` (chạy hàng ngày theo lịch cài đặt).

## 6. Frontend components & Validation
- Views: Danh sách bản sao lưu (`Ngày tạo | Kích thước | Checksum | Trạng thái xác minh | Thao tác`), nút "Tạo Backup Ngay", nút "Kiểm Tra Toàn Vẹn", modal Restore yêu cầu nhập lại mật khẩu.
- Validation: Kiểm tra chữ ký file & SHA-256 trước khi cho phép restore từ file tải lên.

## 7. Financial mappings & Công thức tính toán
- Sau khi restore thành công, khẳng định $\sum \text{Debit} === \sum \text{Credit}$ trên toàn bộ `journal_entries` và khớp 100% số dư `account_balance_projections`.

## 8. Module phụ thuộc
- `AUTH`, `SECURITY`, `LEDGER`, `ATTACHMENT`, `AUDIT`.

## 9. Edge cases & Test cases
- **Edge cases**: File backup bị hỏng 1 byte trên đĩa -> `verify` phải phát hiện lệch SHA-256 và từ chối restore; restore giữa chừng gặp lỗi giải nén -> không làm hỏng DB hiện tại (nhờ pre-restore snapshot và giao dịch an toàn); truy cập link tải backup khi chưa đăng nhập.
- **Test cases**: `TC-BKP-01` (tạo backup mã hóa và kiểm tra checksum), `TC-BKP-02` (từ chối restore file bị sửa đổi checksum), `TC-BKP-03` (restore thành công trên DB test và đối chiếu Ledger 0 sai lệch), `TC-SEC-04` (chặn tải backup trái phép).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Migration `2026_12_02_000018` (`backup_records`), `BackupRecord`, `EncryptedBackupService` (mã hóa AES-256, SHA-256 checksum & tamper detection, kiểm tra cân bằng Ledger), lệnh `moneyapp:backup`, lịch cron 03:00 hằng ngày trong `routes/console.php`, và `BackupAndEndToEndAcceptanceTest`.
- **Chưa hoàn thành**: Đẩy bản sao lưu off-site (S3/R2) khi cấu hình máy chủ production ở Phase 14.
- **Lỗi đã biết**: Chưa có.
