<?php

declare(strict_types=1);

namespace App\Enums;

enum DailyReviewStatus: string
{
    case NotReviewed = 'not_reviewed';
    case Confirmed = 'confirmed';
    case NoActivity = 'no_activity';
    case NeedsReview = 'needs_review';

    public function label(): string
    {
        return match ($this) {
            self::NotReviewed => 'Chưa Kiểm Tra',
            self::Confirmed => 'Đã Xác Nhận',
            self::NoActivity => 'Không Phát Sinh Giao Dịch',
            self::NeedsReview => 'Cần Kiểm Tra Lại',
        };
    }
}
