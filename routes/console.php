<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

$tz = (string) config('moneyapp.timezone', 'Asia/Ho_Chi_Minh');

// 00:05 hằng ngày: sinh các giao dịch định kỳ đến hạn
Schedule::command('moneyapp:generate-recurring')
    ->dailyAt('00:05')
    ->timezone($tz)
    ->withoutOverlapping();

// 01:00 hằng ngày: dọn outbox quá hạn để không gửi email lỗi thời sau downtime
Schedule::command('moneyapp:reconcile-notifications')
    ->dailyAt('01:00')
    ->timezone($tz)
    ->withoutOverlapping();

// 02:30 hằng ngày: kiểm tra toàn vẹn sổ cái kép
Schedule::command('moneyapp:reconcile-ledger')
    ->dailyAt('02:30')
    ->timezone($tz)
    ->withoutOverlapping();

// 03:00 hằng ngày: tạo bản sao lưu mã hóa AES-256 kèm kiểm tra checksum
Schedule::command('moneyapp:backup')
    ->dailyAt('03:00')
    ->timezone($tz)
    ->withoutOverlapping();

// 22:00 hằng ngày: nhắc ghi chép chi tiêu cuối ngày & hóa đơn sắp đến hạn
Schedule::command('moneyapp:send-daily-expense-reminders')
    ->dailyAt('22:00')
    ->timezone($tz)
    ->withoutOverlapping();

// Quét mỗi 15 phút: tự động kiểm tra lịch đồng bộ Google Sheet (1 lần/ngày theo giờ Admin cài đặt; riêng cuối tháng chạy từ 22:00)
Schedule::command('moneyapp:sync-bank-sheets')
    ->everyFifteenMinutes()
    ->timezone($tz)
    ->withoutOverlapping();
