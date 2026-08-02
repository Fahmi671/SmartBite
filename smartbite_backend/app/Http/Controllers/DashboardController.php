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

        $openingToday = StockHistoryLog::where('LogType', 'Opening')->where('LogDate', $today)
            ->get()->keyBy('Ingredient_ID');

        $latestClosing = StockHistoryLog::where('LogType', 'Closing')
            ->orderByDesc('LogDate')
            ->get()
            ->groupBy('Ingredient_ID')
            ->map(fn ($logs) => $logs->first());

        $lowStockCount = Ingredient::get()->filter(function ($ingredient) use ($openingToday, $latestClosing) {
            $opening = $openingToday->get($ingredient->Ingredient_ID)?->Quantity;
            $stock = $opening !== null ? (float) $opening : $latestClosing->get($ingredient->Ingredient_ID)?->Quantity;

            return $stock !== null && (float) $stock < (float) $ingredient->MinimumTrigger;
        })->count();

        $activeStaffCount = User::where('User_Status', 'Active')->count();
        $openOrdersCount = Order::where('OrderStatus', 'Open')->count();

        return view('Homepage.ManagerHomepage', compact(
            'todaysSales', 'todaysTransactionCount', 'lowStockCount', 'activeStaffCount', 'openOrdersCount'
        ));
    }
}
