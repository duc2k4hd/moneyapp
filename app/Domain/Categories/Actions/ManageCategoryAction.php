<?php

declare(strict_types=1);

namespace App\Domain\Categories\Actions;

use App\Domain\Categories\Services\DefaultCategoriesService;
use App\Enums\CategoryType;
use App\Enums\ExpenseNature;
use App\Exceptions\FinancialInvariantException;
use App\Models\Category;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

final class ManageCategoryAction
{
    public function __construct(
        private readonly DefaultCategoriesService $categoryFactory,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(int $userId, array $data): Category
    {
        $type = $data['type'] instanceof CategoryType ? $data['type'] : CategoryType::from((string) $data['type']);
        $parentId = ! empty($data['parent_id']) ? (int) $data['parent_id'] : null;

        if ($parentId !== null) {
            $parent = Category::where('user_id', $userId)->findOrFail($parentId);
            if ($parent->type !== $type) {
                throw new FinancialInvariantException('Danh mục con phải cùng loại Thu/Chi với danh mục cha.');
            }
        }

        $nature = ! empty($data['expense_nature'])
            ? ExpenseNature::from((string) $data['expense_nature'])
            : null;

        $category = $this->categoryFactory->createCategoryWithLedger(
            userId: $userId,
            name: (string) $data['name'],
            type: $type,
            parentId: $parentId,
            nature: $nature,
            icon: (string) ($data['icon'] ?? 'tag'),
            color: (string) ($data['color'] ?? '#64748B'),
            isPinned: (bool) ($data['is_pinned'] ?? false),
            sortOrder: (int) ($data['sort_order'] ?? 0),
        );

        AuditLogger::recordForModel($userId, $category, 'category.created', null, ['name' => $category->name]);

        return $category;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Category $category, array $data): Category
    {
        $newParentId = ! empty($data['parent_id']) ? (int) $data['parent_id'] : null;

        if ($newParentId !== null) {
            $this->assertNoHierarchyLoop($category, $newParentId);
        }

        $old = $category->only(['name', 'parent_id', 'is_pinned', 'is_archived']);

        $category->update([
            'name' => (string) $data['name'],
            'parent_id' => $newParentId,
            'icon' => (string) ($data['icon'] ?? $category->icon),
            'color' => (string) ($data['color'] ?? $category->color),
            'is_pinned' => (bool) ($data['is_pinned'] ?? $category->is_pinned),
            'is_archived' => (bool) ($data['is_archived'] ?? $category->is_archived),
        ]);

        $category->ledgerAccount()->update(['name' => $category->name]);

        AuditLogger::recordForModel($category->user_id, $category, 'category.updated', $old, $category->only(array_keys($old)));

        return $category;
    }

    public function merge(Category $source, Category $target): void
    {
        if ($source->id === $target->id) {
            throw new FinancialInvariantException('Không thể gộp danh mục vào chính nó.');
        }

        if ($source->user_id !== $target->user_id || $source->type !== $target->type) {
            throw new FinancialInvariantException('Chỉ có thể gộp hai danh mục cùng loại Thu/Chi.');
        }

        DB::transaction(function () use ($source, $target): void {
            $source->transactions()->update(['category_id' => $target->id]);
            $source->splits()->update(['category_id' => $target->id]);
            Category::where('parent_id', $source->id)->update(['parent_id' => $target->id]);

            $source->update([
                'is_archived' => true,
                'merged_into_id' => $target->id,
            ]);

            AuditLogger::recordForModel($source->user_id, $source, 'category.merged', null, [
                'source_id' => $source->id,
                'target_id' => $target->id,
                'target_name' => $target->name,
            ]);
        });
    }

    private function assertNoHierarchyLoop(Category $category, int $newParentId): void
    {
        if ($newParentId === $category->id) {
            throw new FinancialInvariantException('Danh mục không thể là cha của chính nó.');
        }

        $cursorId = $newParentId;
        $visited = [$category->id];

        while ($cursorId !== null) {
            if (in_array($cursorId, $visited, true)) {
                throw new FinancialInvariantException('Phát hiện vòng lặp danh mục cha-con không hợp lệ.');
            }
            $visited[] = $cursorId;

            $parent = Category::where('user_id', $category->user_id)->find($cursorId);
            if ($parent === null) {
                throw new FinancialInvariantException('Danh mục cha không tồn tại.');
            }

            if ($parent->type !== $category->type) {
                throw new FinancialInvariantException('Danh mục cha phải cùng loại Thu/Chi.');
            }

            $cursorId = $parent->parent_id;
        }
    }
}
