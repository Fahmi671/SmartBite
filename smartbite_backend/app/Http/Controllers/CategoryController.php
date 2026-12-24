<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Support\Ids;
use Illuminate\Http\Request;

// Manages menu categories and ingredient categories. Both use the same pages; "type" says which one is open.
class CategoryController extends Controller
{
    // Shows the category list.
    public function index(Request $request)
    {
        $type = $request->query('type', 'menu') === 'inventory' ? 'inventory' : 'menu';
        $categoryType = $this->categoryType($type);

        $categories = Category::where('CategoryType', $categoryType)->orderBy('Category_ID')->get();

        return view('Category.ListCategory', [
            'categories' => $categories,
            'type' => $type,
            'isInventory' => $type === 'inventory',
            'heading' => $type === 'inventory' ? 'Ingredient Categories' : 'Menu Categories',
            'backUrl' => $type === 'inventory' ? '/inventory' : '/menu/items',
            'backLabel' => $type === 'inventory' ? 'Back to Inventory' : 'Back to Menu',
        ]);
    }

    // Shows the Add Category page.
    public function create(Request $request)
    {
        $type = $request->query('type', 'menu') === 'inventory' ? 'inventory' : 'menu';

        return view('Category.AddCategory', [
            'type' => $type,
            'isInventory' => $type === 'inventory',
            'heading' => $type === 'inventory' ? 'Add Ingredient Category' : 'Add Menu Category',
            'listUrl' => "/menu/categories?type={$type}",
            'placeholder' => $type === 'inventory' ? 'e.g., Vegetables, Meat' : 'e.g., Nasi Goreng, Bihun',
        ]);
    }

    // Saves a new category.
    public function store(Request $request)
    {
        $type = $request->input('type', 'menu') === 'inventory' ? 'inventory' : 'menu';
        $categoryType = $this->categoryType($type);

        $validated = $request->validate(['category_name' => 'required|string|max:50']);

        if ($this->nameTaken($categoryType, $validated['category_name'])) {
            return back()->withErrors(['category_name' => 'Category already exists'])->withInput();
        }

        Category::create([
            'Category_ID' => Ids::make('category_id_seq', 'CAT', 3),
            'CategoryType' => $categoryType,
            'CategoryName' => $validated['category_name'],
        ]);

        return redirect("/menu/categories?type={$type}")->with('success', 'Successfully Added');
    }

    // Shows the Edit Category page.
    public function edit(string $id)
    {
        $category = Category::findOrFail($id);
        $type = $category->CategoryType === 'Ingredient' ? 'inventory' : 'menu';

        return view('Category.EditCategory', [
            'category' => $category,
            'categoryName' => $category->CategoryName,
            'isInventory' => $type === 'inventory',
            'heading' => $type === 'inventory' ? 'Edit Ingredient Category' : 'Edit Menu Category',
            'listUrl' => "/menu/categories?type={$type}",
        ]);
    }

    // Saves the new category name.
    public function update(Request $request, string $id)
    {
        $category = Category::findOrFail($id);
        $type = $category->CategoryType === 'Ingredient' ? 'inventory' : 'menu';

        $validated = $request->validate(['category_name' => 'required|string|max:50']);

        if (
            strcasecmp($validated['category_name'], $category->CategoryName) !== 0
            && $this->nameTaken($category->CategoryType, $validated['category_name'])
        ) {
            return back()->withErrors(['category_name' => 'Category already exists'])->withInput();
        }

        $category->update(['CategoryName' => $validated['category_name']]);

        return redirect("/menu/categories?type={$type}")->with('success', 'Successfully Edited');
    }

    // Deletes a category, but only when no item uses it.
    public function destroy(string $id)
    {
        $category = Category::findOrFail($id);
        $type = $category->CategoryType === 'Ingredient' ? 'inventory' : 'menu';

        if ($category->menuItems()->exists() || $category->ingredients()->exists()) {
            return back()->withErrors(['category' => 'Cannot delete category, items are still assigned to it']);
        }

        $category->delete();

        return redirect("/menu/categories?type={$type}")->with('success', 'Successfully Deleted');
    }

    // Turns the type in the page address into the value saved in the database.
    private function categoryType(string $type): string
    {
        return $type === 'inventory' ? 'Ingredient' : 'MenuItem';
    }

    // Checks if the name is already used, ignoring capital letters.
    private function nameTaken(string $categoryType, string $name): bool
    {
        return Category::where('CategoryType', $categoryType)
            ->whereRaw('LOWER("CategoryName") = ?', [strtolower($name)])
            ->exists();
    }
}
