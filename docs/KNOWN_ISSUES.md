# KNOWN_ISSUES — CÁC VẤN ĐỀ ĐÃ BIẾT VÀ GIỚI HẠN HIỆN TẠI

---

## 1. Hạ Tầng & Môi Trường Hiện Tại (Audit 2026-12-02)
1. **KI-001 (Trung bình)**: Chưa khởi tạo Git repository trong thư mục dự án (`git status` báo `not a git repository`). Người dùng cần chạy `git init` khi sẵn sàng quản lý phiên bản.
2. **KI-002 (Trung bình)**: `config/app.php` hiện đang để `'timezone' => 'UTC'` và `.env` đang để `APP_LOCALE=en`, `APP_NAME=Laravel`. Sẽ được cấu hình tập trung sang `Asia/Ho_Chi_Minh` và `vi` trong Phase 1 (`P1-01`).
3. **KI-003 (Thấp)**: `vite.config.js` đang dùng đường dẫn build mặc định `public/build` và font Bunny CDN (`Instrument Sans`). Sẽ chuyển sang `public/assets/build` và font self-hosted `Be Vietnam Pro` / `Inter` trong Phase 1 (`P1-02`).
4. **KI-004 (Trung bình)**: `phpunit.xml` hiện đang dùng `sqlite :memory:`. Cần tạo thêm connection/profile MySQL test riêng (`moneyapp_test`) ở Phase 2 để chạy integration test kiểm tra `FOR UPDATE` locking và `CHECK` constraints của MySQL 9.1 InnoDB.

---

## 2. Giới Hạn Nghiệp Vụ Có Chủ Đích
- Không hỗ trợ đồng bộ tự động số dư ngân hàng theo thời gian thực (Open Banking); mọi số dư là theo dữ liệu ghi sổ + đối soát của người dùng.
- Chưa hỗ trợ Offline CRUD đầy đủ ngay trong PWA ban đầu (chỉ hỗ trợ Offline shell thông báo mất mạng cho đến khi triển khai cơ chế đồng bộ & conflict resolution có kiểm thử đầy đủ).
