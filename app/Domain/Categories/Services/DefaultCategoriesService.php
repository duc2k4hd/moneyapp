<?php

declare(strict_types=1);

namespace App\Domain\Categories\Services;

use App\Enums\CategoryType;
use App\Enums\ExpenseNature;
use App\Enums\LedgerAccountType;
use App\Models\Category;
use App\Models\LedgerAccount;

/**
 * Khởi tạo bộ danh mục Thu/Chi chuẩn Việt Nam cho người dùng mới.
 */
final class DefaultCategoriesService
{
    public function ensureSeededForUser(int $userId): void
    {
        if (Category::query()->where('user_id', $userId)->exists()) {
            return;
        }

        $expenseGroups = [
            ['name' => 'Ăn Uống', 'icon' => 'utensils', 'color' => '#EF4444', 'pinned' => true, 'nature' => ExpenseNature::Essential, 'children' => ['Ăn sáng', 'Ăn trưa', 'Ăn tối', 'Cà phê', 'Đồ uống', 'Đi chợ']],
            ['name' => 'Di Chuyển', 'icon' => 'car', 'color' => '#F59E0B', 'pinned' => true, 'nature' => ExpenseNature::Essential, 'children' => ['Xăng xe', 'Gửi xe', 'Taxi', 'Bảo dưỡng xe', 'Phương tiện công cộng']],
            ['name' => 'Nhà Ở', 'icon' => 'home', 'color' => '#2563EB', 'pinned' => true, 'nature' => ExpenseNature::Fixed, 'children' => ['Tiền thuê nhà', 'Tiền điện', 'Tiền nước', 'Internet', 'Đồ dùng gia đình']],
            ['name' => 'Mua Sắm', 'icon' => 'shopping-bag', 'color' => '#8B5CF6', 'pinned' => true, 'nature' => ExpenseNature::Discretionary, 'children' => ['Quần áo', 'Đồ điện tử', 'Mỹ phẩm', 'Đồ dùng cá nhân']],
            ['name' => 'Sức Khỏe', 'icon' => 'heart-pulse', 'color' => '#10B981', 'pinned' => true, 'nature' => ExpenseNature::Essential, 'children' => ['Khám bệnh', 'Thuốc', 'Chăm sóc sức khỏe', 'Thể thao']],
            ['name' => 'Giáo Dục', 'icon' => 'book-open', 'color' => '#0EA5E9', 'pinned' => false, 'nature' => ExpenseNature::Variable, 'children' => ['Học phí', 'Khóa học', 'Sách']],
            ['name' => 'Giải Trí', 'icon' => 'gamepad-2', 'color' => '#EC4899', 'pinned' => false, 'nature' => ExpenseNature::Discretionary, 'children' => []],
            ['name' => 'Du Lịch', 'icon' => 'plane', 'color' => '#06B6D4', 'pinned' => false, 'nature' => ExpenseNature::Discretionary, 'children' => []],
            ['name' => 'Gia Đình', 'icon' => 'users', 'color' => '#F97316', 'pinned' => false, 'nature' => ExpenseNature::Essential, 'children' => []],
            ['name' => 'Quà Tặng', 'icon' => 'gift', 'color' => '#E11D48', 'pinned' => false, 'nature' => ExpenseNature::Discretionary, 'children' => []],
            ['name' => 'Dịch Vụ Định Kỳ', 'icon' => 'repeat', 'color' => '#6366F1', 'pinned' => false, 'nature' => ExpenseNature::Fixed, 'children' => []],
            ['name' => 'Chi Phí Công Việc', 'icon' => 'briefcase', 'color' => '#475569', 'pinned' => false, 'nature' => ExpenseNature::Variable, 'children' => []],
            ['name' => 'Phí Ngân Hàng', 'icon' => 'landmark', 'color' => '#64748B', 'pinned' => false, 'nature' => ExpenseNature::Variable, 'children' => []],
            ['name' => 'Lãi Vay', 'icon' => 'percent', 'color' => '#DC2626', 'pinned' => false, 'nature' => ExpenseNature::Fixed, 'children' => []],
            ['name' => 'Chi Phí Khác', 'icon' => 'more-horizontal', 'color' => '#94A3B8', 'pinned' => true, 'nature' => ExpenseNature::Variable, 'children' => []],
        ];

        $sort = 1;
        foreach ($expenseGroups as $group) {
            $parent = $this->createCategoryWithLedger(
                userId: $userId,
                name: $group['name'],
                type: CategoryType::Expense,
                parentId: null,
                nature: $group['nature'],
                icon: $group['icon'],
                color: $group['color'],
                isPinned: $group['pinned'],
                sortOrder: $sort++,
            );

            foreach ($group['children'] as $childName) {
                $this->createCategoryWithLedger(
                    userId: $userId,
                    name: $childName,
                    type: CategoryType::Expense,
                    parentId: $parent->id,
                    nature: $group['nature'],
                    icon: $group['icon'],
                    color: $group['color'],
                    isPinned: false,
                    sortOrder: $sort++,
                );
            }
        }

        $incomeItems = [
            ['name' => 'Tiền Lương', 'icon' => 'banknote', 'color' => '#16A34A', 'pinned' => true],
            ['name' => 'Thưởng', 'icon' => 'award', 'color' => '#22C55E', 'pinned' => true],
            ['name' => 'Làm Thêm', 'icon' => 'clock', 'color' => '#10B981', 'pinned' => false],
            ['name' => 'Freelance', 'icon' => 'laptop', 'color' => '#059669', 'pinned' => true],
            ['name' => 'Kinh Doanh', 'icon' => 'store', 'color' => '#0D9488', 'pinned' => false],
            ['name' => 'Tiền Lãi', 'icon' => 'trending-up', 'color' => '#0EA5E9', 'pinned' => false],
            ['name' => 'Cổ Tức', 'icon' => 'pie-chart', 'color' => '#2563EB', 'pinned' => false],
            ['name' => 'Quà Tặng', 'icon' => 'gift', 'color' => '#16A34A', 'pinned' => false],
            ['name' => 'Thu Nhập Khác', 'icon' => 'plus-circle', 'color' => '#64748B', 'pinned' => false],
        ];

        $inSort = 1;
        foreach ($incomeItems as $item) {
            $this->createCategoryWithLedger(
                userId: $userId,
                name: $item['name'],
                type: CategoryType::Income,
                parentId: null,
                nature: null,
                icon: $item['icon'],
                color: $item['color'],
                isPinned: $item['pinned'],
                sortOrder: $inSort++,
            );
        }
    }

    public function createCategoryWithLedger(
        int $userId,
        string $name,
        CategoryType $type,
        ?int $parentId = null,
        ?ExpenseNature $nature = null,
        string $icon = 'tag',
        string $color = '#64748B',
        bool $isPinned = false,
        int $sortOrder = 0,
    ): Category {
        $ledgerType = $type === CategoryType::Income ? LedgerAccountType::Income : LedgerAccountType::Expense;

        $ledgerAccount = LedgerAccount::create([
            'user_id' => $userId,
            'code' => null,
            'name' => $name,
            'type' => $ledgerType,
            'is_system' => false,
            'is_active' => true,
        ]);

        return Category::create([
            'user_id' => $userId,
            'parent_id' => $parentId,
            'ledger_account_id' => $ledgerAccount->id,
            'name' => $name,
            'type' => $type,
            'expense_nature' => $nature,
            'icon' => $icon,
            'color' => $color,
            'is_pinned' => $isPinned,
            'is_archived' => false,
            'sort_order' => $sortOrder,
        ]);
    }
}
