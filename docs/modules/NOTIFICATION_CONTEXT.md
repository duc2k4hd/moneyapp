# NOTIFICATION_CONTEXT — MODULE THÔNG BÁO EMAIL & TỰ ĐỘNG HÓA

## 1. Mục tiêu
Cung cấp hệ thống nhắc nhở thông minh (đặc biệt nhắc nhập chi tiêu lúc 22:00, nhắc hóa đơn/công nợ/thẻ tín dụng, cảnh báo ngân sách/dòng tiền, báo cáo định kỳ) với cơ chế Transactional Outbox chống gửi trùng và bảo vệ quyền riêng tư tài chính.

## 2. Phạm vi
- **Nhắc nhập chi tiêu cuối ngày (22:00 `Asia/Ho_Chi_Minh`)**: chỉ gửi khi bật thông báo và ngày đó chưa xác nhận `confirmed`/`no_activity` (hoặc ở trạng thái `needs_review`, còn giao dịch `pending`, có khoản đến hạn).
- **Email riêng tư (`email_privacy_mode`)**: mặc định ẩn số dư và số tiền chi tiết, chỉ nhắc kiểm tra kèm link mở app.
- **Nhắc thanh toán**: trước 7, 3, 1 ngày, đúng hạn, quá hạn (tắt ngay khi đã thanh toán đủ hoặc hủy).
- **Báo cáo định kỳ**: cuối ngày, tuần, tháng, quý, năm (báo cáo chính thức gửi sau khi kỳ kết thúc; nếu trước khi kết thúc phải ghi rõ `"Tạm tính"`).
- **Trung tâm thông báo in-app**: chưa đọc/đã đọc, đánh dấu đã đọc tất cả, lọc theo loại, điều hướng đến dữ liệu gốc.

## 3. Business rules
- Không gửi SMTP trực tiếp trong HTTP request giao dịch; luôn ghi `outbox_messages` trong DB transaction và xử lý qua Queue Worker.
- Chống gửi trùng bằng `outbox_messages.idempotency_key` (`UNIQUE`) và `notification_deliveries`.
- Nếu server tắt nhiều ngày rồi khởi động lại, các thông báo quá `expires_at` (VD: nhắc 22:00 của 3 ngày trước) sẽ được đánh dấu `expired` thay vì xả hàng loạt email lỗi thời.
- Theo dõi đầy đủ trạng thái gửi: `pending`, `processing`, `sent`, `failed`, `unknown`.
- Không gửi email thật trong môi trường test (`MAIL_MAILER=array`).

## 4. Data model & Database relationships
- `notifications` (in-app notifications chuẩn Laravel + metadata điều hướng).
- `notification_preferences` (bật/tắt từng loại thông báo & kênh).
- `outbox_messages` (`idempotency_key` UNIQUE, `type`, `payload`, `status`, `expires_at`, `attempts`).
- `notification_deliveries` (`outbox_message_id`, `channel`, `status`, `provider_message_id`, `error_message`, `sent_at`).
- `scheduler_runs` (lưu lịch sử thực thi từng Command cron để phục vụ reconciliation khi downtime).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `notifications.index`, `notifications.mark-read`, `notifications.mark-all-read`, `settings.notifications.test-email`.
- **Controllers**: `NotificationController`.
- **Jobs**: `DispatchOutboxMessageJob` (with backoff `60s, 300s, 900s`).
- **Commands**: `moneyapp:send-daily-expense-reminders`, `moneyapp:send-daily-financial-summary`, `moneyapp:send-weekly-report`, `moneyapp:send-monthly-report`, `moneyapp:reconcile-notifications`.

## 6. Frontend components & Validation
- Views: Bell icon trên Topbar kèm badge số chưa đọc, Trang Trung tâm thông báo, Mail templates Blade gọn nhẹ hỗ trợ chế độ riêng tư.
- Validation: Giờ nhắc định dạng `H:i`, email nhận hợp lệ.

## 7. Financial mappings & Công thức tính toán
- Không tác động Ledger.

## 8. Module phụ thuộc
- `DAILY_FINANCE`, `BILL`, `DEBT`, `CREDIT_CARD`, `BUDGET`, `FORECAST`, `SETTINGS`.

## 9. Edge cases & Test cases
- **Edge cases**: Ngày `no_activity` đã xác nhận lúc 21:30 -> lúc 22:00 KHÔNG gửi email nhắc; server chết 2 ngày rồi bật lại -> không xả 2 email 22h cũ; SMTP timeout giữa lúc gửi (trạng thái `unknown`/retry an toàn).
- **Test cases**: `TC-NOT-01` (không gửi nhắc 22h nếu ngày đã `confirmed` hoặc `no_activity`), `TC-NOT-02` (chế độ email riêng tư không chứa số tiền), `TC-NOT-03` (idempotency ngăn gửi trùng email), `TC-NOT-04` (bỏ qua outbox quá hạn sau downtime).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Migration `2026_12_02_000016`, `AppNotification`, `OutboxMessage`, `NotificationDelivery`, `SchedulerRun`, `NotificationOutboxService`, `DispatchOutboxMessageJob`, `MoneyAppNotificationMail`, Commands `moneyapp:send-daily-expense-reminders` & `moneyapp:reconcile-notifications`, `NotificationController`, `notifications/index.blade.php`, và `NotificationsAndOutboxTest` (`TC-NOT-01..04`).
- **Chưa hoàn thành**: Cảnh báo dòng tiền/ngân sách định kỳ qua cron (bổ sung khi cấu hình Scheduler Phase 14).
- **Lỗi đã biết**: Chưa có.
