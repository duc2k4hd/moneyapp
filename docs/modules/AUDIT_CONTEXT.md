# AUDIT_CONTEXT — MODULE NHẬT KÝ KIỂM TOÁN & KHÓA KỲ TÀI CHÍNH

## 1. Mục tiêu
Ghi lại đầy đủ dấu vết mọi thay đổi quan trọng trên dữ liệu tài chính và bảo mật, đồng thời cung cấp cơ chế Khóa kỳ tài chính giúp bảo vệ số liệu lịch sử đã kiểm tra.

## 2. Phạm vi
- **Audit Logs (`audit_logs`)**: Ghi nhận thêm/sửa/hủy giao dịch, thay đổi tài khoản, gộp danh mục, mở/khóa kỳ tài chính, đối soát, import/rollback, thay đổi bảo mật (đăng nhập, 2FA, đổi mật khẩu, restore backup).
- **Tổng kết & Khóa kỳ (`financial_periods`, `financial_period_locks`)**: Tổng kết ngày/tuần/tháng/quý/năm và tùy chọn khóa kỳ.

## 3. Business rules
- `audit_logs` là **append-only**, không có UI sửa hoặc xóa nhật ký kiểm toán.
- Không ghi dữ liệu mật (mật khẩu, token, mã PIN, recovery codes) vào `old_values`/`new_values`.
- Kỳ đã khóa (`locked`): chặn mọi thao tác tạo mới, sửa hoặc đảo giao dịch có `effective_date` nằm trong khoảng `[start_date, end_date]` của kỳ khóa.
- Mở khóa kỳ bắt buộc xác thực lại mật khẩu (`password.confirm`), nhập lý do (`unlock_reason`) và ghi `audit_logs`.
- Không bắt buộc người dùng phải khóa kỳ mới được dùng tiếp ứng dụng.

## 4. Data model & Database relationships
- `audit_logs` (`user_id`, `auditable_type`, `auditable_id`, `action`, `old_values`, `new_values`, `reason`, `ip_address`, `user_agent`, `created_at`).
- `financial_periods` & `financial_period_locks` (`start_date`, `end_date`, `status`, `locked_at`, `unlocked_at`, `unlock_reason`).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `audit-logs.index`, `period-locks.index`, `period-locks.lock`, `period-locks.unlock`.
- **Controllers**: `AuditLogController`, `PeriodLockController`.
- **Services**: `PeriodLockGuard` (`ensureDateIsOpen(CarbonInterface|string $date, int $userId)`), `AuditLogger`.

## 6. Frontend components & Validation
- Views: Bảng nhật ký hoạt động kèm diff Trước / Sau dễ đọc; Màn hình Tổng kết & Khóa kỳ hiển thị số liệu tổng kết kỳ và trạng thái khóa.
- Validation: Kỳ khóa không chồng lấn hoặc xử lý kiểm tra giao điểm khoảng ngày chặt chẽ; `unlock_reason` required min 5 ký tự.

## 7. Financial mappings & Công thức tính toán
- Tổng kết kỳ đọc trực tiếp từ [REPORT_FORMULAS.md](../REPORT_FORMULAS.md) tại thời điểm khóa và lưu `report_snapshots`.

## 8. Module phụ thuộc
- `AUTH`, `LEDGER`, `TRANSACTION`, `RECONCILIATION`, `BACKUP`.

## 9. Edge cases & Test cases
- **Edge cases**: Cố sửa giao dịch ngày 15/11 khi kỳ tháng 11 đã khóa; cố tạo giao dịch mới nhập lùi ngày vào kỳ đã khóa; hủy giao dịch tháng 11 sang ngày tháng 12 (nếu tháng 11 đã khóa vẫn bị chặn trừ khi làm điều chỉnh tại kỳ mở tháng 12).
- **Test cases**: `TC-AUD-01` (sửa giao dịch `posted` ghi đủ snapshot cũ/mới vào `audit_logs`), `TC-AUD-02` (`PeriodLockGuard` chặn tạo/sửa/hủy trong kỳ khóa), `TC-AUD-03` (mở khóa kỳ yêu cầu re-auth + lý do).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Bảng `audit_logs`, `AuditLog` model, `AuditLogger`, `AuditLogController` (`/audit-logs`), giao diện chỉ đọc `audit_logs/index.blade.php` có lọc hành động, và `AuditLogPageTest`.
- **Chưa hoàn thành**: Khóa kỳ tự động nâng cao theo từng tháng (tùy chọn mở rộng sau).
- **Lỗi đã biết**: Chưa có.
