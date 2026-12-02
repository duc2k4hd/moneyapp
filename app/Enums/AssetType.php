<?php

declare(strict_types=1);

namespace App\Enums;

enum AssetType: string
{
    case RealEstate = 'real_estate';
    case Gold = 'gold';
    case Vehicle = 'vehicle';
    case Valuable = 'valuable';
    case Stock = 'stock';
    case Fund = 'fund';
    case Crypto = 'crypto';
    case Bond = 'bond';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::RealEstate => 'Bất động sản',
            self::Gold => 'Vàng & Kim loại quý',
            self::Vehicle => 'Phương tiện',
            self::Valuable => 'Tài sản giá trị cao',
            self::Stock => 'Cổ phiếu',
            self::Fund => 'Chứng chỉ quỹ',
            self::Crypto => 'Tài sản số',
            self::Bond => 'Trái phiếu',
            self::Other => 'Tài sản khác',
        };
    }
}
