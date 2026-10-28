<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\StockHistoryLog;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class IngredientController extends Controller
{
    public function index()
    {
        [$openingToday, $latestClosing] = $this->fetchStockLevels();

        $ingredients = Ingredient::with('category')->orderBy('IngredientName')->get()->map(function ($ingredient) use ($openingToday, $latestClosing) {
            $stock = $this->currentStock($ingredient->Ingredient_ID, $openingToday, $latestClosing);

            $ingredient->currentStock = $stock;
            $ingredient->isLowStock = $stock !== null && $stock < (float) $ingredient->MinimumTrigger;

            return $ingredient;
        });

        return view('Inventory.ListIngredient', compact('ingredients'));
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

        $ingredientId = $this->nextIngredientId();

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
        $existing = StockHistoryLog::where('Ingredient_ID', $ingredientId)
            ->where('LogType', 'Opening')
            ->where('LogDate', $today->toDateString())
            ->first();

        if ($existing) {
            $existing->update(['Quantity' => $quantity]);

            return;
        }

        StockHistoryLog::create([
            'StockLog_ID' => $this->nextStockLogId(),
            'Ingredient_ID' => $ingredientId,
            'LogDate' => $today->toDateString(),
            'LogTime' => $today->toTimeString(),
            'LogType' => 'Opening',
            'Quantity' => $quantity,
        ]);
    }

    private function nextIngredientId(): string
    {
        $number = DB::table('Ingredient')
            ->whereRaw('"Ingredient_ID" ~ ?', ['^ING[0-9]+$'])
            ->selectRaw(
                'MAX(CAST(SUBSTRING("Ingredient_ID" FROM 4) AS BIGINT)) AS max_id'
            )
            ->value('max_id');

        $nextNumber = ($number ?? 0) + 1;

        return 'ING' . str_pad(
            (string) $nextNumber,
            3,
            '0',
            STR_PAD_LEFT
        );
    }

    // Generates the next stock log ID.
    private function nextStockLogId(): string
    {
        $number = DB::table('StockHistoryLog')
            ->whereRaw('"StockLog_ID" ~ ?', ['^SLG[0-9]+$'])
            ->selectRaw(
                'MAX(CAST(SUBSTRING("StockLog_ID" FROM 4) AS BIGINT)) AS max_id'
            )
            ->value('max_id');

        $nextNumber = ($number ?? 0) + 1;

        return 'SLG' . str_pad(
            (string) $nextNumber,
            5,
            '0',
            STR_PAD_LEFT
        );
    }

    // One batch fetch for every ingredient's stock level at once (2 queries total).
    private function fetchStockLevels(): array
    {
        $openingToday = StockHistoryLog::where('LogType', 'Opening')->where('LogDate', now()->toDateString())
            ->get()->keyBy('Ingredient_ID');

        $latestClosing = StockHistoryLog::where('LogType', 'Closing')
            ->orderByDesc('LogDate')
            ->get()
            ->groupBy('Ingredient_ID')
            ->map(fn ($logs) => $logs->first());

        return [$openingToday, $latestClosing];
    }

    // Current known stock: today's Opening if logged, else the most recent Closing on record, else null.
    private function currentStock(string $ingredientId, Collection $openingToday, Collection $latestClosing): ?float
    {
        $opening = $openingToday->get($ingredientId)?->Quantity;
        if ($opening !== null) {
            return (float) $opening;
        }

        $closing = $latestClosing->get($ingredientId)?->Quantity;

        return $closing !== null ? (float) $closing : null;
    }
}
