<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\MenuItemModifier;
use App\Models\Modifier;
use App\Support\Ids;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// Manages the menu items, for the manager website and the mobile app.
class MenuItemController extends Controller
{
    // Shows the menu list.
    public function index()
    {
        $menuItems = MenuItem::with('category')->orderBy('Category_ID')->orderBy('ItemName')->get();

        return view('Menu.ListMenuItem', compact('menuItems'));
    }

    // Shows the Add Menu Item page.
    public function create()
    {
        $categories = Category::where('CategoryType', 'MenuItem')->orderBy('CategoryName')->get();
        $modifiers = Modifier::orderBy('ModifierName')->get();

        return view('Menu.AddMenuItem', compact('categories', 'modifiers'));
    }

    // Saves a new menu item and the modifiers it offers.
    public function store(Request $request)
    {
        $validated = $this->validated($request);

        if ($this->nameTaken($validated['item_name'])) {
            return back()->withErrors(['item_name' => 'Item already exists'])->withInput();
        }

        $menuItemId = Ids::make('menu_item_id_seq', 'ITM', 3);

        MenuItem::create([
            'MenuItem_ID' => $menuItemId,
            'Manager_User_ID' => Auth::id(),
            'Category_ID' => $validated['category_id'],
            'ItemName' => $validated['item_name'],
            'Price' => $validated['price'],
            'IsAvailable' => true,
        ]);

        $this->syncModifiers($menuItemId, $validated['modifier_ids'] ?? []);

        return redirect('/menu/items')->with('success', 'Successfully Added');
    }

    // Shows the details of one menu item.
    public function show(string $id)
    {
        $menuItem = MenuItem::with(['category', 'modifiers'])->findOrFail($id);

        return view('Menu.ViewMenuItem', compact('menuItem'));
    }

    // Shows the Edit Menu Item page.
    public function edit(string $id)
    {
        $menuItem = MenuItem::with('modifiers')->findOrFail($id);
        $categories = Category::where('CategoryType', 'MenuItem')->orderBy('CategoryName')->get();
        $modifiers = Modifier::orderBy('ModifierName')->get();
        $assignedModifierIds = $menuItem->modifiers->pluck('Modifier_ID')->all();

        return view('Menu.EditMenuItem', compact('menuItem', 'categories', 'modifiers', 'assignedModifierIds'));
    }

    // Saves the changes to a menu item.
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

        $this->syncModifiers($id, $validated['modifier_ids'] ?? []);

        return redirect('/menu/items/'.$id)->with('success', 'Successfully Edited');
    }

    // Deletes a menu item together with its links to modifiers.
    public function destroy(string $id)
    {
        DB::transaction(function () use ($id) {
            MenuItemModifier::where('MenuItem_ID', $id)->delete();
            MenuItem::where('MenuItem_ID', $id)->delete();
        });

        return redirect('/menu/items')->with('success', 'Successfully Deleted');
    }

    // Read-only menu list for the mobile app, with category and modifiers embedded.
    public function apiIndex()
    {
        $menuItems = MenuItem::with(['category', 'modifiers'])
            ->withSum('orderItems as total_sold', 'Quantity') // all orders ever, for the waiter's top sellers
            ->orderBy('ItemName')->get();

        return response()->json($menuItems->map(fn ($item) => [
            'MenuItem_ID' => $item->MenuItem_ID,
            'ItemName' => $item->ItemName,
            'Category' => $item->category->CategoryName ?? null,
            'Price' => $item->Price,
            'IsAvailable' => $item->IsAvailable,
            'TotalSold' => (int) $item->total_sold,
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

    // Checks the form when adding or editing.
    private function validated(Request $request): array
    {
        return $request->validate([
            'item_name' => 'required|string|max:100',
            'category_id' => 'required|exists:Category,Category_ID',
            'price' => 'required|numeric|min:0|max:99999.99',
            'modifier_ids' => 'array',
            'modifier_ids.*' => 'exists:Modifier,Modifier_ID',
        ], ['price.max' => 'The price is too high.']);
    }

    // Checks if the name is already used, ignoring capital letters.
    private function nameTaken(string $itemName): bool
    {
        return MenuItem::whereRaw('LOWER("ItemName") = ?', [strtolower($itemName)])->exists();
    }

    // Replaces the modifiers this menu item offers with the chosen ones.
    private function syncModifiers(string $menuItemId, array $modifierIds): void
    {
        MenuItemModifier::where('MenuItem_ID', $menuItemId)->delete();

        foreach ($modifierIds as $modifierId) {
            MenuItemModifier::create([
                'MenuItemModifier_ID' => Ids::make('menu_item_modifier_id_seq', 'MIM', 3),
                'MenuItem_ID' => $menuItemId,
                'Modifier_ID' => $modifierId,
            ]);
        }
    }
}
