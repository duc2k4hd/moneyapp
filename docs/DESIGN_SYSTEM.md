# DESIGN_SYSTEM — HỆ THỐNG THIẾT KẾ MONEY APP

---

## 1. Triết Lý Thị Giác

- **Chuyên nghiệp, Sạch sẽ, Mật độ thông tin tối ưu**: Giống một ứng dụng quản trị tài chính cá nhân thực thụ, không làm màu kiểu AI demo.
- **Mặc định Light Mode**: Nền trắng tinh khiết, bề mặt phụ xám rất nhạt, đường viền mảnh rõ ràng, bóng đổ tối thiểu.
- **Cấm tuyệt đối**: Gradient trang trí vô nghĩa, Glassmorphism, Card khổng lồ, Hero section trong màn hình quản trị, Bo góc quá lớn (`> 8px` cho thẻ/bảng chính), Shadow đậm, Animation làm chậm thao tác nhập liệu.

---

## 2. Design Tokens (CSS Custom Properties)

```css
:root {
    /* Colors */
    --color-background: #FFFFFF;
    --color-surface: #F8FAFC;
    --color-surface-hover: #F1F5F9;
    --color-text: #0F172A;
    --color-text-secondary: #64748B;
    --color-text-muted: #94A3B8;
    --color-primary: #2563EB;
    --color-primary-hover: #1D4ED8;
    --color-primary-light: #3B82F6;
    --color-accent: #38BDF8;
    --color-border: #E2E8F0;
    --color-success: #16A34A;
    --color-warning: #D97706;
    --color-danger: #DC2626;

    /* Typography */
    --font-sans: 'Be Vietnam Pro', 'Inter', ui-sans-serif, system-ui, sans-serif;
    --font-numeric: 'Be Vietnam Pro', 'Inter', monospace;

    /* Radius */
    --radius-sm: 4px;
    --radius-md: 6px;
    --radius-lg: 8px;

    /* Layout Dimensions */
    --topbar-height: 52px;
    --sidebar-width: 224px;
    --sidebar-collapsed-width: 52px;
    --bottom-nav-height: 60px;
}
```

### Quy tắc màu sắc ngữ nghĩa tài chính (luôn đi kèm ký hiệu `+/-` hoặc icon/nhãn)
- **Thu nhập (`income`)**: `#16A34A` (`--color-success`), dấu `+`
- **Chi tiêu (`expense`)**: `#DC2626` (`--color-danger`), dấu `−`
- **Chuyển nội bộ (`transfer`)**: `#2563EB` (`--color-primary`), biểu tượng `⇄`
- **Công nợ đến hạn**: `#D97706` (`--color-warning`)
- **Công nợ quá hạn / Vượt ngân sách**: `#DC2626` (`--color-danger`)
- **Dữ liệu dự kiến (`pending` / `forecast`)**: `#64748B` hoặc `#38BDF8` kèm nét đứt và nhãn `"Dự kiến"`
- **Số liệu thông thường / Tổng số dư**: `#0F172A`

---

## 3. Typography & Hiển Thị Số Tiền

- **Font**: Self-hosted `Be Vietnam Pro` (mặc định hỗ trợ hoàn hảo dấu tiếng Việt) và `Inter` đặt tại `public/assets/fonts/`.
- **Cỡ chữ chuẩn**:
  - Desktop body: `13px`–`14px`
  - Mobile body: `14px`–`16px`
  - Tiêu đề trang (`h1`): `18px`–`22px` (font-weight `600`)
  - Tổng số dư nổi bật: `24px`–`32px` (font-weight `700`)
  - Tiêu đề section: `14px`–`16px` (font-weight `600`)
  - Metadata / phụ chú: `11px`–`13px` (`--color-text-secondary`)
- **Quy tắc số tiền bắt buộc**:
  - Luôn bật `font-variant-numeric: tabular-nums;` cho mọi con số tiền, ngày tháng, tỷ lệ phần trăm.
  - Cột số tiền trong mọi bảng **bắt buộc căn phải (`text-right`)**.
  - Định dạng chuẩn Việt Nam: `1.000.000 ₫` (dấu chấm phân cách hàng nghìn, khoảng trắng không ngắt + ký hiệu `₫`).
  - Hỗ trợ **Privacy Mode**: Khi bật, mọi `<x-amount-display>` hiển thị `•••••••• ₫` (không rò rỉ độ dài số dư), vẫn giữ nguyên cấu trúc bảng và bố cục.

---

## 4. Spacing & Mật Độ Giao Diện

- Padding trong card/panel: `8px`–`12px` (Compact mode) hoặc `12px`–`16px` (Comfortable mode).
- Gap giữa các phần tử: `4px`–`16px`.
- Chiều cao dòng giao dịch trên Desktop: `36px`–`48px`.
- Vùng chạm trên Mobile (`touch target`): Tối thiểu `44px × 44px` cho nút bấm, bàn phím số Quick Add, item danh mục, nút Bottom Navigation.

---

## 5. Thư Viện Component Dùng Chung (`resources/views/components/`)

Mỗi component bắt buộc hỗ trợ đầy đủ các trạng thái (`default`, `hover`, `active`, `focus-visible`, `disabled`, `loading`, `error`):
- `ui.button`, `ui.icon-button`
- `finance.currency-input`, `ui.number-input`, `finance.amount-display`, `finance.balance-privacy-toggle`
- `ui.date-picker`, `ui.date-range-picker`, `ui.time-picker`
- `finance.account-selector`, `finance.category-selector`, `finance.transaction-type-selector`
- `finance.transaction-row`, `finance.transaction-detail-drawer`, `finance.transaction-quick-create`
- `finance.budget-progress`, `finance.account-balance-card`, `finance.financial-summary-strip`
- `ui.chart` (lazy load Chart.js chỉ ở trang cần biểu đồ)
- `ui.filter-panel`, `ui.dropdown`, `ui.context-menu`
- `ui.modal`, `ui.drawer`, `ui.bottom-sheet`, `ui.fullscreen-dialog`, `ui.confirmation-dialog`
- `ui.tabs`, `ui.toast`, `ui.tooltip`, `ui.skeleton`, `ui.empty-state`, `ui.error-state`, `ui.pagination`, `ui.data-table`

*Không bao giờ dùng `window.alert()` hay `window.confirm()` mặc định của trình duyệt.*
