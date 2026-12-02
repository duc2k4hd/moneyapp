#!/usr/bin/env bash
set -euo pipefail

echo "==> 1. Cài đặt phụ thuộc production (Composer & NPM)"
composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build

echo "==> 2. Chạy database migrations (không phá hủy dữ liệu)"
php artisan migrate --force

echo "==> 3. Tối ưu cache cấu hình, route và view"
php artisan optimize

echo "==> 4. Khởi động lại Queue Worker"
php artisan queue:restart

echo "==> 5. Kiểm tra Production Readiness"
php artisan moneyapp:production-check

echo "==> Triển khai Money App hoàn tất!"
