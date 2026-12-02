<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Categories\Actions\ManageCategoryAction;
use App\Domain\Categories\Services\DefaultCategoriesService;
use App\Enums\CategoryType;
use App\Exceptions\FinancialInvariantException;
use App\Models\Category;
use App\Models\User;
use App\Services\PageTitleHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request, DefaultCategoriesService $seeder): View
    {
        /** @var User $user */
        $user = $request->user();
        $seeder->ensureSeededForUser($user->id);

        $categories = Category::query()
            ->with('children')
            ->where('user_id', $user->id)
            ->whereNull('parent_id')
            ->where('is_archived', false)
            ->orderBy('type')
            ->orderBy('sort_order')
            ->get();

        $allActive = Category::query()
            ->where('user_id', $user->id)
            ->where('is_archived', false)
            ->orderBy('name')
            ->get();

        return view('categories.index', [
            'pageTitle' => PageTitleHelper::format('Danh Mục Thu Chi'),
            'expenseCategories' => $categories->where('type', CategoryType::Expense),
            'incomeCategories' => $categories->where('type', CategoryType::Income),
            'allActive' => $allActive,
        ]);
    }

    public function store(Request $request, ManageCategoryAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::enum(CategoryType::class)],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'color' => ['nullable', 'string', 'max:20'],
            'is_pinned' => ['boolean'],
        ]);

        try {
            $action->create((int) $request->user()?->id, [
                ...$validated,
                'is_pinned' => $request->boolean('is_pinned'),
            ]);
        } catch (FinancialInvariantException $e) {
            return back()->withInput()->withErrors(['name' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã thêm danh mục mới.');
    }

    public function update(Request $request, Category $category, ManageCategoryAction $action): RedirectResponse
    {
        Gate::authorize('update', $category);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'is_pinned' => ['boolean'],
        ]);

        try {
            $action->update($category, [
                ...$validated,
                'is_pinned' => $request->boolean('is_pinned'),
            ]);
        } catch (FinancialInvariantException $e) {
            return back()->withErrors(['name' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã cập nhật danh mục.');
    }

    public function merge(Request $request, Category $category, ManageCategoryAction $action): RedirectResponse
    {
        Gate::authorize('update', $category);

        $validated = $request->validate([
            'target_category_id' => ['required', 'integer', 'exists:categories,id'],
        ]);

        $target = Category::where('user_id', $request->user()?->id)->findOrFail((int) $validated['target_category_id']);

        try {
            $action->merge($category, $target);
        } catch (FinancialInvariantException $e) {
            return back()->withErrors(['merge' => $e->getMessage()]);
        }

        return back()->with('status', "Đã gộp danh mục {$category->name} vào {$target->name}.");
    }
}
