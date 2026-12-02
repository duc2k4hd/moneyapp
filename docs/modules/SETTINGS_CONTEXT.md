# SETTINGS_CONTEXT — MODULE CÀI ĐẶT HỆ THỐNG

## 1. Mục tiêu
Quản lý tập trung toàn bộ cấu hình cá nhân hóa của người dùng (Tài khoản, Tài chính, Thông báo, Giao diện, Dữ liệu) và cấu hình ứng dụng tập trung (`config/moneyapp.php`).

## 2. Phạm vi
5 nhóm cài đặt chính:
1. **Tài khoản**: Hồ sơ, email, mật khẩu, 2FA, App PIN, phiên đăng nhập.
2. **Tài chính**: Tiền tệ mặc định (`VND`), ví mặc định, ngày đầu tuần (`Thứ Hai`), ngày bắt đầu kỳ tháng (`1..28`), quy tắc cho phép số dư âm, ngưỡng số dư thấp, ngưỡng ngân sách, cấu hình tổng hợp tài sản.
3. **Thông báo**: Email nhận thông báo, giờ nhắc nhập chi tiêu (`22:00`), bật/tắt báo cáo ngày/tuần/tháng, nhắc hóa đơn/công nợ/thẻ, chế độ email riêng tư, nút "Gửi email thử".
4. **Giao diện**: Compact / Comfortable mode, sidebar thu gọn, Privacy Mode, trang mặc định, widget dashboard, Light Mode (Dark Mode tùy chọn nếu triển khai hoàn chỉnh).
5. **Dữ liệu**: Lối tắt tới Import/Export, Backup/Restore, Đối soát toàn vẹn Ledger, dung lượng lưu trữ đang dùng.

## 3. Business rules
- Thay đổi quy tắc tài chính (VD: đổi ngày bắt đầu kỳ tháng từ ngày 1 sang ngày 5, hoặc tắt `allow_negative`) **không** được tự động viết lại/xóa giao dịch lịch sử; chỉ áp dụng cho kỳ hiện tại/tương lai hoặc cảnh báo rõ ràng tác động trước khi lưu.
- Các thông số thương hiệu (`Money App`, `https://moneyapp.id.vn`, `Asia/Ho_Chi_Minh`, `vi`, `VND`) đọc từ `config/moneyapp.php`.

## 4. Data model & Database relationships
- `user_settings` `1-1` `users` (`user_id` UNIQUE FK).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `GET /settings/{section?}` (`settings.index`), `PATCH /settings/{section}` (`settings.update`), `POST /settings/notifications/test` (`settings.test-email`).
- **Controllers**: `SettingsController`.
- **Services**: `MoneyAppConfigService`, `SettingsService` (cache theo `user_id`, invalidate ngay khi update).

## 6. Frontend components & Validation
- Views: Layout Settings 5 tab rõ ràng, tối ưu mobile.
- Validation: `UpdateFinancialSettingsRequest`, `UpdateNotificationSettingsRequest`, `UpdateAppearanceSettingsRequest`.

## 7. Financial mappings & Công thức tính toán
- Không trực tiếp tạo bút toán Ledger.

## 8. Module phụ thuộc
- Phụ thuộc: `AUTH`, `SYSTEM`.
- Bị phụ thuộc bởi: Hầu hết các module nghiệp vụ (`TRANSACTION`, `WALLET`, `BUDGET`, `NOTIFICATION`, `DASHBOARD`).

## 9. Edge cases & Test cases
- **Edge cases**: Người dùng chưa có bản ghi `user_settings` (tự động khởi tạo mặc định qua `firstOrCreate` an toàn); gửi email thử khi cấu hình SMTP chưa hợp lệ (bắt lỗi và hiển thị thông báo thân thiện, không sập trang).
- **Test cases**: `TC-SET-01` (thay đổi giờ nhắc 22:00 -> 21:30 có hiệu lực cho cron), `TC-SET-02` (Privacy Mode lưu và áp dụng đồng bộ), `TC-SET-03` (gửi email thử qua Queue/Mail::fake).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: `config/moneyapp.php`, migration & model `UserSetting`, `SettingsController`, giao diện Settings 5 tab (`account`, `financial`, `notifications`, `appearance`, `data`), quản lý phiên & đăng xuất thiết bị khác, Privacy Mode toggle, và `SettingsTest`.
- **Chưa hoàn thành**: Nút "Gửi email thử" (Phase 10 cùng Outbox Notification) và các công cụ Dữ liệu (Phase 2 & 11–13).
- **Lỗi đã biết**: Chưa có.
