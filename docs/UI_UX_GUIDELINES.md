# UI_UX_GUIDELINES — HƯỚNG DẪN TRẢI NGHIỆM DESKTOP & MOBILE

---

## 1. Bố Cục Desktop (Application Shell)

- **Topbar (`52px`)**:
  - Bên trái: Nút thu gọn sidebar, Breadcrumb / Tiêu đề trang hiện tại, Bộ chọn kỳ nhanh nếu phù hợp.
  - Bên phải: Thanh tìm kiếm nhanh (`Ctrl+K`), nút `+ Nhập nhanh`, nút `Privacy Mode` (biểu tượng con mắt), Trung tâm thông báo, Menu tài khoản Admin.
- **Sidebar (`224px` mở / `52px` thu gọn)**:
  Chia thành 5 nhóm menu có thể đóng/mở gọn gàng:
  1. **Tổng Quan**: Tổng Quan, Hôm Nay, Giao Dịch, Ví Tiền, Dòng Tiền.
  2. **Kế Hoạch**: Ngân Sách, Kế Hoạch Tài Chính, Lịch Tài Chính, Hóa Đơn, Giao Dịch Định Kỳ.
  3. **Tài Sản & Công Nợ**: Tiết Kiệm, Mục Tiêu Tài Chính, Công Nợ, Thẻ Tín Dụng, Trả Góp, Tài Sản, Đầu Tư.
  4. **Phân Tích**: Báo Cáo, Giá Trị Tài Sản Ròng, Dự Báo Dòng Tiền, Đối Soát.
  5. **Hệ Thống**: Thông Báo, Import & Export, Lịch Sử Hoạt Động, Cài Đặt.
- **Main Content**:
  - Tận dụng tối đa chiều rộng màn hình (`max-width: 100%` hoặc container rộng linh hoạt).
  - Bộ lọc inline trên thanh công cụ khi đủ chỗ; bộ lọc nâng cao mở trong Drawer.
  - Bảng dữ liệu có `sticky` header, phân trang server-side, hỗ trợ Compact / Comfortable Mode.
  - Khi nhấn vào một dòng giao dịch -> mở **Right Detail Drawer** (không ép chuyển trang trừ khi bấm mở toàn màn hình/sửa nâng cao).

---

## 2. Trải Nghiệm Mobile (Native-like Mobile Web & PWA)

- **Ẩn hoàn toàn Sidebar desktop** trên màn hình `< 1024px`.
- **Bottom Navigation (5 mục cố định)**:
  1. `Tổng Quan`
  2. `Giao Dịch`
  3. **`+ Thêm`** (nút nổi trung tâm kích thước lớn dễ chạm -> mở Menu Quick Add: Khoản Chi, Khoản Thu, Chuyển Tiền, Các Loại Khác)
  4. `Báo Cáo`
  5. `Thêm Nữa` (mở Bottom Sheet/Menu điều hướng đầy đủ các module khác)
- **Màn hình Nhập Chi Tiêu Nhanh (Quick Add Mobile)**:
  - Thiết kế 3–5 thao tác: (1) Gõ số tiền trên bàn phím số tích hợp lớn (`1-9`, `000`, `0`, xóa lùi + nút phép tính nhanh `+ - × ÷`) -> (2) Chọn Ví -> (3) Chạm ô Danh mục dạng lưới icon 2×3/3×3 -> (4) Lưu Giao Dịch (hoặc Lưu & Thêm Tiếp).
  - Tùy chọn nâng cao (ngày giờ khác, ghi chú, hóa đơn, tag, phí, chia danh mục) thu gọn mặc định trong accordion `"Tùy Chọn Nâng Cao"`.
- **Quy tắc chống lãng phí diện tích mobile**:
  - Chuyển bảng nhiều cột thành danh sách thẻ giao dịch nhóm theo từng ngày (`Hôm nay`, `Hôm qua`, `01/12/2026`) với số tiền nổi bật bên phải.
  - Không lồng card trong card.
  - Dùng Bottom Sheet cho chọn ví, chọn danh mục, lọc dữ liệu; Full-screen Dialog cho form phức tạp (Split Transaction, Tạo công nợ, Đối soát).
  - Bắt buộc xử lý `env(safe-area-inset-bottom)` trên iOS và đảm bảo padding đáy đủ lớn để Bottom Navigation không che nút Lưu hoặc dòng cuối danh sách.

---

## 3. Quy Tắc Biểu Đồ & Tương Tác Dữ Liệu

- **Biểu đồ tương tác thật (Drill-down)**: Nhấn vào lát cắt Donut "Ăn uống" hoặc cột chi tiêu tháng 11 phải điều hướng/mở danh sách đúng các giao dịch cấu thành con số đó.
- **Cảnh báo dự báo dòng tiền**: Đường dự báo dùng nét đứt, đổi sang màu đỏ (`#DC2626`) tại các điểm số dư dự kiến âm kèm hộp cảnh báo rõ ràng *"Dự báo dựa trên dữ liệu dự kiến, không phải số liệu thực tế"*.
- **Không tải dư thừa**: Chỉ load `Chart.js` tại các route có biểu đồ.

---

## 4. Quy Tắc Title, Metadata & Kiểm Thử Responsive

- Định dạng `<title>`: `<Tên Trang Viết Hoa Chữ Cái Đầu Từng Từ> | Money App` (VD: `Tổng Quan Tài Chính | Money App`).
- Trang chủ/Dashboard: `Quản Lý Chi Tiêu & Dòng Tiền Cá Nhân Thông Minh | Money App` (hoặc `Tổng Quan Tài Chính | Money App`).
- Kiểm thử không tràn ngang (`overflow-x: hidden` ngoài ý muốn không được che lỗi layout) trên tất cả 10 độ phân giải chuẩn: `320px`, `360px`, `375px`, `390px`, `414px`, `768px`, `1024px`, `1280px`, `1440px`, `1920px`.
