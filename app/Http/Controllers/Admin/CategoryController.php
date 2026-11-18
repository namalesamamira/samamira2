<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\CategoryTreeService;

// Thin: validate via FormRequest, delegate tree rules to CategoryTreeService.
class CategoryController extends Controller
{
    public function __construct(private CategoryTreeService $tree) {}

    public function index()
    {
        $categories = Category::orderBy('parent_id')->orderBy('sort_order')->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.form', [
            'category' => new Category,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(StoreCategoryRequest $request)
    {
        Category::create($request->validated());

        return redirect()->route('admin.categories.index')->with('status', 'Category created.');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', [
            'category' => $category,
            // Excludes self + descendants so a category can't be nested under its own branch.
            'categories' => Category::whereNotIn('id', $category->descendantIds())->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category)
    {
        $category->update($request->validated());

        return redirect()->route('admin.categories.index')->with('status', 'Category updated.');
    }

    public function destroy(Category $category)
    {
        $this->tree->delete($category);

        return redirect()->route('admin.categories.index')->with('status', 'Category deleted.');
    }
}
