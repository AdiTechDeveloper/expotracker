<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EnquiryCategoryRequest;
use App\Models\EnquiryCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EnquiryCategoryController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', EnquiryCategory::class);

        return view('admin.categories.index', [
            'categories' => EnquiryCategory::query()->withCount('leads')->ordered()->get(),
        ]);
    }

    public function store(EnquiryCategoryRequest $request): RedirectResponse
    {
        $category = EnquiryCategory::query()->create([
            'name' => $request->validated('name'),
            'sort_order' => (int) $request->validated('sort_order', 0),
            'is_active' => true,
        ]);
        activity()->log('category.created', $category, ['name' => $category->name]);

        return back()->with('status', 'Category added.');
    }

    public function update(EnquiryCategoryRequest $request, EnquiryCategory $category): RedirectResponse
    {
        $category->update([
            'name' => $request->validated('name'),
            'sort_order' => (int) $request->validated('sort_order', 0),
            'is_active' => $request->boolean('is_active'),
        ]);
        activity()->log('category.updated', $category, ['name' => $category->name]);

        return back()->with('status', 'Category saved.');
    }

    public function destroy(EnquiryCategory $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        if ($category->leads()->exists()) {
            $category->update(['is_active' => false]);

            return back()->with('warning', 'This category is used by leads, so it was deactivated instead of deleted.');
        }

        $category->delete();
        activity()->log('category.deleted', null, ['name' => $category->name]);

        return back()->with('status', 'Category deleted.');
    }
}
