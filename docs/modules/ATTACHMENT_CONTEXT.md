# ATTACHMENT_CONTEXT — MODULE HÌNH ẢNH, HÓA ĐƠN & CHỨNG TỪ

## 1. Mục tiêu
Cho phép người dùng chụp/upload ảnh hóa đơn và file PDF chứng từ gắn với giao dịch, công nợ, tài sản một cách an toàn tuyệt đối, không để lộ bất kỳ URL chứng từ tài chính nào ra mạng công khai.

## 2. Phạm vi
- Chụp ảnh từ camera mobile (`capture="environment"`), kéo thả, upload nhiều file (`JPEG`, `PNG`, `WEBP`, `PDF`), xem preview, tải xuống, xóa chứng từ.
- Gắn đa hình (polymorphic) với `Transaction`, `Debt`, `Bill`, `Asset`.
- Lưu trữ vật lý tại `storage/app/public/protected/{receipts,transactions,debts,assets,thumbnails,uploads}/`.
- Tùy chọn OCR gợi ý (đọc cửa hàng, ngày, tổng tiền) khi được phê duyệt, chỉ hiển thị gợi ý cho người dùng kiểm tra, không tự ý ghi sổ.

## 3. Business rules
- Thư mục `storage/app/public/protected/` **tuyệt đối không** có symlink ra `public/`.
- Chỉ phục vụ ảnh qua `ProtectedMediaController@show` đi qua middleware `auth`, `AttachmentPolicy` và kiểm tra Path Traversal.
- Kiểm tra MIME type thực tế bằng `finfo`, chặn `.svg`, `.html`, `.php`, file thực thi.
- Tự động tạo thumbnail an toàn và loại bỏ siêu dữ liệu EXIF nhạy cảm (tọa độ GPS) bằng GD khi xử lý ảnh chụp hóa đơn.
- Không gửi ảnh hóa đơn ra dịch vụ AI/OCR bên ngoài nếu chưa được người dùng cho phép rõ ràng.

## 4. Data model & Database relationships
- `attachments` (`user_id`, `attachable_type`, `attachable_id`, `disk = 'protected_media'`, `path`, `thumbnail_path`, `original_name`, `mime_type`, `size_bytes`, `sha256`, `ocr_payload`).

## 5. Routes, Controllers, Services, Actions, Events, Jobs, Listeners
- **Routes**: `POST /attachments`, `DELETE /attachments/{attachment}`, `GET /media/protected/{attachment}` (`media.protected`), `GET /media/protected/{attachment}/thumb` (`media.protected.thumb`).
- **Controllers**: `AttachmentController`, `ProtectedMediaController`.
- **Services**: `SecureImageUploadService` (validate MIME magic bytes, strip EXIF, tạo thumbnail, tính SHA-256).

## 6. Frontend components & Validation
- Components: `ui.file-dropzone`, `ui.lightbox-preview`.
- Validation: `mimes:jpg,jpeg,png,webp,pdf`, `max:10240` (10MB ảnh) / `15360` (15MB PDF).

## 7. Financial mappings & Công thức tính toán
- Không tác động trực tiếp vào Ledger.

## 8. Module phụ thuộc
- `AUTH`, `SECURITY`, `TRANSACTION`, `DEBT`, `BILL`, `ASSET`.

## 9. Edge cases & Test cases
- **Edge cases**: Truy cập trực tiếp URL ảnh khi chưa đăng nhập hoặc hết hạn session; đổi đuôi file `.php` hoặc `.svg` thành `.jpg`; tên file gốc chứa `../../etc/passwd`; tải file trên kết nối chập chờn.
- **Test cases**: `TC-SEC-01` (chặn truy cập URL chưa auth), `TC-SEC-02` (chặn file `.svg` và `.php` giả mạo `.jpg`), `TC-ATT-01` (strip EXIF thành công và xóa file vật lý khi xóa chứng từ chưa gắn khóa kỳ).

## 10. Trạng thái triển khai hiện tại
- **Đã hoàn thành**: Bảng `attachments`, model `Attachment`, `AttachmentService` (kiểm tra MIME & dung lượng, lưu `protected_media` có SHA-256), `AttachmentController` (xác thực + phân quyền chủ sở hữu + `nosniff`/`no-store`), `attachments/index.blade.php` và tests bảo mật.
- **Chưa hoàn thành**: Tự động tạo thumbnail & OCR hóa đơn (tùy chọn mở rộng sau).
- **Lỗi đã biết**: Chưa có.
