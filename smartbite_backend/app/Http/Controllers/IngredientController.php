<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DemandPrediction;
use App\Models\Ingredient;
use App\Models\StockHistoryLog;
use App\Support\Ids;
use App\Support\IngredientStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Manages the ingredients on the manager's Inventory page.
class IngredientController extends Controller
{
    // Shows every ingredient with its current stock and the stock record of the chosen date.
    public function index(Request $request)
    {
        $validated = $request->validate(['date' => 'nullable|date_format:Y-m-d|before_or_equal:today']);
        $date = $validated['date'] ?? IngredientStock::workingDay()->toDateString();
        $levels = IngredientStock::currentLevels();
        $dailyTotals = IngredientStock::dailyTotals($date, $date)->keyBy('ingredient_id');

        $ingredients = Ingredient::with('category')->orderBy('Category_ID')->orderBy('Ingredient_ID')->get()->map(function ($ingredient) use ($levels) {
            $stock = $levels->get($ingredient->Ingredient_ID);

            $ingredient->currentStock = $stock;
            $ingredient->isLowStock = $stock !== null && $stock < (float) $ingredient->MinimumTrigger;

            return $ingredient;
        });

        return view('Inventory.ListIngredient', compact('ingredients', 'date', 'dailyTotals'));
    }

    // Shows the Add Ingredient page.
    public function create()
    {
        $categories = Category::where('CategoryType', 'Ingredient')->orderBy('CategoryName')->get();

        return view('Inventory.AddIngredient', compact('categories'));
    }

    // Saves a new ingredient and its first stock count.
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
        $this->saveFirstCount($ingredientId, $validated['initial_stock']);

        return redirect('/inventory')->with('success', 'Successfully Added');
    }

    // Shows the Edit Ingredient page.
    public function edit(string $id)
    {
        $ingredient = Ingredient::findOrFail($id);
        $categories = Category::where('CategoryType', 'Ingredient')->orderBy('CategoryName')->get();

        $currentStock = IngredientStock::currentLevels($id)->get($id);

        return view('Inventory.EditIngredient', compact('ingredient', 'categories', 'currentStock'));
    }

    // Saves the changes to an ingredient.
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

        return redirect('/inventory')->with('success', 'Successfully Edited');
    }

    // Deletes an ingredient together with its predictions and stock counts.
    public function destroy(string $id)
    {
        DB::transaction(function () use ($id) {
            DemandPrediction::where('Ingredient_ID', $id)->delete();
            StockHistoryLog::where('Ingredient_ID', $id)->delete();
            Ingredient::where('Ingredient_ID', $id)->delete();
        });

        return redirect('/inventory')->with('success', 'Successfully Deleted');
    }

    // Checks the form. The first stock count is only required when adding.
    private function validated(Request $request, bool $requireInitialStock): array
    {
        // Pcs are whole numbers, kg and L may have decimals.
        $amount = 'numeric|min:0|max:999999.99'.($request->input('unit') === 'pcs' ? '|multiple_of:1' : '');

        return $request->validate([
            'ingredient_name' => 'required|string|max:100',
            'category_id' => 'required|exists:Category,Category_ID',
            'min_trigger' => 'required|'.$amount,
            'unit' => 'required|string|max:20',
            'initial_stock' => ($requireInitialStock ? 'required|' : 'nullable|').$amount,
        ], [
            'min_trigger.max' => 'The minimum trigger is too high.',
            'initial_stock.max' => 'The initial stock is too high.',
            'min_trigger.multiple_of' => 'An ingredient in pcs needs a whole number for the minimum trigger.',
            'initial_stock.multiple_of' => 'An ingredient in pcs needs a whole number for the initial stock.',
        ]);
    }

    // Checks if the name is already used, ignoring capital letters.
    private function nameTaken(string $name): bool
    {
        return Ingredient::whereRaw('LOWER("IngredientName") = ?', [strtolower($name)])->exists();
    }

    // Saves the first stock count as an Opening entry.
    private function saveFirstCount(string $ingredientId, float $quantity): void
    {
        StockHistoryLog::create([
            'StockLog_ID' => Ids::make('stock_log_id_seq', 'SLG', 5),
            'Ingredient_ID' => $ingredientId,
            'LogDate' => now()->toDateString(),
            'LogTime' => now()->toTimeString(),
            'LogType' => 'Opening',
            'Quantity' => $quantity,
        ]);
    }
}
