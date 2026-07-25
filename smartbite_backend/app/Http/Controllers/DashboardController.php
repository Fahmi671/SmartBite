<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Order;
use App\Models\Payment;
use App\Models\StockHistoryLog;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();

        $todaysPayments = Payment::where('PaymentDate', $today)->get();
        $todaysSales = (float) $todaysPayments->sum('AmountPaid');
        $todaysTransactionCount = $todaysPayments->count();

        // Batch-fetch today's Opening entries for all ingredients.
        $todaysOpeningByIngredient = StockHistoryLog::where('LogType', 'Opening')->where('LogDate', $today)
            ->get()->keyBy('Ingredient_ID');

        $lowStockCount = Ingredient::get()->filter(function ($ingredient) use ($todaysOpeningByIngredient) {
            $opening = $todaysOpeningByIngredient->get($ingredient->Ingredient_ID)?->Quantity;

            return $opening !== null && (float) $opening < (float) $ingredient->MinimumTrigger;
        })->count();

        $activeStaffCount = User::where('User_Status', 'Active')->count();
        $openOrdersCount = Order::where('OrderStatus', 'Open')->count();

        return view('Homepage.ManagerHomepage', compact(
            'todaysSales', 'todaysTransactionCount', 'lowStockCount', 'activeStaffCount', 'openOrdersCount'
        ));
    }
}
