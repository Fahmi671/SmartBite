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
        $number = DB::table('WasteLog')
            ->whereRaw('"WasteLog_ID" ~ ?', ['^WST[0-9]+$'])
            ->selectRaw(
                'MAX(CAST(SUBSTRING("WasteLog_ID" FROM 4) AS BIGINT)) AS max_id'
            )
            ->value('max_id');

        $nextNumber = ($number ?? 0) + 1;

        return 'WST' . str_pad(
            (string) $nextNumber,
            5,
            '0',
            STR_PAD_LEFT
        );
    }
}
