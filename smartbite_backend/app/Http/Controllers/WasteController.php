<?php

namespace App\Http\Controllers;

use App\Models\WasteLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WasteController extends Controller
{
    private const REASONS = ['Spoiled', 'Dropped', 'Expired', 'Other'];

    // Logs a wasted ingredient entry.
    public function store(Request $request)
    {
        $validated = $request->validate([
            'ingredient_id' => 'required|exists:Ingredient,Ingredient_ID',
            'quantity' => 'required|numeric|gt:0',
            'reason' => 'required|in:'.implode(',', self::REASONS),
        ]);

        $wasteLog = WasteLog::create([
            'WasteLog_ID' => $this->nextWasteLogId(),
            'KitchenStaff_User_ID' => Auth::id(),
            'Ingredient_ID' => $validated['ingredient_id'],
            'QuantityWaste' => $validated['quantity'],
            'Reason' => $validated['reason'],
            'LogDate' => now()->toDateString(),
        ]);

        return response()->json($wasteLog, 201);
    }

    private function nextWasteLogId(): string
    {
        $number = DB::selectOne('SELECT nextval(?) AS n', ['waste_log_id_seq'])->n;

        return 'WST'.str_pad((string) $number, 5, '0', STR_PAD_LEFT);
    }
}
