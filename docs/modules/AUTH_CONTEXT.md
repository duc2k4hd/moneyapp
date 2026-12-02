# AUTH_CONTEXT — MODULE XÁC THỰC & BẢO MẬT ADMIN

## 1. Mục tiêu
Bảo vệ toàn bộ dữ liệu tài chính cá nhân bằng hệ thống xác thực một người dùng Admin duy nhất, hỗ trợ 2FA TOTP, recovery codes, quản lý phiên đăng nhập và khóa PIN bổ sung.

## 2. Phạm vi
- Đăng nhập, đăng xuất, ghi nhớ đăng nhập, quên/đặt lại mật khẩu, đổi mật khẩu.
- Quản lý hồ sơ, cập nhật email, avatar (`storage/app/public/avatars/`).
- Xác thực hai lớp (TOTP + recovery codes mã hóa), quản lý/thu hồi phiên thiết bị khác, xác thực lại mật khẩu cho thao tác nhạy cảm (`password.confirm`), khóa App PIN.
- Không có đăng ký công khai; khởi tạo Admin duy nhất qua `php artisan moneyapp:create-admin`.

## 3. Business rules
- Tối đa 5 lần đăng nhập/2FA sai mỗi phút theo IP + Email.
- App PIN chỉ là lớp bảo vệ UI bổ sung khi nhàn rỗi, không thay thế session server.
- Thao tác nhạy cảm (restore backup, export toàn bộ, mở khóa kỳ tài chính, đổi email, tắt 2FA) bắt buộc xác thực lại mật khẩu trong vòng 15 phút gần nhất.

## 4. Data model & Database relationships
- `users` *(đã có bảng gốc Laravel 13)*: bổ sung `avatar_path`, `two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at`, `pin_hash`, `pin_locked_until`, `last_login_at`, `is_admin`.
- `sessions` *(đã có)*: `user_id` -> `users.id`.
- `password_reset_tokens` *(đã có)*.
- `audit_logs`: ghi sự kiện login thành công/thất bại, đổi mật khẩu, bật/tắt 2FA, thu hồi session.

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `login`, `logout`, `password.request`, `password.reset`, `two-factor.login`, `password.confirm`, `app.lock`, `profile.*`.
- **Controllers**: `AuthenticatedSessionController`, `PasswordResetLinkController`, `NewPasswordController`, `TwoFactorChallengeController`, `ConfirmablePasswordController`, `AppPinLockController`, `ProfileController`.
- **Services/Actions**: `TwoFactorAuthenticationService`, `CreateAdminUserCommand`, `RevokeOtherSessionsAction`, `VerifyAppPinAction`.
- **Events/Listeners**: `Illuminate\Auth\Events\Login`, `Failed`, `PasswordReset` -> `LogSecurityAuditListener`.
- **Jobs**: Gửi email đặt lại mật khẩu qua Queue (`ResetPasswordNotification`).

## 6. Frontend components & Validation
- Views: `auth/login`, `auth/forgot-password`, `auth/reset-password`, `auth/two-factor-challenge`, `auth/confirm-password`, `auth/lock-screen`.
- Validation: `LoginRequest` (email, password, rate limiter), `UpdatePasswordRequest` (`current_password`, `Password::min(12)->mixedCase()->numbers()`), `PinVerifyRequest` (6 chữ số).

## 7. Financial mappings & Công thức tính toán
- Không phát sinh bút toán Ledger.

## 8. Module phụ thuộc
- Là module nền tảng bắt buộc cho toàn bộ 34 module còn lại (`SETTINGS`, `AUDIT`, `BACKUP` phụ thuộc re-auth).

## 9. Edge cases & Test cases
- **Edge cases**: Hết hạn session giữa lúc đang nhập giao dịch; nhập sai 2FA quá 5 lần; recovery code dùng rồi không thể dùng lại; người dùng cố truy cập `/register` phải trả 404.
- **Test cases**: `TC-AUTH-01` (chặn `/register`), `TC-AUTH-02` (rate limit login), `TC-AUTH-03` (2FA + recovery code một lần), `TC-AUTH-04` (đăng xuất thiết bị khác), `TC-AUTH-05` (yêu cầu re-auth khi restore).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Migrations `users` (2FA/PIN/admin) & `audit_logs`, `TotpService`, `AuditLogger`, `CreateAdminCommand` (`moneyapp:create-admin`), `AuthenticatedSessionController`, `TwoFactorChallengeController`, `PasswordResetLinkController`, `NewPasswordController`, `ConfirmablePasswordController`, `AppPinLockController`, `SecurityHeadersMiddleware`, `NoIndexPrivatePagesMiddleware`, `EnsureAppPinUnlockedMiddleware`, toàn bộ Auth Blade views và tests (`AuthAndSecurityTest`, `CreateAdminCommandTest`, `TotpServiceTest`).
- **Chưa hoàn thành**: Upload avatar trong hồ sơ cá nhân (sẽ hoàn thiện cùng module Attachment ở Phase 11).
- **Lỗi đã biết**: Chưa có.
