<?php

namespace App\Http\Controllers;

use App\Models\WasteLog;
use App\Support\Ids;
use App\Support\IngredientStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

// Records wasted ingredients for the kitchen staff app.
class WasteController extends Controller
{
    // The reasons kitchen staff can choose from.
    private const REASONS = ['Spoiled', 'Dropped', 'Expired', 'Other'];

    // Logs a wasted ingredient entry.
    public function store(Request $request)
    {
        $validated = $request->validate([
            'ingredient_id' => 'required|exists:Ingredient,Ingredient_ID',
            'quantity' => 'required|numeric|gt:0|decimal:0,3',
            'reason' => 'required|in:'.implode(',', self::REASONS),
        ]);

        IngredientStock::assertWholePieces([$validated['ingredient_id'] => $validated['quantity']]);

        $date = IngredientStock::workingDay()->toDateString();
        $wasteLog = IngredientStock::recordChange(
            [$validated['ingredient_id']], $date,
            function () use ($validated, $date) {
                $id = $validated['ingredient_id'];
                $available = IngredientStock::currentLevels($id)->get($id);
                if ($available === null) {
                    throw ValidationException::withMessages(['quantity' => 'Save an opening stock count before logging waste.']);
                }
                if ($validated['quantity'] > $available) {
                    throw ValidationException::withMessages(['quantity' => "Waste exceeds the available stock ($available)."]);
                }

                return WasteLog::create([
                    'WasteLog_ID' => Ids::make('waste_log_id_seq', 'WST', 5),
                    'KitchenStaff_User_ID' => Auth::id(),
                    'Ingredient_ID' => $id,
                    'QuantityWaste' => $validated['quantity'],
                    'Reason' => $validated['reason'],
                    'LogDate' => $date,
                ]);
            }
        );

        return response()->json($wasteLog, 201);
    }

}
