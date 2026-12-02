# SECURITY — KIẾN TRÚC BẢO MẬT MONEY APP

---

## 1. Mô Hình Đe Dọa & Nguyên Tắc Phòng Thủ

Money App lưu trữ dữ liệu tài chính cá nhân nhạy cảm (số dư, lịch sử chi tiêu, hóa đơn, công nợ). Mọi lớp hệ thống tuân thủ nguyên tắc **Defense in Depth** và **Privacy by Default**.

---

## 2. Xác Thực, Phiên Làm Việc & Quyền Truy Cập

1. **Single-user Admin & Không đăng ký công khai**:
   - Route `/register` bị vô hiệu hóa hoàn toàn.
   - Tài khoản Admin khởi tạo qua lệnh CLI `php artisan moneyapp:create-admin` với mật khẩu mạnh tối thiểu 12 ký tự, băm bằng `bcrypt` (`BCRYPT_ROUNDS=12`).
2. **Xác thực hai lớp (2FA TOTP)**:
   - Hỗ trợ TOTP (Google Authenticator / Bitwarden / 1Password) kèm 8 recovery codes dùng một lần, lưu mã hóa bằng Laravel `Crypt`.
3. **Khóa ứng dụng (App PIN Lock) & Xác thực lại**:
   - App PIN là lớp khóa UI bổ sung khi không thao tác sau `N` phút; tuyệt đối không thay thế session auth của Laravel. Khóa 5 phút sau 5 lần nhập sai PIN.
   - Các hành động nhạy cảm (Restore dữ liệu, Export toàn bộ dữ liệu, Mở khóa kỳ tài chính, Đổi email/mật khẩu, Tắt 2FA) bắt buộc xác thực lại mật khẩu (`password.confirm`).
4. **Rate Limiting**:
   - Đăng nhập & 2FA: tối đa 5 lần/phút theo IP + Email.
   - Quên mật khẩu: tối đa 3 lần/phút.
   - Upload chứng từ & API nhạy cảm: throttle theo user session.
5. **Authorization**:
   - Mọi model thuộc người dùng đều có Laravel Policy kiểm tra `$model->user_id === $user->id` (dù chỉ 1 user vẫn thực thi đầy đủ ownership check).

---

## 3. Bảo Mật HTTP, Headers & Privacy

- Middleware `SecurityHeaders` áp dụng cho toàn bộ web routes:
  - `X-Frame-Options: DENY`
  - `X-Content-Type-Options: nosniff`
  - `Referrer-Policy: strict-origin-when-cross-origin`
  - `Permissions-Policy: geolocation=(), microphone=(), camera=(self)` (chỉ cho phép camera chụp hóa đơn ở cùng origin)
  - `Content-Security-Policy`: chặn inline script tùy tiện, chỉ cho phép `script-src 'self'` (kèm nonce cho Livewire/Alpine nếu cần), `font-src 'self'`, `img-src 'self' data: blob:`, `connect-src 'self'`.
  - `Strict-Transport-Security: max-age=31536000; includeSubDomains` (trên HTTPS production).
- Middleware `NoIndexPrivatePages` cho khu vực đã đăng nhập:
  - `X-Robots-Tag: noindex, nofollow, noarchive`
  - `Cache-Control: private, no-store, no-cache, must-revalidate`
- **Cấm theo dõi bên thứ ba**: Không nhúng Google Analytics, Meta Pixel, Hotjar hay script bên thứ ba nào.
- **Cấm cache nhạy cảm trong PWA**: Service Worker không bao giờ cache HTML của `/dashboard`, `/transactions`, `/accounts`, `/reports`, API số dư hoặc media bảo vệ.

---

## 4. Bảo Mật Lưu Trữ File, Ảnh Hóa Đơn & Import/Export

### 4.1. Thư mục ảnh trong `storage/app/public/`
- Chỉ tạo symlink trong `config/filesystems.php` cho 5 thư mục công khai/UI:
  - `public/storage/branding` -> `storage/app/public/branding`
  - `public/storage/avatars` -> `storage/app/public/avatars`
  - `public/storage/wallets` -> `storage/app/public/wallets`
  - `public/storage/categories` -> `storage/app/public/categories`
  - `public/storage/pwa` -> `storage/app/public/pwa`
- Thư mục `storage/app/public/protected/` (`/receipts`, `/transactions`, `/debts`, `/assets`, `/thumbnails`, `/uploads`) **TUYỆT ĐỐI KHÔNG** có symlink ra `public/`.
- Cấu hình `.htaccess` / Nginx block mọi truy cập trực tiếp nếu có đường dẫn vật lý trùng.
- Mọi chứng từ phục vụ qua `ProtectedMediaController@show`: kiểm tra `auth`, `AttachmentPolicy`, chuẩn hóa tên file (UUID v4), kiểm tra `str_starts_with(realpath($fullPath), realpath($root))` chống Path Traversal, trả `Content-Type` thực tế và `Content-Disposition: inline` (chỉ cho ảnh/PDF an toàn) hoặc `attachment`.

### 4.2. Kiểm duyệt Upload
- Kiểm tra magic bytes MIME thực tế bằng `finfo` (`image/jpeg`, `image/png`, `image/webp`, `application/pdf`).
- **Cấm tuyệt đối**: `.svg`, `.html`, `.php`, `.js`, `.exe`, file thực thi.
- Giới hạn kích thước (VD: ảnh tối đa `10MB`, PDF tối đa `15MB`).
- Xử lý strip EXIF nhạy cảm (tọa độ GPS trên ảnh chụp hóa đơn điện thoại) khi tạo bản lưu bằng GD/Image library.

### 4.3. Chống Spreadsheet Formula Injection khi Export & Import
- Khi Export CSV/XLSX: Mọi chuỗi người dùng nhập (`title`, `notes`, `payee`) bắt đầu bằng `=`, `+`, `-`, `@`, `\t`, `\r` sẽ được prefix ký tự thoát `'` (hoặc đặt cell data type `STRING` tường minh trong PhpSpreadsheet) để Excel không thực thi công thức độc hại.
- Khi Import XLSX: Đọc ở chế độ `setReadDataOnly(true)`, không đánh giá công thức macro hay external links nguy hiểm.

---

## 5. Bảo Mật Dữ Liệu Nhạy Cảm, Logging & Backup

- Không bao giờ ghi vào `storage/logs/laravel.log`: mật khẩu, token, SMTP password, encryption key, Recovery codes, nội dung sao kê chi tiết.
- Các bản backup database + chứng từ lưu ở `storage/app/private/backups/` được mã hóa AES-256-GCM (hoặc Zip/OpenSSL với passphrase/key riêng tách biệt khỏi file backup) kèm mã băm `SHA-256`.
- `APP_DEBUG=false` bắt buộc trên môi trường production.
