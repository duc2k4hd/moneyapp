# DEPLOYMENT — HƯỚNG DẪN TRIỂN KHAI PRODUCTION MONEY APP

---

## 1. Yêu Cầu Môi Trường Production (`https://moneyapp.id.vn`)

- **Web Server**: Nginx hoặc Apache kèm PHP-FPM `8.4+`
- **Database**: MySQL `8.4+` / `9.1+` hoặc MariaDB `10.11+` (bắt buộc engine `InnoDB`)
- **PHP Extensions bắt buộc**: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`
- **Process Manager**: Supervisor (chạy Queue Worker)
- **Cron**: System Cron chạy mỗi phút cho Laravel Scheduler
- **SSL/TLS**: Chứng chỉ HTTPS hợp lệ (Let's Encrypt / Cloudflare Full Strict)

---

## 2. Cấu Hình Môi Trường (`.env` Production Checklist)

```ini
APP_NAME="Money App"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://moneyapp.id.vn
APP_TIMEZONE=Asia/Ho_Chi_Minh
APP_LOCALE=vi
APP_FALLBACK_LOCALE=vi

MONEYAPP_SITE_TITLE="Quản Lý Chi Tiêu & Dòng Tiền Cá Nhân Thông Minh | Money App"
MONEYAPP_CURRENCY=VND

DB_CONNECTION=mysql
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
QUEUE_CONNECTION=database
CACHE_STORE=database
```

---

## 3. Quy Trình Build & Deploy

1. Cài đặt dependencies không bao gồm dev:
   - `composer install --no-dev --optimize-autoloader`
   - `npm ci && npm run build` (build output vào `public/assets/build/`)
2. Chạy migration an toàn (tuyệt đối không dùng `migrate:fresh` trên production):
   - `php artisan migrate --force`
3. Tạo symlink chọn lọc (không link `protected`):
   - `php artisan storage:link` (chỉ tạo các link chọn lọc đã cấu hình trong `config/filesystems.php`)
4. Tối ưu cache cấu hình/route/view:
   - `php artisan config:cache`
   - `php artisan route:cache`
   - `php artisan view:cache`
5. Khởi tạo tài khoản Admin duy nhất (chỉ lần đầu):
   - `php artisan moneyapp:create-admin`

---

## 4. Cron & Queue Supervisor

### Crontab
```text
* * * * * cd /var/www/moneyapp && php artisan schedule:run >> /dev/null 2>&1
```

### Supervisor (`/etc/supervisor/conf.d/moneyapp-worker.conf`)
```ini
[program:moneyapp-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/moneyapp/artisan queue:work database --sleep=3 --tries=3 --backoff=10,60,300 --max-time=3600
autostart=true
autorestart=true
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/moneyapp/storage/logs/worker.log
stopwaitsecs=30
```

---

## 5. Chính Sách Backup Ngoài Server (Off-site Backup)

- Bản backup tự động hàng ngày (lưu tại `storage/app/private/backups/`) bắt buộc được đồng bộ sang lưu trữ độc lập ngoài server chính (S3/R2/Backblaze B2 hoặc Google Drive mã hóa qua `rclone`), áp dụng retention: 7 bản ngày, 4 bản tuần, 12 bản tháng.
- Định kỳ hàng tháng kiểm tra khôi phục thử trên môi trường staging để xác minh checksum và toàn vẹn Ledger.
