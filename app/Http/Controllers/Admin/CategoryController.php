<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories', [
            'categories' => Category::orderBy('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:categories,name'],
        ], [
            'name.unique' => 'That category already exists.',
        ], ['name' => 'category name']);

        $category = Category::create([
            'name'         => trim($data['name']),
            'weekly_limit' => config('estudyantipid.default_category_limit'),
            'is_savings'   => false,
        ]);

        ActivityLog::record("Category “{$category->name}” added");

        return redirect()->route('admin.categories');
    }

    public function edit(Category $category)
    {
        return view('admin.category-edit', ['category' => $category]);
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:50', Rule::unique('categories', 'name')->ignore($category->id)],
            'weekly_limit' => ['required', 'numeric', 'min:0', 'max:1000000'],
        ], [
            'name.unique' => 'That category already exists.',
        ], [
            'name'         => 'category name',
            'weekly_limit' => 'weekly limit',
        ]);

        $old = $category->name;
        $new = trim($data['name']);

        DB::transaction(function () use ($category, $old, $new, $data) {
            // Students' past expenses keep matching the category after a rename.
            if ($old !== $new) {
                Expense::where('category', $old)->update(['category' => $new]);
            }

            $category->update(['name' => $new, 'weekly_limit' => $data['weekly_limit']]);
        });

        ActivityLog::record(
            $old !== $new
                ? "Category “{$old}” renamed to “{$new}”"
                : "Category “{$new}” limit updated"
        );

        return redirect()->route('admin.categories');
    }

    public function destroy(Category $category)
    {
        // Past expenses keep their category name; the category just stops being offered.
        $category->delete();

        ActivityLog::record("Category “{$category->name}” removed");

        return redirect()->route('admin.categories');
    }
}
