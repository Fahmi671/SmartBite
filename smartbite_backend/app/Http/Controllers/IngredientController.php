<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\StockHistoryLog;
use App\Support\Ids;
use App\Support\IngredientStock;
use Illuminate\Http\Request;

class IngredientController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate(['date' => 'nullable|date_format:Y-m-d|before_or_equal:today']);
        $date = $validated['date'] ?? today()->toDateString();
        $levels = IngredientStock::currentLevels();
        $dailyTotals = IngredientStock::dailyTotals($date, $date)->keyBy('ingredient_id');

        $ingredients = Ingredient::with('category')->orderBy('IngredientName')->get()->map(function ($ingredient) use ($levels) {
            $stock = $levels->get($ingredient->Ingredient_ID);

            $ingredient->currentStock = $stock;
            $ingredient->isLowStock = $stock !== null && $stock < (float) $ingredient->MinimumTrigger;

            return $ingredient;
        });

        return view('Inventory.ListIngredient', compact('ingredients', 'date', 'dailyTotals'));
    }

    public function create()
    {
        $categories = Category::where('CategoryType', 'Ingredient')->orderBy('CategoryName')->get();

        return view('Inventory.AddIngredient', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request, requireInitialStock: true);

        if ($this->nameTaken($validated['ingredient_name'])) {
            return back()->withErrors(['ingredient_name' => 'Ingredient already exists'])->withInput();
        }

        $ingredientId = Ids::make('ingredient_id_seq', 'ING', 3);

        Ingredient::create([
            'Ingredient_ID' => $ingredientId,
            'Category_ID' => $validated['category_id'],
            'IngredientName' => $validated['ingredient_name'],
            'UnitOfMeasure' => $validated['unit'],
            'MinimumTrigger' => $validated['min_trigger'],
        ]);

        // Initial stock is recorded as today's Opening entry.
        $this->upsertTodayOpening($ingredientId, $validated['initial_stock']);

        return redirect('/inventory/listinventory')->with('success', 'Successfully Added');
    }

    public function edit(string $id)
    {
        $ingredient = Ingredient::findOrFail($id);
        $categories = Category::where('CategoryType', 'Ingredient')->orderBy('CategoryName')->get();

        $currentStock = StockHistoryLog::where('Ingredient_ID', $id)
            ->where('LogType', 'Opening')
            ->where('LogDate', now()->toDateString())
            ->value('Quantity');

        return view('Inventory.EditIngredient', compact('ingredient', 'categories', 'currentStock'));
    }

    public function update(Request $request, string $id)
    {
        $ingredient = Ingredient::findOrFail($id);
        $validated = $this->validated($request, requireInitialStock: false);

        if (
            strcasecmp($validated['ingredient_name'], $ingredient->IngredientName) !== 0
            && $this->nameTaken($validated['ingredient_name'])
        ) {
            return back()->withErrors(['ingredient_name' => 'Ingredient already exists'])->withInput();
        }

        $ingredient->update([
            'Category_ID' => $validated['category_id'],
            'IngredientName' => $validated['ingredient_name'],
            'UnitOfMeasure' => $validated['unit'],
            'MinimumTrigger' => $validated['min_trigger'],
        ]);

        if (array_key_exists('current_stock', $validated) && $validated['current_stock'] !== null) {
            $this->upsertTodayOpening($id, $validated['current_stock']);
        }

        return redirect('/inventory/listinventory')->with('success', 'Successfully Edited');
    }

    public function destroy(string $id)
    {
        StockHistoryLog::where('Ingredient_ID', $id)->delete();
        Ingredient::where('Ingredient_ID', $id)->delete();

        return redirect('/inventory/listinventory')->with('success', 'Successfully Deleted');
    }

    private function validated(Request $request, bool $requireInitialStock): array
    {
        return $request->validate([
            'ingredient_name' => 'required|string|max:100',
            'category_id' => 'required|exists:Category,Category_ID',
            'min_trigger' => 'required|numeric|min:0',
            'unit' => 'required|string|max:20',
            'initial_stock' => $requireInitialStock ? 'required|numeric|min:0' : 'nullable|numeric|min:0',
            'current_stock' => 'nullable|numeric|min:0',
        ]);
    }

    private function nameTaken(string $name): bool
    {
        return Ingredient::whereRaw('LOWER("IngredientName") = ?', [strtolower($name)])->exists();
    }

    private function upsertTodayOpening(string $ingredientId, float $quantity): void
    {
        $today = now();
        IngredientStock::recordChange([$ingredientId], $today->toDateString(), function () use ($ingredientId, $quantity, $today) {
            $existing = StockHistoryLog::where('Ingredient_ID', $ingredientId)
                ->where('LogType', 'Opening')
                ->where('LogDate', $today->toDateString())
                ->first();

            if ($existing) {
                $existing->update(['Quantity' => $quantity]);

                return;
            }

            StockHistoryLog::create([
                'StockLog_ID' => Ids::make('stock_log_id_seq', 'SLG', 5),
                'Ingredient_ID' => $ingredientId,
                'LogDate' => $today->toDateString(),
                'LogTime' => $today->toTimeString(),
                'LogType' => 'Opening',
                'Quantity' => $quantity,
            ]);
        });
    }
}
