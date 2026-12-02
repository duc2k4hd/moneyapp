# PWA_CONTEXT — MODULE PROGRESSIVE WEB APP

## 1. Mục tiêu
Biến Money App thành ứng dụng có thể cài đặt mượt mà trên màn hình chính iOS, Android, Windows và macOS với trải nghiệm tiệm cận native app, đồng thời đảm bảo **an toàn dữ liệu khi mất mạng**.

## 2. Phạm vi
- Web App Manifest (`/manifest.webmanifest`): `name = "Money App"`, `short_name = "Money App"`, `display = "standalone"`, `theme_color = "#FFFFFF"`, `background_color = "#FFFFFF"`, `start_url = "/dashboard"`, đầy đủ icon chuẩn & maskable trong `storage/app/public/pwa/` (symlink tới `public/storage/pwa/`).
- Service Worker (`/sw.js`): quản lý cache static assets an toàn (`public/assets/build/*`, `public/assets/fonts/*`, `/offline`), thông báo có bản cập nhật mới.
- Trang Offline fallback (`/offline`) và banner báo mất kết nối real-time.
- Hướng dẫn Add to Home Screen cho iOS Safari và Android Chrome.

## 3. Business rules
- **Tuyệt đối không** cache trong Service Worker: HTML của `/dashboard`, `/transactions`, `/accounts`, `/reports`, `/media/protected/*`, hoặc các response JSON/Livewire chứa số dư và giao dịch cá nhân.
- Mặc định chỉ triển khai **Offline Shell + Thông báo mất kết nối** (chỉ cache static assets). Khi mất mạng, hiển thị rõ trạng thái offline và khóa/cảnh báo thao tác gửi dữ liệu để **không bao giờ** đánh lừa người dùng rằng giao dịch đã được lưu trong khi chưa lên server.
- Offline CRUD đầy đủ chỉ được phép mở nếu sau này triển khai hoàn chỉnh Local Draft + Idempotency Sync + Conflict Resolution + Test suite.

## 4. Data model & Database relationships
- Không cần bảng CSDL riêng.

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `GET /manifest.webmanifest`, `GET /offline`.
- **Files tĩnh**: `public/sw.js`, icons tại `storage/app/public/pwa/`.

## 6. Frontend components & Validation
- Thẻ `<link rel="manifest">`, `<meta name="apple-mobile-web-app-capable" content="yes">`, `<meta name="theme-color">`, Alpine offline banner listener (`window.addEventListener('offline', ...)`).

## 7. Financial mappings & Công thức tính toán
- Không liên quan.

## 8. Module phụ thuộc
- `UI_UX`, `SECURITY`, `AUTH`.

## 9. Edge cases & Test cases
- **Edge cases**: Đăng xuất trên thiết bị dùng chung -> Service Worker không được giữ bất kỳ dữ liệu tài chính nào trong Cache Storage; cập nhật version assets mới -> Service Worker skipWaiting/nhắc người dùng tải lại mượt mà.
- **Test cases**: `TC-PWA-01` (kiểm tra `CacheStorage` sau khi duyệt dashboard không chứa `/dashboard` hay JSON giao dịch), `TC-PWA-02` (ngắt mạng hiển thị `/offline` hoặc banner mất mạng), `TC-PWA-03` (manifest hợp lệ chuẩn installable).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: `public/manifest.webmanifest`, `public/assets/icons/moneyapp-icon.svg`, `public/sw.js` (network-only cho HTML tài chính, chỉ cache static), trang `/offline` có `noindex`, nhúng vào `layouts/app.blade.php` và `resources/js/app.js`, cùng `PwaAndOfflineTest`.
- **Chưa hoàn thành**: Kiểm tra trực tiếp cài đặt trên thiết bị thật sau khi triển khai HTTPS production (Phase 14).
- **Lỗi đã biết**: Chưa có.
