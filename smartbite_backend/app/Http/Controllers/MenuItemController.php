<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\MenuItemModifier;
use App\Models\Modifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MenuItemController extends Controller
{
    public function index()
    {
        $menuItems = MenuItem::with('category')->orderBy('ItemName')->get();

        return view('Menu.ListMenuItem', compact('menuItems'));
    }

    public function create()
    {
        $categories = Category::where('CategoryType', 'MenuItem')->orderBy('CategoryName')->get();
        $modifiers = Modifier::orderBy('ModifierName')->get();

        return view('Menu.AddMenuItem', compact('categories', 'modifiers'));
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        if ($this->nameTaken($validated['item_name'])) {
            return back()->withErrors(['item_name' => 'Item already exists'])->withInput();
        }

        $menuItemId = $this->nextMenuItemId();

        MenuItem::create([
            'MenuItem_ID' => $menuItemId,
            'Manager_User_ID' => Auth::id(),
            'Category_ID' => $validated['category_id'],
            'ItemName' => $validated['item_name'],
            'Price' => $validated['price'],
            'IsAvailable' => true,
        ]);

        $this->syncModifiers($menuItemId, $validated['modifier_ids']);

        return redirect('/menu/listmenuitem')->with('success', 'Successfully Added');
    }

    public function show(string $id)
    {
        $menuItem = MenuItem::with(['category', 'modifiers'])->findOrFail($id);

        return view('Menu.ViewMenuItem', compact('menuItem'));
    }

    public function edit(string $id)
    {
        $menuItem = MenuItem::with('modifiers')->findOrFail($id);
        $categories = Category::where('CategoryType', 'MenuItem')->orderBy('CategoryName')->get();
        $modifiers = Modifier::orderBy('ModifierName')->get();
        $assignedModifierIds = $menuItem->modifiers->pluck('Modifier_ID')->all();

        return view('Menu.EditMenuItem', compact('menuItem', 'categories', 'modifiers', 'assignedModifierIds'));
    }

    public function update(Request $request, string $id)
    {
        $menuItem = MenuItem::findOrFail($id);
        $validated = $this->validated($request);

        if (
            strcasecmp($validated['item_name'], $menuItem->ItemName) !== 0
            && $this->nameTaken($validated['item_name'])
        ) {
            return back()->withErrors(['item_name' => 'Item already exists'])->withInput();
        }

        $menuItem->update([
            'Category_ID' => $validated['category_id'],
            'ItemName' => $validated['item_name'],
            'Price' => $validated['price'],
            'IsAvailable' => $request->boolean('is_available'),
        ]);

        $this->syncModifiers($id, $validated['modifier_ids']);

        return redirect('/menu/viewmenuitem/'.$id)->with('success', 'Successfully Edited');
    }

    public function destroy(string $id)
    {
        MenuItemModifier::where('MenuItem_ID', $id)->delete();
        MenuItem::where('MenuItem_ID', $id)->delete();

        return redirect('/menu/listmenuitem')->with('success', 'Successfully Deleted');
    }

    // Read-only menu list for the mobile app, with category and modifiers embedded.
    public function apiIndex()
    {
        $menuItems = MenuItem::with(['category', 'modifiers'])->orderBy('ItemName')->get();

        return response()->json($menuItems->map(fn ($item) => [
            'MenuItem_ID' => $item->MenuItem_ID,
            'ItemName' => $item->ItemName,
            'Category' => $item->category->CategoryName ?? null,
            'Price' => $item->Price,
            'IsAvailable' => $item->IsAvailable,
            'Modifiers' => $item->modifiers->map(fn ($m) => [
                'Modifier_ID' => $m->Modifier_ID,
                'ModifierName' => $m->ModifierName,
                'PriceChange' => $m->PriceChange,
            ]),
        ]));
    }

    // Toggles a menu item's availability (Kitchen Staff only).
    public function toggleAvailability(string $id)
    {
        $menuItem = MenuItem::findOrFail($id);
        $menuItem->update(['IsAvailable' => ! $menuItem->IsAvailable]);

        return response()->json([
            'MenuItem_ID' => $menuItem->MenuItem_ID,
            'IsAvailable' => $menuItem->IsAvailable,
        ]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'item_name' => 'required|string|max:100',
            'category_id' => 'required|exists:Category,Category_ID',
            'price' => 'required|numeric|min:0',
            'modifier_ids' => 'array',
            'modifier_ids.*' => 'exists:Modifier,Modifier_ID',
        ]);
    }

    private function nameTaken(string $itemName): bool
    {
        return MenuItem::whereRaw('LOWER("ItemName") = ?', [strtolower($itemName)])->exists();
    }

    private function syncModifiers(string $menuItemId, array $modifierIds): void
    {
        MenuItemModifier::where('MenuItem_ID', $menuItemId)->delete();

        foreach ($modifierIds as $modifierId) {
            MenuItemModifier::create([
                'MenuItemModifier_ID' => $this->nextMenuItemModifierId(),
                'MenuItem_ID' => $menuItemId,
                'Modifier_ID' => $modifierId,
            ]);
        }
    }

    private function nextMenuItemId(): string
    {
        $number = DB::table('MenuItem')
            ->whereRaw('"MenuItem_ID" ~ ?', ['^ITM[0-9]+$'])
            ->selectRaw(
                'MAX(CAST(SUBSTRING("MenuItem_ID" FROM 4) AS INTEGER)) AS max_id'
            )
            ->value('max_id');

        $nextNumber = ($number ?? 0) + 1;

        return 'ITM' . str_pad(
            (string) $nextNumber,
            3,
            '0',
            STR_PAD_LEFT
        );
    }

    private function nextMenuItemModifierId(): string
    {
        $number = DB::selectOne('SELECT nextval(?) AS n', ['menu_item_modifier_id_seq'])->n;

        return 'MIM'.str_pad((string) $number, 3, '0', STR_PAD_LEFT);
    }
}
