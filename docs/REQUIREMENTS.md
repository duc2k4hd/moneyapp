# REQUIREMENTS — ĐẶC TẢ YÊU CẦU HỆ THỐNG MONEY APP

---

## 1. Phạm Vi Sản Phẩm

Money App là hệ thống quản lý tài chính cá nhân (Single-user Admin) chạy web và PWA, hướng tới sử dụng ổn định nhiều năm với độ chính xác kế toán kép (Double-entry Ledger).

### 1.1. Trong phạm vi (In-scope)
- Quản lý đa tài khoản/ví (tiền mặt, ngân hàng, ví điện tử, tiết kiệm, đầu tư, thẻ tín dụng, khoản phải thu/trả, tài sản khác).
- Ghi nhận và phân loại 15 loại giao dịch nghiệp vụ thông qua Sổ Cái Kép tự động.
- Nhập chi tiêu nhanh trên mobile/desktop trong 3–5 thao tác kèm bộ tính biểu thức an toàn.
- Quản lý danh mục đa cấp, tags, đối tác, chia nhỏ giao dịch (Split Transaction), ảnh hóa đơn bảo mật.
- Quản lý tài chính hàng ngày (xác nhận đã nhập đủ hoặc xác nhận ngày không phát sinh chi tiêu).
- Quản lý dòng tiền thực tế, phân loại dòng tiền và dự báo dòng tiền tương lai (7/30/60/90 ngày, 6/12 tháng) theo kịch bản.
- Lập kế hoạch tài chính, quản lý ngân sách linh hoạt có ngưỡng cảnh báo và chuyển dư (rollover).
- Quản lý hóa đơn đến hạn, giao dịch định kỳ (Recurrence Rule & Occurrence Instance).
- Quản lý công nợ (vay / cho vay), thẻ tín dụng (kỳ sao kê / thanh toán), trả góp (0% / cố định / dư nợ giảm dần).
- Quản lý quỹ tiết kiệm (quỹ thực & quỹ ảo), mục tiêu tài chính, tài sản, đầu tư và Giá trị tài sản ròng (Net Worth).
- Đối soát số dư thực tế với hệ thống và kiểm tra tính toàn vẹn Ledger.
- Lịch tài chính, tổng kết & khóa kỳ tài chính.
- Hệ thống báo cáo đa chiều có drill-down đến từng giao dịch nguồn và phát hiện bất thường bằng thống kê.
- Import Excel/CSV/sao kê ngân hàng (chunk, chống trùng, ghép chuyển khoản nội bộ) và Export Excel/CSV/JSON/PDF (background job).
- Hệ thống thông báo email tự động (nhắc nhập chi tiêu lúc 22:00, nhắc hóa đơn/công nợ, cảnh báo ngân sách/dòng tiền, chế độ email riêng tư, chống gửi trùng qua Outbox).
- PWA cài đặt trên iOS/Android/Desktop, sao lưu mã hóa và khôi phục dữ liệu an toàn.

### 1.2. Ngoài phạm vi (Out-of-scope)
- Multi-tenant, đăng ký tài khoản công khai, phân quyền nhân viên phức tạp.
- Kết nối chuyển tiền thật, giữ tiền hộ người dùng, tích hợp ngân hàng mở (Open Banking) tự động trừ tiền.
- Kế toán doanh nghiệp, hóa đơn VAT/thuế, quản trị ERP.
- Tự động giao dịch chứng khoán hoặc gọi dịch vụ AI bên ngoài gửi dữ liệu tài chính khi chưa có sự cho phép rõ ràng.

---

## 2. Yêu Cầu Chức Năng Theo Nhóm (Functional Requirements)

| Mã | Nhóm chức năng | Mô tả yêu cầu chính | Mức ưu tiên |
| :--- | :--- | :--- | :--- |
| FR-01 | Xác thực & Bảo mật Admin | Đăng nhập, remember me, quên/đặt lại mật khẩu, 2FA TOTP + recovery codes, quản lý phiên, xác thực lại cho thao tác nhạy cảm, rate limit. | P0 |
| FR-02 | Cấu hình & Cài đặt | Cấu hình tập trung tên, domain, timezone `Asia/Ho_Chi_Minh`, `VND`, Privacy Mode, ngưỡng cảnh báo, lịch nhắc, bảo mật. | P0 |
| FR-03 | Sổ cái kép (Ledger) | 5 nhóm tài khoản, bút toán luôn cân bằng Debit = Credit, bất biến sau ghi sổ, đảo bút toán khi sửa/hủy, projection có thể rebuild. | P0 |
| FR-04 | Tài khoản & Ví | CRUD ví/tài khoản, số dư ban đầu qua Opening Balance, đóng/lưu trữ tài khoản an toàn, không xóa khi đã có lịch sử. | P0 |
| FR-05 | Giao dịch & Nhập nhanh | 15 loại giao dịch, Quick Add mobile-first, split transaction, trạng thái draft/pending/posted/voided, idempotency, khóa lạc quan/bi quan. | P0 |
| FR-06 | Danh mục & Tags | Danh mục thu/chi nhiều cấp mặc định chuẩn Việt Nam, chống vòng lặp cha-con, gộp danh mục giữ toàn vẹn lịch sử. | P0 |
| FR-07 | Tài chính hàng ngày | Màn hình từng ngày, trạng thái ngày (`not_reviewed`, `confirmed`, `no_activity`, `needs_review`), mở lại ngày, tổng kết ngày. | P1 |
| FR-08 | Dòng tiền & Dự báo | Phân biệt thu nhập vs dòng tiền vào; chi phí vs dòng tiền ra; loại trừ chuyển nội bộ cùng phạm vi; dự báo 7–365 ngày theo kịch bản. | P0 |
| FR-09 | Kế hoạch & Ngân sách | Kế hoạch kỳ, ngân sách theo danh mục/nhóm/sự kiện, cảnh báo 50/80/100/>100% chống gửi trùng, rollover. | P1 |
| FR-10 | Hóa đơn & Định kỳ | Hóa đơn nhiều lần thanh toán, gắn giao dịch thủ công không tạo trùng, Recurrence Rule + Occurrence Instance duy nhất. | P1 |
| FR-11 | Công nợ, Thẻ & Trả góp | Tách biệt gốc/lãi/phí, hạn mức thẻ không tính là tài sản, thanh toán thẻ không nhân đôi chi phí, lịch trả góp thực tế. | P0 |
| FR-12 | Tiết kiệm, Tài sản & Net Worth | Quỹ thực vs quỹ ảo, giá trị tài sản theo lịch sử định giá (snapshot), lợi nhuận thực hiện/chưa thực hiện, Net Worth = Tài sản - Nợ. | P1 |
| FR-13 | Đối soát & Khóa kỳ | Đối soát với số dư thực tế, xử lý chênh lệch có lý do, khóa kỳ bảo vệ lịch sử, mở khóa có audit. | P1 |
| FR-14 | Báo cáo & Bất thường | Báo cáo thu/chi/dòng tiền/tài sản/so sánh kỳ, drill-down tới giao dịch nguồn, phát hiện bất thường thống kê. | P1 |
| FR-15 | Thông báo & Tự động hóa | Nhắc 22:00 nếu chưa xác nhận, nhắc hóa đơn/nợ 7/3/1/0 ngày, email riêng tư, Outbox + Delivery log chống gửi trùng. | P1 |
| FR-16 | Import, Export & Chứng từ | Import XLSX/CSV theo chunk + ghép chuyển khoản nội bộ + hoàn tác batch; Export đa sheet chống formula injection; bảo mật ảnh hóa đơn. | P2 |
| FR-17 | PWA & Backup/Restore | Manifest, Service Worker chỉ cache static assets, offline fallback, backup mã hóa AES + checksum, restore có đối chiếu Ledger. | P2 |

---

## 3. Yêu Cầu Phi Chức Năng (Non-Functional Requirements)

### 3.1. Độ chính xác & Toàn vẹn dữ liệu
- Sai số tài chính cho phép: `0 ₫`. Bất kỳ sai lệch `1 ₫` nào giữa Ledger, Projection và Báo cáo đều là lỗi mức Nghiêm trọng (Critical).
- Toàn bộ thao tác ghi sổ chạy trong `DB::transaction` với `InnoDB`, khóa bản ghi theo thứ tự `ledger_account_id` tăng dần.
- Chống ghi trùng bằng `idempotency_keys` (UUID v4 từ client) và khóa dòng phiên bản (`version`).

### 3.2. Hiệu năng
- Không N+1 queries (bắt buộc eager loading và kiểm tra trong môi trường test/dev).
- Phân trang server-side cho mọi danh sách lớn (giao dịch, audit logs, import rows).
- Quy mô kiểm thử mục tiêu: `100.000` giao dịch và `1.000.000` `journal_lines`.
- Tác vụ nặng (Import lớn, Export đa sheet, Backup, Email hàng loạt) chạy qua Laravel Queue.

### 3.3. Bảo mật & Quyền riêng tư
- HTTPS bắt buộc trên production, `APP_DEBUG=false`, Cookie `HttpOnly`, `Secure`, `SameSite=Lax`.
- Content Security Policy (CSP), `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`.
- Chống CSRF, XSS, SQL Injection, Mass Assignment, Path Traversal, Open Redirect, Spreadsheet Formula Injection (`=`, `+`, `-`, `@`, `\t`, `\r`).
- Không tracking bên thứ ba (Google Analytics, Pixel) trong khu vực tài chính.
- Chứng từ tài chính lưu trong `storage/app/public/protected/`, tuyệt đối không truy cập trực tiếp qua web server.

### 3.4. Khả năng sử dụng & Responsive
- Desktop Shell: Sidebar 210–230px (thu gọn 48–56px), Topbar 48–56px, bảng mật độ cao, drawer chi tiết bên phải.
- Mobile-first Experience: Bottom Navigation 5 nút với nút `+` trung tâm mở Quick Add; dùng bottom sheet & full-screen dialog; vùng chạm tối thiểu `44x44px`; hỗ trợ safe area iOS; kiểm thử từ `320px` đến `1920px` không tràn ngang.
- Hỗ trợ bàn phím, focus management và screen reader cơ bản (WCAG AA contrast).
