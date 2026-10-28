<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->query('type', 'menu') === 'inventory' ? 'inventory' : 'menu';
        $categoryType = $this->categoryType($type);

        $categories = Category::where('CategoryType', $categoryType)->orderBy('CategoryName')->get();

        return view('Category.ListCategory', [
            'categories' => $categories,
            'type' => $type,
            'isInventory' => $type === 'inventory',
            'heading' => $type === 'inventory' ? 'Ingredient Categories' : 'Menu Categories',
            'backUrl' => $type === 'inventory' ? '/inventory/listinventory' : '/menu/listmenuitem',
            'backLabel' => $type === 'inventory' ? 'Back to Inventory' : 'Back to Menu',
        ]);
    }

    public function create(Request $request)
    {
        $type = $request->query('type', 'menu') === 'inventory' ? 'inventory' : 'menu';

        return view('Category.AddCategory', [
            'type' => $type,
            'isInventory' => $type === 'inventory',
            'heading' => $type === 'inventory' ? 'Add Ingredient Category' : 'Add Menu Category',
            'listUrl' => "/menu/listcategory?type={$type}",
            'placeholder' => $type === 'inventory' ? 'e.g., Vegetables, Meat' : 'e.g., Nasi Goreng, Bihun',
        ]);
    }

    public function store(Request $request)
    {
        $type = $request->input('type', 'menu') === 'inventory' ? 'inventory' : 'menu';
        $categoryType = $this->categoryType($type);

        $validated = $request->validate(['category_name' => 'required|string|max:50']);

        if ($this->nameTaken($categoryType, $validated['category_name'])) {
            return back()->withErrors(['category_name' => 'Category already exists'])->withInput();
        }

        Category::create([
            'Category_ID' => $this->nextCategoryId(),
            'CategoryType' => $categoryType,
            'CategoryName' => $validated['category_name'],
        ]);

        return redirect("/menu/listcategory?type={$type}")->with('success', 'Successfully Added');
    }

    public function edit(string $id)
    {
        $category = Category::findOrFail($id);
        $type = $category->CategoryType === 'Ingredient' ? 'inventory' : 'menu';

        return view('Category.EditCategory', [
            'category' => $category,
            'categoryName' => $category->CategoryName,
            'isInventory' => $type === 'inventory',
            'heading' => $type === 'inventory' ? 'Edit Ingredient Category' : 'Edit Menu Category',
            'listUrl' => "/menu/listcategory?type={$type}",
        ]);
    }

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

        return redirect("/menu/listcategory?type={$type}")->with('success', 'Successfully Edited');
    }

    public function destroy(string $id)
    {
        $category = Category::findOrFail($id);
        $type = $category->CategoryType === 'Ingredient' ? 'inventory' : 'menu';

        if ($category->menuItems()->exists() || $category->ingredients()->exists()) {
            return back()->withErrors(['category' => 'Cannot delete category, items are still assigned to it']);
        }

        $category->delete();

        return redirect("/menu/listcategory?type={$type}")->with('success', 'Successfully Deleted');
    }

    private function categoryType(string $type): string
    {
        return $type === 'inventory' ? 'Ingredient' : 'MenuItem';
    }

    private function nameTaken(string $categoryType, string $name): bool
    {
        return Category::where('CategoryType', $categoryType)
            ->whereRaw('LOWER("CategoryName") = ?', [strtolower($name)])
            ->exists();
    }

    private function nextCategoryId(): string
    {
        $number = DB::table('Category')
            ->whereRaw('"Category_ID" ~ ?', ['^CAT[0-9]+$'])
            ->selectRaw(
                'MAX(CAST(SUBSTRING("Category_ID" FROM 4) AS INTEGER)) AS max_id'
            )
            ->value('max_id');

        $nextNumber = ($number ?? 0) + 1;

        return 'CAT' . str_pad(
            (string) $nextNumber,
            3,
            '0',
            STR_PAD_LEFT
        );
    }
}
